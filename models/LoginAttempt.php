<?php
/**
 * Login attempt log - basic brute-force protection.
 */

declare(strict_types=1);

function login_attempt_record(string $identifier, bool $successful): void
{
    th_query(
        'INSERT INTO login_attempts (identifier, ip_address, successful) VALUES (?, ?, ?)',
        [substr(strtolower(trim($identifier)), 0, 190), th_ip_binary(), $successful ? 1 : 0]
    );
}

/** Failed attempts for this identifier OR this IP inside the decay window. */
function login_attempt_failures(string $identifier, int $decayMinutes): int
{
    $row = th_fetch(
        'SELECT COUNT(*) AS failures
           FROM login_attempts
          WHERE successful = 0
            AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
            AND (identifier = ? OR ip_address = ?)',
        [$decayMinutes, substr(strtolower(trim($identifier)), 0, 190), th_ip_binary()]
    );

    return (int) ($row['failures'] ?? 0);
}

function login_attempt_clear(string $identifier): void
{
    th_query(
        'DELETE FROM login_attempts WHERE successful = 0 AND (identifier = ? OR ip_address = ?)',
        [substr(strtolower(trim($identifier)), 0, 190), th_ip_binary()]
    );
}
