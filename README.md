# Toyaab Handle

**Claim your Toyaab Handle. Build your digital identity.**

Toyaab Handle is a standalone digital identity service. A user claims a unique
`@username` and gets a clean public profile page:

```
https://handle.toyaab.com/@toheeb
https://handle.toyaab.com/@john
```

It is **not** a social network: there are no posts, feeds, likes, comments,
followers or messaging. The product is focused on public identity.

---

## Product vision

Toyaab Handle is intended to become the identity layer of the Toyaab ecosystem
(Toyaab Search, Toyaab Browser, Toyaab Account). Those integrations are **not**
implemented yet and will only be added when explicitly requested.

A handle such as `@toheeb` represents a person:

- profile picture
- name and bio
- website and social links
- custom links
- location
- professional information
- verification / badges (later phase)

## Main features (roadmap)

| Area | Status |
| --- | --- |
| Foundation, architecture, routing, config, security helpers | Phase 1 - done |
| Database and authentication | Phase 2 - done |
| Handle claiming and username system | Phase 3.1 - done |
| User handle dashboard | Phase 3.2 - done |
| Profile creation and editing | Phase 4 - done |
| Public profile pages | Phase 5 - done |
| Profile links and customization | Phase 6.1 - done (links manager) · Phase 6.2 - done (customization) |
| Handle search and discovery | Phase 7.1 - implemented; rate limiting deferred |
| Versioned trusted-service API | Phase 8.2 - implemented; deployment/provisioning pending |
| Security, privacy, abuse protection | Phase 9 - planned |
| SEO, performance, production optimization | Phase 10 - planned |
| Admin dashboard and moderation | Phase 11 - planned |
| Final production audit and deployment | Phase 12 - planned |

## Technology stack

- HTML5, CSS3, vanilla JavaScript (no frontend framework)
- PHP 8.1+ (procedural, small helper functions, easy to read)
- MySQL 5.7+/8 via **PDO** with prepared statements
- REST-style PHP API (added in Phase 8)
- No Composer dependency is required to run the app
- Runs on ordinary cPanel shared hosting (Apache + mod_rewrite)

## Project architecture

```
/
├── public/                 # web root - the only publicly served folder
│   ├── index.php           # front controller: boots app, registers routes
│   ├── .htaccess           # pretty-URL rewrite into index.php
│   └── assets/
│       ├── css/main.css
│       ├── js/main.js
│       └── images/
├── config/
│   └── config.php          # config loader (reads .env / server environment)
├── includes/               # application core
│   ├── bootstrap.php       # loads config, errors, session, db, router, views
│   ├── errors.php          # error/exception handling + logging
│   ├── helpers.php         # th_config(), e(), th_url(), th_json(), ...
│   ├── security.php        # CSRF, hashing, tokens, validation, headers
│   ├── session.php         # secure session cookies + rotation
│   ├── database.php        # PDO connection layer + query helpers
│   ├── router.php          # tiny regex router + dispatch + 404
│   └── view.php            # view renderer with shared layout
├── controllers/            # request handlers (Home, Auth, Profile)
├── models/                 # data access per entity (from Phase 2)
├── services/               # business logic / reusable services
├── api/                    # REST endpoints (from Phase 8)
├── views/                  # templates
│   ├── layouts/header.php, footer.php
│   ├── home.php
│   ├── auth/login.php, register.php
│   ├── profile/public.php
│   └── errors/404.php
├── storage/
│   ├── uploads/            # user uploads (never executed, git-ignored)
│   └── logs/app.log        # application log (git-ignored, deny from all)
├── database/
│   ├── schema.sql
│   └── migrations/
├── .env.example
├── .htaccess               # fallback rewrite when docroot is the project root
├── README.md
└── Project_Notebook.md
```

Request flow: `.htaccess` -> `public/index.php` -> `includes/bootstrap.php` ->
route match -> controller function -> `th_view()` -> layout + view.

## Installation requirements

- PHP 8.1 or newer with PDO MySQL enabled
- MySQL 5.7+ or MariaDB 10.4+
- Apache with `mod_rewrite` (standard on cPanel)

## Local development setup

```bash
git clone https://github.com/mrteesurez/toyaab-handle.git
cd toyaab-handle
cp .env.example .env      # then edit .env
php -S localhost:8000 -t public
```

Open <http://localhost:8000>. Useful routes:

- `/` homepage
- `/search?q=@toheeb` public-only handle discovery (works without JavaScript)
- `/api/handles/search?q=toheeb` JSON discovery endpoint
- `/register`, `/login`, `/logout` real authentication
- `/forgot-password`, `/reset-password` password recovery
- `/verify-email` email verification
- `/dashboard` authenticated area (redirects to `/login` when signed out)
- `/claim` claim your unique handle (authenticated)
- `/dashboard/profile`, `/dashboard/handle`, `/dashboard/account` dashboard sections
- `/api/handle/check?username=toheeb` JSON availability check
- `/@yourname` public profile page
- `/dashboard/links` add, edit, reorder, hide and delete profile links
- `/health` JSON health check (PHP version + database reachability)

