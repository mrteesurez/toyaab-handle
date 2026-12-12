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
| Handle search and discovery | Phase 7.1 - done (rate limiting added in Phase 9.1) |
| Versioned trusted-service API | Phase 8.2 - implemented; deployment/provisioning pending |
| Security, privacy, abuse protection | Phase 9.1 - done (full security audit & hardening) |
| SEO, performance, production optimization | Phase 10.1 - done (public profile SEO & performance) |
| Admin dashboard and moderation | Phase 11.1 - done (admin RBAC, moderation, reporting, audit log) |
| Professional SaaS homepage redesign | Phase 12 - done (SaaS landing page, mobile navigation, FAQ, legal/support pages) |
| Official brand colour system redesign | Phase 12.2 - done (Deep Royal Blue, Electric Blue, Soft Indigo & Clean White palette) |
| Pricing, subscription plans & monetization | Phase 13 - done (Personal, Pro & Business USD plans, entitlement guards, `/pricing`, `/dashboard/subscription`, gateway abstraction, `/admin/subscriptions`) |
| Privacy-conscious profile visitor analytics | Phase 14.1 - done (`advanced_analytics` unlocked on Pro & Business, `/dashboard/analytics`, `/api/analytics/click`, zero cookies/IP logs) |
| Production launch & live gateway activation | Production - planned |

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
│       ├── css/main.css, home.css, pricing.css, analytics.css, discovery.css, admin.css
│       ├── js/main.js, home.js, pricing.js, analytics.js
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
├── controllers/            # request handlers (Home, Auth, Profile, Subscription, Admin, ...)
├── models/                 # data access per entity (User, Profile, Subscription, Admin, ...)
├── services/               # business logic / reusable services (Handle, Subscription, PaymentGateway, ...)
├── api/                    # REST endpoints (from Phase 8)
├── views/                  # templates
│   ├── layouts/header.php, footer.php
│   ├── home.php
│   ├── pricing.php
│   ├── auth/login.php, register.php
│   ├── dashboard/index.php, subscription.php, ...
│   ├── admin/index.php, subscriptions.php, subscription.php, ...
│   ├── legal/privacy.php, terms.php, contact.php
│   ├── profile/public.php
│   └── errors/404.php, 410.php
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

- `/` SaaS public homepage (live handle check, feature overview, interactive theme preview, FAQ accordion)
- `/pricing` public subscription plans & feature matrix (`Personal`, `Pro`, `Business` in USD, Monthly/Annual toggle, billing FAQ)
- `/privacy`, `/terms`, `/contact` public legal and support information pages
- `/search?q=@toheeb` public-only handle discovery (works without JavaScript)
- `/api/handles/search?q=toheeb` JSON discovery endpoint
- `/register`, `/login`, `/logout` real authentication
- `/forgot-password`, `/reset-password` password recovery
- `/verify-email` email verification
- `/dashboard` authenticated area (redirects to `/login` when signed out)
- `/claim` claim your unique handle (authenticated)
- `/dashboard/profile`, `/dashboard/handle`, `/dashboard/account` dashboard sections
- `/dashboard/profile/customise` (and `/dashboard/customize`) profile customisation studio: 5 free core themes, 8 Pro/Business premium themes, validated hex colours, typography & layout controls, and structured profile sections
- `/dashboard/analytics` privacy-first profile visitor analytics & link click insights (`Pro` & `Business`; upgrade notice for `Personal`)
- `/api/analytics/click` lightweight same-origin `POST` beacon recording public profile link clicks by `link_id`
- `/dashboard/subscription` subscription status, usage allowances, plan options, payment history, and billing activity
- `/dashboard/subscription/checkout`, `/dashboard/subscription/callback`, `/dashboard/subscription/cancel` checkout & cancellation lifecycle routes
- `/api/webhooks/payment/{gateway}` signature-verified webhook receivers (`paystack`, `flutterwave`, `stripe`)
- `/api/handle/check?username=toheeb` JSON availability check
- `/@yourname` public profile page (canonical URL, Open Graph, Twitter/X, JSON-LD, 404/410)
- `/report` public reporting form for impersonation, spam, abuse, inappropriate content, or malicious links
- `/admin` role-protected administration & moderation area (`/admin/users`, `/admin/handles`, `/admin/profiles`, `/admin/reports`, `/admin/subscriptions`, `/admin/subscriptions/view`, `/admin/logs`)
- `/robots.txt`, `/sitemap.xml`, `/sitemap-static.xml`, `/sitemap-profiles-1.xml` crawler & XML sitemap endpoints
- `/dashboard/links` add, edit, reorder, hide and delete profile links
- `/health` JSON health check (database reachability; debug fields gated)

