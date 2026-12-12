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


/** Visible links only for public profile rendering (social + enabled custom links). */
function profile_visible_links(int $profileId): array
{
    return th_fetch_all(
        'SELECT id, label, url, icon, is_social
           FROM profile_links
          WHERE profile_id = ? AND (is_social = 1 OR is_visible = 1)
          ORDER BY is_social ASC, position ASC, id ASC',
        [$profileId]
    );
}

/**
 * Fetch the user + profile pair behind a public handle.
 *
 * Only accounts in good standing are returned: suspended, deactivated and
 * soft-deleted accounts must never expose profile information, so they are
 * filtered out here at the data layer.
 */
function profile_public_by_username(string $username): ?array
{
    return th_fetch(
        "SELECT u.id               AS user_id,
                u.name             AS account_name,
                u.username,
                u.username_display,
                u.email_verified_at,
                u.status,
                p.id,
                p.display_name,
                p.headline,
                p.pronouns,
                p.professional_title,
                p.bio,
                p.location,
                p.website_url,
                p.public_email,
                p.public_phone,
                p.show_email,
                p.show_phone,
                p.avatar_path,
                p.avatar_thumb_path,
                p.cover_path,
                p.cover_thumb_path,
                p.theme,
                p.background_style,
                p.button_style,
                p.text_align,
                p.avatar_shape,
                p.card_style,
                p.visibility,
                p.is_indexable,
                GREATEST(u.updated_at, p.updated_at) AS profile_updated_at
           FROM users u
           JOIN profiles p ON p.user_id = u.id
          WHERE u.username = ?
            AND u.deleted_at IS NULL
            AND u.status = 'active'
            AND p.moderation_status NOT IN ('hidden', 'removed')
          LIMIT 1",
        [strtolower(trim($username))]
    );
}

/**
 * Resolve a public handle into one of:
 *   - ['state' => 'ok', 'record' => array]
 *   - ['state' => 'gone', 'record' => null]       (permanently deleted non-private profile)
 *   - ['state' => 'not_found', 'record' => null]  (unknown, private, pending, suspended, deactivated)
 *
 * @return array{state:'ok'|'gone'|'not_found', record:?array}
 */
function profile_lookup_public_or_gone(string $username): array
{
    $row = th_fetch(
        "SELECT u.id               AS user_id,
                u.name             AS account_name,
                u.username,
                u.username_display,
                u.email_verified_at,
                u.status,
                u.deleted_at,
                p.id,
                p.display_name,
                p.headline,
                p.pronouns,
                p.professional_title,
                p.bio,
                p.location,
                p.website_url,
                p.public_email,
                p.public_phone,
                p.show_email,
                p.show_phone,
                p.avatar_path,
                p.avatar_thumb_path,
                p.cover_path,
                p.cover_thumb_path,
                p.theme,
                p.background_style,
                p.button_style,
                p.text_align,
                p.avatar_shape,
                p.card_style,
                p.visibility,
                p.is_indexable,
                p.moderation_status,
                GREATEST(u.updated_at, p.updated_at) AS profile_updated_at
           FROM users u
           LEFT JOIN profiles p ON p.user_id = u.id
          WHERE u.username = ?
          LIMIT 1",
        [strtolower(trim($username))]
    );

    if ($row === null) {
        return ['state' => 'not_found', 'record' => null];
    }

    $visibility = (string) ($row['visibility'] ?? 'public');
    if ($row['deleted_at'] !== null) {
        // Previously private profiles remain 404 so their past existence is never revealed.
        return ['state' => $visibility === 'private' ? 'not_found' : 'gone', 'record' => null];
    }

    $modStatus = (string) ($row['moderation_status'] ?? 'approved');
    if ($row['status'] !== 'active'
        || empty($row['id'])
        || $visibility === 'private'
        || in_array($modStatus, ['hidden', 'removed'], true)) {
        return ['state' => 'not_found', 'record' => null];
    }

    return ['state' => 'ok', 'record' => $row];
}

