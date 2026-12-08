<?php
/** Credential import/rotation is CLI-only; this module never reveals a secret. */
declare(strict_types=1);
require_once TH_ROOT . '/models/ServiceApi.php';
const TH_API_SCOPES = ['handles:read', 'handles:availability'];

function service_api_is_active(array $credential, int $now): bool
{
    return empty($credential['revoked_at']) && empty($credential['service_revoked_at'])
        && strtotime((string) $credential['expires_at'] . ' UTC') > $now;
}

function service_api_authenticate(mixed $authorization, int $now): ?array
{
    if (!is_string($authorization) || strlen($authorization) > 256
        || preg_match('/\ABearer ths_([a-f0-9]{32})\.([a-f0-9]{64})\z/', $authorization, $matches) !== 1) {
        return null;
    }
    $credential = service_api_credential($matches[1]);
    $expected = $credential['secret_hash'] ?? str_repeat('0', 64);
    $valid = hash_equals($expected, hash('sha256', $matches[2]));
    return $valid && $credential !== null && service_api_is_active($credential, $now) ? $credential : null;
}

function service_api_has_scope(array $credential, string $scope): bool
{
    return in_array($scope, explode(' ', (string) $credential['scopes']), true);
}

/** Import a secret created in a secure credential manager, never in source. */
function service_api_import(array $input, int $now): string
{
    $name = $input['service'] ?? null;
    $secret = $input['secret'] ?? null;
    $scopes = $input['scopes'] ?? null;
    $days = $input['expires_in_days'] ?? 90;
    $limit = $input['requests_per_minute'] ?? 60;
    $rotate = $input['rotate_selector'] ?? null;
    $grace = $input['grace_seconds'] ?? 0;
    if (!is_string($name) || preg_match('/\A[a-z][a-z0-9-]{2,79}\z/', $name) !== 1
        || !is_string($secret) || preg_match('/\A[a-f0-9]{64}\z/', $secret) !== 1
        || !is_array($scopes) || !array_is_list($scopes) || $scopes === [] || count($scopes) > 2
        || array_filter($scopes, static fn ($scope) => !is_string($scope) || !in_array($scope, TH_API_SCOPES, true)) !== []
        || !is_int($days) || $days < 1 || $days > 365
        || !is_int($limit) || $limit < 1 || $limit > 600
        || !is_int($grace) || $grace < 0 || $grace > 86400
        || ($rotate !== null && (!is_string($rotate) || preg_match('/\A[a-f0-9]{32}\z/', $rotate) !== 1))) {
        throw new InvalidArgumentException('Invalid credential configuration.');
    }
    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        th_query('INSERT INTO api_services (name, requests_per_minute) VALUES (?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name)', [$name, $limit]);
        $service = th_fetch('SELECT * FROM api_services WHERE name=? FOR UPDATE', [$name]);
        if ($service === null || !empty($service['revoked_at'])) { throw new RuntimeException('Service unavailable.'); }
        if (th_fetch('SELECT id FROM api_credentials WHERE service_id=? AND secret_hash=? LIMIT 1', [(int) $service['id'], hash('sha256', $secret)]) !== null) {
            throw new InvalidArgumentException('Use a fresh secret for every credential.');
        }
        if ($rotate !== null) {
            $old = service_api_credential($rotate);
            if ($old === null || (int) $old['service_id'] !== (int) $service['id'] || !service_api_is_active($old, $now)
                || hash_equals($old['secret_hash'], hash('sha256', $secret))) {
                throw new InvalidArgumentException('Invalid rotation request.');
            }
            if ($grace === 0) {
                th_query('UPDATE api_credentials SET revoked_at=UTC_TIMESTAMP() WHERE selector=?', [$rotate]);
            } else {
                th_query('UPDATE api_credentials SET expires_at=LEAST(expires_at, ?) WHERE selector=?', [gmdate('Y-m-d H:i:s', $now + $grace), $rotate]);
            }
        }
        $selector = bin2hex(random_bytes(16)); // Public identifier only, not a secret.
        th_query('INSERT INTO api_credentials (service_id, selector, secret_hash, scopes, expires_at) VALUES (?, ?, ?, ?, ?)', [
            (int) $service['id'], $selector, hash('sha256', $secret), implode(' ', array_unique($scopes)), gmdate('Y-m-d H:i:s', $now + $days * 86400),
        ]);
        $pdo->commit();
        return $selector;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function service_api_revoke(string $selector): void
{
    if (preg_match('/\A[a-f0-9]{32}\z/', $selector) !== 1) { throw new InvalidArgumentException('Invalid selector.'); }
    $credential = service_api_credential($selector);
    if ($credential === null) { throw new InvalidArgumentException('Unknown selector.'); }
    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        th_fetch('SELECT id FROM api_services WHERE id=? FOR UPDATE', [(int) $credential['service_id']]);
        th_query('UPDATE api_credentials SET revoked_at=UTC_TIMESTAMP() WHERE selector=?', [$selector]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}