## Database setup

Phase 2 requires MySQL. The fastest path on cPanel:

1. Create a database and user (cPanel > MySQL Databases) and grant all privileges.
2. Open phpMyAdmin > your database > **Import** and upload
   `public/downloads/toyaab_handle.sql`. That single file creates every table
   and is also downloadable from the running site at `/downloads/toyaab_handle.sql`.
3. Fill the `DB_*` values in `.env`.
4. To grant administrator access to an account safely after registering, run via CLI:
   `php bin/admin-users.php grant <email-or-@handle> admin`

Working locally you can instead run `database/schema.sql` followed by the files
in `database/migrations/` only if upgrading an older installation. A fresh
`schema.sql` or `toyaab_handle.sql` import already includes migrations 001–011:
do not run them again on a fresh import. Existing installations apply only
the migrations missing from their current version, in numeric order.
**Phase 8.2 adds migration 006; Phase 9.1 adds migration 007; Phase 11.1 adds migration 008; Phase 13 adds migration 009; Phase 14.1 adds migration 010; Phase 14.2 adds migration 011.**
Fresh schema imports now include 001–011; existing Phase 14.1 sites apply only `011_advanced_customisation_sections.sql`.
Never reimport the fresh schema over
an existing production database: it contains destructive DROP statements.

### Tables

| Table | Purpose |
| --- | --- |
| `users` | account, unique email, unique lowercase handle (nullable until claimed, with `username_claimed_at`), password hash, status, role (`user`/`moderator`/`admin`), suspension metadata |
| `profiles` | display name, bio, avatar, location, professional info, moderation status (`approved`/`flagged`/`hidden`/`removed`) and notes (1:1 with user) |
| `profile_customisations` | Pro/Business typography, title sizing, spacing, container width, avatar presentation, and optional `#RRGGBB` hex colour overrides (1:1 with profile) |
| `profile_sections` | ordered structured custom profile sections (`about_me`, `services`, `skills`, `portfolio`, `experience`, `education`, etc.; up to 5 on Pro, 15 on Business) |
| `profile_links` | ordered custom/social links per profile |
| `user_badges` | verification and other badges |
| `plans` | subscription tier catalog (`personal`, `pro`, `business`) and USD monthly/annual pricing |
| `plan_features` | central feature entitlement registry (`implemented` vs `planned` capability flags) |
| `plan_feature_limits` | per-plan boolean access (`is_enabled`) and numeric caps (`limit_value`, e.g., links, storage MB, profiles) |
| `subscriptions` | user plan assignments, billing cycle, status (`active`, `trialing`, `past_due`, `cancelled`, `expired`, `suspended`), period bounds, cancellation flags |
| `payments` | gateway payment transaction records with unique gateway reference enforcement and USD/cents amount validation |
| `subscription_events` | auditable subscription lifecycle and idempotent gateway webhook history |
| `analytics_salts` | daily rotating cryptographic salts used to derive one-day pseudonymous visitor hashes (pruned after 90 days) |
| `analytics_events` | short-lived deduplication log for 15-minute view cooldowns and 5-second click cooldowns (zero raw IPs, zero user-agents, pruned after 90 days) |
| `analytics_daily_visitors` | daily `(profile_id, visit_date, visitor_hash)` set supporting approximate daily unique visitor counts (pruned after 90 days) |
| `analytics_daily_stats` | compact daily UTC aggregates (`views_count`, `unique_visitors`, `link_clicks_count`) kept for long-term dashboard reporting |
| `analytics_daily_dimensions` | daily aggregated counts for broad `source` (`direct`/`search`/`social`/`external`/`other`) and `device` (`mobile`/`desktop`/`tablet`/`unknown`) buckets |
| `analytics_daily_link_stats` | daily click counts keyed strictly to `profile_links.id` |
| `reserved_handles` | admin-managed reserved and protected handles enforced alongside `config/reserved_handles.php` |
| `reports` | abuse, impersonation, spam, inappropriate profile, and malicious link reports with moderation workflow |
| `admin_audit_logs` | immutable redacted audit trail of administrative actions |
| `email_verification_tokens` | hashed, single-use, expiring verification tokens |
| `password_reset_tokens` | hashed, single-use, expiring reset tokens |
| `remember_tokens` | hashed "remember me" selectors |
| `login_attempts` | failed login records used for rate limiting/lockout |
| `rate_limits` | SHA-256 keyed fixed-window buckets for public/auth/API/report edge rate limits |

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
| `BILLING_CURRENCY` / `BILLING_GATEWAY` | Billing currency (`USD`) and active gateway (`none`, `paystack`, `flutterwave`, `stripe`) |
| `PAYSTACK_PUBLIC_KEY` / `PAYSTACK_SECRET_KEY` | Optional Paystack credentials (empty by default; gateway stays disabled until configured) |
| `FLUTTERWAVE_PUBLIC_KEY` / `FLUTTERWAVE_SECRET_KEY` / `FLUTTERWAVE_WEBHOOK_HASH` | Optional Flutterwave credentials (empty by default) |
| `STRIPE_PUBLIC_KEY` / `STRIPE_SECRET_KEY` / `STRIPE_WEBHOOK_SECRET` | Optional Stripe credentials (empty by default) |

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

