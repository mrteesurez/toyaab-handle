<?php
/**
 * Authenticated area - the Toyaab Handle dashboard (Phase 3.2).
 *
 * Read-only by design: it shows the handle, the public URL, profile completion
 * and settings entry points. Editing lands in Phase 4.
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/services/ProfileService.php';

/** Shared data for every dashboard screen. */
function dashboard_context(): array
{
    $user = th_require_auth();

    $profile   = th_db_configured() ? profile_find_by_user((int) $user['id']) : null;
    $linkCount = $profile !== null ? profile_link_count((int) $profile['id']) : 0;

    $displayName = profile_display_name($user, $profile);
    $handle      = $user['username_display'] ?? $user['username'] ?? null;

    return [
        'user'        => $user,
        'profile'     => $profile,
        'displayName' => $displayName,
        'initials'    => profile_initials($displayName),
        'handle'      => $handle,
        'handleUrl'   => $handle ? th_handle_url((string) $handle) : null,
        'completion'  => profile_completion($user, $profile, $linkCount),
        'linkCount'   => $linkCount,
    ];
}

function dashboard_index(): void
{
    $context = dashboard_context();

    th_view('dashboard/index', $context + [
        'title'       => 'Dashboard - Toyaab Handle',
        'description' => 'Manage your Toyaab Handle, public profile URL and account settings.',
        'active'      => 'overview',
    ]);
}

function dashboard_profile(): void
{
    $context = dashboard_context();

    th_view('dashboard/profile', $context + [
        'title'       => 'Edit profile - Toyaab Handle',
        'description' => 'Edit the display name, headline, bio and picture on your Toyaab Handle profile.',
        'active'      => 'profile',
    ]);
}

function dashboard_account(): void
{
    $context = dashboard_context();

    th_view('dashboard/account', $context + [
        'title'       => 'Account settings - Toyaab Handle',
        'description' => 'Review your Toyaab Handle account details, email status and sign-in activity.',
        'active'      => 'account',
    ]);
}

function dashboard_handle(): void
{
    $context = dashboard_context();

    th_view('dashboard/handle', $context + [
        'title'       => 'Handle settings - Toyaab Handle',
        'description' => 'See and share your Toyaab Handle, the one unique @username tied to your account.',
        'active'      => 'handle',
    ]);
}
