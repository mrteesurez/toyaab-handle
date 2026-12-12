<?php
/** Narrow public discovery reads. Never select account credentials or contacts. */
declare(strict_types=1);

const TH_DISCOVERY_LIMIT = 10;

/** Prefix lookup uses the existing unique username index, not a full-text scan. */
function discovery_public_rows(string $prefix, array $excludedHandles): array
{
    // '=' is our explicit LIKE escape character; '_' must be literal, not wildcard.
    $pattern = str_replace(['=', '%', '_'], ['==', '=%', '=_'], $prefix) . '%';
    $excludedSql = $excludedHandles === []
        ? ''
        : ' AND u.username NOT IN (' . implode(',', array_fill(0, count($excludedHandles), '?')) . ')';

    return th_fetch_all(
        "SELECT u.username, u.username_display,
                COALESCE(NULLIF(TRIM(p.display_name), ''), u.name) AS display_name,
                LEFT(p.bio, 161) AS bio,
                p.avatar_path, p.avatar_thumb_path,
                (u.email_verified_at IS NOT NULL) AS email_verified
           FROM users u
           JOIN profiles p ON p.user_id = u.id
          WHERE p.visibility = 'public'
            AND p.moderation_status NOT IN ('hidden', 'removed')
            AND u.status = 'active'
            AND u.deleted_at IS NULL
            AND u.username LIKE ? ESCAPE '='" . $excludedSql . "
          ORDER BY (u.username = ?) DESC, u.username ASC
          LIMIT " . TH_DISCOVERY_LIMIT,
        array_merge([$pattern], $excludedHandles, [$prefix])
    );
}