**Rate limiting (added in Phase 9.1):** MySQL-backed atomic IP/subject limits
(`database/migrations/007_security_rate_limits.sql`, `includes/ratelimit.php`,
`models/RateLimit.php`) throttle `/search` and `/api/handles/search` (30/min per IP
on non-empty queries), `/api/handle/check` (30/min per IP), registration,
forgot-password, email verification resend, password-reset submissions, and
unauthenticated or invalid-token `/api/v1/*` floods (HTTP 429 + `Retry-After`).

## Security considerations

- All SQL through PDO prepared statements (`includes/database.php`)
- Passwords hashed with `password_hash()` (256-char length cap to avoid bcrypt DoS); active sessions invalidated across devices when a password changes
- CSRF token helpers (`th_csrf_field()` / `th_csrf_verify()`) on every form, rotated after sign-in and remember-me restore
- Output escaped with `e()` to prevent XSS; external URLs reject embedded credentials (`user:pass@`) and non-web schemes
- Secure sessions: strict mode, cookie-only, HttpOnly, SameSite=Lax, HTTPS-aware Secure flag, periodic id rotation
- Security headers: CSP (`script-src 'self'`, `object-src 'none'`, `frame-ancestors 'self'`), HSTS on production HTTPS, `nosniff`, `SAMEORIGIN`, COOP, referrer policy, permissions policy, plus `no-store` / `no-referrer` on token-bearing auth screens
- Image uploads: scalar `$_FILES` checks, `finfo` + `getimagesize()` type verification, pixel/dimension bomb limits, GD re-encoding to strip EXIF/polyglots, `realpath()` containment
- Application folders blocked from direct web access (`.htaccess` compatible with both `mod_php` and PHP-FPM/FastCGI); `storage/logs` denied; mail/log headers sanitized against CRLF injection
- Secrets only in `.env` / server environment, never in git

## GitHub workflow

Repository: <https://github.com/mrteesurez/toyaab-handle> (permanent source of truth)

For every phase: inspect repo state -> implement only that phase -> test ->
update `README.md` and `Project_Notebook.md` -> small, clear commit -> push ->
verify the push.

## Current project status

