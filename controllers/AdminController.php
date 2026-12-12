<?php
/**
 * Administrator and moderation dashboard controller (Phase 11.1).
 *
 * Every endpoint enforces administrator authentication via th_require_admin()
 * and emits strict no-store, no-referrer, and noindex headers. Every POST
 * action verifies CSRF tokens and logs to admin_audit_logs.
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/services/AdminService.php';
require_once TH_ROOT . '/services/ReportService.php';

const TH_ADMIN_PAGE_SIZE = 25;

/** Shared template defaults for every admin screen. */
function admin_base_context(array $admin, string $active): array
{
    return [
        'admin'           => $admin,
        'isFullAdmin'     => th_is_full_admin($admin),
        'active'          => $active,
        'admin_styles'    => true,
        'robots'          => 'noindex, nofollow',
        'openReportCount' => th_db_configured() ? report_open_count() : 0,
    ];
}

function admin_page_number(): int
{
    return max(1, min(1000, (int) th_get_str('page', '1')));
}

function admin_safe_id(mixed $raw): int
{
    $id = (int) (is_scalar($raw) ? $raw : 0);

    return $id > 0 ? $id : 0;
}

// --------------------------------------------------------------- overview ---

function admin_dashboard(): void
{
    $admin = th_require_admin();

    if (!th_db_configured()) {
        th_view('admin/index', admin_base_context($admin, 'overview') + [
            'title'             => 'Admin dashboard - Toyaab Handle',
            'description'       => 'Toyaab Handle administration and moderation area.',
            'dbUnavailable'     => true,
            'stats'             => [],
            'subscriptionStats' => [],
            'openReports'       => [],
            'recentLogs'        => [],
        ]);

        return;
    }

    th_view('admin/index', admin_base_context($admin, 'overview') + [
        'title'             => 'Admin dashboard - Toyaab Handle',
        'description'       => 'Toyaab Handle administration and moderation area.',
        'dbUnavailable'     => false,
        'stats'             => admin_overview_stats(),
        'subscriptionStats' => subscription_admin_overview_stats(),
        'openReports'       => report_list('open', 'all', '', 5, 0),
        'recentLogs'        => admin_audit_list('all', '', 8, 0),
    ]);
}

// ------------------------------------------------------------------ users ---

function admin_users(): void
{
    $admin  = th_require_admin();
    $query  = th_clean(th_get_str('q'));
    $status = th_clean(th_get_str('status', 'all'));
    $role   = th_clean(th_get_str('role', 'all'));
    $page   = admin_page_number();
    $offset = ($page - 1) * TH_ADMIN_PAGE_SIZE;

    $total = th_db_configured() ? admin_users_count($query, $status, $role) : 0;
    $users = th_db_configured() ? admin_users_search($query, $status, $role, TH_ADMIN_PAGE_SIZE, $offset) : [];

    th_view('admin/users', admin_base_context($admin, 'users') + [
        'title'       => 'Users - Admin - Toyaab Handle',
        'description' => 'Search and manage Toyaab Handle user accounts.',
        'query'       => $query,
        'status'      => $status,
        'role'        => $role,
        'users'       => $users,
        'total'       => $total,
        'page'        => $page,
        'totalPages'  => max(1, (int) ceil($total / TH_ADMIN_PAGE_SIZE)),
    ]);
}

function admin_user_view(): void
{
    $admin  = th_require_admin();
    $userId = admin_safe_id($_GET['id'] ?? 0);
    if ($userId === 0 || !th_db_configured()) {
        th_not_found();

        return;
    }

    $target = admin_user_detail($userId);
    if ($target === null) {
        th_not_found();

        return;
    }

    $profile          = profile_find_by_user($userId);
    $linkCount        = $profile !== null && !empty($profile['id']) ? profile_link_count((int) $profile['id']) : 0;
    $reports          = $profile !== null && !empty($profile['id']) ? report_for_profile((int) $profile['id'], 10) : [];
    $logs             = admin_audit_list('user', (string) ($target['username'] ?: $target['email']), 10, 0);
    $userSubscription = subscription_find_by_user($userId);

    th_view('admin/user', admin_base_context($admin, 'users') + [
        'title'            => 'Account #' . $userId . ' - Admin - Toyaab Handle',
        'description'      => 'Inspect and moderate user account details.',
        'target'           => $target,
        'profile'          => $profile,
        'linkCount'        => $linkCount,
        'reports'          => $reports,
        'logs'             => $logs,
        'userSubscription' => $userSubscription,
    ]);
}