## Database setup

Phase 2 requires MySQL. The fastest path on cPanel:

1. Create a database and user (cPanel > MySQL Databases) and grant all privileges.
2. Open phpMyAdmin > your database > **Import** and upload
   `public/downloads/toyaab_handle.sql`. That single file creates every table
   and is also downloadable from the running site at `/downloads/toyaab_handle.sql`.
3. Fill the `DB_*` values in `.env`.

Working locally you can instead run `database/schema.sql` followed by the files
in `database/migrations/` only if upgrading an older installation. A fresh
`schema.sql` or `toyaab_handle.sql` import already includes migrations 001–006:
do not run them again on a fresh import. Existing installations apply only
the migrations missing from their current version, in numeric order.
**Phase 7.1 adds no database migration. Phase 8.2 adds migration 006.** Fresh
schema imports now include 001–006; existing Phase 7 sites apply only 006.
Never reimport the fresh schema over
an existing production database: it contains destructive DROP statements.

### Tables

| Table | Purpose |
| --- | --- |
| `users` | account, unique email, unique lowercase handle (nullable until claimed, with `username_claimed_at`), password hash, status |
| `profiles` | display name, bio, avatar, location, professional info (1:1 with user) |
| `profile_links` | ordered custom/social links per profile |
| `user_badges` | verification and other badges |
| `email_verification_tokens` | hashed, single-use, expiring verification tokens |
| `password_reset_tokens` | hashed, single-use, expiring reset tokens |
| `remember_tokens` | hashed "remember me" selectors |
| `login_attempts` | failed login records used for rate limiting/lockout |

## Configuration and environment variables

Configuration is read from the environment, never hardcoded. Copy
`.env.example` to `.env` (git-ignored) and set:

| Variable | Purpose |
| --- | --- |
| `APP_NAME` | Display name |
| `APP_ENV` | `local` or `production` |
| `APP_DEBUG` | `true` shows errors on screen - **false in production** |
| `APP_URL` | Base URL of this installation |
| `APP_BASE_HANDLE_URL` | Public handle base, e.g. `https://handle.toyaab.com` |
| `DB_HOST` / `DB_PORT` / `DB_NAME` / `DB_USER` / `DB_PASS` / `DB_CHARSET` | MySQL connection |

No credentials, tokens or keys belong in this repository.

## Deployment to cPanel

1. Upload the project (or `git clone` it) outside or inside `public_html`.
2. **Preferred:** set the domain/subdomain document root to the `public/` folder.
   Otherwise upload everything and let the root `.htaccess` forward into `public/`.
3. Create `.env` on the server with production values and `APP_DEBUG=false`.
4. Ensure `storage/uploads` and `storage/logs` are writable (`0775`).
5. Confirm `https://handle.toyaab.com/health` returns JSON.

## API overview

The versioned API is implemented for **authenticated trusted-server callers**:

```
GET /api/v1/handles/{username}   # public profile data
GET /api/v1/handles/check        # availability check
```

Both endpoints require HTTPS and a scoped server-only bearer credential.
The lookup returns only public, externally indexable profiles; local discovery
is unchanged. Migration `006_service_api.sql` adds hashed credentials, service
quotas and redacted request logs. See [Service API guide](docs/SERVICE_API.md)
for owner-only CLI import, rotation, revocation, scopes, rate limits, API errors,
and a Toyaab Search **server-side** call example. No actual Search integration
or production service credential was created.

Service quotas use the approved custom MySQL limiter: default 60 requests per
UTC minute across all keys belonging to a service, with 429/Retry-After.
Public discovery and invalid-credential edge limits remain outside this change.
Existing Phase 7 installations must apply migration 006 before enabling v1.

Available today (Phase 3.1):

```
GET /api/handle/check?username=toheeb
{ "handle":"toheeb", "valid":true, "available":true, "reserved":false,
  "status":"available", "message":"@toheeb is available.",
  "url":"https://handle.toyaab.com/@toheeb" }
```

### Handle discovery (Phase 7.1)

`GET /search?q=toheeb` renders results; `GET /api/handles/search?q=@toheeb`
returns the same data as JSON:

```json
{
  "status": "results",
  "query": "toheeb",
  "message": null,
  "results": [{
    "username": "Toheeb",
    "display_name": "Toheeb Temitope",
    "bio": "A short public bio.",
    "avatar_url": null,
    "verification": "email_verified",
    "profile_url": "https://handle.toyaab.com/@toheeb"
  }]
}
```

