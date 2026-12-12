<?php
/**
 * Privacy-conscious profile visitor analytics domain service (Phase 14.1).
 *
 * Enforces:
 *   - Phase 13 `advanced_analytics` entitlement checks (Pro & Business only)
 *   - Strict profile ownership isolation
 *   - Bot, crawler, prefetch, owner, and admin exclusion
 *   - Refresh-loop / burst deduplication
 *   - Daily rotating pseudonymous visitor hashing (never plain IPs, cookies, or fingerprints)
 *   - Referrer host sanitisation & strict source/device categorization
 *   - Zero fabricated or cross-account metrics
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Analytics.php';
require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/includes/ratelimit.php';

const TH_ANALYTICS_VIEW_COOLDOWN_SECONDS  = 900; // 15 minutes refresh deduplication
const TH_ANALYTICS_CLICK_COOLDOWN_SECONDS = 5;   // 5 seconds accidental double-click dedup
const TH_ANALYTICS_RAW_RETENTION_DAYS     = 90;  // Raw events deleted after 90 days; rollups kept

function analytics_source_labels(): array
{
    return [
        'direct'   => 'Direct traffic',
        'search'   => 'Search engines',
        'social'   => 'Social media',
        'external' => 'External websites',
        'other'    => 'Other referrals',
    ];
}

function analytics_device_labels(): array
{
    return [
        'mobile'  => 'Mobile',
        'desktop' => 'Desktop',
        'tablet'  => 'Tablet',
        'unknown' => 'Unknown',
    ];
}

// ------------------------------------------ filtering & privacy helpers -----

function analytics_is_bot_user_agent(?string $ua): bool
{
    $ua = strtolower(trim((string) $ua));
    if ($ua === '' || strlen($ua) < 8) {
        return true;
    }

    $patterns = [
        'bot', 'crawler', 'spider', 'slurp', 'scrapy', 'curl/', 'wget/',
        'python-requests', 'python-urllib', 'go-http-client', 'okhttp',
        'java/', 'libwww', 'lwp-', 'php/', 'httpclient', 'guzzlehttp',
        'axios/', 'node-fetch', 'undici', 'postmanruntime', 'insomnia',
        'headless', 'phantomjs', 'selenium', 'puppeteer', 'playwright',
        'lighthouse', 'pagespeed', 'gtmetrix', 'pingdom', 'uptimerobot',
        'statuscake', 'facebookexternalhit', 'facebot', 'whatsapp',
        'slackbot', 'discordbot', 'telegrambot', 'twitterbot', 'linkedinbot',
        'applebot', 'googlebot', 'bingbot', 'duckduckbot', 'yandex',
        'baiduspider', 'semrush', 'ahrefs', 'mj12bot', 'bytespider',
        'gptbot', 'claudebot', 'anthropic-ai', 'perplexitybot', 'oai-searchbot',
        'ia_archiver', 'archive.org_bot', 'feedfetcher', 'mediapartners',
    ];

    foreach ($patterns as $needle) {
        if (str_contains($ua, $needle)) {
            return true;
        }
    }

    return false;
}

function analytics_is_prefetch_request(array $server = []): bool
{
    $src = $server !== [] ? $server : $_SERVER;
    $checkHeaders = [
        'HTTP_PURPOSE',
        'HTTP_X_PURPOSE',
        'HTTP_SEC_PURPOSE',
        'HTTP_X_MOZ',
    ];

    foreach ($checkHeaders as $key) {
        $val = strtolower(trim((string) ($src[$key] ?? '')));
        if ($val !== '' && (str_contains($val, 'prefetch') || str_contains($val, 'preview') || str_contains($val, 'prerender'))) {
            return true;
        }
    }

    return false;
}

function analytics_should_exclude_viewer(?array $viewer, int $ownerUserId): bool
{
    if ($viewer === null) {
        return false;
    }

    $viewerId = (int) ($viewer['id'] ?? 0);
    if ($viewerId > 0 && $viewerId === $ownerUserId) {
        return true;
    }

    return function_exists('th_is_admin') && th_is_admin($viewer);
}

/** True only when the target profile record is genuinely public/unlisted and active. */
function analytics_can_track_profile_record(?array $record): bool
{
    if ($record === null || empty($record['id']) || empty($record['user_id'])) {
        return false;
    }

    if (!empty($record['deleted_at'])) {
        return false;
    }

    if ((string) ($record['status'] ?? '') !== 'active') {
        return false;
    }

    $visibility = strtolower((string) ($record['visibility'] ?? 'public'));
    if (!in_array($visibility, ['public', 'unlisted'], true)) {
        return false;
    }

    $modStatus = strtolower((string) ($record['moderation_status'] ?? 'approved'));
    if (in_array($modStatus, ['hidden', 'removed'], true)) {
        return false;
    }

    return true;
}

