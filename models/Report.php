<?php
/**
 * Abuse and profile report data access (Phase 11.1).
 *
 * Every query uses PDO prepared statements with bound parameters.
 */

declare(strict_types=1);

const TH_REPORT_CATEGORIES = [
    'impersonation'         => 'Impersonation',
    'spam'                  => 'Spam or misleading promotion',
    'abusive_content'       => 'Abusive or harassing content',
    'inappropriate_profile' => 'Inappropriate profile information',
    'malicious_links'       => 'Malicious or phishing links',
];

const TH_REPORT_STATUSES = [
    'open'      => 'Open',
    'reviewing' => 'Under review',
    'resolved'  => 'Resolved',
    'dismissed' => 'Dismissed',
];

function report_create(
    string $reportedHandle,
    ?int $reportedUserId,
    ?int $reportedProfileId,
    ?int $reporterUserId,
    string $category,
    ?string $description
): int {
    th_query(
        'INSERT INTO reports (
            reported_user_id, reported_profile_id, reported_handle,
            reporter_user_id, reporter_ip, category, description, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $reportedUserId,
            $reportedProfileId,
            strtolower(trim($reportedHandle)),
            $reporterUserId,
            th_ip_binary(),
            $category,
            $description !== '' && $description !== null ? $description : null,
            'open',
        ]
    );

    return (int) th_db()->lastInsertId();
}

function report_find(int $reportId): ?array
{
    return th_fetch(
        'SELECT r.*,
                ru.username        AS reported_current_username,
                ru.username_display AS reported_current_display,
                ru.name            AS reported_user_name,
                ru.email           AS reported_user_email,
                ru.status          AS reported_user_status,
                ru.deleted_at      AS reported_user_deleted_at,
                rp.display_name    AS reported_profile_name,
                rp.visibility      AS reported_profile_visibility,
                rp.moderation_status AS reported_profile_moderation_status,
                rep.username       AS reporter_username,
                rep.email          AS reporter_email,
                rev.username       AS reviewer_username,
                rev.name           AS reviewer_name
           FROM reports r
           LEFT JOIN users ru     ON ru.id = r.reported_user_id
           LEFT JOIN profiles rp  ON rp.id = r.reported_profile_id
           LEFT JOIN users rep    ON rep.id = r.reporter_user_id
           LEFT JOIN users rev    ON rev.id = r.reviewed_by
          WHERE r.id = ?
          LIMIT 1',
        [$reportId]
    );
}

function report_open_count(): int
{
    try {
        $row = th_fetch("SELECT COUNT(*) AS total FROM reports WHERE status IN ('open', 'reviewing')");

        return (int) ($row['total'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Build SQL WHERE clause for report listing.
 *
 * @return array{0:string,1:array<int,mixed>}
 */
function report_filter_sql(string $status, string $category, string $search): array
{
    $where  = [];
    $params = [];

    if ($status !== '' && $status !== 'all' && isset(TH_REPORT_STATUSES[$status])) {
        $where[]  = 'r.status = ?';
        $params[] = $status;
    }

    if ($category !== '' && $category !== 'all' && isset(TH_REPORT_CATEGORIES[$category])) {
        $where[]  = 'r.category = ?';
        $params[] = $category;
    }

    $q = strtolower(trim(ltrim($search, '@')));
    if ($q !== '') {
        $like     = '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], $q) . '%';
        $where[]  = "(r.reported_handle LIKE ? ESCAPE '=' OR r.description LIKE ? ESCAPE '=')";
        $params[] = $like;
        $params[] = $like;
    }

    $sql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    return [$sql, $params];
}

function report_count(string $status = 'all', string $category = 'all', string $search = ''): int
{
    [$whereSql, $params] = report_filter_sql($status, $category, $search);
    $row = th_fetch('SELECT COUNT(*) AS total FROM reports r' . $whereSql, $params);

    return (int) ($row['total'] ?? 0);
}

function report_list(
    string $status = 'all',
    string $category = 'all',
    string $search = '',
    int $limit = 25,
    int $offset = 0
): array {
    [$whereSql, $params] = report_filter_sql($status, $category, $search);
    $limit  = max(1, min(100, $limit));
    $offset = max(0, $offset);

    return th_fetch_all(
        "SELECT r.id, r.reported_user_id, r.reported_profile_id, r.reported_handle,
                r.reporter_user_id, r.category, r.description, r.status,
                r.resolution_note, r.reviewed_by, r.reviewed_at, r.created_at,
                ru.status AS reported_user_status,
                rp.moderation_status AS reported_profile_moderation_status,
                rev.name AS reviewer_name
           FROM reports r
           LEFT JOIN users ru ON ru.id = r.reported_user_id
           LEFT JOIN profiles rp ON rp.id = r.reported_profile_id
           LEFT JOIN users rev ON rev.id = r.reviewed_by"
        . $whereSql
        . " ORDER BY FIELD(r.status, 'open', 'reviewing', 'resolved', 'dismissed') ASC, r.created_at DESC, r.id DESC"
        . " LIMIT {$limit} OFFSET {$offset}",
        $params
    );
}

function report_update_status(int $reportId, string $status, ?string $note, int $reviewerId): void
{
    th_query(
        'UPDATE reports
            SET status = ?, resolution_note = ?, reviewed_by = ?, reviewed_at = NOW()
          WHERE id = ?',
        [$status, $note, $reviewerId, $reportId]
    );
}

function report_for_profile(int $profileId, int $limit = 20): array
{
    $limit = max(1, min(50, $limit));

    return th_fetch_all(
        "SELECT id, reported_handle, category, description, status, resolution_note, created_at, reviewed_at
           FROM reports
          WHERE reported_profile_id = ?
          ORDER BY created_at DESC, id DESC
          LIMIT {$limit}",
        [$profileId]
    );
}
