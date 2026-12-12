<?php
/**
 * Privacy-conscious profile visitor analytics data access (Phase 14.1).
 *
 * All SQL uses PDO prepared statements. Queries degrade gracefully if
 * database/migrations/010_profile_analytics.sql has not been applied yet.
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Subscription.php';

/**
 * Retrieve or lazily create today's rotating cryptographic salt.
 * Salts rotate per UTC calendar day so cross-day visitor hashes cannot be linked.
 */
function analytics_salt_for_date(string $utcDate): string
{
    $fallback = hash('sha256', $utcDate . '|' . (string) th_config('app.url', '') . '|' . (string) th_config('db.name', ''));
    if (!th_db_configured()) {
        return $fallback;
    }

    try {
        $row = th_fetch('SELECT salt FROM analytics_salts WHERE salt_date = ? LIMIT 1', [$utcDate]);
        if ($row !== null && is_string($row['salt'] ?? null) && strlen($row['salt']) === 64) {
            return $row['salt'];
        }

        $salt = bin2hex(random_bytes(32));
        th_query(
            'INSERT IGNORE INTO analytics_salts (salt_date, salt) VALUES (?, ?)',
            [$utcDate, $salt]
        );

        $rowAfter = th_fetch('SELECT salt FROM analytics_salts WHERE salt_date = ? LIMIT 1', [$utcDate]);
        if ($rowAfter !== null && is_string($rowAfter['salt'] ?? null) && strlen($rowAfter['salt']) === 64) {
            return $rowAfter['salt'];
        }

        return $salt;
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return $fallback;
        }
        throw $e;
    }
}

/** Check whether this visitor hash already triggered a view/click within the dedup cooldown. */
function analytics_recent_event_exists(
    int $profileId,
    string $eventType,
    string $visitorHash,
    string $sinceUtcSql,
    ?int $linkId = null
): bool {
    try {
        if ($eventType === 'link_click' && $linkId !== null && $linkId > 0) {
            $row = th_fetch(
                "SELECT id
                   FROM analytics_events
                  WHERE profile_id = ?
                    AND event_type = 'link_click'
                    AND link_id = ?
                    AND visitor_hash = ?
                    AND occurred_at >= ?
                  LIMIT 1",
                [$profileId, $linkId, $visitorHash, $sinceUtcSql]
            );

            return $row !== null;
        }

        $row = th_fetch(
            "SELECT id
               FROM analytics_events
              WHERE profile_id = ?
                AND event_type = 'profile_view'
                AND visitor_hash = ?
                AND occurred_at >= ?
              LIMIT 1",
            [$profileId, $visitorHash, $sinceUtcSql]
        );

        return $row !== null;
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return false;
        }
        throw $e;
    }
}

/** Verify a link belongs to the target public profile and is currently active/visible. */
function analytics_public_link_lookup(int $profileId, int $linkId): ?array
{
    if ($profileId <= 0 || $linkId <= 0) {
        return null;
    }

    return th_fetch(
        'SELECT id, profile_id, label, url, icon, is_social
           FROM profile_links
          WHERE id = ?
            AND profile_id = ?
            AND (is_social = 1 OR is_visible = 1)
          LIMIT 1',
        [$linkId, $profileId]
    );
}

/** Atomically record a qualified public profile view and update compact daily aggregates. */
function analytics_record_view_transaction(
    int $profileId,
    string $visitorHash,
    string $source,
    string $device,
    string $utcDate,
    string $occurredAtSql
): bool {
    $pdo = th_db();
    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }

    try {
        th_query(
            "INSERT INTO analytics_events
                (profile_id, event_type, link_id, visitor_hash, traffic_source, device_category, event_date, occurred_at)
             VALUES (?, 'profile_view', NULL, ?, ?, ?, ?, ?)",
            [$profileId, $visitorHash, $source, $device, $utcDate, $occurredAtSql]
        );

        $uvStmt = th_query(
            'INSERT IGNORE INTO analytics_daily_visitors (profile_id, event_date, visitor_hash)
             VALUES (?, ?, ?)',
            [$profileId, $utcDate, $visitorHash]
        );
        $newUnique = $uvStmt->rowCount() > 0 ? 1 : 0;

        th_query(
            'INSERT INTO analytics_daily_stats
                (profile_id, stat_date, views_count, unique_visitors, link_clicks_count)
             VALUES (?, ?, 1, ?, 0)
             ON DUPLICATE KEY UPDATE
                views_count = views_count + 1,
                unique_visitors = unique_visitors + VALUES(unique_visitors)',
            [$profileId, $utcDate, $newUnique]
        );

        th_query(
            "INSERT INTO analytics_daily_dimensions
                (profile_id, stat_date, dimension_type, dimension_key, hits_count)
             VALUES (?, ?, 'source', ?, 1)
             ON DUPLICATE KEY UPDATE hits_count = hits_count + 1",
            [$profileId, $utcDate, $source]
        );

        th_query(
            "INSERT INTO analytics_daily_dimensions
                (profile_id, stat_date, dimension_type, dimension_key, hits_count)
             VALUES (?, ?, 'device', ?, 1)
             ON DUPLICATE KEY UPDATE hits_count = hits_count + 1",
            [$profileId, $utcDate, $device]
        );

        if ($startedTx) {
            $pdo->commit();
        }

        return true;
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (th_is_missing_table_exception($e)) {
            return false;
        }
        throw $e;
    }
}

