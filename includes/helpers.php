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

/** Redirect and stop execution. */
function th_redirect(string $path, int $status = 302): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : th_url($path)), true, $status);
    exit;
}

/** Send a JSON response (used by the future REST API). */
function th_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** Current request path without query string, always starting with "/". */
function th_request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    return '/' . trim(rawurldecode($path), '/');
}
