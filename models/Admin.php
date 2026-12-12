<?php
/**
 * Admin and moderation data access (Phase 11.1).
 *
 * All SQL uses PDO prepared statements; sensitive columns (password_hash) are
 * never projected to admin views, and audit payloads redact secrets/tokens.
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/User.php';
require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/models/Token.php';

const TH_PROFILE_MODERATION_STATUSES = [
    'approved' => 'Approved',
    'flagged'  => 'Flagged for review',
    'hidden'   => 'Hidden from public',
    'removed'  => 'Removed by moderation',
];

const TH_MODERATION_CLEARABLE_FIELDS = [
    'display_name'       => 'Display name',
    'headline'           => 'Headline',
    'professional_title' => 'Professional title',
    'pronouns'           => 'Pronouns',
    'bio'                => 'Bio',
    'location'           => 'Location',
    'website_url'        => 'Website URL',
    'public_email'       => 'Public email',
    'public_phone'       => 'Public phone',
];

function th_format_ip(?string $packed): ?string
{
    if ($packed === null || $packed === '') {
        return null;
    }

    $readable = @inet_ntop($packed);

    return is_string($readable) ? $readable : null;
}

// ------------------------------------------------------------ audit log -----

/** Strip any sensitive keys recursively before storing audit details JSON. */
function admin_redact_details(array $details): array
{
    $blocked = ['password', 'password_hash', 'password_confirmation', 'token', 'token_hash', 'secret', 'secret_hash', '_csrf', 'cookie'];
    $clean   = [];
    foreach ($details as $key => $value) {
        $k = strtolower((string) $key);
        if (in_array($k, $blocked, true)) {
            continue;
        }
        if (is_array($value)) {
            $clean[$key] = admin_redact_details($value);
        } elseif (is_scalar($value) || $value === null) {
            $clean[$key] = is_string($value) ? mb_substr($value, 0, 500) : $value;
        }
    }

    return $clean;
}

function admin_log_action(
    ?int $adminUserId,
    string $action,
    string $targetType,
    ?int $targetId,
    ?string $targetIdentifier,
    array $details = []
): void {
    $encoded = null;
    if ($details !== []) {
        $encoded = json_encode(
            admin_redact_details($details),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if (!is_string($encoded)) {
            $encoded = null;
        }
    }

    th_query(
        'INSERT INTO admin_audit_logs (admin_user_id, action, target_type, target_id, target_identifier, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [
            $adminUserId,
            substr(th_clean($action), 0, 80),
            substr(th_clean($targetType), 0, 40),
            $targetId,
            $targetIdentifier !== null && $targetIdentifier !== '' ? mb_substr($targetIdentifier, 0, 190) : null,
            $encoded,
            th_ip_binary(),
        ]
    );
}

function admin_audit_count(string $targetType = 'all', string $query = ''): int
{
    $where  = [];
    $params = [];
    if ($targetType !== '' && $targetType !== 'all') {
        $where[]  = 'l.target_type = ?';
        $params[] = $targetType;
    }
    $q = trim($query);
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where[]  = "(l.action LIKE ? ESCAPE '=' OR l.target_identifier LIKE ? ESCAPE '=' OR l.details LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    $row      = th_fetch('SELECT COUNT(*) AS total FROM admin_audit_logs l' . $whereSql, $params);

    return (int) ($row['total'] ?? 0);
}

function admin_audit_list(string $targetType = 'all', string $query = '', int $limit = 40, int $offset = 0): array
{
    $where  = [];
    $params = [];
    if ($targetType !== '' && $targetType !== 'all') {
        $where[]  = 'l.target_type = ?';
        $params[] = $targetType;
    }
    $q = trim($query);
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where[]  = "(l.action LIKE ? ESCAPE '=' OR l.target_identifier LIKE ? ESCAPE '=' OR l.details LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    $limit    = max(1, min(100, $limit));
    $offset   = max(0, $offset);

    return th_fetch_all(
        "SELECT l.id, l.admin_user_id, l.action, l.target_type, l.target_id,
                l.target_identifier, l.details, l.ip_address, l.created_at,
                u.name AS admin_name, u.username AS admin_username
           FROM admin_audit_logs l
           LEFT JOIN users u ON u.id = l.admin_user_id"
        . $whereSql
        . " ORDER BY l.created_at DESC, l.id DESC LIMIT {$limit} OFFSET {$offset}",
        $params
    );
}

