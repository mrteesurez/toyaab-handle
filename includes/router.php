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
    th_view('errors/404', ['title' => 'Page not found - Toyaab Handle']);
}