/** Count indexable public profiles for paginated XML sitemaps. */
function profile_sitemap_count(array $excludedHandles = []): int
{
    $excludedSql = $excludedHandles === []
        ? ''
        : ' AND u.username NOT IN (' . implode(',', array_fill(0, count($excludedHandles), '?')) . ')';

    $row = th_fetch(
        "SELECT COUNT(*) AS total
           FROM users u
           JOIN profiles p ON p.user_id = u.id
          WHERE u.deleted_at IS NULL
            AND u.status = 'active'
            AND u.username IS NOT NULL
            AND u.username <> ''
            AND p.visibility = 'public'
            AND p.is_indexable = 1
            AND p.moderation_status NOT IN ('hidden', 'removed')" . $excludedSql,
        $excludedHandles
    );

    return (int) ($row['total'] ?? 0);
}

/** Fetch one page of indexable public handles for XML sitemaps. */
function profile_sitemap_page(int $limit, int $offset, array $excludedHandles = []): array
{
    $limit  = max(1, min(5000, $limit));
    $offset = max(0, $offset);
    $excludedSql = $excludedHandles === []
        ? ''
        : ' AND u.username NOT IN (' . implode(',', array_fill(0, count($excludedHandles), '?')) . ')';

    return th_fetch_all(
        "SELECT u.username,
                GREATEST(u.updated_at, p.updated_at) AS updated_at
           FROM users u
           JOIN profiles p ON p.user_id = u.id
          WHERE u.deleted_at IS NULL
            AND u.status = 'active'
            AND u.username IS NOT NULL
            AND u.username <> ''
            AND p.visibility = 'public'
            AND p.is_indexable = 1
            AND p.moderation_status NOT IN ('hidden', 'removed')" . $excludedSql . "
          ORDER BY u.id ASC
          LIMIT {$limit} OFFSET {$offset}",
        $excludedHandles
    );
}

// ----------------------------------------- Phase 14.2: customisation & sections