// ---------------------------------------------------------------- overview --

function admin_overview_stats(): array
{
    $users = th_fetch(
        "SELECT COUNT(*) AS total_users,
                SUM(deleted_at IS NULL AND status = 'active') AS active_users,
                SUM(deleted_at IS NULL AND status = 'suspended') AS suspended_users,
                SUM(deleted_at IS NULL AND username IS NOT NULL AND username <> '') AS claimed_handles,
                SUM(deleted_at IS NOT NULL) AS deleted_users
           FROM users"
    ) ?? [];

    $profiles = th_fetch(
        "SELECT COUNT(*) AS total_profiles,
                SUM(moderation_status = 'flagged') AS flagged_profiles,
                SUM(moderation_status IN ('hidden', 'removed')) AS hidden_profiles
           FROM profiles"
    ) ?? [];

    $reserved = th_fetch(
        'SELECT COUNT(*) AS total_reserved,
                SUM(is_protected = 1) AS protected_handles
           FROM reserved_handles'
    ) ?? [];

    $reports = th_fetch(
        "SELECT COUNT(*) AS total_reports,
                SUM(status IN ('open', 'reviewing')) AS open_reports
           FROM reports"
    ) ?? [];

    return [
        'total_users'       => (int) ($users['total_users'] ?? 0),
        'active_users'      => (int) ($users['active_users'] ?? 0),
        'suspended_users'   => (int) ($users['suspended_users'] ?? 0),
        'claimed_handles'   => (int) ($users['claimed_handles'] ?? 0),
        'deleted_users'     => (int) ($users['deleted_users'] ?? 0),
        'total_profiles'    => (int) ($profiles['total_profiles'] ?? 0),
        'flagged_profiles'  => (int) ($profiles['flagged_profiles'] ?? 0),
        'hidden_profiles'   => (int) ($profiles['hidden_profiles'] ?? 0),
        'total_reserved'    => (int) ($reserved['total_reserved'] ?? 0),
        'protected_handles' => (int) ($reserved['protected_handles'] ?? 0),
        'total_reports'     => (int) ($reports['total_reports'] ?? 0),
        'open_reports'      => (int) ($reports['open_reports'] ?? 0),
    ];
}

// ------------------------------------------------------------------- users --

/**
 * @return array{0:string,1:array<int,mixed>}
 */
function admin_users_filter_sql(string $query, string $status, string $role): array
{
    $where  = [];
    $params = [];

    if ($status === 'deleted') {
        $where[] = 'u.deleted_at IS NOT NULL';
    } elseif ($status !== '' && $status !== 'all' && in_array($status, ['pending', 'active', 'suspended', 'deactivated'], true)) {
        $where[]  = 'u.deleted_at IS NULL AND u.status = ?';
        $params[] = $status;
    }

    if ($role !== '' && $role !== 'all' && in_array($role, ['user', 'moderator', 'admin'], true)) {
        $where[]  = 'u.role = ?';
        $params[] = $role;
    }

    $q = trim($query);
    if ($q !== '') {
        $cleanHandle = ltrim($q, '@');
        if (ctype_digit($q)) {
            $where[]  = "(u.id = ? OR u.email LIKE ? ESCAPE '=' OR u.username LIKE ? ESCAPE '=' OR u.name LIKE ? ESCAPE '=')";
            $params[] = (int) $q;
        } else {
            $where[]  = "(u.email LIKE ? ESCAPE '=' OR u.username LIKE ? ESCAPE '=' OR u.name LIKE ? ESCAPE '=')";
        }
        $escapedQ = str_replace(['=', '%', '_'], ['==', '=%', '=_'], strtolower($q));
        $escapedH = str_replace(['=', '%', '_'], ['==', '=%', '=_'], strtolower($cleanHandle));
        $params[] = '%' . $escapedQ . '%';
        $params[] = '%' . $escapedH . '%';
        $params[] = '%' . $escapedQ . '%';
    }

    $sql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    return [$sql, $params];
}

function admin_users_count(string $query = '', string $status = 'all', string $role = 'all'): int
{
    [$whereSql, $params] = admin_users_filter_sql($query, $status, $role);
    $row = th_fetch('SELECT COUNT(*) AS total FROM users u' . $whereSql, $params);

    return (int) ($row['total'] ?? 0);
}

