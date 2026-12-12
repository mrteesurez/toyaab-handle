<?php
/**
 * Rate-limit guard helper built on models/RateLimit.php.
 *
 * Uses REMOTE_ADDR only (never spoofable X-Forwarded-For headers) and degrades
 * safely if migration 007 has not been applied yet on an existing install.
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/RateLimit.php';

/**
 * Check and consume one request slot for the current client IP (or custom subject).
 *
 * @return array{allowed:bool, remaining:int, retry_after:int}
 */
function th_rate_limit(string $scope, int $maxHits, int $windowSeconds, ?string $subject = null, ?int $now = null): array
{
    $target = $subject;
    if ($target === null) {
        $ip = th_ip();
        if ($ip === null) {
            return ['allowed' => true, 'remaining' => $maxHits, 'retry_after' => 0];
        }
        $target = $ip;
    }

    if (!th_db_configured()) {
        return ['allowed' => true, 'remaining' => $maxHits, 'retry_after' => 0];
    }

    try {
        return rate_limit_consume($scope, $target, $maxHits, $windowSeconds, $now);
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '42S02') {
            th_log('Rate limit table missing; apply migration 007_security_rate_limits.sql.', 'warning');

            return ['allowed' => true, 'remaining' => $maxHits, 'retry_after' => 0];
        }
        th_log('Rate limit check failed (' . $e->getCode() . ').', 'warning');

        return ['allowed' => true, 'remaining' => $maxHits, 'retry_after' => 0];
    } catch (Throwable $e) {
        th_log('Rate limit check failed (' . get_class($e) . ').', 'warning');

        return ['allowed' => true, 'remaining' => $maxHits, 'retry_after' => 0];
    }
}

/**
 * Check whether the client IP (or custom subject) is currently throttled
 * without consuming a slot.
 *
 * @return array{allowed:bool, retry_after:int}
 */
function th_rate_limit_blocked(string $scope, int $maxHits, int $windowSeconds, ?string $subject = null, ?int $now = null): array
{
    $target = $subject;
    if ($target === null) {
        $ip = th_ip();
        if ($ip === null) {
            return ['allowed' => true, 'retry_after' => 0];
        }
        $target = $ip;
    }

    if (!th_db_configured()) {
        return ['allowed' => true, 'retry_after' => 0];
    }

    try {
        return rate_limit_blocked($scope, $target, $maxHits, $windowSeconds, $now);
    } catch (Throwable $e) {
        return ['allowed' => true, 'retry_after' => 0];
    }
}