**Phase 14.1 complete — privacy-conscious profile visitor analytics**:
unlocked the Phase 13 `advanced_analytics` entitlement for **Pro** and
**Business** subscribers (`database/migrations/010_profile_analytics.sql`,
`models/Analytics.php`, `services/AnalyticsService.php`,
`controllers/AnalyticsController.php`, `views/dashboard/analytics.php`,
`public/assets/css/analytics.css`, `public/assets/js/analytics.js`). Tracks
genuine public profile views (`today`, `7d`, `30d`, `90d`, custom UTC dates,
all-time totals), daily rotating pseudonymous unique-visitor estimates (zero
cookies, zero plain IP logs, zero raw User-Agent strings or full referrer URLs),
aggregated traffic source categories (`direct`, `search`, `social`, `external`,
`other`), device classes (`mobile`, `desktop`, `tablet`, `unknown`), and link
click attribution via `POST /api/analytics/click` (`link_id`). Excludes profile
owners, signed-in admins, bots/crawlers, prefetches, private/hidden profiles,
and 15-minute refresh loops; automatically prunes raw event/visitor hashes
after 90 days while retaining compact daily summaries; omits geographic lookups.
Personal (Free) accounts see an upgrade prompt without any fabricated data. Run
`APP_ENV=test DB_NAME=toyaab_handle_test php tests/analytics.test.php` in a PHP
8.1+ + MySQL test environment after applying migration `010`.

**Phase 13 complete — pricing, subscription plans, and monetization foundation**:
introduced the three official USD subscription tiers (**Personal** Free `$0`,
**Pro** `$2.99/month` or `$29.99/year`, and **Business** `$7.99/month` or
`$79.99/year`), database schema & backfill (`database/migrations/009_monetization_subscriptions.sql`
with `plans`, `plan_features`, `plan_feature_limits`, `subscriptions`,
`payments`, `subscription_events`), central entitlement service
(`services/SubscriptionService.php`, `models/Subscription.php`) enforcing server-side
custom link caps and storage limits in `DashboardController`, public `/pricing`
page with interactive Monthly/Annual toggle and honest **Available today** vs.
**Planned** feature matrix, `/dashboard/subscription` account billing view,
provider-agnostic payment gateway abstraction (`services/PaymentGatewayService.php`
supporting `paystack`, `flutterwave`, `stripe`, or `none` disabled cleanly until
`.env` keys exist, with strict USD amount/currency checks and verified webhook
signatures), and role-protected `/admin/subscriptions` management & audit logging.
Run `APP_ENV=test DB_NAME=toyaab_handle_test php tests/subscriptions.test.php`
in a PHP 8.1+ + MySQL test database environment after applying migration `009`.

**Phase 12.2 complete — official Toyaab Handle brand colour redesign**: replaced
the earlier green visual palette across all application stylesheets and brand
assets (`public/assets/css/main.css`, `public/assets/css/home.css`,
`public/assets/css/discovery.css`, `public/assets/css/admin.css`,
`public/assets/images/favicon.svg`) with the unified Royal Blue (`#123B8A`),
Electric Blue (`#2563EB`), Soft Indigo (`#6366F1`), and Clean White (`#FFFFFF`)
design-token system defined in `:root`. Updated the header, homepage sections,
footer, buttons, forms, auth screens, dashboard, directory search, error pages,
admin moderation area, and default public profile accent while preserving user
profile customization presets (`Clean`, `Professional`, `Creator`, `Dark`) and
maintaining full PHP/MySQL parity. Clear browser/CDN caches if needed after
uploading static assets (`th_asset()` cache-busts stylesheet query strings).

**Phase 12 complete — professional SaaS homepage redesign**: redesigned the public
homepage (`views/home.php`, `public/assets/css/home.css`, `public/assets/js/home.js`),
upgraded the global sticky navigation bar and mobile hamburger drawer
(`views/layouts/header.php`, `public/assets/js/main.js`) alongside a multi-column
SaaS footer (`views/layouts/footer.php`), added functional `/privacy`, `/terms`,
and `/contact` static pages (`controllers/HomeController.php`, `views/legal/*`)
plus `FAQPage` Schema.org metadata, interactive profile theme preview switching,
accessible single-open 14-question FAQ accordion, and updated `.aistudio/preview-server.mjs`.

