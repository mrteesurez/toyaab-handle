<?php
/** Run: APP_ENV=test DB_NAME=..._test DB_*... php tests/discovery.test.php */
declare(strict_types=1);

require __DIR__ . '/discovery-fixtures.php';
discovery_test_database_guard();
define('TH_ROOT', dirname(__DIR__));
require TH_ROOT . '/includes/bootstrap.php';
require TH_ROOT . '/controllers/DiscoveryController.php';

$passed = [];
function discovery_test(string $name, callable $test): void
{
    $test();
    $GLOBALS['passed'][] = $name;
}
function expect_same(mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected test value: ' . var_export($actual, true));
    }
}
function usernames(array $response): array
{
    return array_map(static fn ($row) => strtolower($row['username']), $response['results']);
}

discovery_test('toheeb and @toheeb normalize identically', function (): void {
    expect_same(discovery_query('toheeb')['query'], 'toheeb');
    expect_same(discovery_query('@toheeb')['query'], 'toheeb');
});
discovery_test('john and @john normalize identically', function (): void {
    expect_same(discovery_query('john')['query'], 'john');
    expect_same(discovery_query('@john')['query'], 'john');
});
discovery_test('search is case-insensitive with surrounding whitespace', function (): void {
    expect_same(discovery_query(' @ToHeEb ')['query'], 'toheeb');
});
discovery_test('blank query does not enumerate profiles', function (): void {
    expect_same(discovery_search('')['status'], 'empty');
    expect_same(discovery_search('@')['results'], []);
});
discovery_test('short prefixes are rejected', function (): void {
    expect_same(discovery_search('to')['status'], 'invalid');
    expect_same(discovery_search('to')['results'], []);
});
discovery_test('malformed and oversized query inputs are rejected', function (): void {
    foreach ([['toheeb'], '@@toheeb', 'to heeb', '%', 'toh%', "john' OR 1=1", str_repeat('a', 31), "toh\0eeb"] as $input) {
        expect_same(discovery_search($input)['status'], 'invalid');
    }
});
discovery_test('bio is a short Unicode-safe excerpt', function (): void {
    $result = discovery_result(['username' => 'john', 'bio' => str_repeat('é', 170)]);
    expect_same($result['bio'], str_repeat('é', 160) . '…');
});
discovery_test('unsafe stored avatar paths are not exposed', function (): void {
    $result = discovery_result(['username' => 'john', 'avatar_path' => '../../config/config.php']);
    expect_same($result['avatar_url'], null);
});
discovery_test('optimized avatar and public URL are returned', function (): void {
    $result = discovery_result(['username' => 'john', 'avatar_path' => 'avatars/original.png', 'avatar_thumb_path' => 'avatars/thumb.webp']);
    expect_same($result['avatar_url'], th_url('/media/avatars/thumb.webp'));
    expect_same($result['profile_url'], th_handle_url('john'));
});

// Roll back ALL fixture writes even if a privacy assertion fails.
th_db()->beginTransaction();
try {
    th_query('DELETE FROM users');
    discovery_test_seed();
    discovery_test('public profiles are found with or without @', function (): void {
        expect_same(usernames(discovery_search('toheeb')), ['toheeb', 'toheeblocal']);
        expect_same(usernames(discovery_search('@toheeb')), ['toheeb', 'toheeblocal']);
        expect_same(usernames(discovery_search('john')), ['john']);
        expect_same(usernames(discovery_search('@john')), ['john']);
    });
    discovery_test('private exact handle is indistinguishable from no match', function (): void {
        expect_same(discovery_search('toheebprivate')['status'], 'no_results');
        expect_same(discovery_search('toheebprivate')['results'], discovery_search('unknownperson')['results']);
    });
    discovery_test('unlisted profiles never appear in discovery', function (): void {
        expect_same(discovery_search('toheebunlisted')['results'], []);
    });
    discovery_test('suspended accounts are excluded', function (): void {
        expect_same(discovery_search('toheebsuspended')['results'], []);
    });
    discovery_test('deactivated accounts are excluded', function (): void {
        expect_same(discovery_search('toheebdeactivated')['results'], []);
    });
    discovery_test('pending accounts are excluded', function (): void {
        expect_same(discovery_search('toheebpending')['results'], []);
    });
    discovery_test('soft-deleted accounts are excluded', function (): void {
        expect_same(discovery_search('toheebdeleted')['results'], []);
    });
    discovery_test('external index opt-out does not change internal public visibility', function (): void {
        expect_same(usernames(discovery_search('toheeblocal')), ['toheeblocal']);
    });
    discovery_test('reserved handles are excluded', function (): void {
        expect_same(discovery_search('admin')['results'], []);
    });
    discovery_test('underscore in search is literal not a wildcard', function (): void {
        expect_same(usernames(discovery_search('abc_')), ['abc_one']);
    });
    discovery_test('result count is bounded with no total or pagination', function (): void {
        $response = discovery_search('tester');
        expect_same(count($response['results']), 10);
        expect_same(array_keys($response), ['status', 'query', 'message', 'results']);
    });
    discovery_test('results contain only requested public identity fields', function (): void {
        $result = discovery_search('@toheeb')['results'][0];
        expect_same(array_keys($result), ['username', 'display_name', 'bio', 'avatar_url', 'verification', 'profile_url']);
        expect_same($result['display_name'], 'Toheeb Temitope');
        expect_same($result['bio'], 'A short public bio.');
        expect_same($result['avatar_url'], th_url('/media/avatars/discovery_test.png'));
        expect_same($result['profile_url'], th_handle_url('toheeb'));
    });
    discovery_test('verification uses existing email status, not an identity claim', function (): void {
        expect_same(discovery_search('toheeb')['results'][0]['verification'], 'email_verified');
        expect_same(discovery_search('john')['results'][0]['verification'], null);
    });
    discovery_test('profile visibility changes immediately affect fresh searches', function (): void {
        th_query("UPDATE profiles p JOIN users u ON u.id=p.user_id SET p.visibility='unlisted' WHERE u.username=?", ['john']);
        expect_same(discovery_search('john')['results'], []);
    });
} finally {
    th_db()->rollBack();
}
foreach ($passed as $name) {
    echo "PASS: {$name}\n";
}
echo count($passed) . " discovery tests passed.\n";
