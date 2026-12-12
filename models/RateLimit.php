<?php
/**
 * Atomic MySQL-backed fixed-window rate limiter for public and auth routes.
 *
 * Keys are hashed with SHA-256 so raw IP addresses, emails, or queries are
 * never stored in the rate_limits table.
 */

declare(strict_types=1);

/**
 * Consume one hit for ($scope, $subject) within a fixed window of $windowSeconds.
 *
 * @return array{allowed:bool, remaining:int, retry_after:int}
 */
function rate_limit_consume(string $scope, string $subject, int $maxHits, int $windowSeconds, ?int $now = null): array
{
    $now           = $now ?? time();
    $windowSeconds = max(1, $windowSeconds);
    $maxHits       = max(1, $maxHits);
    $windowStart   = intdiv($now, $windowSeconds) * $windowSeconds;
    $retryAfter    = max(1, ($windowStart + $windowSeconds) - $now);
    $bucketKey     = hash('sha256', $scope . ':' . $subject);

    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        $row = th_fetch('SELECT window_start, hits FROM rate_limits WHERE bucket_key = ? FOR UPDATE', [$bucketKey]);

        if ($row !== null && (int) $row['window_start'] === $windowStart) {
            $hits = (int) $row['hits'];
            if ($hits >= $maxHits) {
                $pdo->commit();

                return ['allowed' => false, 'remaining' => 0, 'retry_after' => $retryAfter];
            }

            $nextHits = $hits + 1;
            th_query('UPDATE rate_limits SET hits = ? WHERE bucket_key = ?', [$nextHits, $bucketKey]);
        } else {
            $nextHits = 1;
            th_query(
                'INSERT INTO rate_limits (bucket_key, window_start, hits) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE window_start = VALUES(window_start), hits = 1',
                [$bucketKey, $windowStart]
            );
        }

        $pdo->commit();

        // Opportunistically prune expired buckets (~1% of writes) to bound table size.
        if (random_int(1, 100) === 1) {
            th_query('DELETE FROM rate_limits WHERE window_start < ? LIMIT 500', [$now - 86400]);
        }

        return [
            'allowed'     => true,
            'remaining'   => max(0, $maxHits - $nextHits),
            'retry_after' => $retryAfter,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Check whether ($scope, $subject) is already blocked in the current window
 * without incrementing the counter.
 *
 * @return array{allowed:bool, retry_after:int}
 */
function rate_limit_blocked(string $scope, string $subject, int $maxHits, int $windowSeconds, ?int $now = null): array
{
    $now           = $now ?? time();
    $windowSeconds = max(1, $windowSeconds);
    $maxHits       = max(1, $maxHits);
    $windowStart   = intdiv($now, $windowSeconds) * $windowSeconds;
    $retryAfter    = max(1, ($windowStart + $windowSeconds) - $now);
    $bucketKey     = hash('sha256', $scope . ':' . $subject);

    $row = th_fetch('SELECT window_start, hits FROM rate_limits WHERE bucket_key = ?', [$bucketKey]);
    if ($row !== null && (int) $row['window_start'] === $windowStart && (int) $row['hits'] >= $maxHits) {
        return ['allowed' => false, 'retry_after' => $retryAfter];
    }

    return ['allowed' => true, 'retry_after' => $retryAfter];
}