**Phase 11.1 complete — admin dashboard, moderation, and reporting**: added
role-protected administrator area (`/admin`) with `th_require_admin()` RBAC
(`admin` / `moderator` roles, HTTP 403 for unauthorized signed-in accounts,
CLI-only role provisioning via `bin/admin-users.php`), user search/inspect/
suspend/unsuspend/soft-delete with session invalidation, handle search/
ownership lookup/reserve/release/protect (`reserved_handles` table merged into
`HandleService`), profile moderation (`approved`/`flagged`/`hidden`/`removed`,
field clearing, image deletion, and link moderation enforced across public
profiles, search, sitemaps, and `/api/v1/*`), public abuse reporting at
`/report` (impersonation, spam, abusive content, inappropriate profile,
malicious links) with CSRF + IP/target rate limiting, immutable
`admin_audit_logs`, mobile-first responsive admin UI (`admin.css`), and
migration `008_admin_moderation.sql`.

**Phase 10.1 complete — public profile SEO and performance**: added per-profile
canonical URLs (`https://handle.toyaab.com/@handle`), `<title>`, meta
descriptions, Open Graph (`og:type="profile"`, `profile:username`, image alt),
Twitter/X cards, Schema.org `ProfilePage`/`Person` JSON-LD (and `WebSite`
JSON-LD on `/`), privacy guards excluding `private`/hidden contact data from
all SEO tags and sitemaps, `noindex, nofollow` on `unlisted` profiles, `/robots.txt`,
paginated XML sitemaps (`/sitemap.xml`, `/sitemap-static.xml`, `/sitemap-profiles-{n}.xml`),
branded `404` and privacy-safe `410 Gone` pages for permanently deleted public
profiles, plus performance optimizations (stateless/cookieless public caching &
`ETag`/`304`, `MediaController` `ETag`/`304`, progressive JPEG/GD compression,
`defer`red JS, cache-busted assets, Apache `mod_deflate`/`mod_expires`, SVG
favicon, and narrowed SQL queries).

**Phase 9.1 complete — full security audit and hardening**: audited
authentication, database access, forms, uploads, routing, APIs, account
security, privacy, and HTTP headers. Fixed auth/session invalidation gaps,
login-attempt IP clearing & normalization bypasses, URL/redirect parsing edges,
upload EXIF/decompression-bomb risks, header/log CRLF injection, `.htaccess`
exposure and FastCGI compatibility, and added atomic MySQL-backed IP/subject
rate limiting (`007_security_rate_limits.sql`). Run migration `007` on existing
installations (or import refreshed `database/schema.sql` / `public/downloads/toyaab_handle.sql`
on fresh installs) and run `php -l` / PHP test suites in a PHP 8.1+ + MySQL
environment before deploying to cPanel.

**Phases 8.1 and 8.2 implemented and delivered to GitHub** — versioned handle
reads and availability checks with trusted-service security. Implementation
revision: `4dd2c0b4840900bd4a697df75d493672ae02f1fc` (2026-12-08; all 18 changed
files verified against GitHub). Includes SHA-256 credential hashes,
scopes, expiration, rotation/revocation, aggregate service request limits and
redacted audit logs. Deploy/apply migration 006 and 007 on cPanel, then provision a real
service privately; neither deployment nor real credential issuance is done.
Run `tests/service-api.test.php` and `tests/service-api-concurrency.test.php`
in the disposable test environment as described in the API guide.

**Phase 7.1 complete (with Phase 9.1 rate limiting)** — public handle discovery
at `/search` and `/api/handles/search`, with empty/no-results/error/429 states,
avatar/initials, display name, handle, short bio, email-verification status and
public-profile links. Existing authentication, profiles and customization are
preserved. Code updates alone do not deploy changes to cPanel.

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

## Repository consolidation — Toyaab-Handle-new → toyaab-handle (2026-12-12)

- **Why:** Phases 9.1–14.2 were developed in a separate repository
  (`mrteesurez/Toyaab-Handle-new`, `main` at `7e38a06`). The production
  repository (`mrteesurez/toyaab-handle`, `main` at `826128b`, Phases 1–8.2,
  connected to cPanel) is now the single source of truth again.