function admin_users_search(
    string $query = '',
    string $status = 'all',
    string $role = 'all',
    int $limit = 25,
    int $offset = 0
): array {
    [$whereSql, $params] = admin_users_filter_sql($query, $status, $role);
    $limit  = max(1, min(100, $limit));
    $offset = max(0, $offset);

    return th_fetch_all(
        "SELECT u.id, u.name, u.email, u.username, u.username_display, u.status, u.role,
                u.email_verified_at, u.last_login_at, u.suspended_at, u.deleted_at, u.created_at,
                p.id AS profile_id, p.visibility, p.moderation_status
           FROM users u
           LEFT JOIN profiles p ON p.user_id = u.id"
        . $whereSql
        . " ORDER BY u.created_at DESC, u.id DESC LIMIT {$limit} OFFSET {$offset}",
        $params
    );
}

function admin_user_detail(int $userId): ?array
{
    return th_fetch(
        'SELECT u.id, u.name, u.email, u.username, u.username_display, u.username_claimed_at,
                u.status, u.role, u.email_verified_at, u.terms_accepted_at,
                u.last_login_at, u.last_login_ip, u.suspended_at, u.suspended_reason,
                u.suspended_by, u.deleted_at, u.created_at, u.updated_at,
                sb.name AS suspended_by_name, sb.username AS suspended_by_username
           FROM users u
           LEFT JOIN users sb ON sb.id = u.suspended_by
          WHERE u.id = ?
          LIMIT 1',
        [$userId]
    );
}

function admin_user_suspend(int $userId, int $adminId, ?string $reason): bool
{
    $stmt = th_query(
        "UPDATE users
            SET status = 'suspended',
                suspended_at = NOW(),
                suspended_reason = ?,
                suspended_by = ?
          WHERE id = ?
            AND deleted_at IS NULL",
        [$reason, $adminId, $userId]
    );

    remember_revoke_all($userId);

    return $stmt->rowCount() > 0;
}

function admin_user_unsuspend(int $userId): bool
{
    $requireVerify = th_config('auth.require_email_verification', true) ? 1 : 0;

    $stmt = th_query(
        "UPDATE users
            SET status = CASE
                    WHEN email_verified_at IS NOT NULL OR ? = 0 THEN 'active'
                    ELSE 'pending'
                END,
                suspended_at = NULL,
                suspended_reason = NULL,
                suspended_by = NULL
          WHERE id = ?
            AND status = 'suspended'
            AND deleted_at IS NULL",
        [$requireVerify, $userId]
    );

    return $stmt->rowCount() > 0;
}

function admin_user_soft_delete(int $userId): bool
{
    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        $stmt = th_query(
            "UPDATE users
                SET deleted_at = NOW(),
                    status = 'deactivated'
              WHERE id = ?
                AND deleted_at IS NULL",
            [$userId]
        );

        remember_revoke_all($userId);
        token_invalidate_all('email_verification_tokens', $userId);
        token_invalidate_all('password_reset_tokens', $userId);

        $pdo->commit();

        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function admin_user_set_role(int $userId, string $role): void
{
    th_query('UPDATE users SET role = ? WHERE id = ? AND deleted_at IS NULL', [$role, $userId]);
}

// ----------------------------------------------------------------- handles --

function admin_claimed_handles_count(string $query = ''): int
{
    $params = [];
    $where  = "WHERE u.username IS NOT NULL AND u.username <> ''";
    $q      = strtolower(trim(ltrim($query, '@')));
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where   .= " AND (u.username LIKE ? ESCAPE '=' OR u.email LIKE ? ESCAPE '=' OR u.name LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $row = th_fetch('SELECT COUNT(*) AS total FROM users u ' . $where, $params);

    return (int) ($row['total'] ?? 0);
}

function admin_claimed_handles_list(string $query = '', int $limit = 25, int $offset = 0): array
{
    $params = [];
    $where  = "WHERE u.username IS NOT NULL AND u.username <> ''";
    $q      = strtolower(trim(ltrim($query, '@')));
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where   .= " AND (u.username LIKE ? ESCAPE '=' OR u.email LIKE ? ESCAPE '=' OR u.name LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $limit  = max(1, min(100, $limit));
    $offset = max(0, $offset);

    return th_fetch_all(
        "SELECT u.id AS user_id, u.name, u.email, u.username, u.username_display,
                u.username_claimed_at, u.status, u.deleted_at,
                p.id AS profile_id, p.visibility, p.moderation_status,
                rh.id AS reserved_id, rh.is_protected, rh.reason AS reserved_reason
           FROM users u
           LEFT JOIN profiles p ON p.user_id = u.id
           LEFT JOIN reserved_handles rh ON rh.handle = u.username
           {$where}
          ORDER BY u.username ASC
          LIMIT {$limit} OFFSET {$offset}",
        $params
    );
}

function admin_reserved_handles_count(string $query = ''): int
{
    $params = [];
    $where  = '';
    $q      = strtolower(trim(ltrim($query, '@')));
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where    = " WHERE (rh.handle LIKE ? ESCAPE '=' OR rh.reason LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
    }

    $row = th_fetch('SELECT COUNT(*) AS total FROM reserved_handles rh' . $where, $params);

    return (int) ($row['total'] ?? 0);
}

