# Toyaab Handle service API — v1

Phase 8.2 introduces **authenticated server-to-server reads of public data**.
The repository did not previously contain Phase 8.1 versioned endpoints, so
these two prerequisite endpoints are included here. Existing `/search`,
`/api/handles/search` and `/api/handle/check` behavior is unchanged.
No actual Toyaab Search/Browser service is connected or credentialed yet.

## Endpoints and permissions

| Request | Required scope | Purpose |
| --- | --- | --- |
| `GET /api/v1/handles/{username}` | `handles:read` | Exact, case-insensitive public handle lookup |
| `GET /api/v1/handles/check?username=toheeb` | `handles:availability` | Boolean availability, not account details |

Every versioned request requires HTTPS and a bearer credential in the
`Authorization` header. User login cookies do not grant service access.
Secrets in query strings, cookies, browser JavaScript, localStorage or HTML
are never accepted. GET is the only supported method; CORS headers are not
issued because trusted callers are servers, not browser origins.

A credential permits only the scopes listed on its row. No wildcard/admin
scopes exist. Scopes never grant access to private, unlisted, suspended,
pending, deactivated or deleted accounts. External lookup also respects
`profiles.is_indexable=1`, the existing external-search opt-in. Local discovery
continues using public visibility alone.

### Responses

```json
{
  "success": true,
  "handle": {
    "username": "toheeb",
    "display_name": "Toheeb Temitope",
    "avatar": null,
    "bio": "A short public bio.",
    "profile_url": "https://handle.toyaab.com/@toheeb",
    "verified": true
  }
}
```

`verified` currently means **email verified**, not identity/program approval.
The bio is a Unicode-safe 160-character excerpt (plus ellipsis when truncated).
No contacts, IDs, credentials or private metadata are returned.

Unknown, reserved, malformed, hidden and externally opted-out handles all use:

```json
{"success": false, "error": "HANDLE_NOT_FOUND"}
```

Availability returns only:

```json
{"success": true, "availability": {"username": "toheeb", "available": false}}
```

Availability checks all claimed handles, including hidden ones, to avoid
suggesting an already claimed name; it does not reveal identity or visibility.
Only grant `handles:availability` to services that genuinely need it.

| HTTP status | Error |
| --- | --- |
| 400 | `HTTPS_REQUIRED` |
| 401 | `UNAUTHORIZED` (missing, incorrect, expired or revoked credential) |
| 403 | `INSUFFICIENT_SCOPE` |
| 404 | `HANDLE_NOT_FOUND` / `ENDPOINT_NOT_FOUND` |
| 405 | `METHOD_NOT_ALLOWED` (`Allow: GET`) |
| 422 | `INVALID_USERNAME` (availability input) |
| 429 | `RATE_LIMITED` (`Retry-After` in seconds) |
| 503 | `SERVICE_UNAVAILABLE` (including unavailable audit storage) |

All responses are JSON, `Cache-Control: no-store`, `X-Robots-Tag: noindex,
nofollow`, and include a server-generated `X-Request-Id`. No session cookie is
created. When authentication is invalid, the reply never distinguishes which
part of the credential failed.

## Installation

1. Back up the production database and deploy the source files.
2. For an existing Phase 7 installation, apply
   `database/migrations/006_service_api.sql` **once** through phpMyAdmin.
   It adds services, credential hashes, quota counters and audit logs; no
   initial credential or real secret is seeded.
3. Fresh installations can import `database/schema.sql` or the download copy;
   these include 006 already. Never import the full schema over live data.
4. Use the `public/` document root. The CLI tool is outside it; root fallback
   rewrites also block `bin`, `tests`, `docs` and application directories.
5. Ensure Apache/PHP-FPM preserves `Authorization` (the rewrite rules include
   the forwarding rule). Verify this on cPanel after deployment.
6. HTTPS must be indicated by the web server's trusted `HTTPS` variable. If TLS
   terminates at a proxy, configure the server to set that variable using a
   trusted proxy policy; arbitrary `X-Forwarded-Proto` is deliberately ignored.
7. Keep debug disabled. No live deployment or hosting TLS configuration has
   been performed by this development phase.

## Create the initial service credential

Credential administration requires **owner shell/CLI access** and database
access, not a public HTTP endpoint or a browser dashboard. The mechanism is
ready, but no real Toyaab service has been provisioned in this phase.

Use your secure credential manager to generate a high-entropy **64-character
lowercase hexadecimal secret (256 random bits)**. Keep that shared value in
private storage for the calling service. Format validation alone cannot prove
entropy; never choose a memorable password or reuse another application's key.
Do not paste secrets into chat, source files, README, issue trackers or shell
arguments. A future secure secret form can be used when provisioning a real
service; that is not required to review or test this architecture.

Prepare an owner-readable temporary JSON file **outside the repository and all
web roots**, with permissions `0600`. The following is a non-runnable shape,
not a credential to use:

```text
{
  "service": "toyaab-search",
  "secret": <private 64-character random hexadecimal secret>,
  "scopes": ["handles:read"],
  "expires_in_days": 90,
  "requests_per_minute": 60
}
```

Import through stdin (only the public selector is printed):

```bash
php bin/service-credentials.php import < /private/path/credential.json
```

