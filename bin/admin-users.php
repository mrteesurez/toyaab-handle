<?php
/**
 * Owner-only CLI tool for granting or revoking administrator/moderator roles.
 *
 * Usage:
 *   php bin/admin-users.php list
 *   php bin/admin-users.php grant <email-or-@handle> [admin|moderator]
 *   php bin/admin-users.php revoke <email-or-@handle>
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('TH_ROOT', dirname(__DIR__));

require TH_ROOT . '/includes/helpers.php';
$GLOBALS['th_config'] = require TH_ROOT . '/config/config.php';
require TH_ROOT . '/includes/errors.php';
require TH_ROOT . '/includes/database.php';
require TH_ROOT . '/includes/security.php';
require TH_ROOT . '/models/User.php';
require TH_ROOT . '/models/Admin.php';

ini_set('display_errors', '0');
date_default_timezone_set('UTC');

try {
    $command = $argv[1] ?? '';

    if ($command === 'list') {
        $rows = th_fetch_all(
            "SELECT id, name, email, username_display, role, status
               FROM users
              WHERE deleted_at IS NULL AND role IN ('admin', 'moderator')
              ORDER BY FIELD(role, 'admin', 'moderator'), id ASC"
        );
        if ($rows === []) {
            echo "No administrator or moderator accounts found.\n";
            exit(0);
        }
        foreach ($rows as $row) {
            $handle = !empty($row['username_display']) ? '@' . $row['username_display'] : '(no handle)';
            echo sprintf(
                "#%d  %-10s %-10s %-24s %s\n",
                (int) $row['id'],
                (string) $row['role'],
                (string) $row['status'],
                $handle,
                (string) $row['email']
            );
        }
        exit(0);
    }

    if ($command === 'grant') {
        $identifier = (string) ($argv[2] ?? '');
        $role       = strtolower(trim((string) ($argv[3] ?? 'admin')));
        if ($identifier === '' || !in_array($role, ['admin', 'moderator'], true)) {
            throw new InvalidArgumentException('Usage: php bin/admin-users.php grant <email-or-@handle> [admin|moderator]');
        }

        $user = user_find_by_identifier($identifier);
        if ($user === null) {
            throw new RuntimeException('Active user not found for identifier.');
        }

        admin_user_set_role((int) $user['id'], $role);
        admin_log_action(
            null,
            'user.role_cli_grant',
            'user',
            (int) $user['id'],
            $user['username'] ?: $user['email'],
            ['new_role' => $role, 'previous_role' => $user['role'] ?? 'user']
        );
        echo 'Granted role "' . $role . '" to user #' . (int) $user['id'] . ' (' . $user['email'] . ").\n";
        exit(0);
    }

    if ($command === 'revoke') {
        $identifier = (string) ($argv[2] ?? '');
        if ($identifier === '') {
            throw new InvalidArgumentException('Usage: php bin/admin-users.php revoke <email-or-@handle>');
        }

        $user = user_find_by_identifier($identifier);
        if ($user === null) {
            throw new RuntimeException('Active user not found for identifier.');
        }

        admin_user_set_role((int) $user['id'], 'user');
        admin_log_action(
            null,
            'user.role_cli_revoke',
            'user',
            (int) $user['id'],
            $user['username'] ?: $user['email'],
            ['new_role' => 'user', 'previous_role' => $user['role'] ?? 'user']
        );
        echo 'Revoked privileged role for user #' . (int) $user['id'] . ' (' . $user['email'] . ").\n";
        exit(0);
    }

    throw new InvalidArgumentException('Use list, grant <email-or-@handle> [admin|moderator], or revoke <email-or-@handle>.');
} catch (Throwable $e) {
    fwrite(STDERR, 'Admin CLI error: ' . $e->getMessage() . "\n");
    exit(1);
}