function admin_user_suspend_post(): void
{
    $admin  = th_require_admin();
    $userId = admin_safe_id($_POST['user_id'] ?? 0);
    $back   = $userId > 0 ? '/admin/users/view?id=' . $userId : '/admin/users';
    th_verify_csrf_or_fail($back);

    $res = admin_action_suspend_user($admin, $userId, th_post_str('reason'));
    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Account suspended and active sessions revoked.' : (string) $res['error']);
    th_redirect($back);
}

function admin_user_unsuspend_post(): void
{
    $admin  = th_require_admin();
    $userId = admin_safe_id($_POST['user_id'] ?? 0);
    $back   = $userId > 0 ? '/admin/users/view?id=' . $userId : '/admin/users';
    th_verify_csrf_or_fail($back);

    $res = admin_action_unsuspend_user($admin, $userId);
    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Account suspension lifted.' : (string) $res['error']);
    th_redirect($back);
}

function admin_user_delete_post(): void
{
    $admin  = th_require_admin(true);
    $userId = admin_safe_id($_POST['user_id'] ?? 0);
    $back   = $userId > 0 ? '/admin/users/view?id=' . $userId : '/admin/users';
    th_verify_csrf_or_fail($back);

    $res = admin_action_delete_user($admin, $userId, th_post_str('note'));
    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Account deleted and all tokens invalidated.' : (string) $res['error']);
    th_redirect($back);
}

// ---------------------------------------------------------------- handles ---

function admin_handles(): void
{
    $admin  = th_require_admin();
    $query  = th_clean(th_get_str('q'));
    $lookup = handle_normalize(th_get_str('lookup'));
    $page   = admin_page_number();
    $offset = ($page - 1) * TH_ADMIN_PAGE_SIZE;

    $lookupResult = null;
    if ($lookup !== '' && handle_is_valid($lookup) && th_db_configured()) {
        $lookupResult = [
            'handle'    => $lookup,
            'owner'     => admin_handle_owner($lookup),
            'reserved'  => admin_handle_reserved_row($lookup),
            'in_config' => in_array($lookup, th_config_reserved_handles(), true),
        ];
    }

    $claimedTotal  = th_db_configured() ? admin_claimed_handles_count($query) : 0;
    $claimedList   = th_db_configured() ? admin_claimed_handles_list($query, TH_ADMIN_PAGE_SIZE, $offset) : [];
    $reservedList  = th_db_configured() ? admin_reserved_handles_list($query, 50, 0) : [];

    th_view('admin/handles', admin_base_context($admin, 'handles') + [
        'title'         => 'Handles - Admin - Toyaab Handle',
        'description'   => 'Search handles, inspect ownership, and reserve, protect or release handles.',
        'query'         => $query,
        'lookup'        => $lookup,
        'lookupResult'  => $lookupResult,
        'claimedList'   => $claimedList,
        'claimedTotal'  => $claimedTotal,
        'reservedList'  => $reservedList,
        'configCount'   => count(th_config_reserved_handles()),
        'page'          => $page,
        'totalPages'    => max(1, (int) ceil($claimedTotal / TH_ADMIN_PAGE_SIZE)),
    ]);
}

function admin_handle_reserve_post(): void
{
    $admin = th_require_admin();
    th_verify_csrf_or_fail('/admin/handles');

    $handle       = th_post_str('handle');
    $isProtected  = th_post_str('is_protected', '0') === '1';
    $reason       = th_post_str('reason');
    $releaseOwner = th_post_str('release_owner', '0') === '1';

    $res = admin_action_reserve_handle($admin, $handle, $isProtected, $reason, $releaseOwner);
    if ($res['ok']) {
        th_flash('success', '@' . $res['handle'] . ($isProtected ? ' marked as protected.' : ' reserved.'));
        th_redirect('/admin/handles?lookup=' . rawurlencode($res['handle']));
    }

    th_flash('error', (string) $res['error']);
    th_redirect('/admin/handles' . ($res['handle'] !== '' ? '?lookup=' . rawurlencode($res['handle']) : ''));
}

