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
require_once TH_ROOT . '/services/CustomisationService.php';

/** Shared data for every dashboard screen. */
function dashboard_context(): array
{
    $user = th_require_auth();
    th_no_store_headers();

    $profile = null;
    if (th_db_configured()) {
        // Guarantees a row exists so the editor always has something to write to.
        $profile = profile_ensure((int) $user['id'], $user['name'] ?? null);
    }

    $profileId = $profile !== null ? (int) ($profile['id'] ?? 0) : 0;
    $linkCount = $profileId > 0 ? profile_link_count($profileId) : 0;

    $displayName = profile_display_name($user, $profile);
    $handle      = $user['username_display'] ?? $user['username'] ?? null;
    $userId      = (int) $user['id'];
    $subscription = th_user_subscription($userId);
    $plan         = th_user_plan($userId);
    $maxLinks     = th_user_feature_limit($userId, 'max_custom_links', 50);
    $storageLimitMb = th_user_storage_limit_mb($userId);
    $storageUsedBytes = th_user_storage_usage_bytes($userId);

    return [
        'user'             => $user,
        'profile'          => $profile,
        'displayName'      => $displayName,
        'initials'         => profile_initials($displayName),
        'handle'           => $handle,
        'handleUrl'        => $handle ? th_handle_url((string) $handle) : null,
        'completion'       => profile_completion($user, $profile, $linkCount),
        'linkCount'        => $linkCount,
        'avatarUrl'        => profile_avatar_url($profile),
        'coverUrl'         => profile_cover_url($profile),
        'links'            => $profileId > 0 ? profile_links_by_platform($profileId) : [],
        'subscription'     => $subscription,
        'plan'             => $plan,
        'maxCustomLinks'   => $maxLinks,
        'storageLimitMb'   => $storageLimitMb,
        'storageUsedBytes' => $storageUsedBytes,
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

    $incomingBytes = isset($file['size']) && is_int($file['size']) ? $file['size'] : 0;
    if (!th_user_within_storage_limit((int) $user['id'], $incomingBytes, $profile, $kind)) {
        $limitMb = th_user_storage_limit_mb((int) $user['id']);
        th_flash('error', 'This upload exceeds your ' . $limitMb . ' MB plan storage limit. Remove an existing image or upgrade your plan for more storage.');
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

    $linkId = (int) th_get_str('edit', '0');

    th_view('dashboard/links', $context + [
        'title'        => 'Profile links - Toyaab Handle',
        'description'  => 'Add, edit, reorder and hide the links shown on your Toyaab Handle profile.',
        'active'       => 'links',
        'customLinks'  => $profileId > 0 ? profile_custom_links($profileId) : [],
        'linkIcons'    => profile_link_icons(),
        'editingId'    => $linkId,
    ]);
}

/** POST /dashboard/links - add a link. */
function dashboard_link_add(): void
{
    [$user, $profile] = dashboard_editable_profile();

    [$errors, $data] = profile_validate_link($_POST);

    if ($errors !== []) {
        th_flash_input($_POST);
        th_flash_errors($errors);
        th_flash('error', 'Please fix the highlighted fields and try again.');
        th_redirect('/dashboard/links');
    }

    $maxLinks = max(1, th_user_feature_limit((int) $user['id'], 'max_custom_links', 50));
    if (profile_custom_link_count((int) $profile['id']) >= $maxLinks) {
        th_flash('error', 'You have reached your plan limit of ' . $maxLinks . ' custom links.');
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

// ------------------------- Phase 6.2 & 14.2: advanced customisation & sections

/** GET /dashboard/customize - legacy route alias to the customisation studio. */
function dashboard_customize(): void
{
    dashboard_customise();
}

/** POST /dashboard/customize - legacy form alias to the customisation save handler. */
function dashboard_customize_update(): void
{
    dashboard_customise_save();
}

/** GET /dashboard/profile/customise - dedicated customisation studio & live preview. */
function dashboard_customise(): void
{
    $context   = dashboard_context();
    $user      = $context['user'];
    $profile   = $context['profile'];
    $userId    = (int) $user['id'];
    $profileId = (int) ($profile['id'] ?? 0);

    $entitlements = customisation_user_entitlements($userId);
    $resolved     = customisation_resolve_for_profile($profile, $userId);
    $sections     = $profileId > 0 ? profile_sections_all($profileId) : [];
    $publicLinks  = $profileId > 0 ? profile_public_links($profileId) : ['social' => [], 'custom' => []];
    $editingId    = (int) ($_GET['edit_section'] ?? 0);

    th_view('dashboard/customise', $context + [
        'title'                => 'Customise Profile - Toyaab Handle',
        'description'          => 'Customise your Toyaab Handle theme, colours, typography, spacing, layout, and profile sections with live preview.',
        'active'               => 'customize',
        'customise_styles'     => true,
        'profile_theme_styles' => true,
        'customise_scripts'    => true,
        'entitlements'         => $entitlements,
        'freeThemes'           => customisation_free_themes(),
        'premiumThemes'        => customisation_premium_themes(),
        'allThemes'            => customisation_all_themes(),
        'styleOptions'         => profile_style_options(),
        'textAlignOptions'     => customisation_text_align_options($entitlements['advanced_customisation']),
        'fontOptions'          => customisation_font_options(),
        'titleSizes'           => customisation_title_sizes(),
        'spacingOptions'       => customisation_spacing_options(),
        'widthOptions'         => customisation_width_options(),
        'avatarPresentations'  => customisation_avatar_presentations(),
        'colorFields'          => customisation_color_fields(),
        'sectionTypes'         => customisation_section_types(),
        'appearance'           => $resolved['appearance'],
        'customisation'        => $resolved['customisation'],
        'resolvedStyleClass'   => $resolved['style_class'],
        'resolvedInlineStyle'  => $resolved['style_inline'],
        'sections'             => $sections,
        'editingSectionId'     => $editingId,
        'previewSocial'        => $publicLinks['social'],
        'previewCustom'        => $publicLinks['custom'],
    ]);
}

/** POST /dashboard/profile/customise - save themes, presets, colours, typography, and layout. */
function dashboard_customise_save(): void
{
    [$user, $profile] = dashboard_editable_profile();
    $userId    = (int) $user['id'];
    $profileId = (int) $profile['id'];

    $result = customisation_validate_submission($userId, $_POST);
    if ($result['entitlement_blocked']) {
        $firstError = reset($result['errors']);
        th_flash('error', is_string($firstError) ? $firstError : 'That customisation option requires a Pro or Business subscription.');
        th_redirect('/dashboard/profile/customise');
    }

    if ($result['errors'] !== []) {
        th_flash_input($_POST);
        th_flash_errors($result['errors']);
        th_flash('error', 'Please fix the highlighted customisation fields and try again.');
        th_redirect('/dashboard/profile/customise');
    }

    profile_save_details($user, $profile, $result['appearance']);

    if ($result['customisation'] !== null) {
        try {
            profile_customisation_upsert($profileId, $result['customisation']);
        } catch (Throwable $e) {
            if (th_is_missing_table_exception($e)) {
                th_flash('error', 'Basic theme presets saved, but database migration 011_advanced_customisation_sections.sql must be applied to store custom colours and typography.');
                th_redirect('/dashboard/profile/customise');
            }
            throw $e;
        }
    }

    th_clear_old();
    th_flash('success', 'Your profile customisation has been saved.');
    th_redirect('/dashboard/profile/customise');
}

/** POST /dashboard/profile/customise/reset - restore theme defaults cleanly. */
function dashboard_customise_reset(): void
{
    [$user, $profile] = dashboard_editable_profile();

    profile_save_details($user, $profile, [
        'theme'            => 'default',
        'background_style' => 'plain',
        'button_style'     => 'rounded',
        'text_align'       => 'left',
        'avatar_shape'     => 'circle',
        'card_style'       => 'flat',
    ]);
    profile_customisation_reset((int) $profile['id']);

    th_clear_old();
    th_flash('success', 'Theme, colour overrides, typography, and layout options have been reset to defaults.');
    th_redirect('/dashboard/profile/customise');
}

/** POST /dashboard/profile/customise/sections/add - add a structured profile section. */
function dashboard_section_add(): void
{
    [$user, $profile] = dashboard_editable_profile();
    $userId    = (int) $user['id'];
    $profileId = (int) $profile['id'];
    $ent       = customisation_user_entitlements($userId);

    if (!$ent['advanced_customisation'] || $ent['max_sections'] <= 0) {
        th_flash('error', 'Additional profile sections require a Pro (up to 5) or Business (up to 15) plan.');
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    if (profile_section_count($profileId) >= $ent['max_sections']) {
        th_flash('error', sprintf(
            'Your %s plan supports up to %d custom profile sections. Remove an existing section or upgrade to add more.',
            $ent['plan_name'],
            $ent['max_sections']
        ));
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    [$errors, $data] = customisation_validate_section($_POST);
    if ($errors !== []) {
        th_flash_input($_POST);
        th_flash_errors($errors);
        th_flash('error', 'Please fix the highlighted section fields and try again.');
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    try {
        profile_section_create($profileId, $data);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            th_flash('error', 'Apply database migration 011_advanced_customisation_sections.sql before adding profile sections.');
            th_redirect('/dashboard/profile/customise#sections-manager');
        }
        throw $e;
    }

    th_clear_old();
    th_flash('success', 'Profile section added.');
    th_redirect('/dashboard/profile/customise#sections-manager');
}

/** POST /dashboard/profile/customise/sections/update - edit an existing section. */
function dashboard_section_update(): void
{
    [$user, $profile] = dashboard_editable_profile();
    $userId    = (int) $user['id'];
    $profileId = (int) $profile['id'];
    $ent       = customisation_user_entitlements($userId);

    if (!$ent['advanced_customisation'] || $ent['max_sections'] <= 0) {
        th_flash('error', 'Editing custom profile sections requires an active Pro or Business plan.');
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    $sectionId = (int) ($_POST['id'] ?? 0);
    $section   = profile_section_find($sectionId, $profileId);
    if ($section === null) {
        th_flash('error', 'That profile section could not be found.');
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    [$errors, $data] = customisation_validate_section($_POST);
    if ($errors !== []) {
        th_flash_input($_POST);
        th_flash_errors($errors);
        th_flash('error', 'Please fix the highlighted fields and try again.');
        th_redirect('/dashboard/profile/customise?edit_section=' . $sectionId . '#sections-manager');
    }

    profile_section_edit($sectionId, $profileId, $data);
    th_clear_old();
    th_flash('success', 'Profile section updated.');
    th_redirect('/dashboard/profile/customise#sections-manager');
}

/** POST /dashboard/profile/customise/sections/delete - remove a section. */
function dashboard_section_delete(): void
{
    [, $profile] = dashboard_editable_profile();
    $removed     = profile_section_remove((int) ($_POST['id'] ?? 0), (int) $profile['id']);

    th_flash($removed ? 'success' : 'error', $removed ? 'Profile section deleted.' : 'That profile section could not be found.');
    th_redirect('/dashboard/profile/customise#sections-manager');
}

/** POST /dashboard/profile/customise/sections/toggle - show or hide a section. */
function dashboard_section_toggle(): void
{
    [$user, $profile] = dashboard_editable_profile();
    $ent = customisation_user_entitlements((int) $user['id']);
    if (!$ent['advanced_customisation']) {
        th_flash('error', 'Managing custom profile sections requires a Pro or Business plan.');
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    $sectionId = (int) ($_POST['id'] ?? 0);
    $section   = profile_section_find($sectionId, (int) $profile['id']);
    if ($section === null) {
        th_flash('error', 'That profile section could not be found.');
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    $visible = empty($section['is_visible']);
    profile_section_set_visible($sectionId, (int) $profile['id'], $visible);

    th_flash('success', $visible ? 'Section is now visible on your public profile.' : 'Section is now hidden.');
    th_redirect('/dashboard/profile/customise#sections-manager');
}

/** POST /dashboard/profile/customise/sections/move - reorder a section up or down. */
function dashboard_section_move(): void
{
    [$user, $profile] = dashboard_editable_profile();
    $ent = customisation_user_entitlements((int) $user['id']);
    if (!$ent['advanced_customisation']) {
        th_flash('error', 'Reordering custom profile sections requires a Pro or Business plan.');
        th_redirect('/dashboard/profile/customise#sections-manager');
    }

    $direction = ($_POST['direction'] ?? 'up') === 'down' ? 'down' : 'up';
    customisation_section_move((int) $profile['id'], (int) ($_POST['id'] ?? 0), $direction);

    th_redirect('/dashboard/profile/customise#sections-manager');
}