The printed selector is a public identifier. The calling server combines it
with its privately stored secret using this format:

```text
ths_<public-selector>.<private-secret>
```

Store that complete bearer value in the **calling server's** secret manager or
private environment variable `TOYAAB_HANDLE_SERVICE_TOKEN`; never a frontend
`VITE_*` variable. The Handle database stores only SHA-256 of the random secret,
not the secret or complete bearer. Delete the temporary import file after
securely storing the value in the calling service. Do not commit it.

Defaults: 90-day expiration, 60 requests per minute. Allowed ranges: 1–365
expiration days, 1–600 requests per minute, explicit nonempty supported scopes.
Existing-service imports retain the existing service's quota, even if a
new credential specifies a different quota; this avoids silent quota increases.
Each service name identifies a shared quota, not a single key.

## How Toyaab Search would authenticate

This sample belongs only in **Toyaab Search server code**, not a page script.
No connection to that project has been made. Configure its secret separately
when integration is explicitly requested.

```php
$token = getenv('TOYAAB_HANDLE_SERVICE_TOKEN');
if (!is_string($token) || $token === '') {
    throw new RuntimeException('Handle service credential is not configured.');
}
$username = 'toheeb'; // Validate application input before making the call.
$curl = curl_init('https://handle.toyaab.com/api/v1/handles/' . rawurlencode($username));
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_FOLLOWLOCATION => false, // Never forward credentials to redirects.
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Authorization: Bearer ' . $token,
    ],
]);
$body = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);
// Keep TLS verification enabled. Never log the token, curl headers or raw input.
// Parse JSON only when $body is a string; handle status/error before displaying.
// For 429, wait the response's Retry-After instead of retrying immediately.
```

On 401, stop and alert the service owner to check expiry/revocation; do not
retry endlessly. On 403, correct the assigned scope rather than issuing a
broad key. Use finite retries for transient 503/network failures. Do not put a
server token in public fetch requests or enable wildcard browser CORS.

## Rotation and revocation

Import a **new secret** for the same service with `rotate_selector` set to the
old public selector. The rotation is transactional and cross-service rotation
is rejected. `grace_seconds` defaults to zero: the old key is revoked immediately.
A bounded grace (1–86400 seconds) permits controlled rollout; the old expiry is
shortened, never extended. Both keys share one service quota during overlap.

1. Generate and privately store the replacement secret.
2. Import with the old selector and a short grace if deployment needs overlap.
3. Update the calling server's secret, verify a server-to-server read.
4. Revoke the old selector immediately after verifying the new one:

```bash
php bin/service-credentials.php revoke PUBLIC_SELECTOR
```

Disable all keys for a compromised service:

```bash
php bin/service-credentials.php revoke-service toyaab-search
```

Revocation is checked on every request with no cached auth decision; quota
consumption rechecks status under the service lock. Already admitted/in-flight
requests may finish. Disabled service names cannot be silently recreated by
import; a deliberate owner database review is required to re-enable them.
Never share one service's credential with another service.

## Rate limits and logging

Approved custom MySQL fixed windows limit requests **per service**, aggregating
all its credentials and operations. Every authenticated attempt (including
forbidden/not-found/method errors) consumes quota. One locked counter row per
service handles concurrent PHP workers and survives process restarts. The
window is one UTC minute; boundary bursts can allow up to two windows' quota
around the boundary. `Retry-After` reports seconds until the next window.
If the counter/auth database is unavailable, requests fail closed with 503.

This is not an edge firewall or DDoS solution. Unauthenticated/invalid-token
traffic is not rate-limited by this mechanism and can still create audit load.
The previously deferred public discovery/IP limiter remains pending. Deploy
hosting/edge controls before claiming complete automated-abuse protection.

Audit rows record only request ID, internal service/credential IDs, operation
name, HTTP status, duration and creation time. No bearer/header, IP address,
raw URL, handle query, request body or response payload is recorded. Logs are
private database rows, not a public endpoint. If logging fails, no successful
read is returned. Database/exception details are never included in API replies.
Keep hosting/access logs from recording Authorization headers or sensitive
query parameters; application redaction cannot configure the web server.

Configure a cPanel cron job for retention:

```bash
php /private/project/path/bin/service-credentials.php purge-logs
```

Each run deletes up to 10000 rows older than 30 days. Run often enough for the
traffic volume and monitor database growth; cron is documented, not installed.

## Tests and deployment status

Use only a disposable database ending in `_test` with `APP_ENV=test`:

```bash
php tests/service-api.test.php
php tests/service-api-concurrency.test.php
php tests/discovery.test.php
```

Set the test DB environment before running. Import the fresh schema only into
that test database. Service tests use temporary random test credentials and
clean their fixtures; no usable production credential is committed or printed.
The concurrency test launches eight independent PHP processes and checks that
exactly three requests enter a three-request window.

For isolated loopback HTTP tests only, `APP_ENV=test` (or `local`) plus
`TH_API_ALLOW_INSECURE_LOCAL=1` allows HTTP from loopback. This does not work in
production; never use it to justify transmitting a real credential in cleartext.

GitHub delivery is source delivery, **not cPanel deployment**. Before activating
real credentials, apply the migration and verify HTTPS, header forwarding,
401/403/429 behavior, log retention and rotation on the real hosting installation.
