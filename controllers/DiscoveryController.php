<?php
/** HTML and JSON adapters for the same public discovery service. */
declare(strict_types=1);

require_once TH_ROOT . '/services/DiscoveryService.php';

function discovery_response_status(array $response): int
{
    return match ($response['status']) {
        'invalid' => 422,
        'unavailable' => 503,
        default => 200,
    };
}

function discovery_response_headers(): void
{
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    // Rate limiting intentionally pending the owner's chosen approach.
}

function discovery_page(): void
{
    discovery_response_headers();
    $response = discovery_search($_GET['q'] ?? '');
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
    $response = discovery_search($_GET['q'] ?? '');
    th_json($response, discovery_response_status($response));
}