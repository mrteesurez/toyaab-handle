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

// -------------------------------------------------- Phase 6.1: links -------

/** GET /dashboard/links - the link manager. */
function dashboard_links(): void
{
    $context   = dashboard_context();
    $profileId = (int) ($context['profile']['id'] ?? 0);

    th_view('dashboard/links', $context + [
        'title'        => 'Profile links - Toyaab Handle',
        'description'  => 'Add, edit, reorder and hide the links shown on your Toyaab Handle profile.',
        'active'       => 'links',
        'customLinks'  => $profileId > 0 ? profile_custom_links($profileId) : [],
        'linkIcons'    => profile_link_icons(),
        'editingId'    => isset($_GET['edit']) ? (int) $_GET['edit'] : 0,
    ]);
}

/** POST /dashboard/links - add a link. */
function dashboard_link_add(): void
{
    [, $profile] = dashboard_editable_profile();

    [$errors, $data] = profile_validate_link($_POST);

    if ($errors !== []) {
        th_flash_input($_POST);
        th_flash_errors($errors);
        th_flash('error', 'Please fix the highlighted fields and try again.');
        th_redirect('/dashboard/links');
    }

    if (profile_custom_link_count((int) $profile['id']) >= 50) {
        th_flash('error', 'You have reached the maximum of 50 links.');
        th_redirect('/dashboard/links');
    }

    profile_link_create((int) $profile['id'], $data['label'], $data['url'], $data['icon'], $data['is_visible']);

    th_clear_old();
    th_flash('success', 'Link added.');
    th_redirect('/dashboard/links');
}

/** POST /dashboard/links/update - edit an existing link. */
function dashboard_link_update(): void
{
    [, $profile] = dashboard_editable_profile();

    $linkId = (int) ($_POST['id'] ?? 0);
    $link   = profile_link_find($linkId, (int) $profile['id']);

    if ($link === null) {
        th_flash('error', 'That link could not be found.');
        th_redirect('/dashboard/links');
    }

    [$errors, $data] = profile_validate_link($_POST);

    if ($errors !== []) {
        th_flash_input($_POST);
        th_flash_errors($errors);
        th_flash('error', 'Please fix the highlighted fields and try again.');
        th_redirect('/dashboard/links?edit=' . $linkId);
    }

    profile_link_edit($linkId, (int) $profile['id'], $data['label'], $data['url'], $data['icon'], $data['is_visible']);

    th_clear_old();
    th_flash('success', 'Link updated.');
    th_redirect('/dashboard/links');
}

/** POST /dashboard/links/delete */
function dashboard_link_delete(): void
{
    [, $profile] = dashboard_editable_profile();

    profile_link_remove((int) ($_POST['id'] ?? 0), (int) $profile['id']);

    th_flash('success', 'Link deleted.');
    th_redirect('/dashboard/links');
}

/** POST /dashboard/links/toggle - show or hide a link. */
function dashboard_link_toggle(): void
{
    [, $profile] = dashboard_editable_profile();

    $linkId = (int) ($_POST['id'] ?? 0);
    $link   = profile_link_find($linkId, (int) $profile['id']);

    if ($link === null) {
        th_flash('error', 'That link could not be found.');
        th_redirect('/dashboard/links');
    }

    $visible = empty($link['is_visible']);
    profile_link_set_visible($linkId, (int) $profile['id'], $visible);

    th_flash('success', $visible ? 'Link is now visible.' : 'Link is now hidden.');
    th_redirect('/dashboard/links');
}

/** POST /dashboard/links/move - one step up or down. */
function dashboard_link_move(): void
{
    [, $profile] = dashboard_editable_profile();

    $direction = ($_POST['direction'] ?? 'up') === 'down' ? 'down' : 'up';
    profile_link_move((int) $profile['id'], (int) ($_POST['id'] ?? 0), $direction);

    th_redirect('/dashboard/links');
}

// ------------------------------------- Phase 6.2: profile customization -----

/** GET /dashboard/customize - pick a theme and the style presets. */
function dashboard_customize(): void
{
    $context = dashboard_context();

    th_view('dashboard/customize', $context + [
        'title'        => 'Customize profile - Toyaab Handle',
        'description'  => 'Choose a theme, background, button style, alignment, image shape and link card style.',
        'active'       => 'customize',
        'themes'       => profile_themes(),
        'styleOptions' => profile_style_options(),
        'appearance'   => profile_appearance($context['profile']),
    ]);
}

/** POST /dashboard/customize - store the chosen presets. */
function dashboard_customize_update(): void
{
    [$user, $profile] = dashboard_editable_profile();

    // Only whitelisted preset keys survive validation, so nothing a user types
    // can ever reach the public page as markup or styling.
    profile_save_details($user, $profile, profile_validate_appearance($_POST));

    th_flash('success', 'Your profile style has been saved.');
    th_redirect('/dashboard/customize');
}
