<?php
/**
 * Minimal routing foundation.
 *
 * Routes are registered as regular expressions against the request path.
 * Captured groups are passed to the handler as arguments.
 */

declare(strict_types=1);

function th_route(string $method, string $pattern, callable $handler): void
{
    $GLOBALS['th_routes'][] = [
        'method'  => strtoupper($method),
        'pattern' => $pattern,
        'handler' => $handler,
    ];
}

function th_get(string $pattern, callable $handler): void
{
    th_route('GET', $pattern, $handler);
}

function th_post(string $pattern, callable $handler): void
{
    th_route('POST', $pattern, $handler);
}

/** Match the current request and run its handler, or render the 404 page. */
function th_dispatch(): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $path   = th_request_path();

    foreach ($GLOBALS['th_routes'] ?? [] as $route) {
        if ($route['method'] !== $method) {
            continue;
        }

        if (preg_match('#^' . $route['pattern'] . '$#', $path, $matches)) {
            array_shift($matches);
            $route['handler'](...$matches);

            return;
        }
    }

    th_not_found();
}

function th_not_found(): void
{
    http_response_code(404);
    if (!headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow');
    }
    th_view('errors/404', [
        'title'       => 'Page not found - Toyaab Handle',
        'description' => 'The requested Toyaab Handle page could not be found.',
        'robots'      => 'noindex, nofollow',
    ]);
}

function th_gone(): void
{
    http_response_code(410);
    if (!headers_sent()) {
        header_remove('Pragma');
        header_remove('Expires');
        header('Cache-Control: public, max-age=3600');
        header('X-Robots-Tag: noindex, nofollow');
    }
    th_view('errors/410', [
        'title'       => 'Profile no longer available - Toyaab Handle',
        'description' => 'This Toyaab Handle profile has been permanently removed.',
        'robots'      => 'noindex, nofollow',
    ]);
}

function th_forbidden(): void
{
    http_response_code(403);
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Robots-Tag: noindex, nofollow');
    }
    th_view('errors/403', [
        'title'       => 'Access denied - Toyaab Handle',
        'description' => 'You do not have permission to view this page.',
        'robots'      => 'noindex, nofollow',
    ]);
}
