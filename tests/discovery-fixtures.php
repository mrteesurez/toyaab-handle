<?php
/** Synthetic data for a DISPOSABLE test database only. Never seed on page load. */
declare(strict_types=1);

function discovery_test_database_guard(): void
{
    if (getenv('APP_ENV') !== 'test' || !str_ends_with((string) getenv('DB_NAME'), '_test')) {
        throw new RuntimeException('Tests require APP_ENV=test and a disposable DB_NAME ending in _test.');
    }
}

function discovery_test_seed(): void
{
    discovery_test_database_guard();
    $profiles = [
        ['toheeb', 'public', 'active', null, true, 'Toheeb Temitope', 'A short public bio.', 1],
        ['john', 'public', 'active', null, false, 'John', 'Public profile.', 1],
        ['toheebprivate', 'private', 'active', null, true, 'Hidden Private', 'PRIVATE_SENTINEL', 1],
        ['toheebunlisted', 'unlisted', 'active', null, true, 'Hidden Unlisted', 'UNLISTED_SENTINEL', 1],
        ['toheebsuspended', 'public', 'suspended', null, true, 'Suspended', '', 1],
        ['toheebdeactivated', 'public', 'deactivated', null, true, 'Deactivated', '', 1],
        ['toheebpending', 'public', 'pending', null, false, 'Pending', '', 1],
        ['toheebdeleted', 'public', 'active', '2026-01-01 00:00:00', true, 'Deleted', '', 1],
        ['toheeblocal', 'public', 'active', null, false, 'Local Public', '', 0],
        ['abc_one', 'public', 'active', null, false, 'Literal underscore', '', 1],
        ['abcxone', 'public', 'active', null, false, 'Not an underscore', '', 1],
        ['admin', 'public', 'active', null, false, 'Reserved', '', 1],
        ['toheeb__bad', 'public', 'active', null, false, 'Malformed Legacy', '', 1],
    ];
    for ($i = 0; $i < 15; $i++) {
        $profiles[] = ['tester' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'public', 'active', null, false, 'Test Person', '', 1];
    }
    foreach ($profiles as [$username, $visibility, $status, $deleted, $verified, $name, $bio, $indexable]) {
        th_query('INSERT INTO users (name, email, username, username_display, password_hash, status, deleted_at, email_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
            $name, $username . '@example.invalid', $username, $username === 'toheeb' ? 'Toheeb' : $username,
            password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $status, $deleted,
            $verified ? '2026-01-01 00:00:00' : null,
        ]);
        $userId = (int) th_db()->lastInsertId();
        th_query('INSERT INTO profiles (user_id, display_name, bio, visibility, is_indexable, avatar_path, public_email, public_phone, show_email, show_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)', [
            $userId, $name, $bio, $visibility, $indexable,
            $username === 'toheeb' ? 'avatars/discovery_test.png' : null,
            'PRIVATE_CONTACT@example.invalid', 'PRIVATE_PHONE_SENTINEL',
        ]);
    }
}

// Explicit CLI seed command for isolated HTTP/UI tests, not a runtime route.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    discovery_test_database_guard();
    define('TH_ROOT', dirname(__DIR__));
    require TH_ROOT . '/includes/bootstrap.php';
    discovery_test_seed();
    echo "Synthetic discovery fixtures created in disposable database.\n";
}