function admin_reserved_handles_list(string $query = '', int $limit = 25, int $offset = 0): array
{
    $params = [];
    $where  = '';
    $q      = strtolower(trim(ltrim($query, '@')));
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where    = " WHERE (rh.handle LIKE ? ESCAPE '=' OR rh.reason LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
    }

    $limit  = max(1, min(100, $limit));
    $offset = max(0, $offset);

    return th_fetch_all(
        "SELECT rh.id, rh.handle, rh.is_protected, rh.reason, rh.reserved_by,
                rh.created_at, rh.updated_at,
                u.name AS reserved_by_name, u.username AS reserved_by_username
           FROM reserved_handles rh
           LEFT JOIN users u ON u.id = rh.reserved_by
           {$where}
          ORDER BY rh.is_protected DESC, rh.handle ASC
          LIMIT {$limit} OFFSET {$offset}",
        $params
    );
}

function admin_handle_owner(string $handle): ?array
{
    return th_fetch(
        'SELECT u.id, u.name, u.email, u.username, u.username_display,
                u.username_claimed_at, u.status, u.role, u.deleted_at,
                p.id AS profile_id, p.visibility, p.moderation_status
           FROM users u
           LEFT JOIN profiles p ON p.user_id = u.id
          WHERE u.username = ?
          LIMIT 1',
        [strtolower(trim($handle))]
    );
}

function admin_handle_reserved_row(string $handle): ?array
{
    return th_fetch(
        'SELECT rh.*, u.name AS reserved_by_name, u.username AS reserved_by_username
           FROM reserved_handles rh
           LEFT JOIN users u ON u.id = rh.reserved_by
          WHERE rh.handle = ?
          LIMIT 1',
        [strtolower(trim($handle))]
    );
}

function admin_handle_upsert_reserved(string $handle, bool $isProtected, ?string $reason, int $adminId): void
{
    th_query(
        'INSERT INTO reserved_handles (handle, is_protected, reason, reserved_by)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            is_protected = VALUES(is_protected),
            reason       = VALUES(reason),
            reserved_by  = VALUES(reserved_by)',
        [strtolower($handle), $isProtected ? 1 : 0, $reason, $adminId]
    );
}

function admin_handle_delete_reserved(string $handle): bool
{
    $stmt = th_query('DELETE FROM reserved_handles WHERE handle = ?', [strtolower($handle)]);

    return $stmt->rowCount() > 0;
}

function admin_handle_release_user(int $userId): bool
{
    $stmt = th_query(
        'UPDATE users
            SET username = NULL,
                username_display = NULL,
                username_claimed_at = NULL
          WHERE id = ?
            AND username IS NOT NULL',
        [$userId]
    );

    return $stmt->rowCount() > 0;
}

// ---------------------------------------------------------------- profiles --

/**
 * @return array{0:string,1:array<int,mixed>}
 */
function admin_profiles_filter_sql(string $query, string $modStatus): array
{
    $where  = [];
    $params = [];

    if ($modStatus !== '' && $modStatus !== 'all' && isset(TH_PROFILE_MODERATION_STATUSES[$modStatus])) {
        $where[]  = 'p.moderation_status = ?';
        $params[] = $modStatus;
    }

    $q = strtolower(trim(ltrim($query, '@')));
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where[]  = "(u.username LIKE ? ESCAPE '=' OR p.display_name LIKE ? ESCAPE '=' OR p.headline LIKE ? ESCAPE '=' OR u.email LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    return [$sql, $params];
}

