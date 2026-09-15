<?php
/**
 * Profile data access (reads from Phase 3.2, writes added in Phase 4).
 *
 * Every statement is prepared and every value is bound - no SQL is ever built
 * by string concatenation.
 */

declare(strict_types=1);

/** Columns the profile editor is allowed to write. */
const TH_PROFILE_FIELDS = [
    'display_name',
    'headline',
    'pronouns',
    'professional_title',
    'bio',
    'location',
    'website_url',
    'public_email',
    'public_phone',
    'show_email',
    'show_phone',
    'visibility',
    'is_indexable',
    // Phase 6.2 customization presets (whitelisted keys only).
    'theme',
    'background_style',
    'button_style',
    'text_align',
    'avatar_shape',
    'card_style',
];

function profile_find_by_user(int $userId): ?array
{
    return th_fetch('SELECT * FROM profiles WHERE user_id = ?', [$userId]);
}

function profile_find(int $profileId): ?array
{
    return th_fetch('SELECT * FROM profiles WHERE id = ?', [$profileId]);
}

/** Ensure a profile row exists for legacy accounts created before Phase 2. */
function profile_ensure(int $userId, ?string $displayName = null): array
{
    $profile = profile_find_by_user($userId);
    if ($profile !== null) {
        return $profile;
    }

    th_query('INSERT INTO profiles (user_id, display_name) VALUES (?, ?)', [$userId, $displayName]);

    return profile_find_by_user($userId) ?? [];
}

/**
 * Update whitelisted profile columns.
 *
 * @param array<string,mixed> $data
 */