/** Atomically record a qualified public profile link click and update link/daily rollups. */
function analytics_record_click_transaction(
    int $profileId,
    int $linkId,
    string $visitorHash,
    string $source,
    string $device,
    string $utcDate,
    string $occurredAtSql
): bool {
    $pdo = th_db();
    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }

    try {
        th_query(
            "INSERT INTO analytics_events
                (profile_id, event_type, link_id, visitor_hash, traffic_source, device_category, event_date, occurred_at)
             VALUES (?, 'link_click', ?, ?, ?, ?, ?, ?)",
            [$profileId, $linkId, $visitorHash, $source, $device, $utcDate, $occurredAtSql]
        );

        th_query(
            'INSERT INTO analytics_daily_stats
                (profile_id, stat_date, views_count, unique_visitors, link_clicks_count)
             VALUES (?, ?, 0, 0, 1)
             ON DUPLICATE KEY UPDATE link_clicks_count = link_clicks_count + 1',
            [$profileId, $utcDate]
        );

        th_query(
            'INSERT INTO analytics_daily_link_stats
                (profile_id, stat_date, link_id, clicks_count)
             VALUES (?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE clicks_count = clicks_count + 1',
            [$profileId, $utcDate, $linkId]
        );

        if ($startedTx) {
            $pdo->commit();
        }

        return true;
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (th_is_missing_table_exception($e)) {
            return false;
        }
        throw $e;
    }
}

/** Summary lifetime and rolling view windows (all-time, today, 7d, 30d, 90d). */
function analytics_summary_totals(int $profileId, string $todayDate, string $d7Date, string $d30Date, string $d90Date): array
{
    $defaults = [
        'total_views'  => 0,
        'views_today'  => 0,
        'views_7d'     => 0,
        'views_30d'    => 0,
        'views_90d'    => 0,
        'total_clicks' => 0,
    ];

    try {
        $row = th_fetch(
            'SELECT COALESCE(SUM(views_count), 0) AS total_views,
                    COALESCE(SUM(CASE WHEN stat_date = ? THEN views_count ELSE 0 END), 0) AS views_today,
                    COALESCE(SUM(CASE WHEN stat_date >= ? THEN views_count ELSE 0 END), 0) AS views_7d,
                    COALESCE(SUM(CASE WHEN stat_date >= ? THEN views_count ELSE 0 END), 0) AS views_30d,
                    COALESCE(SUM(CASE WHEN stat_date >= ? THEN views_count ELSE 0 END), 0) AS views_90d,
                    COALESCE(SUM(link_clicks_count), 0) AS total_clicks
               FROM analytics_daily_stats
              WHERE profile_id = ?',
            [$todayDate, $d7Date, $d30Date, $d90Date, $profileId]
        );

        if ($row === null) {
            return $defaults;
        }

        return [
            'total_views'  => (int) $row['total_views'],
            'views_today'  => (int) $row['views_today'],
            'views_7d'     => (int) $row['views_7d'],
            'views_30d'    => (int) $row['views_30d'],
            'views_90d'    => (int) $row['views_90d'],
            'total_clicks' => (int) $row['total_clicks'],
        ];
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return $defaults;
        }
        throw $e;
    }
}

