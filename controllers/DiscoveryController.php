<?php
/** HTML and JSON adapters for the same public discovery service. */
declare(strict_types=1);

require_once TH_ROOT . '/services/DiscoveryService.php';

function discovery_response_status(array $response): int
{
    return match ($response['status']) {
        'invalid' => 422,
        'unavailable' => 503,
        'rate_limited' => 429,
        default => 200,
    };
}

function discovery_response_headers(): void
{
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
}

function discovery_guard_rate_limit(mixed $rawQuery): ?array
{
    // Only throttle actual non-empty searches so opening /search stays instant.
    if (!is_string($rawQuery) || trim($rawQuery) === '' || trim($rawQuery) === '@') {
        return null;
    }

    $limit = th_rate_limit('discovery_search', 30, 60);
    if ($limit['allowed']) {
        return null;
    }

    header('Retry-After: ' . (string) $limit['retry_after']);

    return [
        'status'  => 'rate_limited',
        'query'   => '',
        'message' => 'Too many searches right now. Please wait a moment and try again.',
        'results' => [],
    ];
}

function discovery_page(): void
{
    discovery_response_headers();
    $rawQuery = $_GET['q'] ?? '';
    $response = discovery_guard_rate_limit($rawQuery) ?? discovery_search($rawQuery);
    http_response_code(discovery_response_status($response));
    th_view('discovery/search', [
        'title' => 'Find a Handle - Toyaab Handle',
        'description' => 'Find public Toyaab Handles and open their digital profiles.',
        'canonical' => th_url('/search'),
        'robots' => 'noindex, nofollow',
        'discovery_styles' => true,
        'response' => $response,
    ]);
}

function discovery_api(): void
{
    discovery_response_headers();
    $rawQuery = $_GET['q'] ?? '';
    $response = discovery_guard_rate_limit($rawQuery) ?? discovery_search($rawQuery);
    th_json($response, discovery_response_status($response));
}