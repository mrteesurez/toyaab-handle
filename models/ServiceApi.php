<?php
/** Prepared data access for service credentials, quotas and redacted audit rows. */
declare(strict_types=1);

function service_api_credential(string $selector): ?array
{
    return th_fetch('SELECT c.*, s.requests_per_minute, s.revoked_at AS service_revoked_at
        FROM api_credentials c JOIN api_services s ON s.id=c.service_id WHERE c.selector=? LIMIT 1', [$selector]);
}

/** Lock the service before credential lookup: revocation and rotation share lock order. */
function service_api_consume(array $credential, int $now): array
{
    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        $service = th_fetch('SELECT * FROM api_services WHERE id=? FOR UPDATE', [(int) $credential['service_id']]);
        $current = service_api_credential((string) $credential['selector']);
        if ($service === null || $current === null || !service_api_is_active($current, $now)) {
            $pdo->rollBack();
            return ['allowed' => false, 'error' => 'UNAUTHORIZED', 'retry_after' => 0];
        }
        $window = intdiv($now, 60) * 60;
        $row = th_fetch('SELECT * FROM api_rate_windows WHERE service_id=?', [(int) $service['id']]);
        $count = $row !== null && (int) $row['window_start'] === $window ? (int) $row['requests'] : 0;
        if ($count >= (int) $service['requests_per_minute']) {
            $pdo->commit();
            return ['allowed' => false, 'error' => 'RATE_LIMITED', 'retry_after' => 60 - ($now % 60)];
        }
        th_query('INSERT INTO api_rate_windows (service_id, window_start, requests) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE window_start=VALUES(window_start), requests=VALUES(requests)', [(int) $service['id'], $window, $count + 1]);
        $pdo->commit();
        return ['allowed' => true, 'error' => null, 'retry_after' => 0];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function service_api_log(string $requestId, ?array $credential, string $operation, int $status, int $duration): void
{
    th_query('INSERT INTO api_request_logs (request_id, service_id, credential_id, operation, status_code, duration_ms) VALUES (?, ?, ?, ?, ?, ?)', [
        $requestId, $credential === null ? null : (int) $credential['service_id'],
        $credential === null ? null : (int) $credential['id'], $operation, $status, max(0, $duration),
    ]);
}

/** Exact external-discovery lookup also respects the existing external opt-out. */
function service_api_public_handle(string $username): ?array
{
    return th_fetch("SELECT u.username, u.username_display,
        COALESCE(NULLIF(TRIM(p.display_name), ''), u.name) AS display_name,
        LEFT(p.bio, 161) AS bio, p.avatar_path, p.avatar_thumb_path,
        (u.email_verified_at IS NOT NULL) AS email_verified
        FROM users u JOIN profiles p ON p.user_id=u.id
        WHERE u.username=? AND u.status='active' AND u.deleted_at IS NULL
        AND p.visibility='public' AND p.is_indexable=1
        AND p.moderation_status NOT IN ('hidden', 'removed') LIMIT 1", [$username]);
}