function admin_handle_protect_post(): void
{
    $admin = th_require_admin();
    th_verify_csrf_or_fail('/admin/handles');

    $handle       = th_post_str('handle');
    $reason       = th_post_str('reason', 'Protected platform or brand handle');
    $releaseOwner = th_post_str('release_owner', '0') === '1';

    $res = admin_action_reserve_handle($admin, $handle, true, $reason, $releaseOwner);
    if ($res['ok']) {
        th_flash('success', '@' . $res['handle'] . ' is now protected and cannot be claimed.');
        th_redirect('/admin/handles?lookup=' . rawurlencode($res['handle']));
    }

    th_flash('error', (string) $res['error']);
    th_redirect('/admin/handles' . ($res['handle'] !== '' ? '?lookup=' . rawurlencode($res['handle']) : ''));
}

function admin_handle_release_post(): void
{
    $admin = th_require_admin();
    th_verify_csrf_or_fail('/admin/handles');

    $handle = th_post_str('handle');
    $note   = th_post_str('note');

    $res = admin_action_release_handle($admin, $handle, $note);
    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : (string) $res['error']);

    $norm = handle_normalize($handle);
    th_redirect('/admin/handles' . ($norm !== '' ? '?lookup=' . rawurlencode($norm) : ''));
}

// --------------------------------------------------------------- profiles ---

function admin_profiles(): void
{
    $admin     = th_require_admin();
    $query     = th_clean(th_get_str('q'));
    $modStatus = th_clean(th_get_str('status', 'all'));
    $page      = admin_page_number();
    $offset    = ($page - 1) * TH_ADMIN_PAGE_SIZE;

    $total    = th_db_configured() ? admin_profiles_count($query, $modStatus) : 0;
    $profiles = th_db_configured() ? admin_profiles_search($query, $modStatus, TH_ADMIN_PAGE_SIZE, $offset) : [];

    th_view('admin/profiles', admin_base_context($admin, 'profiles') + [
        'title'       => 'Profiles moderation - Admin - Toyaab Handle',
        'description' => 'Review, hide, and moderate public profile content.',
        'query'       => $query,
        'modStatus'   => $modStatus,
        'statuses'    => admin_moderation_statuses(),
        'profiles'    => $profiles,
        'total'       => $total,
        'page'        => $page,
        'totalPages'  => max(1, (int) ceil($total / TH_ADMIN_PAGE_SIZE)),
    ]);
}

function admin_profile_view(): void
{
    $admin     = th_require_admin();
    $profileId = admin_safe_id($_GET['id'] ?? 0);
    if ($profileId === 0 || !th_db_configured()) {
        th_not_found();

        return;
    }

    $profile = admin_profile_detail($profileId);
    if ($profile === null) {
        th_not_found();

        return;
    }

    th_view('admin/profile', admin_base_context($admin, 'profiles') + [
        'title'           => 'Moderate profile #' . $profileId . ' - Admin - Toyaab Handle',
        'description'     => 'Inspect and moderate profile visibility, details, media and links.',
        'profile'         => $profile,
        'links'           => profile_links($profileId),
        'reports'         => report_for_profile($profileId, 20),
        'statuses'        => admin_moderation_statuses(),
        'clearableFields' => admin_clearable_fields(),
        'avatarUrl'       => profile_avatar_url($profile),
        'coverUrl'        => profile_cover_url($profile),
    ]);
}

function admin_profile_moderate_post(): void
{
    $admin     = th_require_admin();
    $profileId = admin_safe_id($_POST['profile_id'] ?? 0);
    $back      = $profileId > 0 ? '/admin/profiles/view?id=' . $profileId : '/admin/profiles';
    th_verify_csrf_or_fail($back);

    $res = admin_action_moderate_profile(
        $admin,
        $profileId,
        th_post_str('moderation_status'),
        th_post_str('moderation_note')
    );

    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Profile moderation status updated.' : (string) $res['error']);
    th_redirect($back);
}