- Accepts a single optional `@`, case-insensitive handle prefix, 3–30
  ASCII letters/numbers/underscores, starting with a letter. No display-name
  or bio search, wildcard queries, blank browsing, pagination or total counts.
- At most 10 results, exact handle first, then alphabetical. `_` is literal.
- Only active, non-deleted accounts with `visibility=public` appear; reserved
  and malformed legacy handles are excluded. Private/unlisted handles return
  the same `no_results` response as unknown handles.
- `is_indexable` remains the separate future **external** Toyaab Search opt-in;
  public profiles still appear in this site's internal discovery.
- Returned fields are restricted to public identity; no IDs, contacts,
  verification timestamps, credentials or private profile fields are returned.
- Verification is the existing **email verified** status, not identity approval.
- States: `empty`, `results`, `no_results` (200), `invalid` (422),
  `unavailable` (503). Responses are `no-store` and `noindex, nofollow`.
- Shared logic lives in `services/DiscoveryService.php`, with prepared SQL in
  `models/Discovery.php` and HTML/JSON adapters in `DiscoveryController.php`.
  Future Toyaab Search can reuse that service; no integration has been added.

**Rate limiting is NOT implemented:** the owner explicitly deferred the proposed
MySQL-backed limiter. Minimum query length and capped results reduce bulk
enumeration but do not prevent repeated or distributed automated searches.
Add an agreed server/edge limit before treating discovery as production-hardened.
The existing availability endpoint and direct public profile pages remain
unchanged; a future abuse-control phase should consider those entry points too.

## Security considerations

- All SQL through PDO prepared statements (`includes/database.php`)
- Passwords hashed with `password_hash()` - plaintext is never stored
- CSRF token helpers (`th_csrf_field()` / `th_csrf_verify()`) on every form
- Output escaped with `e()` to prevent XSS
- Secure sessions: HttpOnly, SameSite=Lax, Secure over HTTPS, periodic id rotation
- Security headers: nosniff, SAMEORIGIN, referrer policy, permissions policy
- Application folders blocked from direct web access; `storage/logs` denied
- Secrets only in `.env` / server environment, never in git

## GitHub workflow

Repository: <https://github.com/mrteesurez/toyaab-handle> (permanent source of truth)

For every phase: inspect repo state -> implement only that phase -> test ->
update `README.md` and `Project_Notebook.md` -> small, clear commit -> push ->
verify the push.

## Current project status

**Phases 8.1 and 8.2 implemented and delivered to GitHub** — versioned handle
reads and availability checks with trusted-service security. Implementation
revision: `4dd2c0b4840900bd4a697df75d493672ae02f1fc` (2026-12-08; all 18 changed
files verified against GitHub). Includes SHA-256 credential hashes,
scopes, expiration, rotation/revocation, aggregate service request limits and
redacted audit logs. Deploy/apply migration 006 on cPanel, then provision a real
service privately; neither deployment nor real credential issuance is done.
Run `tests/service-api.test.php` and `tests/service-api-concurrency.test.php`
in the disposable test environment as described in the API guide.

**Phase 7.1 implemented, request limiting pending** — public handle discovery
at `/search` and `/api/handles/search`, with empty/no-results/error states,
avatar/initials, display name, handle, short bio, email-verification status and
public-profile links. Existing authentication, profiles and customization are
preserved. Code delivery to GitHub does not deploy changes to cPanel.

### Discovery tests

Requirements: PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`, plus a disposable
MySQL/MariaDB database whose name ends in `_test`. Import `database/schema.sql`
into that **test database only**, then configure its DB environment and run:

```bash
APP_ENV=test DB_NAME=toyaab_discovery_test php tests/discovery.test.php
```

The test command refuses non-test environments, uses synthetic fixtures inside
a transaction, and rolls back all writes. It checks privacy/account status,
input normalization, literal underscores, result limits, safe avatar paths,
the narrow public response and immediate visibility changes. Fixtures can be
explicitly seeded for isolated browser tests with `tests/discovery-fixtures.php`;
that command is not transactional and must never be used on real user data.

**Phase 3.2 complete** - the authenticated dashboard shows the avatar
initials, display name, `@handle`, profile completion percentage with an
actionable checklist, the public profile URL with copy-to-clipboard and a
"View profile" button, plus handle and account settings sections. It is
mobile-first, image-free and framework-free for low-bandwidth connections.

**Phase 3.1 complete** - on top of the Phase 2 database and authentication
system, users can now claim one unique handle: normalized lowercase storage
with separate display casing, strict format rules (3-30 chars, letter first,
letters/numbers/underscore), an expandable reserved-handle list, a JSON
availability endpoint, a `/claim` page with live feedback, and database-level
uniqueness for race-condition protection.

## How to continue development

1. Read `Project_Notebook.md` (it records exactly where work stopped).
2. Confirm the repository is up to date.
3. Implement the next requested phase only.
4. Update the notebook and README, then commit and push.
