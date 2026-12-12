<?php
/**
 * Small shared helpers used across controllers and views.
 */

declare(strict_types=1);

/** Read config with dot notation, e.g. th_config('db.host'). */
function th_config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['th_config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

/** Escape output for HTML. Always use this when printing user data. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute application URL. */
function th_url(string $path = '/'): string
{
    return th_config('app.url') . '/' . ltrim($path, '/');
}

/** Public handle URL, e.g. https://handle.toyaab.com/@toheeb */
function th_handle_url(string $username): string
{
    return th_config('app.handle_url') . '/@' . ltrim($username, '@');
}

/** Build a cache-busted static asset path under public/. */
function th_asset(string $path): string
{
    $clean = '/' . ltrim($path, '/');
    $full  = TH_ROOT . '/public' . $clean;
    if (is_file($full)) {
        $mtime = @filemtime($full);
        if (is_int($mtime) && $mtime > 0) {
            return $clean . '?v=' . $mtime;
        }
    }

    return $clean;
}

/** Collapse whitespace and truncate cleanly without breaking UTF-8. */
function th_truncate(string $text, int $maxLength = 160): string
{
    $clean = trim((string) preg_replace('/\s+/u', ' ', $text));
    if ($clean === '' || mb_strlen($clean) <= $maxLength) {
        return $clean;
    }

    $slice = mb_substr($clean, 0, max(1, $maxLength - 1));
    $space = mb_strrpos($slice, ' ');
    if (is_int($space) && $space >= (int) floor($maxLength * 0.6)) {
        $slice = mb_substr($slice, 0, $space);
    }

    return rtrim($slice, " \t\n\r\0\x0B.,;:-") . '…';
}

/**
 * Emit cache-friendly HTTP headers for anonymous public pages and optionally
 * short-circuit with 304 Not Modified when ETag / Last-Modified match.
 */
function th_public_cache_headers(int $maxAge = 300, ?string $etag = null, ?int $lastModified = null): bool
{
    if (headers_sent()) {
        return false;
    }

    header_remove('Pragma');
    header_remove('Expires');
    header('Cache-Control: public, max-age=' . max(0, $maxAge) . ', stale-while-revalidate=60');
    header('Vary: Cookie');

    if ($etag !== null) {
        header('ETag: ' . $etag);
    }
    if ($lastModified !== null && $lastModified > 0) {
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');
    }

    $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
    if ($etag !== null && $ifNoneMatch !== '' && ($ifNoneMatch === $etag || $ifNoneMatch === 'W/' . $etag)) {
        http_response_code(304);

        return true;
    }

    $ifModSince = trim((string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? ''));
    if ($lastModified !== null && $lastModified > 0 && $ifModSince !== '') {
        $clientTs = strtotime($ifModSince);
        if ($clientTs !== false && $clientTs >= $lastModified) {
            http_response_code(304);

            return true;
        }
    }

    return false;
}

/** Safely coerce a scalar request value to string without array-to-string warnings. */
function th_str(mixed $value, string $default = ''): string
{
    return is_scalar($value) ? (string) $value : $default;
}

function th_get_str(string $key, string $default = ''): string
{
    return th_str($_GET[$key] ?? null, $default);
}

function th_post_str(string $key, string $default = ''): string
{
    return th_str($_POST[$key] ?? null, $default);
}

/** Redirect to a local path or configured app/handle origin and stop execution. */
function th_redirect(string $path, int $status = 302): never
{
    $path = str_replace(["\r", "\n", "\0"], '', trim($path));
    if ($path === '') {
        $path = '/';
    }

    if (preg_match('#^https?://#i', $path) === 1) {
        $targetHost = strtolower((string) parse_url($path, PHP_URL_HOST));
        $allowedHosts = array_filter([
            strtolower((string) parse_url((string) th_config('app.url', ''), PHP_URL_HOST)),
            strtolower((string) parse_url((string) th_config('app.handle_url', ''), PHP_URL_HOST)),
        ]);
        $target = ($targetHost !== '' && in_array($targetHost, $allowedHosts, true)) ? $path : th_url('/');
    } else {
        $target = th_url('/' . ltrim($path, '/'));
    }

    header('Location: ' . $target, true, $status);
    exit;
}

/** Send a JSON response (used by the REST API). */
function th_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Current request path without query string, always starting with a single "/". */
function th_request_path(): string
{
    $rawUri = '/' . ltrim((string) ($_SERVER['REQUEST_URI'] ?? '/'), '/');
    $path   = parse_url('http://localhost' . $rawUri, PHP_URL_PATH);
    $path   = is_string($path) ? rawurldecode($path) : '/';
    $path   = str_replace(["\r", "\n", "\0"], '', $path);

    return '/' . trim($path, '/');
}

// ------------------------------------------------------------- request ------

/** Client IP as a packed binary string for VARBINARY(16) columns (null-safe). */
function th_ip_binary(): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($ip === '') {
        return null;
    }

    $packed = @inet_pton($ip);

    return $packed === false ? null : $packed;
}

/** Human readable client IP, or null. */
function th_ip(): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    return $ip === '' ? null : $ip;
}

/** Set an application cookie with safe defaults (HttpOnly, SameSite=Lax). */
function th_set_cookie(string $name, string $value, int $expires): void
{
    if (headers_sent()) {
        return;
    }

    setcookie($name, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'domain'   => '',
        'secure'   => th_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if ($expires < time()) {
        unset($_COOKIE[$name]);
    } else {
        $_COOKIE[$name] = $value;
    }
}

function th_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || str_starts_with((string) th_config('app.url'), 'https://');
}

// --------------------------------------------------------------- flash ------

/**
 * One-shot session messages.
 *   th_flash('error', 'Something went wrong');   // write
 *   th_flash('error');                           // read once, then forget
 */
function th_flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;

        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);

    return $value;
}

function th_has_flash(): bool
{
    return !empty($_SESSION['_flash']);
}

/** Keep submitted scalar form values across a redirect (never passwords). */
function th_flash_input(array $input, array $except = ['password', 'password_confirmation', '_csrf']): void
{
    foreach ($except as $key) {
        unset($input[$key]);
    }
    $clean = [];
    foreach ($input as $key => $value) {
        if (is_scalar($value)) {
            $clean[$key] = (string) $value;
        }
    }
    $_SESSION['_old'] = $clean;
}

function th_old(string $key, string $default = ''): string
{
    return th_str($_SESSION['_old'][$key] ?? null, $default);
}

function th_flash_errors(array $errors): void
{
    $_SESSION['_errors'] = $errors;
}

/** Read the validation errors for the current request, then clear them. */
function th_errors(): array
{
    static $errors = null;
    if ($errors === null) {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors'], $_SESSION['_old_consumed']);
    }

    return $errors;
}

function th_error(string $field): ?string
{
    $errors = th_errors();

    return $errors[$field] ?? null;
}

/** Clear old input once the page that needed it has rendered. */
function th_clear_old(): void
{
    unset($_SESSION['_old']);
}

// ------------------------------------------------------------ database ------

/** True when database credentials exist AND the server is reachable. */
function th_db_configured(): bool
{
    static $configured = null;
    if ($configured !== null) {
        return $configured;
    }

    $db = th_config('db', []);
    if (empty($db['name']) || empty($db['user'])) {
        return $configured = false;
    }

    return $configured = th_db_available();
}
