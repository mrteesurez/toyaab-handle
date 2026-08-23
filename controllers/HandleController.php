<?php
/**
 * Handle claiming (Phase 3.1).
 *
 *   GET  /api/handle/check?username=toheeb   JSON availability endpoint
 *   GET  /claim                              claim page (authenticated)
 *   POST /claim                              claim submission (CSRF protected)
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/services/HandleService.php';

/** JSON availability endpoint - public, read-only, never leaks account data. */
function handle_check_api(): void
{
    $input  = (string) ($_GET['username'] ?? '');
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

    if (!empty($user['username'])) {
        th_flash('success', 'You already own @' . $user['username_display'] . '.');
        th_redirect('/dashboard');
    }

    th_view('handle/claim', [
        'title'       => 'Claim your handle - Toyaab Handle',
        'description' => 'Choose the unique @handle that will represent you on Toyaab.',
        'user'        => $user,
        'suggested'   => handle_display_normalize((string) ($_GET['username'] ?? '')),
    ]);
}

function handle_claim_submit(): void
{
    $user = th_require_auth();

    if (!th_csrf_verify($_POST['_csrf'] ?? null)) {
        th_flash('error', 'Your session expired. Please try again.');
        th_redirect('/claim');
    }

    $input  = (string) ($_POST['username'] ?? '');
    $result = handle_claim($user, $input);

    if (!$result['ok']) {
        th_flash('error', $result['errors']['username'] ?? 'That handle could not be claimed.');
        th_flash_input(['username' => $input]);
        th_redirect('/claim');
    }

    th_flash('success', 'Your handle @' . $result['display'] . ' is now yours.');
    th_redirect('/dashboard');
}
