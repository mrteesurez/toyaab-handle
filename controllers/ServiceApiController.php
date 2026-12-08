<?php
/** Versioned service-only API. No cookies, sessions, CORS or browser keys. */
declare(strict_types=1);
require_once TH_ROOT . '/includes/security.php';
require_once TH_ROOT . '/services/ServiceCredentialService.php';
require_once TH_ROOT . '/services/DiscoveryService.php';

/** Pure request handler, reusable by isolated HTTP tests without echo/exit. */
function service_api_handle(string $method, string $path, array $query, mixed $authorization, bool $https, int $now): array
{
    $start = microtime(true);
    $requestId = bin2hex(random_bytes(16));
    $credential = null;
    $operation = 'unknown';
    $status = 500;
    $body = ['success' => false, 'error' => 'SERVICE_UNAVAILABLE'];
    $headers = [];
    try {
        do {
            if (!$https) { $status = 400; $body['error'] = 'HTTPS_REQUIRED'; break; }
            $credential = service_api_authenticate($authorization, $now);
            if ($credential === null) { $status = 401; $body['error'] = 'UNAUTHORIZED'; break; }
            $quota = service_api_consume($credential, $now);
            if (!$quota['allowed']) {
                $status = $quota['error'] === 'RATE_LIMITED' ? 429 : 401;
                $body['error'] = $quota['error'];
                if ($status === 429) { $headers['Retry-After'] = (string) $quota['retry_after']; }
                break;
            }
            if ($method !== 'GET') { $status = 405; $body['error'] = 'METHOD_NOT_ALLOWED'; $headers['Allow'] = 'GET'; break; }
            if ($path === '/api/v1/handles/check') {
                $operation = 'handles:availability';
            } elseif (preg_match('#\A/api/v1/handles/([^/]{1,128})\z#', $path, $match) === 1) {
                $operation = 'handles:read';
            } else { $status = 404; $body['error'] = 'ENDPOINT_NOT_FOUND'; break; }
            if (!service_api_has_scope($credential, $operation)) { $status = 403; $body['error'] = 'INSUFFICIENT_SCOPE'; break; }
            if ($operation === 'handles:availability') {
                $raw = $query['username'] ?? null;
                if (!is_string($raw) || preg_match('/\A@?[a-zA-Z][a-zA-Z0-9_]{2,29}\z/', $raw) !== 1 || !handle_is_valid($raw)) {
                    $status = 422; $body['error'] = 'INVALID_USERNAME'; break;
                }
                $username = handle_normalize($raw);
                $available = !handle_is_reserved($username) && !user_username_exists($username);
                $status = 200;
                $body = ['success' => true, 'availability' => ['username' => $username, 'available' => $available]];
            } else {
                $username = strtolower($match[1]);
                if (!handle_is_valid($username) || handle_is_reserved($username)) { $status = 404; $body['error'] = 'HANDLE_NOT_FOUND'; break; }
                $row = service_api_public_handle($username);
                if ($row === null) { $status = 404; $body['error'] = 'HANDLE_NOT_FOUND'; break; }
                $result = discovery_result($row);
                $status = 200;
                $body = ['success' => true, 'handle' => [
                    'username' => $username, 'display_name' => $result['display_name'],
                    'avatar' => $result['avatar_url'], 'bio' => $result['bio'],
                    'profile_url' => $result['profile_url'], 'verified' => $result['verification'] === 'email_verified',
                ]];
            }
        } while (false);
    } catch (Throwable $exception) {
        $status = 503;
        $body = ['success' => false, 'error' => 'SERVICE_UNAVAILABLE'];
        $headers = [];
    }
    if ($status === 401) { $headers['WWW-Authenticate'] = 'Bearer realm="Toyaab Handle"'; }
    try {
        // Never store Authorization, raw URL/query, username, IP or request body.
        service_api_log($requestId, $credential, $operation, $status, (int) ((microtime(true) - $start) * 1000));
    } catch (Throwable $exception) {
        // Audit storage failure must not return an unlogged successful read.
        $status = 503;
        $body = ['success' => false, 'error' => 'SERVICE_UNAVAILABLE'];
        $headers = [];
        error_log('Toyaab service API audit storage unavailable; request=' . $requestId);
    }
    $headers['X-Request-Id'] = $requestId;
    return ['status' => $status, 'body' => $body, 'headers' => $headers];
}