/** Categorise User-Agent into strict device classes without storing raw UA text. */
function analytics_categorize_device(?string $ua): string
{
    $ua = (string) $ua;
    if (trim($ua) === '') {
        return 'unknown';
    }

    if (preg_match('/(ipad|tablet|playbook|silk\/|kindle)/i', $ua) === 1) {
        return 'tablet';
    }

    if (preg_match('/android/i', $ua) === 1 && preg_match('/mobile/i', $ua) !== 1) {
        return 'tablet';
    }

    if (preg_match('/(iphone|ipod|android.*mobile|windows phone|blackberry|bb10|iemobile|opera mini|mobile safari|crios.*mobile|fxios.*mobile)/i', $ua) === 1) {
        return 'mobile';
    }

    if (preg_match('/(windows nt|macintosh|mac os x|x11|linux x86_64|linux i686|cros)/i', $ua) === 1) {
        return 'desktop';
    }

    return 'unknown';
}

/**
 * Coarse browser family tag used inside daily rotating hash derivation only.
 * Never persisted or exposed.
 */
function analytics_ua_family(string $ua): string
{
    $l = strtolower($ua);
    if (str_contains($l, 'edg/')) {
        return 'edge';
    }
    if (str_contains($l, 'opr/') || str_contains($l, 'opera')) {
        return 'opera';
    }
    if (str_contains($l, 'firefox/')) {
        return 'firefox';
    }
    if (str_contains($l, 'chrome/') || str_contains($l, 'crios/')) {
        return 'chrome';
    }
    if (str_contains($l, 'safari/')) {
        return 'safari';
    }

    return 'other';
}

/**
 * Sanitise HTTP Referer into a safe broad traffic bucket before storage.
 * Never persists raw URLs, query parameters, paths, or private domains.
 */
function analytics_categorize_referrer(?string $referer): string
{
    $raw = th_clean($referer);
    if ($raw === '') {
        return 'direct';
    }

    $lowerRaw = strtolower($raw);
    if (str_starts_with($lowerRaw, 'android-app://') || str_starts_with($lowerRaw, 'ios-app://')) {
        // Detect well-known mobile social apps safely before 'other'
        foreach (['facebook', 'instagram', 'twitter', 'linkedin', 'tiktok', 'youtube', 'whatsapp', 'telegram', 'reddit', 'pinterest'] as $app) {
            if (str_contains($lowerRaw, $app)) {
                return 'social';
            }
        }
        return 'other';
    }

    $parts = @parse_url($raw);
    if (!is_array($parts)) {
        return 'other';
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host   = strtolower((string) ($parts['host'] ?? ''));
    $host   = preg_replace('/^www\./', '', $host) ?? $host;

    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return 'other';
    }

    $ownHosts = array_filter([
        strtolower(preg_replace('/^www\./', '', (string) parse_url((string) th_config('app.url', ''), PHP_URL_HOST)) ?? ''),
        strtolower(preg_replace('/^www\./', '', (string) parse_url((string) th_config('app.handle_url', ''), PHP_URL_HOST)) ?? ''),
        strtolower(preg_replace('/^www\./', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) ?? ''),
    ]);
    if ($ownHosts !== [] && in_array($host, $ownHosts, true)) {
        return 'direct';
    }

    $searchHosts = [
        'google.', 'bing.com', 'duckduckgo.com', 'search.yahoo.', 'yahoo.com',
        'baidu.com', 'yandex.', 'ecosia.org', 'kagi.com', 'search.brave.com',
        'qwant.com', 'startpage.com', 'ask.com', 'aol.com', 'toyaab.com',
    ];
    foreach ($searchHosts as $s) {
        if ($host === rtrim($s, '.') || str_contains($host, $s)) {
            return 'search';
        }
    }

    $socialHosts = [
        'facebook.com', 'fb.com', 'm.facebook.com', 'l.facebook.com', 'lm.facebook.com',
        'x.com', 'twitter.com', 't.co', 'mobile.twitter.com',
        'instagram.com', 'l.instagram.com',
        'linkedin.com', 'lnkd.in',
        'youtube.com', 'm.youtube.com', 'youtu.be',
        'tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com',
        'whatsapp.com', 'wa.me', 'chat.whatsapp.com',
        't.me', 'telegram.me',
        'reddit.com', 'old.reddit.com',
        'pinterest.', 'pin.it',
        'threads.net', 'bsky.app', 'discord.com', 'discord.gg',
        'snapchat.com', 'mastodon.social',
    ];
    foreach ($socialHosts as $soc) {
        if ($host === rtrim($soc, '.') || str_ends_with($host, '.' . rtrim($soc, '.')) || str_contains($host, $soc)) {
            return 'social';
        }
    }

    return 'external';
}