function admin_profiles_count(string $query = '', string $modStatus = 'all'): int
{
    [$whereSql, $params] = admin_profiles_filter_sql($query, $modStatus);
    $row = th_fetch(
        'SELECT COUNT(*) AS total FROM profiles p JOIN users u ON u.id = p.user_id' . $whereSql,
        $params
    );

    return (int) ($row['total'] ?? 0);
}

function admin_profiles_search(string $query = '', string $modStatus = 'all', int $limit = 25, int $offset = 0): array
{
    [$whereSql, $params] = admin_profiles_filter_sql($query, $modStatus);
    $limit  = max(1, min(100, $limit));
    $offset = max(0, $offset);

    return th_fetch_all(
        "SELECT p.id, p.user_id, p.display_name, p.headline, p.visibility, p.is_indexable,
                p.moderation_status, p.moderation_note, p.moderated_at, p.updated_at,
                u.name AS account_name, u.email, u.username, u.username_display, u.status AS user_status, u.deleted_at,
                (SELECT COUNT(*) FROM reports r WHERE r.reported_profile_id = p.id AND r.status IN ('open', 'reviewing')) AS open_reports
           FROM profiles p
           JOIN users u ON u.id = p.user_id"
        . $whereSql
        . " ORDER BY FIELD(p.moderation_status, 'flagged', 'hidden', 'removed', 'approved') ASC, p.updated_at DESC, p.id DESC LIMIT {$limit} OFFSET {$offset}",
        $params
    );
}

function admin_profile_detail(int $profileId): ?array
{
    return th_fetch(
        'SELECT p.*,
                u.id AS account_id, u.name AS account_name, u.email, u.username,
                u.username_display, u.status AS user_status, u.role AS user_role,
                u.email_verified_at, u.deleted_at,
                modu.name AS moderator_name, modu.username AS moderator_username
           FROM profiles p
           JOIN users u ON u.id = p.user_id
           LEFT JOIN users modu ON modu.id = p.moderated_by
          WHERE p.id = ?
          LIMIT 1',
        [$profileId]
    );
}

function admin_profile_set_moderation(int $profileId, string $status, ?string $note, int $adminId): void
{
    th_query(
        'UPDATE profiles
            SET moderation_status = ?,
                moderation_note = ?,
                moderated_by = ?,
                moderated_at = NOW()
          WHERE id = ?',
        [$status, $note, $adminId, $profileId]
    );
}

/**
 * Clear specific offending fields on a profile.
 *
 * @param array<int,string> $fields
 */
function admin_profile_clear_fields(int $profileId, array $fields, ?string $note, int $adminId): array
{
    $cleared = [];
    $set     = [];
    $params  = [];

    foreach ($fields as $field) {
        if (!array_key_exists($field, TH_MODERATION_CLEARABLE_FIELDS)) {
            continue;
        }
        $set[]     = "`{$field}` = NULL";
        $cleared[] = $field;
        if ($field === 'public_email') {
            $set[] = '`show_email` = 0';
        }
        if ($field === 'public_phone') {
            $set[] = '`show_phone` = 0';
        }
    }

    if ($cleared === []) {
        return [];
    }

    $set[]    = '`moderated_by` = ?';
    $params[] = $adminId;
    $set[]    = '`moderated_at` = NOW()';
    if ($note !== null && $note !== '') {
        $set[]    = '`moderation_note` = ?';
        $params[] = $note;
    }

    $params[] = $profileId;
    th_query('UPDATE profiles SET ' . implode(', ', $set) . ' WHERE id = ?', $params);

    return $cleared;
}

function admin_profile_link_find(int $linkId, int $profileId): ?array
{
    return th_fetch(
        'SELECT * FROM profile_links WHERE id = ? AND profile_id = ? LIMIT 1',
        [$linkId, $profileId]
    );
}

function admin_profile_link_set_visible(int $linkId, int $profileId, bool $visible): void
{
    th_query(
        'UPDATE profile_links SET is_visible = ? WHERE id = ? AND profile_id = ?',
        [$visible ? 1 : 0, $linkId, $profileId]
    );
}

function admin_profile_link_delete(int $linkId, int $profileId): void
{
    th_query(
        'DELETE FROM profile_links WHERE id = ? AND profile_id = ?',
        [$linkId, $profileId]
    );
}
