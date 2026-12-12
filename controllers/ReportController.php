<?php
/**
 * Public reporting endpoints (Phase 11.1).
 *
 *   GET  /report                  Report form (optional ?handle=username)
 *   GET  /@username/report        Redirect/prefill report form for handle
 *   POST /report                  Submit report (CSRF + IP & target rate-limited)
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/includes/ratelimit.php';
require_once TH_ROOT . '/services/ReportService.php';

function report_form(?string $username = null): void
{
    th_no_store_headers(true);

    $prefill = $username !== null && $username !== ''
        ? handle_display_normalize($username)
        : handle_display_normalize(th_get_str('handle'));

    $submitted = th_get_str('submitted') === '1';

    th_view('report/form', [
        'title'       => 'Report a profile - Toyaab Handle',
        'description' => 'Report impersonation, spam, abusive content, inappropriate profiles, or malicious links on Toyaab Handle.',
        'robots'      => 'noindex, nofollow',
        'prefill'     => $prefill,
        'submitted'   => $submitted,
        'categories'  => report_categories(),
    ]);
}

function report_submit_post(): void
{
    th_no_store_headers(true);
    th_verify_csrf_or_fail('/report');

    $ipLimit = th_rate_limit('profile_report', 5, 900);
    if (!$ipLimit['allowed']) {
        th_flash_input($_POST);
        th_flash(
            'error',
            'Too many reports have been submitted from this connection. Please wait '
            . max(1, (int) ceil($ipLimit['retry_after'] / 60))
            . ' minute(s) and try again.'
        );
        th_redirect('/report');
    }

    if (!th_db_configured()) {
        th_flash_input($_POST);
        th_flash('error', 'Reporting is temporarily unavailable. Please try again shortly.');
        th_redirect('/report');
    }

    $validation = report_validate($_POST);
    if ($validation['errors'] !== []) {
        th_flash_input($_POST);
        th_flash_errors($validation['errors']);
        th_flash('error', 'Please check the highlighted fields and try again.');
        $handleParam = $validation['data']['handle'] !== '' ? '?handle=' . rawurlencode($validation['data']['handle']) : '';
        th_redirect('/report' . $handleParam);
    }

    $targetKey   = (th_ip() ?? 'cli') . ':' . $validation['data']['handle'];
    $targetLimit = th_rate_limit('profile_report_target', 3, 3600, $targetKey);
    if (!$targetLimit['allowed']) {
        th_flash_input($_POST);
        th_flash('error', 'A report for that handle was already submitted recently from this connection.');
        th_redirect('/report?handle=' . rawurlencode($validation['data']['handle']));
    }

    report_submit($_POST, th_auth_user());

    th_clear_old();
    th_flash('success', 'Thank you. Your report has been submitted for moderation review.');
    th_redirect('/report?submitted=1');
}
