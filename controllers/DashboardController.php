<?php
/**
 * Authenticated area - the Toyaab Handle dashboard.
 *
 * Phase 3.2 added the read-only overview; Phase 4 adds the profile editor
 * (details, images, social links and visibility).
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/services/ProfileService.php';

/** Shared data for every dashboard screen. */
function dashboard_context(): array
{
    $user = th_require_auth();

    $profile = null;
    if (th_db_configured()) {
        // Guarantees a row exists so the editor always has something to write to.
        $profile = profile_ensure((int) $user['id'], $user['name'] ?? null);
    }

    $profileId = $profile !== null ? (int) ($profile['id'] ?? 0) : 0;
    $linkCount = $profileId > 0 ? profile_link_count($profileId) : 0;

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
        'avatarUrl'   => profile_avatar_url($profile),
        'coverUrl'    => profile_cover_url($profile),
        'links'       => $profileId > 0 ? profile_links_by_platform($profileId) : [],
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
        'description' => 'Edit the display name, headline, bio, images and links on your Toyaab Handle profile.',
        'active'      => 'profile',
        'platforms'   => profile_platforms(),
        'visibilities'=> profile_visibilities(),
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

// ------------------------------------------------------ Phase 4: editing ----

/** Guard shared by every profile write: auth + CSRF + a usable database. */
function dashboard_editable_profile(): array
{
    $user = th_require_auth();
    th_verify_csrf_or_fail();

    if (!th_db_configured()) {
        th_flash('error', 'The profile service is temporarily unavailable. Please try again shortly.');
        th_redirect('/dashboard/profile');
    }

    return [$user, profile_ensure((int) $user['id'], $user['name'] ?? null)];
}

/** POST /dashboard/profile - identity, optional info, visibility, links. */
function dashboard_profile_update(): void
{
    [$user, $profile] = dashboard_editable_profile();

    $details = profile_validate_details($_POST);
    $social  = profile_validate_links((array) ($_POST['links'] ?? []), (array) ($_POST['link_labels'] ?? []));
    $errors  = $details['errors'] + $social['errors'];

    if ($errors !== []) {
        th_flash_input($_POST);
        th_flash_errors($errors);
        th_flash('error', 'Please fix the highlighted fields and save again.');
        th_redirect('/dashboard/profile');
    }

    profile_save_details($user, $profile, $details['data']);
    profile_save_links($user, $profile, $social['links'], $social['remove']);

    th_clear_old();
    th_flash('success', 'Your profile has been updated.');
    th_redirect('/dashboard/profile');
}

/** POST /dashboard/profile/image - avatar or cover upload. */
function dashboard_profile_image_upload(): void
{
    [$user, $profile] = dashboard_editable_profile();

    $kind = ($_POST['kind'] ?? 'avatar') === 'cover' ? 'cover' : 'avatar';
    $file = $_FILES['image'] ?? null;

    if (!is_array($file)) {
        th_flash('error', 'Please choose an image first.');
        th_redirect('/dashboard/profile');
    }

    $error = profile_save_image($user, $profile, $file, $kind);
    if ($error !== null) {
        th_flash('error', $error);
    } else {
        th_flash('success', $kind === 'cover' ? 'Your cover image has been updated.' : 'Your profile photo has been updated.');
    }

    th_redirect('/dashboard/profile');
}

/** POST /dashboard/profile/image/remove */
function dashboard_profile_image_remove(): void
{
    [$user, $profile] = dashboard_editable_profile();

    $kind = ($_POST['kind'] ?? 'avatar') === 'cover' ? 'cover' : 'avatar';
    profile_remove_image($user, $profile, $kind);

    th_flash('success', $kind === 'cover' ? 'Cover image removed.' : 'Profile photo removed.');
    th_redirect('/dashboard/profile');
}