function profile_touch_updated_at(int $profileId): void
{
    if ($profileId <= 0 || !th_db_configured()) {
        return;
    }

    th_query('UPDATE profiles SET updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$profileId]);
}

function profile_customisation_find(int $profileId): ?array
{
    if ($profileId <= 0 || !th_db_configured()) {
        return null;
    }

    try {
        return th_fetch(
            'SELECT profile_id, font_family, title_size, content_spacing, profile_width,
                    avatar_presentation, bg_color, accent_color, text_color,
                    button_color, card_bg_color, border_color, updated_at
               FROM profile_customisations
              WHERE profile_id = ?
              LIMIT 1',
            [$profileId]
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

/** @param array<string,?string> $data */
function profile_customisation_upsert(int $profileId, array $data): bool
{
    if ($profileId <= 0 || !th_db_configured()) {
        return false;
    }

    th_query(
        'INSERT INTO profile_customisations (
            profile_id, font_family, title_size, content_spacing, profile_width,
            avatar_presentation, bg_color, accent_color, text_color,
            button_color, card_bg_color, border_color
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            font_family = VALUES(font_family),
            title_size = VALUES(title_size),
            content_spacing = VALUES(content_spacing),
            profile_width = VALUES(profile_width),
            avatar_presentation = VALUES(avatar_presentation),
            bg_color = VALUES(bg_color),
            accent_color = VALUES(accent_color),
            text_color = VALUES(text_color),
            button_color = VALUES(button_color),
            card_bg_color = VALUES(card_bg_color),
            border_color = VALUES(border_color),
            updated_at = CURRENT_TIMESTAMP',
        [
            $profileId,
            (string) ($data['font_family'] ?? 'system_sans'),
            (string) ($data['title_size'] ?? 'md'),
            (string) ($data['content_spacing'] ?? 'comfortable'),
            (string) ($data['profile_width'] ?? 'standard'),
            (string) ($data['avatar_presentation'] ?? 'standard'),
            $data['bg_color'] ?? null,
            $data['accent_color'] ?? null,
            $data['text_color'] ?? null,
            $data['button_color'] ?? null,
            $data['card_bg_color'] ?? null,
            $data['border_color'] ?? null,
        ]
    );

    profile_touch_updated_at($profileId);

    return true;
}

function profile_customisation_reset(int $profileId): bool
{
    if ($profileId <= 0 || !th_db_configured()) {
        return false;
    }

    try {
        th_query('DELETE FROM profile_customisations WHERE profile_id = ?', [$profileId]);
    } catch (Throwable $e) {
        if (!th_is_missing_table_exception($e)) {
            throw $e;
        }
    }

    profile_touch_updated_at($profileId);

    return true;
}

/** @return array<int,array<string,mixed>> */
function profile_sections_all(int $profileId): array
{
    if ($profileId <= 0 || !th_db_configured()) {
        return [];
    }

    try {
        return th_fetch_all(
            'SELECT id, profile_id, section_type, title, subtitle, body, items_json,
                    position, is_visible, created_at, updated_at
               FROM profile_sections
              WHERE profile_id = ?
              ORDER BY position ASC, id ASC',
            [$profileId]
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

/** @return array<int,array<string,mixed>> */
function profile_sections_visible(int $profileId): array
{
    if ($profileId <= 0 || !th_db_configured()) {
        return [];
    }

    try {
        return th_fetch_all(
            'SELECT id, profile_id, section_type, title, subtitle, body, items_json,
                    position, is_visible
               FROM profile_sections
              WHERE profile_id = ? AND is_visible = 1
              ORDER BY position ASC, id ASC',
            [$profileId]
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

function profile_section_count(int $profileId): int
{
    if ($profileId <= 0 || !th_db_configured()) {
        return 0;
    }

    try {
        $row = th_fetch('SELECT COUNT(*) AS total FROM profile_sections WHERE profile_id = ?', [$profileId]);

        return (int) ($row['total'] ?? 0);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return 0;
        }
        throw $e;
    }
}

function profile_section_find(int $sectionId, int $profileId): ?array
{
    if ($sectionId <= 0 || $profileId <= 0 || !th_db_configured()) {
        return null;
    }

    try {
        return th_fetch(
            'SELECT id, profile_id, section_type, title, subtitle, body, items_json,
                    position, is_visible, created_at, updated_at
               FROM profile_sections
              WHERE id = ? AND profile_id = ?
              LIMIT 1',
            [$sectionId, $profileId]
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

/** @param array<string,mixed> $data */
function profile_section_create(int $profileId, array $data): int
{
    $row  = th_fetch('SELECT COALESCE(MAX(position), -1) AS max_pos FROM profile_sections WHERE profile_id = ?', [$profileId]);
    $next = ((int) ($row['max_pos'] ?? -1)) + 1;

    th_query(
        'INSERT INTO profile_sections (
            profile_id, section_type, title, subtitle, body, items_json, position, is_visible
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $profileId,
            (string) $data['section_type'],
            (string) $data['title'],
            $data['subtitle'] ?? null,
            $data['body'] ?? null,
            $data['items_json'] ?? null,
            $next,
            !empty($data['is_visible']) ? 1 : 0,
        ]
    );

    $id = (int) th_db()->lastInsertId();
    profile_touch_updated_at($profileId);

    return $id;
}

/** @param array<string,mixed> $data */
function profile_section_edit(int $sectionId, int $profileId, array $data): bool
{
    $stmt = th_query(
        'UPDATE profile_sections
            SET section_type = ?,
                title = ?,
                subtitle = ?,
                body = ?,
                items_json = ?,
                is_visible = ?
          WHERE id = ? AND profile_id = ?',
        [
            (string) $data['section_type'],
            (string) $data['title'],
            $data['subtitle'] ?? null,
            $data['body'] ?? null,
            $data['items_json'] ?? null,
            !empty($data['is_visible']) ? 1 : 0,
            $sectionId,
            $profileId,
        ]
    );

    profile_touch_updated_at($profileId);

    return $stmt->rowCount() >= 0;
}

function profile_section_remove(int $sectionId, int $profileId): bool
{
    $stmt = th_query('DELETE FROM profile_sections WHERE id = ? AND profile_id = ?', [$sectionId, $profileId]);
    if ($stmt->rowCount() > 0) {
        profile_touch_updated_at($profileId);

        return true;
    }

    return false;
}

function profile_section_set_visible(int $sectionId, int $profileId, bool $visible): bool
{
    $stmt = th_query(
        'UPDATE profile_sections SET is_visible = ? WHERE id = ? AND profile_id = ?',
        [$visible ? 1 : 0, $sectionId, $profileId]
    );

    if ($stmt->rowCount() > 0) {
        profile_touch_updated_at($profileId);

        return true;
    }

    return false;
}

function profile_section_set_position(int $sectionId, int $profileId, int $position): void
{
    th_query(
        'UPDATE profile_sections SET position = ? WHERE id = ? AND profile_id = ?',
        [$position, $sectionId, $profileId]
    );
    profile_touch_updated_at($profileId);
}

