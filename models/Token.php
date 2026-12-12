<?php
/**
 * Single-use, hashed, expiring tokens (email verification + password reset)
 * and "remember me" tokens.
 *
 * The plaintext token only ever exists in the email / cookie sent to the user;
 * the database stores a SHA-256 hash.
 */

declare(strict_types=1);

function th_token_hash(string $token): string
{
    return hash('sha256', $token);
}

/** Create a token row and return the plaintext token to send to the user. */
function token_issue(string $table, int $userId, int $ttlMinutes): string
{
    $table = th_token_table($table);
    $token = th_random_token(32);

    th_query("DELETE FROM {$table} WHERE user_id = ? AND used_at IS NULL", [$userId]);
    th_query(
        "INSERT INTO {$table} (user_id, token_hash, expires_at, ip_address)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), ?)",
        [$userId, th_token_hash($token), $ttlMinutes, th_ip_binary()]
    );

    return $token;
}

/** Return the valid (unused, unexpired) token row, or null. */
function token_find_valid(string $table, string $token): ?array
{
    $table = th_token_table($table);

    return th_fetch(
        "SELECT * FROM {$table} WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()",
        [th_token_hash($token)]
    );
}

function token_consume(string $table, int $tokenId): void
{
    th_query('UPDATE ' . th_token_table($table) . ' SET used_at = NOW() WHERE id = ?', [$tokenId]);
}

/** Invalidate every outstanding token of a type for a user. */
function token_invalidate_all(string $table, int $userId): void
{
    th_query(
        'UPDATE ' . th_token_table($table) . ' SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL',
        [$userId]
    );
}

/** Whitelist the table name - it is interpolated, so it must never be user input. */
function th_token_table(string $table): string
{
    $allowed = ['email_verification_tokens', 'password_reset_tokens'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Unknown token table: ' . $table);
    }

    return $table;
}

// ------------------------------------------------------------- remember me --

/** Returns "selector:validator" for the cookie value. */
function remember_issue(int $userId, int $days): string
{
    $selector  = bin2hex(random_bytes(16));
    $validator = th_random_token(32);

    th_query(
        'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at, user_agent, ip_address)
         VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), ?, ?)',
        [
            $userId,
            $selector,
            th_token_hash($validator),
            $days,
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            th_ip_binary(),
        ]
    );

    return $selector . ':' . $validator;
}

function remember_lookup(string $cookieValue): ?array
{
    if (!str_contains($cookieValue, ':')) {
        return null;
    }

    [$selector, $validator] = explode(':', $cookieValue, 2);
    if (preg_match('/\A[a-f0-9]{32}\z/', $selector) !== 1
        || preg_match('/\A[a-f0-9]{64}\z/', $validator) !== 1) {
        return null;
    }

    $row = th_fetch(
        'SELECT * FROM remember_tokens WHERE selector = ? AND revoked_at IS NULL AND expires_at > NOW()',
        [$selector]
    );

    if ($row === null || !hash_equals($row['validator_hash'], th_token_hash($validator))) {
        return null;
    }

    return $row;
}

function remember_revoke(string $selector): void
{
    th_query('UPDATE remember_tokens SET revoked_at = NOW() WHERE selector = ?', [$selector]);
}

function remember_revoke_all(int $userId): void
{
    th_query('UPDATE remember_tokens SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL', [$userId]);
}