/** Views, approximate unique visitors, and link clicks within an inclusive UTC date range. */
function analytics_range_totals(int $profileId, string $startDate, string $endDate): array
{
    try {
        $row = th_fetch(
            'SELECT COALESCE(SUM(views_count), 0) AS views,
                    COALESCE(SUM(unique_visitors), 0) AS unique_visitors,
                    COALESCE(SUM(link_clicks_count), 0) AS link_clicks
               FROM analytics_daily_stats
              WHERE profile_id = ?
                AND stat_date BETWEEN ? AND ?',
            [$profileId, $startDate, $endDate]
        );

        return [
            'views'           => (int) ($row['views'] ?? 0),
            'unique_visitors' => (int) ($row['unique_visitors'] ?? 0),
            'link_clicks'     => (int) ($row['link_clicks'] ?? 0),
        ];
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return ['views' => 0, 'unique_visitors' => 0, 'link_clicks' => 0];
        }
        throw $e;
    }
}

/** Daily time-series rows for views, approximate unique visitors, and link clicks. */
function analytics_daily_series(int $profileId, string $startDate, string $endDate): array
{
    try {
        return th_fetch_all(
            'SELECT stat_date, views_count, unique_visitors, link_clicks_count
               FROM analytics_daily_stats
              WHERE profile_id = ?
                AND stat_date BETWEEN ? AND ?
              ORDER BY stat_date ASC',
            [$profileId, $startDate, $endDate]
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

/** Aggregated traffic source or device category counts in a date range. */
function analytics_dimension_totals(int $profileId, string $dimensionType, string $startDate, string $endDate): array
{
    try {
        return th_fetch_all(
            'SELECT dimension_key, COALESCE(SUM(hits_count), 0) AS hits
               FROM analytics_daily_dimensions
              WHERE profile_id = ?
                AND dimension_type = ?
                AND stat_date BETWEEN ? AND ?
              GROUP BY dimension_key
              ORDER BY hits DESC, dimension_key ASC',
            [$profileId, $dimensionType, $startDate, $endDate]
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

/**
 * Most-clicked links for the profile in the date range.
 * Joins current `profile_links` via link_id without storing URL copies in analytics.
 */
function analytics_popular_links(int $profileId, string $startDate, string $endDate, int $limit = 25): array
{
    $limit = max(1, min(100, $limit));

    try {
        return th_fetch_all(
            "SELECT s.link_id,
                    COALESCE(SUM(s.clicks_count), 0) AS clicks,
                    l.label,
                    l.icon,
                    l.is_social,
                    l.is_visible
               FROM analytics_daily_link_stats s
               LEFT JOIN profile_links l
                 ON l.id = s.link_id
                AND l.profile_id = s.profile_id
              WHERE s.profile_id = ?
                AND s.stat_date BETWEEN ? AND ?
              GROUP BY s.link_id, l.label, l.icon, l.is_social, l.is_visible
              ORDER BY clicks DESC, s.link_id ASC
              LIMIT {$limit}",
            [$profileId, $startDate, $endDate]
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

/**
 * Bounded retention cleanup for old raw analytics records, visitor dedup sets,
 * and expired rotating salts. Compact daily rollups are preserved.
 *
 * @return array{events_deleted:int, visitors_deleted:int, salts_deleted:int}
 */
function analytics_cleanup_expired(int $rawRetentionDays = 90, int $visitorSetDays = 3, ?int $now = null): array
{
    $nowTs             = $now ?? time();
    $rawCutoffDate     = gmdate('Y-m-d', $nowTs - (max(1, $rawRetentionDays) * 86400));
    $visitorCutoffDate = gmdate('Y-m-d', $nowTs - (max(1, $visitorSetDays) * 86400));

    $out = [
        'events_deleted'   => 0,
        'visitors_deleted' => 0,
        'salts_deleted'    => 0,
    ];

    if (!th_db_configured()) {
        return $out;
    }

    try {
        $stmt1 = th_query('DELETE FROM analytics_events WHERE event_date < ? LIMIT 1000', [$rawCutoffDate]);
        $out['events_deleted'] = $stmt1->rowCount();

        $stmt2 = th_query('DELETE FROM analytics_daily_visitors WHERE event_date < ? LIMIT 1000', [$visitorCutoffDate]);
        $out['visitors_deleted'] = $stmt2->rowCount();

        $stmt3 = th_query('DELETE FROM analytics_salts WHERE salt_date < ? LIMIT 500', [$rawCutoffDate]);
        $out['salts_deleted'] = $stmt3->rowCount();
    } catch (Throwable $e) {
        if (!th_is_missing_table_exception($e)) {
            th_log('Analytics retention cleanup failed (' . get_class($e) . ').', 'warning');
        }
    }

    return $out;
}
