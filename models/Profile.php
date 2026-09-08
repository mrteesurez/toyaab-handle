<?php
/**
 * Profile data access. Phase 3.2 only reads; editing arrives in Phase 4.
 */

declare(strict_types=1);

function profile_find_by_user(int $userId): ?array
{
    return th_fetch('SELECT * FROM profiles WHERE user_id = ?', [$userId]);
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

function profile_link_count(int $profileId): int
{
    $row = th_fetch('SELECT COUNT(*) AS total FROM profile_links WHERE profile_id = ?', [$profileId]);

    return (int) ($row['total'] ?? 0);
}
