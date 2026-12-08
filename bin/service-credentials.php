<?php
/** Owner-only CLI tool. Import JSON from STDIN; never accept secrets in argv. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('TH_ROOT', dirname(__DIR__));
require TH_ROOT . '/includes/helpers.php';
$GLOBALS['th_config'] = require TH_ROOT . '/config/config.php';
require TH_ROOT . '/includes/database.php';
require TH_ROOT . '/services/ServiceCredentialService.php';
ini_set('display_errors', '0');
date_default_timezone_set('UTC');
try {
    $command = $argv[1] ?? '';
    if ($command === 'import') {
        $json = stream_get_contents(STDIN, 8193);
        if ($json === false || strlen($json) > 8192) { throw new InvalidArgumentException('Input too large.'); }
        $input = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($input)) { throw new InvalidArgumentException('Expected JSON object.'); }
        $selector = service_api_import($input, time());
        unset($input, $json);
        echo 'Public credential selector: ' . $selector . PHP_EOL;
    } elseif ($command === 'revoke') {
        service_api_revoke($argv[2] ?? '');
        echo "Credential revoked.\n";
    } elseif ($command === 'revoke-service') {
        $name = $argv[2] ?? '';
        if (preg_match('/\A[a-z][a-z0-9-]{2,79}\z/', $name) !== 1) { throw new InvalidArgumentException('Invalid service name.'); }
        if (th_fetch('SELECT id FROM api_services WHERE name=?', [$name]) === null) { throw new InvalidArgumentException('Unknown service.'); }
        th_query('UPDATE api_services SET revoked_at=UTC_TIMESTAMP() WHERE name=?', [$name]);
        echo "Service disabled (all its credentials).\n";
    } elseif ($command === 'purge-logs') {
        th_query('DELETE FROM api_request_logs WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY) LIMIT 10000');
        echo "Purged up to 10000 audit rows older than 30 days.\n";
    } else { throw new InvalidArgumentException('Use import, revoke SELECTOR, revoke-service NAME, or purge-logs.'); }
} catch (Throwable $e) {
    fwrite(STDERR, "Credential operation failed; check input, migration and database configuration. No secret was printed.\n");
    exit(1);
}
