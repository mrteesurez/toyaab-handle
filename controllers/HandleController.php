<?php
/**
 * Handle claiming (Phase 3.1, hardened in Phase 9.1).
 *
 *   GET  /api/handle/check?username=toheeb   JSON availability endpoint (rate limited)
 *   GET  /claim                              claim page (authenticated)
 *   POST /claim                              claim submission (CSRF protected)
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/services/HandleService.php';

/** JSON availability endpoint - public, read-only, rate-limited, never leaks account data. */
function handle_check_api(): void
{
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');

    $limit = th_rate_limit('handle_check', 30, 60);
    if (!$limit['allowed']) {
        header('Retry-After: ' . (string) $limit['retry_after']);
        th_json([
            'status'  => 'rate_limited',
            'message' => 'Too many availability checks. Please wait a moment and try again.',
        ], 429);
    }

    $input  = th_get_str('username');
    $status = handle_status($input);

    th_json([
        'query'     => $status['handle'],
        'handle'    => $status['handle'],
        'display'   => $status['display'],
        'valid'     => $status['valid'],
        'available' => $status['available'],
        'reserved'  => $status['reserved'],
        'status'    => $status['status'],
        'message'   => $status['message'],
        'url'       => $status['url'],
    ], $status['status'] === 'unknown' ? 503 : 200);
}

function handle_claim_page(): void
{
    $user = th_require_auth();
    th_no_store_headers();

    if (!empty($user['username'])) {
        th_flash('success', 'You already own @' . $user['username_display'] . '.');
        th_redirect('/dashboard');
    }

    th_view('handle/claim', [
        'title'       => 'Claim your handle - Toyaab Handle',
        'description' => 'Choose the unique @handle that will represent you on Toyaab.',
        'user'        => $user,
        'suggested'   => handle_display_normalize(th_get_str('username')),
    ]);
}

function handle_claim_submit(): void
{
    $user = th_require_auth();
    th_verify_csrf_or_fail('/claim');

    $input  = th_post_str('username');
    $result = handle_claim($user, $input);

    if (!$result['ok']) {
        th_flash('error', $result['errors']['username'] ?? 'That handle could not be claimed.');
        th_flash_input(['username' => $input]);
        th_redirect('/claim');
    }

    th_flash('success', 'Your handle @' . $result['display'] . ' is now yours.');
    th_redirect('/dashboard');
}
