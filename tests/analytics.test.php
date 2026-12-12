<?php
/**
 * Phase 14.1 Privacy-Conscious Profile Visitor Analytics Tests.
 *
 * Run:
 *   APP_ENV=test DB_NAME=toyaab_handle_test php tests/analytics.test.php
 */

declare(strict_types=1);

define('TH_ROOT', dirname(__DIR__));
require_once TH_ROOT . '/includes/bootstrap.php';
require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/models/User.php';
require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/services/SubscriptionService.php';
require_once TH_ROOT . '/services/AnalyticsService.php';

$passed = [];

function an_test(string $name, callable $fn): void
{
    $fn();
    $GLOBALS['passed'][] = $name;
}

function an_assert(bool $cond, string $message): void
{
    if (!$cond) {
        throw new RuntimeException('Assertion failed: ' . $message);
    }
}

function an_expect_same(mixed $actual, mixed $expected, string $label = ''): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(
            ($label !== '' ? $label . ': ' : '')
            . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

// -------------------------------------------- 1. Pure Privacy & Filter Tests --

an_test('referrer sanitization groups sources cleanly without retaining URLs or queries', function (): void {
    an_expect_same(analytics_categorize_referrer(null), 'direct', 'Null referrer -> direct');
    an_expect_same(analytics_categorize_referrer(''), 'direct', 'Empty referrer -> direct');
    an_expect_same(analytics_categorize_referrer('https://handle.toyaab.com/@toheeb?ref=copy'), 'direct', 'Same host -> direct');
    an_expect_same(analytics_categorize_referrer('https://www.google.com/search?q=toheeb&token=secret'), 'search', 'Google -> search');
    an_expect_same(analytics_categorize_referrer('https://duckduckgo.com/?q=toyaab'), 'search', 'DuckDuckGo -> search');
    an_expect_same(analytics_categorize_referrer('https://l.instagram.com/?u=https%3A%2F%2Fhandle.toyaab.com'), 'social', 'Instagram -> social');
    an_expect_same(analytics_categorize_referrer('https://t.co/abc123'), 'social', 't.co -> social');
    an_expect_same(analytics_categorize_referrer('android-app://com.linkedin.android/'), 'social', 'LinkedIn app -> social');
    an_expect_same(analytics_categorize_referrer('https://news.example.org/post/123?email=private@test.com'), 'external', 'External blog -> external');
    an_expect_same(analytics_categorize_referrer('javascript:alert(1)'), 'other', 'Non-http scheme -> other');
});

an_test('device categorization extracts coarse device class without storing User-Agent', function (): void {
    an_expect_same(analytics_categorize_device('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1'), 'mobile');
    an_expect_same(analytics_categorize_device('Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/123.0.0.0 Mobile Safari/537.36'), 'mobile');
    an_expect_same(analytics_categorize_device('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1'), 'tablet');
    an_expect_same(analytics_categorize_device('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36'), 'desktop');
    an_expect_same(analytics_categorize_device('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/605.1.15'), 'desktop');
    an_expect_same(analytics_categorize_device('CustomApp/1.0'), 'unknown');
});

an_test('bot, crawler, and prefetch detection blocks non-human traffic', function (): void {
    an_assert(analytics_is_bot_user_agent(''), 'Empty UA rejected');
    an_assert(analytics_is_bot_user_agent('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'), 'Googlebot excluded');
    an_assert(analytics_is_bot_user_agent('curl/8.4.0'), 'curl excluded');
    an_assert(analytics_is_bot_user_agent('Mozilla/5.0 HeadlessChrome/120.0.0.0'), 'Headless excluded');
    an_assert(!analytics_is_bot_user_agent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124.0.0.0 Safari/537.36'), 'Normal browser allowed');

    an_assert(analytics_is_prefetch_request(['HTTP_PURPOSE' => 'prefetch']), 'Purpose prefetch excluded');
    an_assert(analytics_is_prefetch_request(['HTTP_SEC_PURPOSE' => 'prefetch;prerender']), 'Sec-Purpose prerender excluded');
    an_assert(!analytics_is_prefetch_request(['HTTP_SEC_PURPOSE' => '']), 'Normal request allowed');
});

an_test('date range validation handles presets, swaps, clamping, and invalid input safely', function (): void {
    $fixedNow = gmmktime(12, 0, 0, 4, 20, 2026);

    $today = analytics_resolve_date_range('today', null, null, $fixedNow);
    an_expect_same($today['start'], '2026-04-20');
    an_expect_same($today['end'], '2026-04-20');
    an_expect_same($today['days'], 1);

    $d7 = analytics_resolve_date_range('7d', null, null, $fixedNow);
    an_expect_same($d7['start'], '2026-04-14');
    an_expect_same($d7['end'], '2026-04-20');

    $swapped = analytics_resolve_date_range('custom', '2026-04-15', '2026-04-10', $fixedNow);
    an_expect_same($swapped['start'], '2026-04-10');
    an_expect_same($swapped['end'], '2026-04-15');
    an_expect_same($swapped['days'], 6);

    $tooLong = analytics_resolve_date_range('custom', '2024-01-01', '2026-04-20', $fixedNow);
    an_expect_same($tooLong['days'], 365);
    an_assert($tooLong['error'] !== null, 'Range > 365 days emits adjustment notice');

    $invalid = analytics_resolve_date_range('custom', 'not-a-date', '2026-04-20', $fixedNow);
    an_expect_same($invalid['range'], '30d');
    an_assert($invalid['error'] !== null, 'Malformed custom dates fall back to 30d with notice');
});

an_test('trackability and owner/admin viewer exclusion guards behave strictly', function (): void {
    an_assert(analytics_can_track_profile_record(['id' => 1, 'user_id' => 2, 'status' => 'active', 'visibility' => 'public', 'moderation_status' => 'approved', 'deleted_at' => null]));
    an_assert(!analytics_can_track_profile_record(['id' => 1, 'user_id' => 2, 'status' => 'active', 'visibility' => 'private', 'moderation_status' => 'approved', 'deleted_at' => null]), 'Private blocked');
    an_assert(!analytics_can_track_profile_record(['id' => 1, 'user_id' => 2, 'status' => 'active', 'visibility' => 'public', 'moderation_status' => 'hidden', 'deleted_at' => null]), 'Moderation hidden blocked');
    an_assert(!analytics_can_track_profile_record(['id' => 1, 'user_id' => 2, 'status' => 'suspended', 'visibility' => 'public', 'moderation_status' => 'approved', 'deleted_at' => null]), 'Suspended blocked');
    an_assert(!analytics_can_track_profile_record(['id' => 1, 'user_id' => 2, 'status' => 'active', 'visibility' => 'public', 'moderation_status' => 'approved', 'deleted_at' => '2026-04-01 00:00:00']), 'Deleted blocked');

    an_assert(analytics_should_exclude_viewer(['id' => 42, 'role' => 'user'], 42), 'Owner excluded');
    an_assert(analytics_should_exclude_viewer(['id' => 99, 'role' => 'admin'], 42), 'Admin excluded');
    an_assert(!analytics_should_exclude_viewer(['id' => 99, 'role' => 'user'], 42), 'Other normal user counted');
    an_assert(!analytics_should_exclude_viewer(null, 42), 'Anonymous visitor counted');
});

// ------------------------------------------------ 2. Database Integration ----

$dbName = (string) th_config('db.name', '');
$allowDbTests = th_db_configured()
    && (getenv('APP_ENV') === 'test' || str_contains($dbName, '_test'));

if ($allowDbTests) {
    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        $rand = bin2hex(random_bytes(4));
        $proUserId      = user_create('Pro Creator', "an_pro_{$rand}@example.com", "anpro_{$rand}", 'StrongPass#123', 'active');
        $freeUserId     = user_create('Personal User', "an_free_{$rand}@example.com", "anfree_{$rand}", 'StrongPass#123', 'active');
        $otherProUserId = user_create('Other Pro', "an_oth_{$rand}@example.com", "anoth_{$rand}", 'StrongPass#123', 'active');
        $adminUserId    = user_create('Admin Viewer', "an_adm_{$rand}@example.com", "anadm_{$rand}", 'StrongPass#123', 'active');
        th_query("UPDATE users SET role = 'admin' WHERE id = ?", [$adminUserId]);

        $proProfile  = profile_ensure($proUserId, 'Pro Creator');
        $freeProfile = profile_ensure($freeUserId, 'Personal User');
        $proProfileId  = (int) $proProfile['id'];
        $freeProfileId = (int) $freeProfile['id'];

        $proPlan  = subscription_plan_find_by_slug('pro');
        $busPlan  = subscription_plan_find_by_slug('business');
        an_assert($proPlan !== null && $busPlan !== null, 'Migration 009 plans seeded');

        // Assign Pro plan to proUserId & otherProUserId; freeUserId stays Personal
        th_query("UPDATE subscriptions SET plan_id = ?, status = 'active' WHERE user_id = ?", [(int) $proPlan['id'], $proUserId]);
        th_query("UPDATE subscriptions SET plan_id = ?, status = 'active' WHERE user_id = ?", [(int) $proPlan['id'], $otherProUserId]);

        // 1. Entitlement checks
        an_expect_same(th_user_has_feature($freeUserId, 'advanced_analytics'), false, 'Personal plan blocked from advanced_analytics');
        an_expect_same(th_user_has_feature($proUserId, 'advanced_analytics'), true, 'Pro plan grants advanced_analytics');

        // Create two links on Pro profile and one link on Free profile
        $linkOneId = profile_link_add($proProfileId, 'custom', 'Portfolio', 'https://example.com/work', 'portfolio');
        $linkTwoId = profile_link_add($proProfileId, 'github', 'GitHub', 'https://github.com/mrteesurez');
        $otherLinkId = profile_link_add($freeProfileId, 'custom', 'Other Link', 'https://example.org/other', 'link');

        $proRecord = profile_public_by_username("anpro_{$rand}");
        an_assert($proRecord !== null, 'Pro public profile lookup works');

        $baseNow = gmmktime(14, 0, 0, 4, 20, 2026);
        $uaDesktop = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124.0.0.0 Safari/537.36';
        $uaMobile  = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1';

        // 2. Owner / admin / bot excluded
        $ownerView = analytics_record_profile_view($proRecord, [
            'method' => 'GET', 'viewer' => ['id' => $proUserId, 'role' => 'user'],
            'user_agent' => $uaDesktop, 'ip' => '203.0.113.10', 'now' => $baseNow, 'skip_rate_limit' => true, 'skip_cleanup' => true,
        ]);
        an_expect_same($ownerView['recorded'], false, 'Owner view excluded');

        $adminView = analytics_record_profile_view($proRecord, [
            'method' => 'GET', 'viewer' => ['id' => $adminUserId, 'role' => 'admin'],
            'user_agent' => $uaDesktop, 'ip' => '203.0.113.11', 'now' => $baseNow, 'skip_rate_limit' => true, 'skip_cleanup' => true,
        ]);
        an_expect_same($adminView['recorded'], false, 'Admin view excluded');

        $botView = analytics_record_profile_view($proRecord, [
            'method' => 'GET', 'viewer' => null,
            'user_agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)', 'ip' => '66.249.66.1', 'now' => $baseNow, 'skip_rate_limit' => true, 'skip_cleanup' => true,
        ]);
        an_expect_same($botView['recorded'], false, 'Bot view excluded');

        // 3. Genuine view + 15-min refresh deduplication + second visitor
        $v1 = analytics_record_profile_view($proRecord, [
            'method' => 'GET', 'viewer' => null,
            'user_agent' => $uaDesktop, 'referer' => 'https://www.google.com/search?q=pro',
            'ip' => '203.0.113.20', 'now' => $baseNow, 'skip_rate_limit' => true, 'skip_cleanup' => true,
        ]);
        an_expect_same($v1['recorded'], true, 'First genuine view recorded');

        $v1Dup = analytics_record_profile_view($proRecord, [
            'method' => 'GET', 'viewer' => null,
            'user_agent' => $uaDesktop, 'referer' => 'https://www.google.com/search?q=pro',
            'ip' => '203.0.113.20', 'now' => $baseNow + 120, 'skip_rate_limit' => true, 'skip_cleanup' => true,
        ]);
        an_expect_same($v1Dup['recorded'], false, 'Refresh within 15m deduplicated');
        an_expect_same($v1Dup['reason'], 'deduplicated');

        $v1Later = analytics_record_profile_view($proRecord, [
            'method' => 'GET', 'viewer' => null,
            'user_agent' => $uaDesktop, 'referer' => 'https://www.google.com/search?q=pro',
            'ip' => '203.0.113.20', 'now' => $baseNow + 905, 'skip_rate_limit' => true, 'skip_cleanup' => true,
        ]);
        an_expect_same($v1Later['recorded'], true, 'Return visit after 15m recorded as view but same daily unique visitor');

        $v2 = analytics_record_profile_view($proRecord, [
            'method' => 'GET', 'viewer' => null,
            'user_agent' => $uaMobile, 'referer' => 'https://x.com/post',
            'ip' => '203.0.113.21', 'now' => $baseNow + 60, 'skip_rate_limit' => true, 'skip_cleanup' => true,
        ]);
        an_expect_same($v2['recorded'], true, 'Second mobile social visitor recorded');

        // 4. Link click recording, cross-profile link guard & 5s dedup
        $badClick = analytics_record_link_click($proRecord, $otherLinkId, [
            'method' => 'POST', 'viewer' => null, 'user_agent' => $uaMobile,
            'ip' => '203.0.113.21', 'now' => $baseNow + 65, 'skip_rate_limit' => true,
        ]);
        an_expect_same($badClick['recorded'], false, 'Cross-profile link click blocked');

        $c1 = analytics_record_link_click($proRecord, $linkOneId, [
            'method' => 'POST', 'viewer' => null, 'user_agent' => $uaMobile,
            'referer' => 'https://handle.toyaab.com/@anpro', 'ip' => '203.0.113.21', 'now' => $baseNow + 70, 'skip_rate_limit' => true,
        ]);
        an_expect_same($c1['recorded'], true, 'Link 1 click recorded');

        $c1Dup = analytics_record_link_click($proRecord, $linkOneId, [
            'method' => 'POST', 'viewer' => null, 'user_agent' => $uaMobile,
            'referer' => 'https://handle.toyaab.com/@anpro', 'ip' => '203.0.113.21', 'now' => $baseNow + 72, 'skip_rate_limit' => true,
        ]);
        an_expect_same($c1Dup['recorded'], false, 'Rapid double-click deduplicated');

        $c2 = analytics_record_link_click($proRecord, $linkTwoId, [
            'method' => 'POST', 'viewer' => null, 'user_agent' => $uaDesktop,
            'referer' => 'https://handle.toyaab.com/@anpro', 'ip' => '203.0.113.20', 'now' => $baseNow + 910, 'skip_rate_limit' => true,
        ]);
        an_expect_same($c2['recorded'], true, 'Link 2 click recorded');

        // 5. Ownership & Entitlement enforcement in dashboard data
        $range = analytics_resolve_date_range('7d', null, null, $baseNow);

        $deniedPlan = analytics_dashboard_data($freeUserId, $freeProfileId, $range, $baseNow);
        an_expect_same($deniedPlan['allowed'], false, 'Personal user cannot query analytics dashboard');

        $deniedIdor = analytics_dashboard_data($otherProUserId, $proProfileId, $range, $baseNow);
        an_expect_same($deniedIdor['allowed'], false, 'Cross-user ownership isolated');

        $report = analytics_dashboard_data($proUserId, $proProfileId, $range, $baseNow);
        an_expect_same($report['allowed'], true, 'Pro owner accesses own analytics');
        an_expect_same($report['range_totals']['views'], 3, 'Total views = 3');
        an_expect_same($report['range_totals']['unique_visitors'], 2, 'Daily unique visitors = 2');
        an_expect_same($report['range_totals']['link_clicks'], 2, 'Total clicks = 2');
        an_expect_same(count($report['top_links']), 2, 'Top 2 links returned');

        // 6. Retention cleanup removes expired raw logs (>90d) while preserving rollups
        $oldTs   = $baseNow - (95 * 86400);
        $oldDate = gmdate('Y-m-d', $oldTs);
        $oldSql  = gmdate('Y-m-d H:i:s', $oldTs);
        analytics_record_view_transaction($proProfileId, str_repeat('a', 64), 'direct', 'desktop', $oldDate, $oldSql);
        analytics_cleanup_expired(90, 3, $baseNow);

        $rawOldCount = (int) th_fetch_val(
            'SELECT COUNT(*) FROM analytics_events WHERE profile_id = ? AND event_date = ?',
            [$proProfileId, $oldDate]
        );
        $rollupOldCount = (int) th_fetch_val(
            'SELECT COALESCE(SUM(views_count), 0) FROM analytics_daily_stats WHERE profile_id = ? AND stat_date = ?',
            [$proProfileId, $oldDate]
        );
        an_expect_same($rawOldCount, 0, 'Expired raw analytics events pruned');
        an_expect_same($rollupOldCount, 1, 'Daily rollup retained after raw cleanup');
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

echo "OK: " . count($passed) . " analytics assertions passed." . PHP_EOL;
foreach ($passed as $name) {
    echo "  - {$name}" . PHP_EOL;
}
if (!$allowDbTests) {
    echo "NOTE: DB integration tests skipped (set APP_ENV=test DB_NAME=*_test with migration 010 applied to run DB assertions)." . PHP_EOL;
}
