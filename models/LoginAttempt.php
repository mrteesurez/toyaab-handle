<?php
/**
 * Login attempt log - brute-force protection.
 */

declare(strict_types=1);

function login_attempt_normalize_identifier(string $identifier): string
{
    return substr(ltrim(strtolower(trim($identifier)), '@'), 0, 190);
}

function login_attempt_record(string $identifier, bool $successful): void
{
    th_query(
        'INSERT INTO login_attempts (identifier, ip_address, successful) VALUES (?, ?, ?)',
        [login_attempt_normalize_identifier($identifier), th_ip_binary(), $successful ? 1 : 0]
    );
}

/**
 * Count recent failed attempts for this identifier, or overall from this IP.
 * Returning identifier failures separately from IP failures prevents a single
 * shared-NAT user from hitting the per-account threshold across unrelated users,
 * while still throttling distributed or multi-account credential stuffing by IP.
 *
 * @return array{identifier:int, ip:int}
 */
function login_attempt_counts(string $identifier, int $decayMinutes): array
{
    $norm = login_attempt_normalize_identifier($identifier);
    $ip   = th_ip_binary();

    $byId = th_fetch(
        'SELECT COUNT(*) AS failures
           FROM login_attempts
          WHERE successful = 0
            AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
            AND identifier = ?',
        [$decayMinutes, $norm]
    );

    $byIpCount = 0;
    if ($ip !== null) {
        $byIp = th_fetch(
            'SELECT COUNT(*) AS failures
               FROM login_attempts
              WHERE successful = 0
                AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
                AND ip_address = ?',
            [$decayMinutes, $ip]
        );
        $byIpCount = (int) ($byIp['failures'] ?? 0);
    }

    return [
        'identifier' => (int) ($byId['failures'] ?? 0),
        'ip'         => $byIpCount,
    ];
}

/** Backwards-compatible wrapper returning max relevant failure count. */
function login_attempt_failures(string $identifier, int $decayMinutes): int
{
    $counts = login_attempt_counts($identifier, $decayMinutes);

    return max($counts['identifier'], $counts['ip']);
}

/** Clear failed attempts ONLY for this identifier (never wipe other users' IP records). */
function login_attempt_clear(string $identifier): void
{
    th_query(
        'DELETE FROM login_attempts WHERE successful = 0 AND identifier = ?',
        [login_attempt_normalize_identifier($identifier)]
    );
}