function admin_profile_clear_field_post(): void
{
    $admin     = th_require_admin();
    $profileId = admin_safe_id($_POST['profile_id'] ?? 0);
    $back      = $profileId > 0 ? '/admin/profiles/view?id=' . $profileId : '/admin/profiles';
    th_verify_csrf_or_fail($back);

    $fields = is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [];
    $res    = admin_action_clear_profile_fields($admin, $profileId, $fields, th_post_str('moderation_note'));

    if ($res['ok']) {
        th_flash('success', 'Cleared profile field(s): ' . implode(', ', $res['cleared']) . '.');
    } else {
        th_flash('error', (string) $res['error']);
    }

    th_redirect($back);
}

function admin_profile_remove_media_post(): void
{
    $admin     = th_require_admin();
    $profileId = admin_safe_id($_POST['profile_id'] ?? 0);
    $back      = $profileId > 0 ? '/admin/profiles/view?id=' . $profileId : '/admin/profiles';
    th_verify_csrf_or_fail($back);

    $kind = th_post_str('kind') === 'cover' ? 'cover' : 'avatar';
    $res  = admin_action_remove_profile_media($admin, $profileId, $kind);

    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? ucfirst($kind) . ' image removed.' : (string) $res['error']);
    th_redirect($back);
}

function admin_profile_link_action_post(): void
{
    $admin     = th_require_admin();
    $profileId = admin_safe_id($_POST['profile_id'] ?? 0);
    $linkId    = admin_safe_id($_POST['link_id'] ?? 0);
    $op        = th_post_str('op');
    $back      = $profileId > 0 ? '/admin/profiles/view?id=' . $profileId : '/admin/profiles';
    th_verify_csrf_or_fail($back);

    $res = admin_action_moderate_link($admin, $profileId, $linkId, $op);
    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Profile link updated.' : (string) $res['error']);
    th_redirect($back);
}

// ---------------------------------------------------------------- reports ---

function admin_reports(): void
{
    $admin    = th_require_admin();
    $status   = th_clean(th_get_str('status', 'open'));
    $category = th_clean(th_get_str('category', 'all'));
    $query    = th_clean(th_get_str('q'));
    $page     = admin_page_number();
    $offset   = ($page - 1) * TH_ADMIN_PAGE_SIZE;

    $total   = th_db_configured() ? report_count($status, $category, $query) : 0;
    $reports = th_db_configured() ? report_list($status, $category, $query, TH_ADMIN_PAGE_SIZE, $offset) : [];

    th_view('admin/reports', admin_base_context($admin, 'reports') + [
        'title'       => 'Reports - Admin - Toyaab Handle',
        'description' => 'Review abuse, impersonation, spam, and malicious link reports.',
        'status'      => $status,
        'category'    => $category,
        'query'       => $query,
        'statuses'    => report_statuses(),
        'categories'  => report_categories(),
        'reports'     => $reports,
        'total'       => $total,
        'page'        => $page,
        'totalPages'  => max(1, (int) ceil($total / TH_ADMIN_PAGE_SIZE)),
    ]);
}

function admin_report_view(): void
{
    $admin    = th_require_admin();
    $reportId = admin_safe_id($_GET['id'] ?? 0);
    if ($reportId === 0 || !th_db_configured()) {
        th_not_found();

        return;
    }

    $report = report_find($reportId);
    if ($report === null) {
        th_not_found();

        return;
    }

    th_view('admin/report', admin_base_context($admin, 'reports') + [
        'title'       => 'Report #' . $reportId . ' - Admin - Toyaab Handle',
        'description' => 'Inspect and resolve a profile report.',
        'report'      => $report,
        'statuses'    => report_statuses(),
        'categories'  => report_categories(),
    ]);
}

function admin_report_update_post(): void
{
    $admin    = th_require_admin();
    $reportId = admin_safe_id($_POST['report_id'] ?? 0);
    $back     = $reportId > 0 ? '/admin/reports/view?id=' . $reportId : '/admin/reports';
    th_verify_csrf_or_fail($back);

    $res = admin_action_update_report(
        $admin,
        $reportId,
        th_post_str('status'),
        th_post_str('resolution_note'),
        th_post_str('moderation_action', 'none')
    );

    th_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Report updated.' : (string) $res['error']);
    th_redirect($back);
}

