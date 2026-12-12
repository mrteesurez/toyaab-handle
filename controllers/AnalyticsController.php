<?php
/**
 * Profile Visitor Analytics controller (Phase 14.1).
 *
 * Handles:
 *   - GET  /dashboard/analytics     Authenticated analytics dashboard (Pro & Business)
 *   - POST /api/analytics/click     Privacy-conscious profile link click beacon
 */

declare(strict_types=1);

require_once TH_ROOT . '/controllers/DashboardController.php';
require_once TH_ROOT . '/services/AnalyticsService.php';
require_once TH_ROOT . '/services/HandleService.php';
require_once TH_ROOT . '/services/ProfileService.php';
require_once TH_ROOT . '/services/SubscriptionService.php';

/** Authenticated analytics screen (/dashboard/analytics). */
function analytics_dashboard(): void
{
    $context = dashboard_context();
    $user    = $context['user'];
    $profile = $context['profile'];
    $userId  = (int) ($user['id'] ?? 0);

    $rangeInput = th_get_str('range', '30d');
    $startInput = th_get_str('start', '');
    $endInput   = th_get_str('end', '');
    $rangeSpec  = analytics_resolve_date_range($rangeInput, $startInput, $endInput);

    $hasAnalytics = th_user_has_feature($userId, 'advanced_analytics');
    $profileId    = $profile !== null ? (int) ($profile['id'] ?? 0) : 0;

    if ($hasAnalytics && $profileId > 0) {
        $analytics = analytics_dashboard_data($userId, $profileId, $rangeSpec);
    } else {
        $analytics = [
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
    }

    th_view('dashboard/analytics', $context + [
        'title'             => 'Visitor analytics - Toyaab Handle',
        'description'       => 'Privacy-first visitor views, link clicks, traffic sources, and device insights for your Toyaab Handle profile.',
        'active'            => 'analytics',
        'analytics_styles'  => true,
        'analytics_scripts' => true,
        'hasAnalytics'      => $hasAnalytics,
        'analytics'         => $analytics,
        'rangeSpec'         => $rangeSpec,
    ]);
}

/**
 * Lightweight same-origin endpoint recording clicks on public profile links.
 * Accepts JSON or form-encoded payload: { handle, link_id }.
 * Returns 204 No Content without exposing private/deleted profile existence.
 */
function analytics_click_api(): void
{
    th_no_store_headers();

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        th_json(['ok' => false, 'error' => 'Method not allowed'], 405);
    }

    // Verify same-origin when Origin header is present to prevent cross-site click flooding.
    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
        $allowedHosts = array_filter([
            strtolower((string) parse_url((string) th_config('app.url', ''), PHP_URL_HOST)),
            strtolower((string) parse_url((string) th_config('app.handle_url', ''), PHP_URL_HOST)),
            strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''))),
        ]);
        if ($originHost === '' || !in_array($originHost, $allowedHosts, true)) {
            th_json(['ok' => false, 'error' => 'Invalid origin'], 403);
        }
    }

    $payload = [];
    $rawBody = file_get_contents('php://input');
    if (is_string($rawBody) && $rawBody !== '' && strlen($rawBody) <= 4096) {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $payload = $decoded;
        }
    }

    if ($payload === [] && $_POST !== []) {
        $payload = $_POST;
    }

    $rawHandle = ltrim(th_clean(th_str($payload['handle'] ?? '')), '@');
    $linkId    = filter_var($payload['link_id'] ?? null, FILTER_VALIDATE_INT);

    if ($rawHandle === '' || !handle_is_valid($rawHandle) || handle_is_reserved($rawHandle) || !is_int($linkId) || $linkId <= 0) {
        th_json(['ok' => false, 'error' => 'Invalid request'], 400);
    }

    try {
        $lookup = profile_lookup_public_or_gone($rawHandle);
        if ($lookup['state'] === 'ok' && is_array($lookup['record'])) {
            analytics_record_link_click($lookup['record'], $linkId);
        }
    } catch (Throwable $e) {
        // Never leak DB errors or disrupt client navigation on analytics failures.
        if (function_exists('th_log_app_error')) {
            th_log_app_error('analytics_click_api', $e);
        }
    }

    http_response_code(204);
    exit;
}