/**
 * Derive a daily rotating pseudonymous visitor hash without cookies or permanent PII.
 */
function analytics_pseudonymous_visitor_hash(int $profileId, string $ip, string $ua, string $utcDate): string
{
    $salt    = analytics_salt_for_date($utcDate);
    $payload = $profileId . '|' . $utcDate . '|' . $ip . '|' . analytics_categorize_device($ua) . '|' . analytics_ua_family($ua);

    return hash_hmac('sha256', $payload, $salt);
}

// --------------------------------------------------- event collection api ---

/**
 * Record one genuine public profile page view.
 *
 * @param array<string,mixed> $profileRecord Public profile + user row
 * @param array<string,mixed> $context Optional request overrides for testing
 * @return array{recorded:bool, reason:string}
 */
function analytics_record_profile_view(array $profileRecord, array $context = []): array
{
    if (!th_db_configured()) {
        return ['recorded' => false, 'reason' => 'db_unavailable'];
    }

    if (!analytics_can_track_profile_record($profileRecord)) {
        return ['recorded' => false, 'reason' => 'profile_not_trackable'];
    }

    $method = strtoupper((string) ($context['method'] ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET')));
    if ($method !== 'GET') {
        return ['recorded' => false, 'reason' => 'non_get_method'];
    }

    if (analytics_is_prefetch_request((array) ($context['server'] ?? []))) {
        return ['recorded' => false, 'reason' => 'prefetch_excluded'];
    }

    $ownerUserId = (int) ($profileRecord['user_id'] ?? 0);
    $viewer      = array_key_exists('viewer', $context)
        ? $context['viewer']
        : (function_exists('th_auth_user') ? th_auth_user() : null);

    if (analytics_should_exclude_viewer(is_array($viewer) ? $viewer : null, $ownerUserId)) {
        return ['recorded' => false, 'reason' => 'owner_or_admin_excluded'];
    }

    $ua = (string) ($context['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (analytics_is_bot_user_agent($ua)) {
        return ['recorded' => false, 'reason' => 'bot_excluded'];
    }

    $nowTs = isset($context['now']) ? (int) $context['now'] : time();
    $ip    = trim((string) ($context['ip'] ?? (th_ip() ?? '')));
    if ($ip === '') {
        return ['recorded' => false, 'reason' => 'missing_ip'];
    }

    if (empty($context['skip_rate_limit'])) {
        $rl = th_rate_limit('analytics_view_ip', 60, 60, $ip, $nowTs);
        if (empty($rl['allowed'])) {
            return ['recorded' => false, 'reason' => 'rate_limited'];
        }
    }

    $profileId     = (int) $profileRecord['id'];
    $utcDate       = gmdate('Y-m-d', $nowTs);
    $occurredAtSql = gmdate('Y-m-d H:i:s', $nowTs);
    $sinceSql      = gmdate('Y-m-d H:i:s', $nowTs - TH_ANALYTICS_VIEW_COOLDOWN_SECONDS);
    $visitorHash   = analytics_pseudonymous_visitor_hash($profileId, $ip, $ua, $utcDate);

    if (analytics_recent_event_exists($profileId, 'profile_view', $visitorHash, $sinceSql)) {
        return ['recorded' => false, 'reason' => 'deduplicated'];
    }

    $source  = analytics_categorize_referrer($context['referer'] ?? ($_SERVER['HTTP_REFERER'] ?? null));
    $device  = analytics_categorize_device($ua);
    $written = analytics_record_view_transaction($profileId, $visitorHash, $source, $device, $utcDate, $occurredAtSql);

    if ($written && empty($context['skip_cleanup']) && random_int(1, 100) === 1) {
        analytics_cleanup_expired(TH_ANALYTICS_RAW_RETENTION_DAYS, 3, $nowTs);
    }

    return ['recorded' => $written, 'reason' => $written ? 'recorded' : 'storage_unavailable'];
}

/**
 * Record one genuine click on a profile link (identified strictly by link_id).
 *
 * @param array<string,mixed> $profileRecord
 * @param array<string,mixed> $context
 * @return array{recorded:bool, reason:string}
 */
function analytics_record_link_click(array $profileRecord, int $linkId, array $context = []): array
{
    if (!th_db_configured()) {
        return ['recorded' => false, 'reason' => 'db_unavailable'];
    }

    if (!analytics_can_track_profile_record($profileRecord)) {
        return ['recorded' => false, 'reason' => 'profile_not_trackable'];
    }

    $method = strtoupper((string) ($context['method'] ?? ($_SERVER['REQUEST_METHOD'] ?? 'POST')));
    if ($method !== 'POST') {
        return ['recorded' => false, 'reason' => 'invalid_method'];
    }

    if (analytics_is_prefetch_request((array) ($context['server'] ?? []))) {
        return ['recorded' => false, 'reason' => 'prefetch_excluded'];
    }

    $ownerUserId = (int) ($profileRecord['user_id'] ?? 0);
    $viewer      = array_key_exists('viewer', $context)
        ? $context['viewer']
        : (function_exists('th_auth_user') ? th_auth_user() : null);

    if (analytics_should_exclude_viewer(is_array($viewer) ? $viewer : null, $ownerUserId)) {
        return ['recorded' => false, 'reason' => 'owner_or_admin_excluded'];
    }

    $ua = (string) ($context['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (analytics_is_bot_user_agent($ua)) {
        return ['recorded' => false, 'reason' => 'bot_excluded'];
    }

    $profileId = (int) $profileRecord['id'];
    $link      = analytics_public_link_lookup($profileId, $linkId);
    if ($link === null) {
        return ['recorded' => false, 'reason' => 'link_not_found'];
    }

    $nowTs = isset($context['now']) ? (int) $context['now'] : time();
    $ip    = trim((string) ($context['ip'] ?? (th_ip() ?? '')));
    if ($ip === '') {
        return ['recorded' => false, 'reason' => 'missing_ip'];
    }

    if (empty($context['skip_rate_limit'])) {
        $rl = th_rate_limit('analytics_click_ip', 30, 60, $ip, $nowTs);
        if (empty($rl['allowed'])) {
            return ['recorded' => false, 'reason' => 'rate_limited'];
        }
    }

    $utcDate       = gmdate('Y-m-d', $nowTs);
    $occurredAtSql = gmdate('Y-m-d H:i:s', $nowTs);
    $sinceSql      = gmdate('Y-m-d H:i:s', $nowTs - TH_ANALYTICS_CLICK_COOLDOWN_SECONDS);
    $visitorHash   = analytics_pseudonymous_visitor_hash($profileId, $ip, $ua, $utcDate);

    if (analytics_recent_event_exists($profileId, 'link_click', $visitorHash, $sinceSql, $linkId)) {
        return ['recorded' => false, 'reason' => 'deduplicated'];
    }

    $source  = analytics_categorize_referrer($context['referer'] ?? ($_SERVER['HTTP_REFERER'] ?? null));
    $device  = analytics_categorize_device($ua);
    $written = analytics_record_click_transaction($profileId, $linkId, $visitorHash, $source, $device, $utcDate, $occurredAtSql);

    return ['recorded' => $written, 'reason' => $written ? 'recorded' : 'storage_unavailable'];
}

// --------------------------------------------------- dashboard & reporting --

/**
 * Validate and normalize dashboard date filters safely.
 *
 * @return array{range:string, start:string, end:string, days:int, label:string, error:?string}
 */
function analytics_resolve_date_range(
    string $range = '30d',
    ?string $startInput = null,
    ?string $endInput = null,
    ?int $now = null
): array {
    $nowTs   = $now ?? time();
    $today   = new DateTimeImmutable(gmdate('Y-m-d', $nowTs), new DateTimeZone('UTC'));
    $todayStr = $today->format('Y-m-d');
    $range   = strtolower(trim($range));

    if (!in_array($range, ['today', '7d', '30d', '90d', 'custom'], true)) {
        $range = '30d';
    }

    $error = null;

    if ($range === 'custom') {
        $sRaw = th_clean($startInput);
        $eRaw = th_clean($endInput);

        $sDate = DateTimeImmutable::createFromFormat('!Y-m-d', $sRaw, new DateTimeZone('UTC'));
        $eDate = DateTimeImmutable::createFromFormat('!Y-m-d', $eRaw, new DateTimeZone('UTC'));

        if ($sDate === false || $sDate->format('Y-m-d') !== $sRaw || $eDate === false || $eDate->format('Y-m-d') !== $eRaw) {
            $error = 'Invalid custom date format; showing the last 30 days instead.';
            $range = '30d';
        } else {
            if ($sDate > $eDate) {
                [$sDate, $eDate] = [$eDate, $sDate];
            }
            if ($eDate > $today) {
                $eDate = $today;
            }
            if ($sDate > $today) {
                $sDate = $today;
            }
            $spanDays = (int) $sDate->diff($eDate)->days + 1;
            if ($spanDays > 365) {
                $sDate = $eDate->modify('-364 days');
                $spanDays = 365;
                $error = 'Custom ranges are capped at 365 days; adjusted start date automatically.';
            }

            return [
                'range' => 'custom',
                'start' => $sDate->format('Y-m-d'),
                'end'   => $eDate->format('Y-m-d'),
                'days'  => $spanDays,
                'label' => $sDate->format('M j, Y') . ' – ' . $eDate->format('M j, Y'),
                'error' => $error,
            ];
        }
    }

    return match ($range) {
        'today' => [
            'range' => 'today',
            'start' => $todayStr,
            'end'   => $todayStr,
            'days'  => 1,
            'label' => 'Today (UTC)',
            'error' => $error,
        ],
        '7d' => [
            'range' => '7d',
            'start' => $today->modify('-6 days')->format('Y-m-d'),
            'end'   => $todayStr,
            'days'  => 7,
            'label' => 'Last 7 days',
            'error' => $error,
        ],
        '90d' => [
            'range' => '90d',
            'start' => $today->modify('-89 days')->format('Y-m-d'),
            'end'   => $todayStr,
            'days'  => 90,
            'label' => 'Last 90 days',
            'error' => $error,
        ],
        default => [
            'range' => '30d',
            'start' => $today->modify('-29 days')->format('Y-m-d'),
            'end'   => $todayStr,
            'days'  => 30,
            'label' => 'Last 30 days',
            'error' => $error,
        ],
    };
}

/**
 * Retrieve complete analytics dataset strictly after verifying ownership AND entitlement.
 *
 * @return array{allowed:bool, error:?string, range:array<string,mixed>, summary:array<string,mixed>, range_totals:array<string,mixed>, series:array<int,array<string,mixed>>, sources:array<int,array<string,mixed>>, devices:array<int,array<string,mixed>>, top_links:array<int,array<string,mixed>>}
 */
function analytics_dashboard_data(int $userId, int $profileId, array $rangeSpec, ?int $now = null): array
{
    $empty = [
        'allowed'      => false,
        'error'        => null,
        'range'        => $rangeSpec,
        'summary'      => ['total_views' => 0, 'views_today' => 0, 'views_7d' => 0, 'views_30d' => 0, 'views_90d' => 0, 'total_clicks' => 0],
        'range_totals' => ['views' => 0, 'unique_visitors' => 0, 'link_clicks' => 0, 'ctr' => null],
        'series'       => [],
        'sources'      => [],
        'devices'      => [],
        'top_links'    => [],
    ];

    if ($userId <= 0 || $profileId <= 0 || !th_db_configured()) {
        $empty['error'] = 'Profile data is unavailable.';

        return $empty;
    }

    // Strict ownership verification: caller cannot pass an arbitrary profile ID.
    $profile = profile_find($profileId);
    if ($profile === null || (int) ($profile['user_id'] ?? 0) !== $userId) {
        $empty['error'] = 'You do not have permission to view analytics for this profile.';

        return $empty;
    }

    // Strict server-side Phase 13 entitlement enforcement.
    if (!th_user_has_feature($userId, 'advanced_analytics')) {
        return $empty;
    }

    $nowTs    = $now ?? time();
    $todayUtc = new DateTimeImmutable(gmdate('Y-m-d', $nowTs), new DateTimeZone('UTC'));
    $todayStr = $todayUtc->format('Y-m-d');
    $d7Str    = $todayUtc->modify('-6 days')->format('Y-m-d');
    $d30Str   = $todayUtc->modify('-29 days')->format('Y-m-d');
    $d90Str   = $todayUtc->modify('-89 days')->format('Y-m-d');

    $start = (string) $rangeSpec['start'];
    $end   = (string) $rangeSpec['end'];

    $summary     = analytics_summary_totals($profileId, $todayStr, $d7Str, $d30Str, $d90Str);
    $rangeTotals = analytics_range_totals($profileId, $start, $end);
    $rangeViews  = (int) $rangeTotals['views'];
    $rangeClicks = (int) $rangeTotals['link_clicks'];
    $rangeTotals['ctr'] = $rangeViews > 0 ? round(($rangeClicks / $rangeViews) * 100, 1) : null;

    // Zero-fill daily chart series across every UTC day in [$start, $end].
    $rawSeries = analytics_daily_series($profileId, $start, $end);
    $byDate    = [];
    foreach ($rawSeries as $row) {
        $byDate[(string) $row['stat_date']] = $row;
    }

    $series  = [];
    $cursor  = new DateTimeImmutable($start, new DateTimeZone('UTC'));
    $endDate = new DateTimeImmutable($end, new DateTimeZone('UTC'));
    while ($cursor <= $endDate) {
        $dKey = $cursor->format('Y-m-d');
        $hit  = $byDate[$dKey] ?? null;
        $series[] = [
            'date'            => $dKey,
            'short_label'     => $cursor->format('M j'),
            'views'           => $hit !== null ? (int) $hit['views_count'] : 0,
            'unique_visitors' => $hit !== null ? (int) $hit['unique_visitors'] : 0,
            'clicks'          => $hit !== null ? (int) $hit['link_clicks_count'] : 0,
        ];
        $cursor = $cursor->modify('+1 day');
    }

    // Aggregate Traffic Sources cleanly in fixed order / sorted by hits desc.
    $sources = analytics_build_dimension_breakdown(
        analytics_dimension_totals($profileId, 'source', $start, $end),
        analytics_source_labels()
    );

    // Aggregate Device Categories cleanly.
    $devices = analytics_build_dimension_breakdown(
        analytics_dimension_totals($profileId, 'device', $start, $end),
        analytics_device_labels()
    );

    // Popular Profile Links joined cleanly to live profile_links metadata.
    $rawLinks = analytics_popular_links($profileId, $start, $end, 25);
    $topLinks = [];
    foreach ($rawLinks as $lr) {
        $clicks = (int) $lr['clicks'];
        $label  = trim((string) ($lr['label'] ?? ''));
        if ($label === '') {
            $label = 'Removed link #' . (int) $lr['link_id'];
        }
        $isSocial = $lr['is_social'] !== null ? !empty($lr['is_social']) : false;
        $isLive   = $lr['label'] !== null;
        $ctr      = $rangeViews > 0 ? round(($clicks / $rangeViews) * 100, 1) : null;
        $share    = $rangeClicks > 0 ? round(($clicks / $rangeClicks) * 100, 1) : 0.0;

        $topLinks[] = [
            'link_id'    => (int) $lr['link_id'],
            'label'      => $label,
            'type'       => !$isLive ? 'Removed' : ($isSocial ? 'Social link' : 'Custom link'),
            'is_visible' => $lr['is_visible'] === null ? false : !empty($lr['is_visible']),
            'is_live'    => $isLive,
            'clicks'     => $clicks,
            'ctr'        => $ctr,
            'share_pct'  => $share,
        ];
    }

    return [
        'allowed'      => true,
        'error'        => null,
        'range'        => $rangeSpec,
        'summary'      => $summary,
        'range_totals' => $rangeTotals,
        'series'       => $series,
        'sources'      => $sources,
        'devices'      => $devices,
        'top_links'    => $topLinks,
    ];
}

/**
 * Format raw dimension rows into ordered percentage breakdown items.
 *
 * @param array<int,array<string,mixed>> $rows
 * @param array<string,string>           $labels
 * @return array<int,array{key:string,label:string,hits:int,percent:float}>
 */
function analytics_build_dimension_breakdown(array $rows, array $labels): array
{
    $hitsMap = [];
    $total   = 0;
    foreach ($rows as $row) {
        $k    = (string) ($row['dimension_key'] ?? '');
        $hits = (int) ($row['hits'] ?? 0);
        if (!isset($labels[$k])) {
            continue;
        }
        $hitsMap[$k] = ($hitsMap[$k] ?? 0) + $hits;
        $total += $hits;
    }

    $items = [];
    foreach ($labels as $key => $label) {
        $hits    = (int) ($hitsMap[$key] ?? 0);
        $percent = $total > 0 ? round(($hits / $total) * 100, 1) : 0.0;
        $items[] = [
            'key'     => $key,
            'label'   => $label,
            'hits'    => $hits,
            'percent' => $percent,
        ];
    }

    usort($items, static fn (array $a, array $b): int => $b['hits'] <=> $a['hits']);

    return $items;
}