// -------------------------------------------------------------- audit log ---

function admin_logs(): void
{
    $admin      = th_require_admin();
    $targetType = th_clean(th_get_str('target_type', 'all'));
    $query      = th_clean(th_get_str('q'));
    $page       = admin_page_number();
    $offset     = ($page - 1) * 40;

    $total = th_db_configured() ? admin_audit_count($targetType, $query) : 0;
    $logs  = th_db_configured() ? admin_audit_list($targetType, $query, 40, $offset) : [];

    th_view('admin/logs', admin_base_context($admin, 'logs') + [
        'title'       => 'Audit log - Admin - Toyaab Handle',
        'description' => 'Immutable administrative action history.',
        'targetType'  => $targetType,
        'query'       => $query,
        'logs'        => $logs,
        'total'       => $total,
        'page'        => $page,
        'totalPages'  => max(1, (int) ceil($total / 40)),
    ]);
}

// --------------------------------------------------------- subscriptions ---

function admin_subscriptions(): void
{
    $admin     = th_require_admin();
    $query     = th_clean(th_get_str('q'));
    $planSlug  = th_clean(th_get_str('plan', 'all'));
    $status    = th_clean(th_get_str('status', 'all'));
    $payStatus = th_clean(th_get_str('pay_status', 'all'));
    $page      = admin_page_number();
    $offset    = ($page - 1) * TH_ADMIN_PAGE_SIZE;

    $catalog       = subscription_plan_catalog();
    $stats         = th_db_configured() ? subscription_admin_overview_stats() : [];
    $total         = th_db_configured() ? subscription_admin_count($query, $planSlug, $status) : 0;
    $subscriptions = th_db_configured() ? subscription_admin_search($query, $planSlug, $status, TH_ADMIN_PAGE_SIZE, $offset) : [];
    $payments      = th_db_configured() ? subscription_admin_recent_payments($payStatus, 25) : [];

    th_view('admin/subscriptions', admin_base_context($admin, 'subscriptions') + [
        'title'          => 'Subscriptions & Billing - Admin - Toyaab Handle',
        'description'    => 'Monitor plans, user subscriptions, and payment events.',
        'query'          => $query,
        'planSlug'       => $planSlug,
        'status'         => $status,
        'payStatus'      => $payStatus,
        'catalog'        => $catalog,
        'gatewaySummary' => payment_gateway_status_summary(),
        'stats'          => $stats,
        'subscriptions'  => $subscriptions,
        'payments'       => $payments,
        'total'          => $total,
        'page'           => $page,
        'totalPages'     => max(1, (int) ceil($total / TH_ADMIN_PAGE_SIZE)),
    ]);
}

function admin_subscription_view(): void
{
    $admin = th_require_admin();
    $subId = admin_safe_id($_GET['id'] ?? 0);
    if ($subId === 0 || !th_db_configured()) {
        th_not_found();

        return;
    }

    $sub = subscription_find_by_id($subId);
    if ($sub === null) {
        th_not_found();

        return;
    }

    $userId   = (int) $sub['user_id'];
    $payments = subscription_payments_for_user($userId, 25);
    $events   = subscription_events_for_user($userId, 30);

    th_view('admin/subscription', admin_base_context($admin, 'subscriptions') + [
        'title'       => 'Subscription #' . $subId . ' - Admin - Toyaab Handle',
        'description' => 'Inspect and manage a user subscription record.',
        'sub'         => $sub,
        'payments'    => $payments,
        'events'      => $events,
    ]);
}

function admin_subscription_status_post(): void
{
    $admin = th_require_admin();
    $subId = admin_safe_id($_POST['subscription_id'] ?? 0);
    $back  = $subId > 0 ? '/admin/subscriptions/view?id=' . $subId : '/admin/subscriptions';
    th_verify_csrf_or_fail($back);

    $res = subscription_admin_update_status(
        $admin,
        $subId,
        th_post_str('action'),
        th_post_str('reason')
    );

    th_flash($res['ok'] ? 'success' : 'error', $res['message']);
    th_redirect($back);
}
