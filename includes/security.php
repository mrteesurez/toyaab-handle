<?php
/**
 * Security helper foundation: CSRF tokens, hashing, validation, headers.
 * Phase 2 (authentication) builds on these helpers instead of reinventing them.
 */

declare(strict_types=1);

/** Baseline security response headers compatible with standard cPanel hosting. */
function th_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('X-Permitted-Cross-Domain-Policies: none');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'; object-src 'none'");

    $directHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if ($directHttps && th_config('app.env') === 'production') {
        header('Strict-Transport-Security: max-age=15552000; includeSubDomains');
    }
}

/** Prevent caching of authenticated, form, or token-bearing responses. */
function th_no_store_headers(bool $strictReferrer = false): void
{
    if (headers_sent()) {
        return;
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    if ($strictReferrer) {
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
    }
}

/** Get (or create) the CSRF token for this session. */
function th_csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

/** Rotate the CSRF token (e.g. after authentication state changes). */
function th_csrf_rotate(): string
{
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));

    return $_SESSION['_csrf'];
}

/** Hidden input to drop inside every state-changing form. */
function th_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(th_csrf_token()) . '">';
}

/** Constant-time CSRF check. */
function th_csrf_verify(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['_csrf'])
        && hash_equals($_SESSION['_csrf'], $token);
}

/** Hash a password (bcrypt/argon per PHP default, never plaintext). */
function th_hash_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function th_verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/** Cryptographically secure random token, e.g. password reset links. */
function th_random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/** Trim + strip control characters from raw input. */
function th_clean(?string $value): string
{
    return trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $value) ?? '');
}

/**
 * Handle rules (used from Phase 3 onwards):
 * 3-30 chars, letters/numbers/underscore, must start with a letter.
 */
function th_is_valid_username(string $username): bool
{
    return (bool) preg_match('/^[a-zA-Z][a-zA-Z0-9_]{2,29}$/', $username);
}

function th_is_valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}