function profile_update(int $profileId, array $data): void
{
    $set    = [];
    $params = [];

    foreach ($data as $column => $value) {
        if (!in_array($column, TH_PROFILE_FIELDS, true)) {
            continue;
        }
        $set[]    = "`{$column}` = ?";
        $params[] = $value;
    }

    if ($set === []) {
        return;
    }

    $params[] = $profileId;
    th_query('UPDATE profiles SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
}

/** Store (or clear) the avatar / cover image paths. */
function profile_update_image(int $profileId, string $kind, ?string $path, ?string $thumb): void
{
    $column      = $kind === 'cover' ? 'cover_path' : 'avatar_path';
    $thumbColumn = $kind === 'cover' ? 'cover_thumb_path' : 'avatar_thumb_path';

    th_query(
        "UPDATE profiles SET `{$column}` = ?, `{$thumbColumn}` = ? WHERE id = ?",
        [$path, $thumb, $profileId]
    );
}

function profile_store_completion(int $profileId, int $percent): void
{
    th_query('UPDATE profiles SET completion_percent = ? WHERE id = ?', [$percent, $profileId]);
}

// ---------------------------------------------------------------- links -----
//
// `profile_links` holds two kinds of row, separated by `is_social`:
//   is_social = 1  fixed social platform rows written by the profile editor
//   is_social = 0  free-form links the user manages in the Links screen
// Every statement below is prepared and scoped by profile_id, so one user can
// never read or change another user's links by guessing an id.

function profile_links(int $profileId): array
{
    return th_fetch_all(
        'SELECT * FROM profile_links WHERE profile_id = ? ORDER BY is_social ASC, position ASC, id ASC',
        [$profileId]
    );
}

/** Social links keyed by platform (the `icon` column holds the platform key). */
function profile_links_by_platform(int $profileId): array
{
    $byPlatform = [];
    $rows       = th_fetch_all(
        'SELECT * FROM profile_links WHERE profile_id = ? AND is_social = 1 ORDER BY position ASC, id ASC',
        [$profileId]
    );

    foreach ($rows as $link) {
        $key = (string) ($link['icon'] ?? '');
        if ($key !== '') {
            $byPlatform[$key] = $link;
        }
    }

    return $byPlatform;
}

/** User managed links, newest ordering first by position. */
function profile_custom_links(int $profileId, bool $visibleOnly = false): array
{
    $sql = 'SELECT * FROM profile_links WHERE profile_id = ? AND is_social = 0';
    if ($visibleOnly) {
        $sql .= ' AND is_visible = 1';
    }
    $sql .= ' ORDER BY position ASC, id ASC';

    return th_fetch_all($sql, [$profileId]);
}

function profile_link_count(int $profileId): int
{
    $row = th_fetch('SELECT COUNT(*) AS total FROM profile_links WHERE profile_id = ?', [$profileId]);

    return (int) ($row['total'] ?? 0);
}

function profile_custom_link_count(int $profileId): int
{
    $row = th_fetch(
        'SELECT COUNT(*) AS total FROM profile_links WHERE profile_id = ? AND is_social = 0',
        [$profileId]
    );

    return (int) ($row['total'] ?? 0);
}

/** A single user managed link, or null when it is missing or not theirs. */
function profile_link_find(int $linkId, int $profileId): ?array
{
    return th_fetch(
        'SELECT * FROM profile_links WHERE id = ? AND profile_id = ? AND is_social = 0',
        [$linkId, $profileId]
    );
}

/** Append a new user link at the end of the list. Returns the new id. */
function profile_link_create(int $profileId, string $label, string $url, ?string $icon, bool $visible = true): int
{
    $row      = th_fetch(
        'SELECT COALESCE(MAX(position), -1) AS top FROM profile_links WHERE profile_id = ? AND is_social = 0',
        [$profileId]
    );
    $position = ((int) ($row['top'] ?? -1)) + 1;

    th_query(
        'INSERT INTO profile_links (profile_id, label, url, icon, is_social, position, is_visible)
         VALUES (?, ?, ?, ?, 0, ?, ?)',
        [$profileId, $label, $url, $icon, $position, $visible ? 1 : 0]
    );

    return (int) th_db()->lastInsertId();
}

function profile_link_edit(int $linkId, int $profileId, string $label, string $url, ?string $icon, bool $visible): void
{
    th_query(
        'UPDATE profile_links SET label = ?, url = ?, icon = ?, is_visible = ?
          WHERE id = ? AND profile_id = ? AND is_social = 0',
        [$label, $url, $icon, $visible ? 1 : 0, $linkId, $profileId]
    );
}

function profile_link_remove(int $linkId, int $profileId): void
{
    th_query(
        'DELETE FROM profile_links WHERE id = ? AND profile_id = ? AND is_social = 0',
        [$linkId, $profileId]
    );
}

function profile_link_set_visible(int $linkId, int $profileId, bool $visible): void
{
    th_query(
        'UPDATE profile_links SET is_visible = ? WHERE id = ? AND profile_id = ? AND is_social = 0',
        [$visible ? 1 : 0, $linkId, $profileId]
    );
}

/** Write an explicit position for one user link. */
function profile_link_set_position(int $linkId, int $profileId, int $position): void
{
    th_query(
        'UPDATE profile_links SET position = ? WHERE id = ? AND profile_id = ? AND is_social = 0',
        [$position, $linkId, $profileId]
    );
}

// ------------------------------------------------- social links (Phase 4) ---

function profile_link_save(int $profileId, string $platform, string $label, string $url, int $position): void
{
    $existing = th_fetch(
        'SELECT id FROM profile_links WHERE profile_id = ? AND icon = ? AND is_social = 1',
        [$profileId, $platform]
    );

    if ($existing !== null) {
        th_query(
            'UPDATE profile_links SET label = ?, url = ?, position = ? WHERE id = ?',
            [$label, $url, $position, (int) $existing['id']]
        );

        return;
    }

    th_query(
        'INSERT INTO profile_links (profile_id, label, url, icon, is_social, position)
         VALUES (?, ?, ?, ?, 1, ?)',
        [$profileId, $label, $url, $platform, $position]
    );
}

function profile_link_delete(int $profileId, string $platform): void
{
    th_query(
        'DELETE FROM profile_links WHERE profile_id = ? AND icon = ? AND is_social = 1',
        [$profileId, $platform]
    );
}


// ------------------------------------------------------- public profile -----

/**
 * Fetch the user + profile pair behind a public handle.
 *
 * Only accounts in good standing are returned: suspended, deactivated and
 * soft-deleted accounts must never expose profile information, so they are
 * filtered out here at the data layer (the controller then renders a 404).
 */
function profile_public_by_username(string $username): ?array
{
    return th_fetch(
        "SELECT u.id          AS user_id,
                u.name        AS account_name,
                u.username,
                u.username_display,
                u.email_verified_at,
                u.status,
                p.*
           FROM users u
           JOIN profiles p ON p.user_id = u.id
          WHERE u.username = ?
            AND u.deleted_at IS NULL
            AND u.status = 'active'
          LIMIT 1",
        [strtolower(trim($username))]
    );
}
