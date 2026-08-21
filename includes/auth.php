<?php
/**
 * Session-level authentication helpers used by controllers and views.
 */

declare(strict_types=1);

require_once TH_ROOT . '/services/AuthService.php';

/** The logged-in user row, or null. Restores a "remember me" session if present. */
function th_auth_user(): ?array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    if (!th_db_configured()) {
        return null;
    }

    if (!empty($_SESSION['user_id'])) {
        $user = user_find((int) $_SESSION['user_id']);
        if ($user !== null && $user['status'] !== 'suspended') {
            return $cached = $user;
        }
        unset($_SESSION['user_id']);
    }

    return $cached = th_auth_from_remember_cookie();
}

function th_auth_from_remember_cookie(): ?array
{
    $cookieName = (string) th_config('auth.remember_cookie', 'th_remember');
    $cookie     = $_COOKIE[$cookieName] ?? '';
    if ($cookie === '') {
        return null;
    }

    $row = remember_lookup((string) $cookie);
    if ($row === null) {
        th_set_cookie($cookieName, '', time() - 3600);

        return null;
    }

    $user = user_find((int) $row['user_id']);
    if ($user === null || $user['status'] === 'suspended') {
        remember_revoke($row['selector']);

        return null;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];

    return $user;
}

function th_check(): bool
{
    return th_auth_user() !== null;
}

/** Guard for protected routes. */
function th_require_auth(): array
{
    $user = th_auth_user();
    if ($user === null) {
        th_flash('error', 'Please sign in to continue.');
        th_redirect('/login');
    }

    return $user;
}

/** Guard for guest-only routes (login, register, ...). */
function th_require_guest(): void
{
    if (th_check()) {
        th_redirect('/dashboard');
    }
}

/** Reject POSTs without a valid CSRF token. */
function th_verify_csrf_or_fail(): void
{
    if (!th_csrf_verify($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        th_flash('error', 'Your session expired. Please try again.');
        th_redirect(th_request_path());
    }
}