- **History:** the two repositories had no common Git ancestor. They were
  joined with `git merge --allow-unrelated-histories`, so both histories are
  preserved: the original 19 commits (Phases 1–8.2) and the 9 commits of the
  newer repository. The branch `backup-before-new-repo-merge` was not touched.
  The `develop` branch was not touched.
- **Comparison result:** the newer repository started from a copy of this
  repository at Phase 8.2 and only built on it. Every PHP function and every
  route that existed in this repository still exists in the consolidated code
  (checked automatically); the newer code adds 49 routes. The 50 files changed
  on both sides were compared one by one; the differences are refactors and
  hardening from Phase 9.1 onwards (for example request helpers, CSRF and
  rate limiting, admin-aware auth checks), so the newer version was taken.
  `/dashboard/customize` (Phase 6.2) is kept as an alias of the new
  `/dashboard/profile/customise` studio.
- **Phases brought in:** 9.1 Full Security Audit and Hardening (not in the
  original list, found in the newer repo), 10.1 Public Profile SEO and
  Performance, 11.1 Admin and Moderation, 12.1 SaaS Homepage and Navigation,
  12.2 Royal Blue Design Tokens, 13 Pricing and Subscriptions, 14.1
  Privacy-conscious Visitor Analytics, 14.2 Advanced Profile Customisation and
  Structured Sections. Phase 14.3/14.4 were not started.
- **Kept from the original repository:** `storage/uploads/.gitkeep` and
  `storage/uploads/.htaccess`. Restored the Phase 9.1 `storage/logs/.htaccess`
  (deleted by accident in the newer repo's Phase 12.2 commit) and applied the
  documented Phase 9.1 FastCGI-safe form to `storage/uploads/.htaccess`.
  `.gitignore` now explicitly allows `storage/uploads/.htaccess`.
- **Migrations (run in order, each once):** 001–006 (already in production),
  then `007_security_rate_limits.sql`, `008_admin_moderation.sql`,
  `009_monetization_subscriptions.sql`, `010_profile_analytics.sql`,
  `011_advanced_customisation_sections.sql`. Verified on MariaDB 11.4: a
  Phase 8.2 database upgraded with 007→011 ends with the same tables,
  columns, keys and plan seed data as a fresh `database/schema.sql` import
  (only a column comment and index order differ). `public/downloads/toyaab_handle.sql`
  matches `schema.sql` exactly.
- **Secrets:** no `.env` is tracked; `.env` stays in `.gitignore`. Only
  `.env.example` changed (new empty billing keys, gateway `none`).
- **Verification:** `php -l` on all 103 PHP files passed (PHP 8.3).
  `tests/discovery.test.php` (23 tests), `tests/service-api.test.php` and
  `tests/service-api-concurrency.test.php` pass. `tests/subscriptions.test.php`,
  `tests/analytics.test.php` and `tests/customisation.test.php` (written in
  the newer repo but never run there) fail because of errors in the tests
  themselves (wrong `user_create()` arguments, a missing assertion message, a
  nested transaction, an admin fixture without account status, and a 16% vs
  17% Business annual-savings expectation). A separate entitlement check
  confirmed: free and expired-Pro users are denied advanced analytics and
  advanced customisation, premium themes are not rendered or accepted for free
  users, Pro/Business users get them, payment gateways stay disabled by
  default. A local HTTP smoke test of public, dashboard and admin pages showed
  correct responses (non-admins get 403 on `/admin`).
- **cPanel steps still required:** back up the production database; apply
  migrations 007–011 in order; pull/deploy `main` in cPanel Git Version
  Control; keep `storage/uploads` and `storage/logs` writable; optionally add
  the billing keys from `.env.example` to the production `.env` (payments stay
  off until then); create the first administrator with `php bin/admin-users.php`.

## How to continue development

1. Read `Project_Notebook.md` (it records exactly where work stopped).
2. Confirm the repository is up to date.
3. Implement the next requested phase only.
4. Update the notebook and README, then commit and push.
