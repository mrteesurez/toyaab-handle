<?php
/**
 * PDO database connection layer.
 *
 * th_db() returns a single shared PDO instance configured with exceptions,
 * associative fetches and real prepared statements. Always pass values as
 * bound parameters - never concatenate them into SQL.
 */

declare(strict_types=1);

function th_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db  = th_config('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/** Run a prepared statement and return the statement. */
function th_query(string $sql, array $params = []): PDOStatement
{
    $stmt = th_db()->prepare($sql);
    $stmt->execute($params);

    return $stmt;
}

/** Fetch a single row, or null. */
function th_fetch(string $sql, array $params = []): ?array
{
    $row = th_query($sql, $params)->fetch();

    return $row === false ? null : $row;
}

/** Fetch all rows. */
function th_fetch_all(string $sql, array $params = []): array
{
    return th_query($sql, $params)->fetchAll();
}

/** True when the database is reachable (used by the health check). */
function th_db_available(): bool
{
    try {
        th_db()->query('SELECT 1');

        return true;
    } catch (Throwable $e) {
        th_log('Database unavailable: ' . $e->getMessage(), 'warning');

        return false;
    }
}
