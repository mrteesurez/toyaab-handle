<?php
/**
 * User data access. Every query uses bound parameters.
 */

declare(strict_types=1);

function user_find(int $id): ?array
{
    return th_fetch('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);
}

function user_find_by_email(string $email): ?array
{
    return th_fetch('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [strtolower(trim($email))]);
}

function user_find_by_username(string $username): ?array
{
    return th_fetch('SELECT * FROM users WHERE username = ? AND deleted_at IS NULL', [strtolower(trim($username))]);
}

/** Login accepts either an email address or a handle. */
function user_find_by_identifier(string $identifier): ?array
{
    $identifier = strtolower(trim(ltrim($identifier, '@')));

    return str_contains($identifier, '@')
        ? user_find_by_email($identifier)
        : user_find_by_username($identifier);
}

function user_email_exists(string $email): bool
{
    return th_fetch('SELECT id FROM users WHERE email = ?', [strtolower(trim($email))]) !== null;
}

function user_username_exists(string $username): bool
{
    return th_fetch('SELECT id FROM users WHERE username = ?', [strtolower(trim($username))]) !== null;
}

/**
 * Create the account and its empty public profile in one transaction.
 * $password is hashed here - plaintext never reaches the database.
 */
function user_create(string $name, string $email, string $username, string $password, string $status): int
{
    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        th_query(
            'INSERT INTO users (name, email, username, username_display, password_hash, status, terms_accepted_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                $name,
                strtolower(trim($email)),
                strtolower(trim($username)),
                trim($username),
                th_hash_password($password),
                $status,
            ]
        );

        $userId = (int) $pdo->lastInsertId();
        th_query('INSERT INTO profiles (user_id, display_name) VALUES (?, ?)', [$userId, $name]);

        // Phase 13: assign Personal (Free) plan automatically, degrading cleanly if migration 009 has not run yet.
        try {
            $planRow = th_fetch("SELECT id FROM plans WHERE slug = 'personal' AND is_active = 1 LIMIT 1");
            if ($planRow !== null) {
                th_query(
                    "INSERT IGNORE INTO subscriptions
                        (user_id, plan_id, billing_interval, status, cancel_at_period_end, started_at, current_period_start, current_period_end)
                     VALUES (?, ?, 'lifetime', 'active', 0, NOW(), NOW(), NULL)",
                    [$userId, (int) $planRow['id']]
                );
                $subId = (int) $pdo->lastInsertId();
                if ($subId > 0) {
                    th_query(
                        "INSERT INTO subscription_events (subscription_id, user_id, event_type, summary)
                         VALUES (?, ?, 'subscription_created', 'Assigned Personal (Free) plan on account registration.')",
                        [$subId, $userId]
                    );
                }
            }
        } catch (PDOException $subEx) {
            if ((string) $subEx->getCode() !== '42S02') {
                throw $subEx;
            }
        }

        $pdo->commit();

        return $userId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function user_mark_email_verified(int $userId): void
{
    th_query(
        "UPDATE users
            SET email_verified_at = NOW(),
                status = CASE WHEN status = 'pending' THEN 'active' ELSE status END
          WHERE id = ?
            AND deleted_at IS NULL
            AND status <> 'suspended'",
        [$userId]
    );
}

function user_update_password(int $userId, string $password): void
{
    th_query('UPDATE users SET password_hash = ? WHERE id = ?', [th_hash_password($password), $userId]);
}

function user_touch_login(int $userId): void
{
    th_query('UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?', [th_ip_binary(), $userId]);
}

function user_soft_delete(int $userId): void
{
    th_query("UPDATE users SET deleted_at = NOW(), status = 'deactivated' WHERE id = ?", [$userId]);
}

/**
 * Claim a handle for an account that does not have one (Phase 3).
 *
 * Returns false when the handle was taken in the meantime: the UNIQUE index on
 * users.username is the authoritative, race-proof guard.
 */
function user_claim_username(int $userId, string $username, string $display): bool
{
    try {
        $stmt = th_query(
            'UPDATE users
                SET username = ?, username_display = ?, username_claimed_at = NOW()
              WHERE id = ? AND (username IS NULL OR username = \'\')',
            [strtolower($username), $display, $userId]
        );

        return $stmt->rowCount() === 1;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // duplicate key = someone else won
            return false;
        }
        throw $e;
    }
}
