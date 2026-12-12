<?php
/**
 * Session-level authentication helpers used by controllers and views.
 */

declare(strict_types=1);

require_once TH_ROOT . '/services/AuthService.php';
require_once TH_ROOT . '/services/SubscriptionService.php';

/** True when the account is active (or pending only if email verification is disabled). */
function th_user_is_auth_eligible(array $user): bool
{
    if (!empty($user['deleted_at'])) {
        return false;
    }

    $status = (string) ($user['status'] ?? '');
    if ($status === 'active') {
        return true;
    }

    if ($status === 'pending' && !th_config('auth.require_email_verification', true)) {
        return true;
    }

    return false;
}

/** Per-session password fingerprint so password resets invalidate active sessions everywhere. */
function th_user_auth_sig(array $user): string
{
    return hash('sha256', (string) ($user['password_hash'] ?? ''));
}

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

    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
        $user = user_find((int) $_SESSION['user_id']);
        $sigOk = $user !== null
            && isset($_SESSION['_auth_sig'])
            && is_string($_SESSION['_auth_sig'])
            && hash_equals($_SESSION['_auth_sig'], th_user_auth_sig($user));

        if ($user !== null && th_user_is_auth_eligible($user) && $sigOk) {
            return $cached = $user;
        }

        unset($_SESSION['user_id'], $_SESSION['_auth_sig']);
        if ($user !== null && !$sigOk) {
            // Password changed on another device: clear any local remember-me cookie too.
            $cookieName = (string) th_config('auth.remember_cookie', 'th_remember');
            if (!empty($_COOKIE[$cookieName])) {
                th_set_cookie($cookieName, '', time() - 3600);
            }
            return null;
        }
    }

    return $cached = th_auth_from_remember_cookie();
}

function th_auth_from_remember_cookie(): ?array
{
    $cookieName = (string) th_config('auth.remember_cookie', 'th_remember');
    $cookie     = $_COOKIE[$cookieName] ?? '';
    if (!is_string($cookie) || $cookie === '') {
        return null;
    }

    $row = remember_lookup($cookie);
    if ($row === null) {
        th_set_cookie($cookieName, '', time() - 3600);

        return null;
    }

    $user = user_find((int) $row['user_id']);
    if ($user === null || !th_user_is_auth_eligible($user)) {
        remember_revoke($row['selector']);
        th_set_cookie($cookieName, '', time() - 3600);

        return null;
    }

    // Rotate remember-me validator and session/CSRF tokens on restore.
    $days = max(1, (int) th_config('auth.remember_days', 30));
    remember_revoke($row['selector']);
    $freshCookie = remember_issue((int) $user['id'], $days);
    th_set_cookie($cookieName, $freshCookie, time() + ($days * 86400));

    session_regenerate_id(true);
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['_created']  = time();
    $_SESSION['_auth_sig'] = th_user_auth_sig($user);
    th_csrf_rotate();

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

/** True when the user is active/eligible and holds an admin or moderator role. */
function th_is_admin(?array $user = null): bool
{
    $user ??= th_auth_user();
    if ($user === null || !th_user_is_auth_eligible($user)) {
        return false;
    }

    $role = strtolower((string) ($user['role'] ?? 'user'));

    return in_array($role, ['admin', 'moderator'], true);
}

/** True when the user holds the full administrator role. */
function th_is_full_admin(?array $user = null): bool
{
    $user ??= th_auth_user();
    if ($user === null || !th_user_is_auth_eligible($user)) {
        return false;
    }

    return strtolower((string) ($user['role'] ?? 'user')) === 'admin';
}

/**
 * Guard for administrator routes.
 * Guests are sent to /login; signed-in non-admin users receive HTTP 403.
 */
function th_require_admin(bool $requireFullAdmin = false): array
{
    th_no_store_headers(true);

    $user = th_auth_user();
    if ($user === null) {
        th_flash('error', 'Please sign in to continue.');
        th_redirect('/login');
    }

    $authorized = $requireFullAdmin ? th_is_full_admin($user) : th_is_admin($user);
    if (!$authorized) {
        th_forbidden();
        exit;
    }

    return $user;
}

/** Map POST-only paths to a safe GET screen when CSRF/POST validation redirects. */
function th_csrf_redirect_target(?string $fallback = null): string
{
    if ($fallback !== null && $fallback !== '') {
        return $fallback;
    }

    $path = th_request_path();
    $map  = [
        '/logout'                         => '/',
        '/verify-email/resend'            => '/verify-email',
        '/dashboard/profile/image'        => '/dashboard/profile',
        '/dashboard/profile/image/remove' => '/dashboard/profile',
        '/dashboard/links/update'         => '/dashboard/links',
        '/dashboard/links/delete'         => '/dashboard/links',
        '/dashboard/links/toggle'         => '/dashboard/links',
        '/dashboard/links/move'           => '/dashboard/links',
        '/admin/users/suspend'            => '/admin/users',
        '/admin/users/unsuspend'          => '/admin/users',
        '/admin/users/delete'             => '/admin/users',
        '/admin/handles/reserve'          => '/admin/handles',
        '/admin/handles/release'          => '/admin/handles',
        '/admin/handles/protect'          => '/admin/handles',
        '/admin/profiles/moderate'        => '/admin/profiles',
        '/admin/profiles/clear-field'     => '/admin/profiles',
        '/admin/profiles/remove-media'    => '/admin/profiles',
        '/admin/profiles/link-action'     => '/admin/profiles',
        '/admin/reports/update'           => '/admin/reports',
        '/admin/subscriptions/status'     => '/admin/subscriptions',
        '/dashboard/subscription/checkout'=> '/dashboard/subscription',
        '/dashboard/subscription/cancel'  => '/dashboard/subscription',
    ];

    return $map[$path] ?? $path;
}

/** Reject POSTs without a valid CSRF token. */
function th_verify_csrf_or_fail(?string $fallback = null): void
{
    if (th_csrf_verify($_POST['_csrf'] ?? null)) {
        return;
    }

    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 0 && $_POST === [] && $_FILES === []) {
        th_flash('error', 'That upload was larger than the server allows. Please choose a smaller image.');
    } else {
        th_flash('error', 'Your session expired. Please try again.');
    }

    th_redirect(th_csrf_redirect_target($fallback));
}
