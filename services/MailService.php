<?php
/**
 * Mail delivery.
 *
 * All provider configuration lives in config/config.php ('mail'), fed by .env.
 * Drivers:
 *   log  - writes the message to storage/logs/mail.log (development default)
 *   mail - PHP mail() via the cPanel MTA
 *   smtp - placeholder; a real SMTP client can be dropped in without touching
 *          any caller, because everything goes through th_mail_send().
 */

declare(strict_types=1);

function th_mail_send(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
{
    $config      = th_config('mail', []);
    $to          = str_replace(["\r", "\n", "\0"], '', trim($to));
    $subject     = str_replace(["\r", "\n", "\0"], '', trim($subject));
    $fromName    = str_replace(["\r", "\n", "\0"], '', (string) ($config['from_name'] ?? 'Toyaab Handle'));
    $fromAddress = str_replace(["\r", "\n", "\0"], '', (string) ($config['from_address'] ?? 'no-reply@toyaab.com'));
    $from        = sprintf('%s <%s>', $fromName, $fromAddress);

    switch ($config['driver'] ?? 'log') {
        case 'mail':
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . $from,
            ];

            return @mail($to, $subject, $htmlBody, implode("\r\n", $headers));

        case 'smtp':
            // Intentionally not implemented yet: configure SMTP_* in .env and
            // plug a client in here. Falls back to logging so nothing breaks.
            th_log('SMTP driver not configured, message logged instead.', 'warning');
            // no break

        case 'log':
        default:
            th_mail_log($to, $subject, $textBody !== '' ? $textBody : strip_tags($htmlBody));

            return true;
    }
}

function th_mail_log(string $to, string $subject, string $body): void
{
    $dir = th_config('paths.logs');
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $htaccess = $dir . '/.htaccess';
    if (is_dir($dir) && !is_file($htaccess)) {
        @file_put_contents($htaccess, "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
    }

    $entry = sprintf("[%s] TO: %s\nSUBJECT: %s\n%s\n%s\n", date('Y-m-d H:i:s'), $to, $subject, $body, str_repeat('-', 60));
    @file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
}

function th_mail_verification(array $user, string $token): void
{
    $link = th_url('/verify-email?token=' . urlencode($token));
    th_mail_send(
        $user['email'],
        'Verify your Toyaab Handle email',
        '<p>Hi ' . e($user['name']) . ',</p>'
        . '<p>Confirm your email address to activate @' . e($user['username_display']) . ':</p>'
        . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
        . '<p>This link expires soon. If you did not create the account, ignore this email.</p>',
        "Verify your email: {$link}"
    );
}

function th_mail_password_reset(array $user, string $token): void
{
    $link = th_url('/reset-password?token=' . urlencode($token));
    th_mail_send(
        $user['email'],
        'Reset your Toyaab Handle password',
        '<p>Hi ' . e($user['name']) . ',</p>'
        . '<p>Use the link below to choose a new password:</p>'
        . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
        . '<p>If you did not request this, no action is needed - the link expires automatically.</p>',
        "Reset your password: {$link}"
    );
}
