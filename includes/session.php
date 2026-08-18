<?php
/**
 * Secure session handling.
 */

declare(strict_types=1);

function th_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (($_SERVER['HTTPS'] ?? '') !== '') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name((string) th_config('session.name', 'toyaab_handle_session'));
    session_set_cookie_params([
        'lifetime' => (int) th_config('session.lifetime', 28800),
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    // Rotate the id periodically to limit session fixation risk.
    if (!isset($_SESSION['_created'])) {
        $_SESSION['_created'] = time();
    } elseif (time() - (int) $_SESSION['_created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }
}

/** Placeholder until Phase 2 implements authentication. */
function th_current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function th_is_logged_in(): bool
{
    return th_current_user() !== null;
}
