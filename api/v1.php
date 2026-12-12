<?php
/** Separate API bootstrap: never start a web session or expose debug errors. */
declare(strict_types=1);
require_once TH_ROOT . '/includes/helpers.php';
require_once TH_ROOT . '/includes/errors.php';
$GLOBALS['th_config'] = require TH_ROOT . '/config/config.php';
require_once TH_ROOT . '/includes/database.php';
require_once TH_ROOT . '/includes/ratelimit.php';
require_once TH_ROOT . '/controllers/ServiceApiController.php';
ini_set('display_errors', '0');
date_default_timezone_set('UTC');
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) { return false; }
    throw new ErrorException('Service API runtime error.', 0, $severity, $file, $line);
});
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
// Explicit opt-in for isolated local tests only. Never trust forwarded headers.
$localTest = in_array(th_config('app.env'), ['test', 'local'], true)
    && getenv('TH_API_ALLOW_INSECURE_LOCAL') === '1'
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;

// Throttle unauthenticated/malformed HTTP floods and repeated invalid bearer tokens by IP.
$hasTokenFormat = is_string($authorization)
    && strlen($authorization) <= 256
    && preg_match('/\ABearer ths_[a-f0-9]{32}\.[a-f0-9]{64}\z/', $authorization) === 1;
$sendApi429 = static function (int $retryAfter): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    header('Retry-After: ' . (string) $retryAfter);
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'RATE_LIMITED'], JSON_UNESCAPED_SLASHES);
    exit;
};

if (!($https || $localTest) || !$hasTokenFormat) {
    $limit = th_rate_limit('api_v1_invalid', 60, 60);
    if (!$limit['allowed']) {
        $sendApi429($limit['retry_after']);
    }
} else {
    $pre = th_rate_limit_blocked('api_v1_invalid', 60, 60);
    if (!$pre['allowed']) {
        $sendApi429($pre['retry_after']);
    }
}

$response = service_api_handle(
    strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), th_request_path(), $_GET,
    $authorization,
    $https || $localTest, time()
);
if ($response['status'] === 401 && $hasTokenFormat) {
    $limit = th_rate_limit('api_v1_invalid', 60, 60);
    if (!$limit['allowed']) {
        $sendApi429($limit['retry_after']);
    }
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
foreach ($response['headers'] as $name => $value) { header($name . ': ' . $value); }
http_response_code($response['status']);
echo json_encode($response['body'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
exit;
