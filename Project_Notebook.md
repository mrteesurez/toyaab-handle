# Toyaab Handle Project Notebook

Permanent development journal. Update after every phase, significant fix,
architectural decision, database change, security fix or deployment change.

## Project Overview

Toyaab Handle is a standalone digital identity service. Users claim a unique
`@username` and get a public profile at `https://handle.toyaab.com/@username`.
Not a social network: no posts, feeds, likes, comments, followers or messaging.
Future (not yet implemented): integration with Toyaab Search, Toyaab Browser and
Toyaab Account.

## Current Status

- **Phase 1 (Foundation, architecture and project setup): COMPLETE**
- **Phase 2 (Database architecture and authentication system): COMPLETE**
- **Phase 3.1 (Handle claiming system): COMPLETE**
- **Phase 3.2 (User handle dashboard): COMPLETE**
- **Phase 6.2 (Basic profile customization): COMPLETE**
- **Phase 7.1 (Handle discovery): COMPLETE (rate limiting added in Phase 9.1)**
- **Phase 8.2 (Trusted-service API security): IMPLEMENTED; deployment/provisioning pending**
- **Phase 9.1 (Full Security Audit and Hardening): COMPLETE**
- **Phase 10.1 (Public Profile SEO and Performance): COMPLETE**
- **Phase 11.1 (Admin and Moderation System): COMPLETE**
- **Phases 12.1, 12.2, 13, 14.1, 14.2: COMPLETE** (see their sections below)
- **Repository consolidation (2026-12-12):** the separate `Toyaab-Handle-new`
  repository was merged into this production repository; see the last section.
- Added secure role-protected administrator area (`/admin/*`), user/handle/
  profile moderation, public abuse reporting (`/report`), DB-backed handle
  reservations/protections, immutable audit logging (`admin_audit_logs`), CLI
  role provisioning (`bin/admin-users.php`), and migration `008_admin_moderation.sql`.
  Local PHP/MySQL execution and GitHub remote push remain pending due to
  container environment constraints.

## Technology Stack

HTML5, CSS3, vanilla JavaScript, PHP 8.1+, MySQL via PDO, REST-style PHP API
(Phase 8). No framework, no Composer dependency, cPanel-friendly.

## Architecture

Single front controller (`public/index.php`) -> `includes/bootstrap.php` ->
regex router -> controller function -> view + shared layout.

```
public/        web root (index.php, .htaccess, assets)
config/        config.php - reads .env / server environment
includes/      bootstrap, errors, helpers, security, session, database, router, view
controllers/   HomeController, AuthController, ProfileController
models/        per-entity data access (Phase 2+)
services/      business logic (Phase 3+)
api/           REST endpoints (Phase 8)
views/         layouts/, home.php, auth/, profile/, errors/
storage/       uploads/ and logs/ (git-ignored, web-blocked)
database/      schema.sql + migrations/
```

## Database

Core schema created in Phase 2 (`users`, `profiles`, `profile_links`,
`user_badges`, `email_verification_tokens`, `password_reset_tokens`,
`remember_tokens`, `login_attempts`). Conventions: InnoDB, utf8mb4_unicode_ci, `BIGINT UNSIGNED` auto-increment keys,
`created_at`/`updated_at` on every table, lowercase usernames with a UNIQUE index.
Connection layer (`th_db()`, `th_query()`, `th_fetch()`, `th_fetch_all()`) is ready.

## Completed Phases

### Phase 1 - Foundation, Architecture and Project Setup

- **Date:** 2026-08-18
- **What was implemented**
  - Repository initialized (was empty) with the full lightweight PHP structure.
  - Application bootstrap (`includes/bootstrap.php`).
  - Configuration system reading `.env`/environment (`config/config.php`, `.env.example`).
  - PDO database connection layer with query helpers and an availability check.
  - Routing foundation (regex routes, dispatch, 404 handling).
  - Error handling foundation: warnings become exceptions, logged to
    `storage/logs/app.log`, neutral error page in production.
  - Security helper foundation: CSRF tokens, password hashing, secure random
    tokens, input cleaning, username/email validation, security headers.
  - Secure session handling with HttpOnly/SameSite cookies and id rotation.
  - Reusable layout (header/footer) + view renderer, global stylesheet with
    design tokens, progressive-enhancement JavaScript.
  - Homepage foundation with the "claim your handle" input (client-side hint only).
  - Authentication page placeholders (`/login`, `/register`) - no logic yet.
  - Public handle route placeholder `/@username` with format validation.
  - `/health` JSON endpoint (PHP version + database reachability).
  - Apache rewrites: `public/.htaccess` front controller, root `.htaccess`
    fallback that also blocks direct access to application folders.
  - `README.md` and this notebook.
- **Important files changed:** all files (initial commit).
- **Database changes:** none (placeholder schema + conventions only).
- **API changes:** `/health` only; the public API stays for Phase 8.
- **Security changes:** helper foundation, secure sessions, security headers,
  `.gitignore` for `.env`, `Deny from all` on `storage/logs`, folder blocking.
- **Testing performed:** `php -l` lint on every PHP file (all clean, PHP 8.4);
  built-in PHP server smoke test of `/`, `/login`, `/register`, `/@toheeb`,
  `/health`, an unknown path and a too-short handle - 200/200/200/200/200/404/404
  with no notices, warnings or fatal errors in the output or server log.
- **Problems discovered:**
  1. `th_config()` was called in `bootstrap.php` before `helpers.php` was loaded,
     causing "Call to undefined function th_config()" on every request.
  2. With no database configured, a naive PDO call would produce an uncaught
     exception on the homepage.
- **Problems fixed:**
  1. `helpers.php` is now required immediately after `errors.php`, before the
     config file is loaded. Verified by re-running the smoke tests.
  2. The database connection is lazy and `th_db_available()` catches failures,
     so Phase 1 runs cleanly without MySQL.
- **Commit:** `Phase 1: project foundation, architecture and setup` (see the
  GitHub Commits section), hash `fe6859957394252c485bd1e1bde77c946209246a`.
- **Current status:** complete and pushed to GitHub `main`.
- **Next recommended phase:** Phase 2 - Database and authentication.

### Phase 2 - Database Architecture and Authentication System

- **Date:** 2026-08-21
- **What was implemented**
  - *2.1 Database:* `users`, `profiles`, `profile_links`, `user_badges`,
    `email_verification_tokens`, `password_reset_tokens`, `remember_tokens`,
    `login_attempts`. InnoDB, utf8mb4_unicode_ci, `BIGINT UNSIGNED` keys,
    foreign keys with `ON DELETE CASCADE`, `created_at`/`updated_at` everywhere,
    UNIQUE index on lowercase `handle` and on `email`.
  - `database/schema.sql`, `database/migrations/001_create_core_schema.sql` and
    a single-file import `public/downloads/toyaab_handle.sql` for phpMyAdmin.
  - *2.2 Authentication:* `models/User.php`, `models/Token.php`,
    `models/LoginAttempt.php`; `services/AuthService.php` (registration with
    handle reservation, login with lockout, verification, password reset) and
    `services/MailService.php` (log / mail / smtp drivers).
  - `includes/auth.php`: session identity, remember-me cookie restore,
    `th_require_auth()` / `th_require_guest()` guards.
  - `includes/helpers.php`: `th_ip_binary()`, `th_set_cookie()`, `th_flash()`,
    `th_flash_input()`, `th_old()`, `th_db_configured()`.
  - `config/config.php` + `.env.example`: `auth` and `mail` sections.
  - `controllers/AuthController.php` (register, login, logout, forgot, reset,
    verify, resend) and `controllers/DashboardController.php`.
  - Views: `auth/register.php`, `auth/login.php`, `auth/forgot-password.php`,
    `auth/reset-password.php`, `auth/verify-email.php`, `dashboard/index.php`,
    `partials/flash.php`, plus dynamic navigation in `layouts/header.php`.
  - CSS for the new components: `panel-narrow`, `alert`, `field-error`, `hint`,
    `input-prefix`, `checkbox`, `detail-grid`, `nav-form`.
  - Routes registered in `public/index.php` for every auth path plus
    `/dashboard`.
- **Database changes:** full core schema created (see above); importable SQL
  file added under `public/downloads/`.
- **API changes:** none (public API still Phase 8).
- **Security changes:** password hashing with `password_hash()`, CSRF enforced
  on every POST form, hashed single-use expiring tokens, login rate limiting and
  temporary lockout by email + IP, session id rotation on login, HttpOnly
  remember-me cookie with hashed selector, neutral messages on forgot-password
  to avoid account enumeration, escaping on all output.
- **Testing performed:** `php -l` on every PHP file (PHP 8.4.19, all clean) and
  a built-in-server smoke test: `/` 200, `/health` 200, `/login` 200,
  `/register` 200, `/forgot-password` 200, `/reset-password` 200,
  `/verify-email` 200, `/dashboard` 302 -> `/login`, `/@toheeb` 200,
  unknown path 404, `POST /login` 302 with a flash error. No notices, warnings
  or fatals in the server log.
- **Problems discovered:** the auth code referenced helpers and config keys that
  did not exist yet (`th_ip_binary()`, `th_set_cookie()`, `th_flash()`,
  `th_db_configured()`, the `auth`/`mail` config blocks), and the new views used
  CSS classes with no styles.
- **Problems fixed:** all helpers and config sections added, stylesheet extended,
  routes registered, then re-linted and re-smoke-tested.
- **Current status:** complete and pushed to GitHub `main`.
- **Next recommended phase:** Phase 3 - handle claiming and username system.

### Phase 3.1 - Handle Claiming System

- **Date:** 2026-08-22
- **Goal:** let a registered user claim one unique `@handle`, with reserved
  words, live availability feedback and race-condition safety.
- **Database (migration `002_handle_claiming.sql`):** `users.username` and
  `users.username_display` are now NULLable (an account can exist before a
  handle is claimed) and `users.username_claimed_at` records the claim time.
  `database/schema.sql` and `public/downloads/toyaab_handle.sql` were refreshed
  to match, so a fresh cPanel import already includes the Phase 3 columns.
- **Rules (`services/HandleService.php`):** normalization (strip `@`/spaces,
  lowercase), format validation (3-30 chars, must start with a letter,
  `[a-z0-9_]`, no trailing `_`, no `__`), reserved-word check, availability
  lookup and `handle_claim()`.
- **Reserved handles (`config/reserved_handles.php`):** 80+ system routes,
  infrastructure paths and brand words, extendable through the
  `RESERVED_HANDLES` environment variable.
- **Race protection:** `user_claim_username()` performs a conditional UPDATE
  (`WHERE id = ? AND (username IS NULL OR username = '')`) and translates a
  MySQL duplicate-key error (SQLSTATE 23000) into a friendly "just claimed by
  someone else" message. The UNIQUE index is the real guarantee.
- **Endpoint:** `GET /api/handle/check?username=toheeb` returns
  `{ query, handle, display, valid, available, reserved, status, message, url }`.
  Status values: `invalid`, `reserved`, `unavailable`, `available`, `unknown`
  (503 when the database is unreachable). It never exposes account data.
- **UI:** `/claim` (auth + CSRF protected) with a prefixed input and live
  feedback; the homepage input uses the same debounced check; the header and
  dashboard now show "Claim your handle" when no handle exists.
- **Routing:** `/@username` now rejects reserved handles with a 404.
- **Testing:** `php -l` clean on all PHP files (PHP 8.4); smoke-tested `/`,
  `/health`, `/claim` (redirects to `/login` when signed out), `/@toheeb` (200),
  `/@admin` (404) and the JSON endpoint for available/reserved/invalid inputs.

### Phase 3.2 - User Handle Dashboard

- **Date:** 2026-09-08
- **Goal:** an authenticated, mobile-first dashboard focused purely on digital
  identity - no posts, followers, likes or messaging.
- **Data layer:** `models/Profile.php` (`profile_find_by_user()`,
  `profile_ensure()`, `profile_link_count()`) and `services/ProfileService.php`
  (`profile_completion()`, `profile_display_name()`, `profile_initials()`).
- **Completion scoring:** eight equally weighted checklist items (account,
  handle, verified email, display name, headline, bio, picture, at least one
  link) rendered as a percentage plus an actionable list; each unfinished item
  links to the screen that fixes it.
- **Controller:** `dashboard_context()` builds shared data once; four actions
  render overview, edit profile, handle settings and account settings.
- **Views:** `views/dashboard/index.php`, `profile.php`, `handle.php`,
  `account.php`, plus `partials/nav.php` (pill section nav) and
  `partials/handle-card.php` (the reusable `@handle` + public URL card with
  Copy link and View profile).
- **Low-bandwidth first:** no images, no web fonts, no JS framework. The avatar
  is a CSS circle with the user's initials; the layout is a single column that
  widens at 40rem. Copy-to-clipboard is ~40 lines of vanilla JS using
  `navigator.clipboard` with a `execCommand`/manual-select fallback so it still
  works on older Android browsers and non-HTTPS contexts.
- **Routes:** `/dashboard`, `/dashboard/profile`, `/dashboard/handle`,
  `/dashboard/account` (all behind `th_require_auth()`).
- **Testing:** `php -l` clean on all PHP files (PHP 8.4); smoke-tested `/`,
  `/health`, `/login`, `/@toheeb` (200) and all four dashboard routes
  (302 to `/login` when signed out).

### Phase 4 - profile creation and editing (complete)

- **Schema:** `database/migrations/003_profile_phase4.sql` adds `pronouns`,
  `professional_title`, `public_email`, `public_phone`, `show_email`,
  `show_phone`, `avatar_thumb_path`, `cover_thumb_path` and
  `completion_percent` to `profiles`. `database/schema.sql` (and the download
  copy) were regenerated to match, so a fresh install needs no migration.
- **Data layer:** `models/Profile.php` gained a whitelisted `profile_update()`
  (only `TH_PROFILE_FIELDS` can ever be written), image path writers and social
  link CRUD. Social links reuse the existing `profile_links` table with `icon`
  holding the platform key (`facebook`, `x`, `instagram`, `linkedin`, `github`,
  `youtube`, `tiktok`, `whatsapp`, `custom`).
- **Domain logic:** `services/ProfileService.php` validates the details form and
  the links form, normalises URLs (adds `https://`, rejects non-http schemes),
  saves images and recalculates the completion score after every write.
- **Uploads:** new `includes/upload.php`. Every upload is checked for the real
  MIME type with `finfo` plus `getimagesize()`, an allowed extension, and a size
  cap (2 MB avatar / 5 MB cover). Filenames are regenerated as 32 random hex
  characters with an extension derived from the sniffed MIME, so
  `avatar.php.jpg` can never survive. Files are written to `storage/uploads/`
  (outside the web root) with a hardened `.htaccess`, an optimised copy is
  produced with GD (512x512 avatar, 1600x500 cover) and failures degrade
  gracefully to a flash message.
- **Serving images:** `controllers/MediaController.php` streams uploads through
  `GET /media/(avatars|covers)/<file>` with a strict path whitelist, a fixed
  image content type and `nosniff`.
- **Editor UI:** `views/dashboard/profile.php` is now a real editor - completion
  bar, photo/cover upload and removal, identity fields, optional information
  (title, pronouns, location, website, contact email/phone with per-field
  visibility switches), the nine social link fields and the visibility choice.
  No field is required; blanks simply clear the value.
- **Privacy:** `public` and `unlisted` are the two exposed options plus a
  "list me in Toyaab Search" opt-in. Unlisted profiles stay reachable by direct
  URL - discovery is what gets switched off.
- **Completion:** ten equally weighted checklist items; the percentage is also
  stored on the row (`completion_percent`) for future search ranking.
- **Routes:** `POST /dashboard/profile`, `POST /dashboard/profile/image`,
  `POST /dashboard/profile/image/remove`, `GET /media/...` - all writes behind
  `th_require_auth()` + `th_verify_csrf_or_fail()`.
- **Testing:** `php -l` clean on all 44 PHP files (PHP 8.4).

## Current Phase

Phase 7.1 search implementation is complete; rate limiting is explicitly
pending. No other Phase 7 work or Toyaab Search Engine changes were made.

Phase 8.2 now adds authenticated versioned API access and service quotas;
the Phase 7 public/IP limiter remains pending, not silently implemented.

## Latest Changes

Phase 7.1 adds public-only handle discovery, shared HTML/JSON search logic,
bounded prepared prefix lookup, mobile-friendly results and privacy tests.
Phase 6.2 customization remains unchanged.

Latest phase: 8.2 service authentication, scoped v1 public-data reads,
hashed credential import/rotation/revocation, shared quotas and redacted logs.

## Bug Fixes

- Phase 1: fixed bootstrap load order (`helpers.php` before config).
- Phase 1: prevented a fatal error on pages when MySQL is not configured by
  making the PDO connection lazy and wrapping the health check in try/catch.
- Phase 2: added the missing helper functions and config keys the auth layer
  depended on; added the missing CSS for the new auth components.

## Important Decisions

1. **Procedural PHP with small `th_*` helpers** instead of a class/DI-heavy
   design - easier to read and maintain for a non-advanced PHP developer.
2. **`public/` as document root**, with a root `.htaccess` fallback for cPanel
   setups where the docroot cannot be changed.
3. **Configuration through `.env`/environment only** - no secrets in git.
4. **No Composer / no framework** - the app must run on plain cPanel hosting.
5. **Views rendered through `th_view()`** with one shared layout so every page
   gets consistent head metadata and escaping.
6. **Handle rules fixed early:** `^[a-zA-Z][a-zA-Z0-9_]{2,29}$` (3-30 chars),
   used by both the router and validation.
7. **Errors escalate:** PHP warnings/notices become exceptions so bugs surface
   during development instead of silently corrupting behaviour.

## API Documentation

- `GET /health` - JSON: `{ app, env, php, database, time }`. Development and
  deployment smoke check.
- `GET /api/handle/check?username=...` - JSON handle availability
  (`valid`, `available`, `reserved`, `status`, `message`, `url`).
- Public API (`/api/v1/...`) is deliberately deferred to Phase 8.

## Phase 5.1 - Public Profile Page (completed 2026-09-10)

- `/@username` now renders the real public identity page: cover, avatar (or
  initials), display name, handle, verification badge (email-verified
  accounts), pronouns, professional title, headline, bio, location, website,
  conditionally visible email/phone, social links, custom links, and
  share / copy-profile-URL controls.
- Identity only by design: no posts, comments, likes, followers, following or
  feeds.
- `profile_public_by_username()` joins users + profiles and returns only
  active, non-deleted accounts; suspended/deactivated/deleted accounts 404.
- Malformed, reserved, unknown and `private` handles all render the same
  branded 404 ("Handle not found") so no profile information leaks.
- `public` profiles are indexable; `unlisted` profiles stay reachable by
  direct URL and are served with `noindex, nofollow`.
- SEO/social: per-profile title, description, canonical URL and Open Graph /
  Twitter image metadata (cover or avatar when present).
- Performance: system fonts, no JavaScript libraries, cover image lazy-loaded;
  the page renders fully without JS (share/copy are progressive enhancement).
- Responsive layout for mobile, tablet and desktop; Toyaab-branded card
  design reusing the existing design tokens.

## Phase 6.1 - Profile Links (completed 2026-09-11)

- New Links manager at `/dashboard/links`: add, edit, delete, reorder
  (one-step up/down) and enable/disable any number of links (max 50).
- Each link carries a title, URL, optional icon (text glyph, no icon font)
  a visibility switch and an explicit display order.
- Migration `004_profile_links.sql` adds `is_social` to `profile_links`, so
  fixed social platform rows (Phase 4 editor) and free-form user links live
  side by side; legacy `custom` rows are backfilled as normal links.
- Data layer: every link query is prepared and scoped by `profile_id`, so a
  user can never read or change another user's links by guessing an id.
- URL safety: `profile_normalize_url()` strips control characters and
  zero-width tricks, blocks `javascript:`, `data:`, `vbscript:`, `file:`,
  `blob:` and other non-web schemes, and only stores `http`/`https`. Stored
  URLs are re-validated at render time, so nothing unsafe can survive in data.
- Stored XSS prevented by escaping every label and URL with `e()`; public
  links use `rel="noopener nofollow" target="_blank"`.
- Public profile renders enabled links as clean, mobile-first cards with the
  chosen glyph, title and host. Hidden links never render.
- Works fully without JavaScript (plain POST forms) for low-bandwidth users.
- Structure is ready for later phases: click counting (`click_count` already
  exists) and drag-and-drop reordering can be layered on the same endpoints.

### Phase 6.2 - Basic Profile Customization

- **Date:** 2026-09-15
- **Goal:** let users personalize their public profile with a small set of
  polished presets, without turning Toyaab Handle into a website builder.
- **Database (migration `005_profile_appearance.sql`):** five preset columns on
  `profiles` — `background_style`, `button_style`, `text_align`, `avatar_shape`,
  `card_style` — alongside the existing `theme`. Every column stores a short
  whitelisted key, never user-supplied HTML, CSS or colour values. Older rows
  with a discontinued `theme` are clamped to `default`.
- **Presets:** five themes (Toyaab Default, Clean, Professional, Creator, Dark),
  four background styles (plain, soft tint, gradient, subtle pattern), four
  button styles (rounded, pill, square, outline), two text alignments (left,
  center), three avatar shapes (circle, rounded square, square) and three link
  card styles (flat, outline, elevated).
- **Security:** the form only submits preset keys;
  `profile_validate_appearance()` re-checks every key against its whitelist
  before storing, so a tampered form can never inject a stray class. The public
  page maps keys to predefined CSS classes server-side — no custom HTML, CSS or
  JavaScript is ever stored or rendered. Column writes stay behind the
  `TH_PROFILE_FIELDS` whitelist.
- **UI:** new Customize screen at `/dashboard/customize` with a live preview
  that updates as presets are picked. Works without JavaScript (plain POST
  forms with radio buttons). Added to the dashboard navigation.
- **Public profile:** renders the chosen theme and style presets through
  predefined CSS classes only; the page stays fast and accessible (system fonts,
  no JS libraries, no extra requests).
- **Routes:** `GET /dashboard/customize`, `POST /dashboard/customize` — both
  behind `th_require_auth()` + CSRF.
- **Testing:** `php -l` clean on all PHP files (PHP 8.4).

## Security Notes

- PDO prepared statements only; `PDO::ATTR_EMULATE_PREPARES = false`.
- `th_hash_password()` / `th_verify_password()` wrap `password_hash()`.
- CSRF: `th_csrf_field()` in forms, `th_csrf_verify()` server-side (to be
  enforced on every POST form since Phase 2).
- Output escaping via `e()` everywhere user data is printed.
- Sessions: HttpOnly, SameSite=Lax, Secure on HTTPS, regenerated every 30 min.
- Headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`.
- `storage/logs` denied via `.htaccess`; uploads folder is not executable.
- Uploads (Phase 4): real MIME sniffing (`finfo` + `getimagesize`), extension
  whitelist, size caps, random filenames, extension derived from the sniffed
  MIME, stored outside the web root, `php_flag engine off` + `Require all
  denied` in `storage/uploads/.htaccess`, and served only through `/media/...`
  with a strict regex whitelist and `nosniff`.
- Profile writes use a column whitelist (`TH_PROFILE_FIELDS`), so form input can
  never reach an unexpected column.
- Rate limiting and further abuse protection: Phase 9.

## Deployment Notes

- Point the domain/subdomain document root at `public/`; otherwise the root
  `.htaccess` forwards requests into `public/`.
- Create `.env` on the server with `APP_DEBUG=false` and real DB credentials.
- `storage/uploads` and `storage/logs` must be writable (0775).
- Verify `https://handle.toyaab.com/health` after deploying.

## Known Issues

- Auth requires a configured database; without `.env` DB credentials the pages
  render but submissions report that the service is unavailable.
- Discovery now has 23 automated PHP tests against a disposable MariaDB
  database; historical phases still lack comprehensive automated coverage.
- The Lovable preview cannot execute PHP; run the app locally
  (`php -S localhost:8000 -t public`) or on cPanel. The PHP source is retained
  in `toyaab-handle/` in this workspace and maps to the GitHub repository root.
- Discovery has no request limiter: owner chose “Leave limits pending” on
  2026-12-07. Bounded results are not a replacement for automated-abuse control.
- No production cPanel deployment or live user database was tested or changed.

## Next Steps (Phase 5 backlog)

1. View counting and Toyaab Search indexing (`is_indexable`, `search_synced_at`).
2. Handle change history and rate limits.
3. Verification programme (the badge is currently an email-verified placeholder).

## GitHub Commits

| Date | Commit | Message |
| --- | --- | --- |
| 2026-08-18 | `fe68599` | Phase 1: project foundation, architecture and setup |
| 2026-08-18 | `a9ee4a4` | Docs: record Phase 1 commit hash |
| 2026-08-21 | `c0ef6e3` | Phase 2: database architecture and authentication system |
| 2026-08-22 | `c0d2fe2` | Phase 3.1: handle claiming system |
| 2026-08-22 | `b59e146` | Docs: record Phase 3.1 commit hash |
| 2026-09-08 | `8dd8a26` | Phase 3.2: user handle dashboard |
| 2026-09-08 | `8b77790` | Phase 4: profile creation and editing |
| 2026-09-10 | `4174fc8` | Phase 5.1: public profile page |
| 2026-09-11 | `2718be6` | Phase 6.1: profile links manager |
| 2026-09-15 | `6819503` | Phase 6.2: basic profile customization |
| 2026-09-15 | `6c14caf` | Docs: record Phase 6.2 commit hash |

## Phase 7.1 — Handle discovery (2026-12-07)

- **Status:** implemented and tested; rate limiting remains an explicit blocker
  to declaring the requested abuse protection complete.
- **Inspection baseline:** GitHub `main` at `6c14caf4228615f7655baaf96933d1db307b9f88`.
- **Features:** `/search` and `/api/handles/search`; accepts `toheeb`, `@toheeb`,
  `john`, `@john` and case-insensitive prefixes. Empty/no-results/invalid and
  temporary-unavailability states. Results include avatar or initials, display
  name, handle, 160-character bio excerpt, existing email-verification status
  and a clickable public-profile link. The page works without JavaScript.
- **Privacy/security:** data-layer `visibility=public`, active status,
  non-deleted account filters; reserved/malformed handles excluded. Explicit
  field projection and response allowlist avoid IDs, contacts, credentials and
  timestamps. Parameterized SQL and literal `_` escaping; 3–30-character
  prefixes, 10-result cap, no offset or total counts. Fresh no-store reads
  reflect visibility changes immediately. HTML output is escaped, avatar paths
  restricted to the media route, search pages/responses non-indexable.
- **Rate-limiting decision:** a MySQL-backed IP limiter was proposed; the owner
  explicitly selected “Leave limits pending.” No limiter, limiter table,
  session counter or fake 429 response was added. Automated enumeration remains
  possible through repeated requests. Agree on shared request limits before
  production hardening; review availability/profile paths in that later work.
- **Architecture:** `models/Discovery.php` provides bounded prepared prefix SQL;
  `services/DiscoveryService.php` validates/shapes results; HTML and JSON share
  `controllers/DiscoveryController.php`. New server-rendered view and a small
  token-based stylesheet. Shared header links to discovery; navigation wraps
  on narrow phones. Architecture rules recorded in `AGENTS.md`.
- **External search:** `is_indexable` remains the existing future external
  search opt-in, not internal public visibility. No Toyaab Search Engine code,
  indexer, sync, API keys or cross-service integration was changed.
- **Database:** no schema change or migration; existing username UNIQUE index
  supports prefix lookup. README clarifies fresh imports versus incremental
  upgrades and warns not to import destructive schema over production data.
- **Testing:** PHP 8.4.28 syntax checks passed for all 53 PHP files. All 23 PHP
  discovery tests passed against disposable MariaDB 11.4.13 data, including
  private/unlisted/suspended/deactivated/pending/deleted exclusions, normalization,
  underscore escaping, result cap, field privacy and visibility updates.
  Isolated HTTP/browser checks verified result-to-profile navigation, loaded
  avatar, 320px/375px mobile layouts, HTML/JSON empty/no-results/422 states,
  array input rejection, capped results despite pagination/limit parameters,
  no-store/noindex headers, and existing home/auth/dashboard/public profile
  behavior. No live user data was used.
- **Known pre-existing issues:** missing favicon in the PHP site; verification
  badge is only email verification. Neither was expanded in this phase.
- **Deployment:** upload the changed PHP files to cPanel; no migration required.
  Run a search/profile smoke check on the live installation after deployment.
  GitHub source delivery alone does not deploy the site.
- **GitHub commit information:** implementation commit
  `d3a0638faf0f33b5efc2a40d6019aa941057708d`, message `Phase 7.1: public
  handle discovery (rate limiting deferred)`. GitHub accepted the non-forced
  update of `main` to that revision; this documentation follow-up records it.
- **Next steps:** agree on request limits, then the next specifically requested
  task. Do not start other phases automatically.

## Phase 8.2 — Trusted-service API security (2026-12-07)

- **Status:** implemented and tested; real cPanel deployment, migration and
  service provisioning remain owner-side actions. No Toyaab Search project
  was connected or modified, and no production secret was generated.
- **Inspection baseline:** GitHub main `3e6d06bfb032241d6eb11f5f4ac5717ad0b917c8`.
  Phase 8.1 versioned endpoints were absent; the attached 8.1 brief was used
  to build the minimal read/availability prerequisite under the 8.2 guard.
  These are public-data endpoints requiring trusted-server credentials, not
  anonymous browser APIs. Existing discovery/claiming endpoints are unchanged.
- **API:** `GET /api/v1/handles/{username}` (`handles:read`) and
  `GET /api/v1/handles/check?username=...` (`handles:availability`). Strict JSON
  responses, narrow public field allowlist, standard 400/401/403/404/405/422/
  429/503 errors, no session cookie or browser CORS, HTTPS enforcement and
  no-store/noindex headers. Lookup excludes hidden/inactive/deleted accounts
  and external search opt-outs. Verification remains email verification only.
- **Credentials:** SHA-256 hashes of externally generated 256-bit shared
  secrets; public random selectors; explicit scopes, bounded expiry, immediate
  credential/service revocation and transactional rotation with optional
  bounded grace. Service-row locking prevents rotation from increasing quota.
  Owner-only CLI stdin import returns only the public selector; it never
  generates, prints or commits a real secret. Old secret reuse is rejected.
- **Rate limits:** owner approved custom MySQL service limits on 2026-12-07.
  Default 60 requests per UTC minute, aggregating every key/operation for the
  service; denied/not-found authenticated requests also consume quota. Atomic
  row locks enforce concurrent request counts, 429 includes Retry-After, and
  database failure fails closed. Fixed windows permit boundary bursts; this
  does not limit invalid-token/anonymous traffic or replace edge protection.
  The separate Phase 7 public/IP limiter remains explicitly pending.
- **Audit:** records request ID, internal service/credential IDs, operation,
  response status and duration only; no secrets, headers, IPs, handle queries,
  URLs, bodies or response payloads. Audit-store failure returns 503 rather
  than an unlogged successful read. CLI purge removes up to 10000 rows older
  than 30 days; the cPanel cron job is documented, not installed.
- **Schema:** migration `006_service_api.sql` adds `api_services`,
  `api_credentials`, `api_rate_windows`, `api_request_logs`. No credentials or
  service accounts are seeded. Fresh schema and downloadable SQL updated
  identically. Existing deployments apply only 006 once, never reimport the
  destructive full schema. Back up before applying on hosting.
- **Architecture:** separate `api/v1.php` session-free bootstrap,
  `ServiceApiController`, `ServiceCredentialService`, `models/ServiceApi.php`,
  owner-only `bin/service-credentials.php`. Apache bearer-header forwarding
  added; root fallback also blocks CLI/tests/docs paths. Decisions recorded
  in root and standalone `AGENTS.md`.
- **Testing:** 33 API security assertions, one independent-process concurrency
  test and all 23 discovery regressions passed on disposable MariaDB 11.4.13.
  Syntax checks passed for all 60 PHP files with PHP 8.4.28. Incremental 006
  and fresh schema imports tested; schema/download hashes match. Real isolated
  HTTP checks exercised CLI import -> authenticated read -> rotation ->
  revocation, hidden/opt-out exclusions, JSON/headers, HTTPS/forwarded-header
  rejection, scopes and availability input, 401/405 responses, 3 allowed / 5
  limited concurrent HTTP requests and existing profile/discovery/auth pages.
  Independent PHP worker test used eight separate database connections and
  confirmed 3 admitted / 5 rate-limited. Test tokens remained private and
  disposable. Existing Lovable routing test also passed.
- **Fix during testing:** API bootstrap initially missed the shared input
  helper dependency; corrected by loading security helpers before the handler,
  then reran all affected tests successfully.
- **Known limitations:** no live HTTPS/cPanel/PHP-FPM forwarding test, actual
  service secret issuance, host log configuration or scheduled retention.
  Invalid-token flooding and deferred public discovery/IP limits require
  separate hosting/abuse controls. No mTLS, request signing or replay nonce is
  introduced; bearer credentials rely on TLS and prompt revocation if leaked.
- **Documentation:** `docs/SERVICE_API.md` covers private provisioning,
  rotation/revocation, scopes, rate windows, retention, errors and a Toyaab
  Search server-side PHP call example; no frontend secret or integration.
- **GitHub delivery (2026-12-08):** Phases 8.1 and 8.2 delivered together in
  implementation revision `4dd2c0b4840900bd4a697df75d493672ae02f1fc`, message
  `Phases 8.1 and 8.2: versioned handle API and trusted-service security`.
  GitHub accepted the non-forced update to `main`; all 18 changed files were
  downloaded from that revision and verified byte-for-byte against local source.
  No existing repository files were removed. PHP syntax checks passed again
  before delivery. A documentation follow-up records this verified revision.
- **Next:** deploy 006 and verify hosting safeguards, privately provision a
  service when requested, then the next explicitly requested task. Do not
  silently connect Search or implement the deferred public limiter.

## Phase 9.1 — Full Security Audit and Hardening (2026-12-08)

- **Status:** code and schema hardening complete locally; live PHP syntax/suite
  verification pending in a PHP 8.1+ / MySQL environment (container lacked `php`
  and `mysql`), and GitHub remote push outcome is recorded separately after
  commit.
- **Inspection baseline:** GitHub `main` at `826128b` (*Docs: record verified
  Phase 8.1 and 8.2 GitHub delivery*).
- **Authentication & session hardening:**
  - Enabled strict session settings (`session.use_strict_mode=1`,
    `session.use_only_cookies=1`, `session.use_trans_sid=0`,
    `session.cookie_httponly=1`) and switched `th_session_start()`'s cookie
    `secure` flag to `th_is_https()` (fixing `'HTTPS=off'` misdetection).
  - Bound sessions with `_auth_sig` (`hash('sha256', $user['password_hash'])`)
    so password resets invalidate existing PHP sessions across all devices;
    enforced `th_user_is_auth_eligible()` across session restore and remember-me
    restore; rejected `deactivated` accounts explicitly in `auth_login()`.
  - Hardened remember-me restoration (`remember_lookup()` format validation,
    cookie clearing on invalid/ineligible accounts, token + session + CSRF
    rotation on restore).
  - Added 256-character password upper bound (`TH_PASSWORD_MAX`) to avoid bcrypt
    CPU exhaustion; validated 64-hex token shape before DB lookups in email
    verification and password reset; guarded `user_mark_email_verified()` with
    `deleted_at IS NULL AND status <> 'suspended'`.
  - Fixed `LoginAttempt.php`: normalized `@` prefix consistently with handle
    login lookups, separated per-identifier (`5`) vs per-IP (`20`) counters,
    and restricted `login_attempt_clear()` to `identifier = ?` only (preventing
    an attacker from clearing IP brute-force history via their own login).
- **Rate limiting & abuse protection:**
  - Added `database/migrations/007_security_rate_limits.sql` (and updated
    `database/schema.sql` + `public/downloads/toyaab_handle.sql` identically)
    with SHA-256 bucketed `rate_limits` table (`rate_limit_consume`,
    `rate_limit_blocked`, `th_rate_limit`, `th_rate_limit_blocked`) using
    `REMOTE_ADDR` only, atomic `FOR UPDATE` transactions, opportunistic bucket
    pruning, and graceful `42S02` fallback prior to running migration 007.
  - Applied IP/subject limits to `POST /register`, `POST /forgot-password`
    (preserving neutral non-enumerating response), `POST /reset-password`,
    `POST /verify-email/resend` (preserving neutral response),
    `GET /api/handle/check`, non-empty `GET /search` & `GET /api/handles/search`,
    and unauthenticated/invalid-token `api/v1.php` requests (blocking repeated
    401 brute-forcing before credential lookup or `api_request_logs` growth).
- **Forms, routing, URLs, uploads, headers & infrastructure:**
  - Added scalar coercion helpers (`th_str`, `th_get_str`, `th_post_str`),
    filtered `th_flash_input()` to scalar values excluding `_csrf`, and improved
    POST-only CSRF redirect targets (`th_csrf_redirect_target()`) and oversized
    POST detection (`CONTENT_LENGTH > post_max_size`).
  - Fixed scheme-relative `parse_url()` misparsing on `//api/v1/...` and
    `//login` in `public/index.php` and `th_request_path()`; hardened
    `th_redirect()` against CRLF injection and open redirects.
  - Sanitized CRLF/null bytes in `th_log()` and `th_mail_send()`.
  - Hardened `includes/upload.php`: scalar `$_FILES` shape check, `IMAGETYPE_*`
    vs sniffed `finfo` verification, decompression-bomb pixel/dimension caps
    (`8000`px / `25M`px), `realpath()` containment in `th_upload_path()`, and
    replacing raw non-GIF uploads with GD re-encoded copies to strip EXIF and
    polyglot payloads.
  - Rejected `user:pass@host` credentials in `profile_normalize_url()` and
    re-validated stored URLs during dashboard/public rendering.
  - Added CSP (`script-src 'self'`, `object-src 'none'`, `frame-ancestors 'self'`),
    COOP, `X-Permitted-Cross-Domain-Policies`, production-HTTPS HSTS,
    `th_no_store_headers()` on auth/dashboard routes (`no-referrer` +
    `noindex, nofollow` on token routes), moved `views/dashboard/links.php` delete
    confirmation from inline JS to `data-confirm` in `public/assets/js/main.js`,
    and gated `env`/`php` in `/health` plus `mail.log` hint behind `app.debug`.
  - Blocked direct access to `api/v1.php` and root dotfiles/backups/logs in
    `.htaccess`; created `storage/logs/.htaccess`; wrapped `php_flag engine off`
    in `<IfModule mod_php*.c>` for FastCGI/PHP-FPM cPanel compatibility.
- **Known gaps & next:** run `php -l` across all `.php` files and execute
  `tests/discovery.test.php`, `tests/service-api.test.php`, and
  `tests/service-api-concurrency.test.php` on PHP 8.1+ + MariaDB/MySQL `_test`
  DB before deploying; apply `007_security_rate_limits.sql` on existing servers.

## Phase 10.1 — Public Profile SEO and Performance (2026-12-09)

- **Status:** implemented locally; PHP lint/test execution and GitHub push
  pending environment with PHP/MySQL and GitHub credentials (`.git` was removed
  by workspace snapshot, and `storage/logs/.htaccess` + `storage/uploads/.htaccess`
  were restored).
- **Public Profile SEO (`services/ProfileService.php`, `controllers/ProfileController.php`, `views/layouts/header.php`):**
  - Canonical URLs normalized to lowercase handle (`https://handle.toyaab.com/@handle`),
    plus branded `<title>`, 160-character public-only meta descriptions (`th_truncate()`),
    Open Graph (`og:site_name`, `og:type="profile"`, `profile:username`, `og:image:alt`),
    Twitter/X cards (`summary_large_image` when cover image exists, `summary` otherwise),
    and Schema.org `ProfilePage` -> `Person` JSON-LD safely escaped against `</script>`
    breakouts.
  - Added `WebSite` + `SearchAction` JSON-LD and canonical metadata to `HomeController::home_index()`.
  - Strictly excludes private profiles, hidden emails/phones (`show_email`/`show_phone`),
    and inactive/deleted account details from metadata and JSON-LD; `unlisted`
    profiles return `noindex, nofollow` (meta + `X-Robots-Tag`) and omit JSON-LD.
- **Crawler & Status Architecture (`controllers/SeoController.php`, `models/Profile.php`, `views/errors/404.php`, `views/errors/410.php`):**
  - Added `GET /robots.txt` blocking `/dashboard`, `/claim`, auth/recovery routes,
    `/search`, `/api/`, `/health`, and `/downloads/`, while advertising `/sitemap.xml`.
  - Added paginated XML sitemap architecture (`/sitemap.xml` index ->
    `/sitemap-static.xml` + `/sitemap-profiles-{page}.xml` at 1,000 handles/page),
    listing only `status='active'`, `deleted_at IS NULL`, non-reserved,
    `visibility='public'`, `is_indexable=1` handles with `<lastmod>`.
  - Added `profile_lookup_public_or_gone()` and `th_gone()` (`views/errors/410.php`):
    permanently deleted non-private handles return privacy-safe HTTP `410 Gone`
    (`noindex, nofollow`, zero user details leaked); previously `private`,
    suspended, deactivated, pending, reserved, malformed, or unknown handles return
    branded HTTP `404` (`views/errors/404.php`).
- **Performance & Low-Bandwidth Optimization:**
  - Marked SEO routes and cookieless `GET /` / `/@username` requests with
    `TH_STATELESS_REQUEST` in `public/index.php` so PHP skips `session_start()`
    overhead for anonymous visitors and crawlers, enabling `Cache-Control: public, max-age=300`
    + `ETag` / `Last-Modified` / `304 Not Modified` (`th_public_cache_headers()`).
  - Added `ETag`, `Last-Modified`, and `304 Not Modified` to `MediaController::media_show()`.
  - Narrowed SQL queries in `models/Profile.php` (`profile_public_by_username`,
    `profile_visible_links` filtering disabled links in SQL instead of PHP).
  - Optimized GD uploads (`includes/upload.php`: `400x400` avatar, `1440x450` cover,
    progressive JPEG interlacing, PNG compression 7, WebP 80), added explicit
    image dimensions + `decoding="async"` + `fetchpriority="high"` in `views/profile/public.php`,
    added `public/assets/images/favicon.svg` (stopping missing-favicon 404 PHP hits),
    added `th_asset()` cache-busting, `defer`red `main.js` with early DOM guards,
    deduplicated `main.css` with `aspect-ratio`, `content-visibility: auto`, and
    `prefers-reduced-motion`, and enabled `mod_deflate` + 1-year `mod_expires`/`mod_headers`
    caching in `public/.htaccess`.
- **Database changes:** none (reuses existing `idx_profiles_visibility`,
  `idx_users_status`, `idx_users_deleted_at`, and `uq_users_username` indexes).

## Phase 11.1 — Admin and Moderation System (2026-12-09)

- **Status:** implemented locally; PHP lint/test execution, migration `008`
  application on MySQL, and GitHub remote push pending an environment with
  PHP/MySQL and GitHub credentials.
- **Database (`database/migrations/008_admin_moderation.sql`, `database/schema.sql`, `public/downloads/toyaab_handle.sql`, `database/README.md`):**
  - Added `users.role` (`user`/`moderator`/`admin`, default `user`) plus
    `suspended_at`, `suspended_reason`, `suspended_by` columns.
  - Added `profiles.moderation_status` (`approved`/`flagged`/`hidden`/`removed`,
    default `approved`), `moderation_note`, `moderated_by`, `moderated_at`.
  - Added `reserved_handles` (`handle`, `is_protected`, `reason`, `reserved_by`)
    merged into `HandleService::th_reserved_handles()` and `handle_db_reserved_map()`.
  - Added `reports` (`impersonation`, `spam`, `abusive_content`,
    `inappropriate_profile`, `malicious_links` + `open`/`reviewing`/`resolved`/`dismissed`
    workflow) and immutable `admin_audit_logs` (`admin_user_id`, `action`,
    `target_type`, `target_id`, `target_identifier`, redacted JSON `details`,
    `ip_address`).
- **RBAC & Security (`includes/auth.php`, `includes/router.php`, `bin/admin-users.php`, `views/errors/403.php`, `views/layouts/header.php`):**
  - Added `th_is_admin()`, `th_is_full_admin()`, and `th_require_admin()`.
    Every `/admin*` GET and POST route verifies active eligible account status
    plus `admin`/`moderator` role, emits `no-store`/`no-referrer`/`noindex`
    headers, redirects guests to `/login`, and returns HTTP `403` (`403.php`)
    for signed-in non-admin accounts. Full account deletion is restricted to
    `admin` role (`th_require_admin(true)`).
  - `/admin` header navigation is rendered only when `th_is_admin($thUser)` is
    true; self-suspension and self-deletion are blocked.
  - Added CLI-only `bin/admin-users.php` (`list`, `grant`, `revoke`) so no
    default admin credentials or web backdoors exist.
  - Added `/admin` and `/report` to `SeoController::seo_robots_txt()` Disallow list.
- **Admin Features (`models/Admin.php`, `services/AdminService.php`, `controllers/AdminController.php`, `views/admin/*.php`, `public/assets/css/admin.css`):**
  - **Users:** search by ID/name/email/handle + status/role filters, inspect
    account details (`password_hash` never projected), suspend (revoking active
    sessions & remember-me tokens), unsuspend, and soft-delete (full admins).
  - **Handles:** search claimed and DB-reserved handles, inspect exact handle
    ownership & protection status, reserve a handle, mark a handle as protected,
    and release handles cleanly from user ownership or DB reservation.
  - **Profiles:** search & filter by moderation status, inspect hidden/flagged
    profiles inside admin, update moderation visibility (`hidden`/`removed`
    profiles are excluded from public `/@username`, `/search`, sitemaps, and
    `/api/v1/*`, and notify the owner on `/dashboard`), selectively clear
    offending profile fields, delete avatar/cover images, and hide/show/delete
    individual links.
  - **Reports:** filterable moderation queue (`/admin/reports`), review screen
    with direct report resolution and optional immediate flag/hide/suspend
    enforcement action.
  - **Audit Log:** searchable, paginated log viewer (`/admin/logs`) recording
    all account, handle, profile, and report moderation mutations with redacted context.
- **Public Reporting (`models/Report.php`, `services/ReportService.php`, `controllers/ReportController.php`, `views/report/form.php`, `views/profile/public.php`):**
  - Added `GET /report`, `GET /@username/report`, and `POST /report`, plus a
    subtle `Report profile` link in the public profile footer.
  - Enforces CSRF validation, IP (`5/15m`) and per-target (`3/1h`) rate limits,
    strict category enum validation, and neutral responses that never leak
    private/pending/suspended profile existence.

---

## Phase 12 — Professional SaaS Homepage Redesign (2026-12-09)

- **Shared Navigation & Footer (`views/layouts/header.php`, `views/layouts/footer.php`, `public/assets/css/main.css`, `public/assets/js/main.js`):**
  - Replaced the basic flex header with a sticky 3-zone SaaS top bar (`Home`, `Features`, `How It Works`, `FAQ`, `Directory`, `Login`, `Create Your Handle` for guests; preserved `@handle`, `Dashboard`, conditional `Admin` when `th_is_admin($thUser)`, and `Sign out` for signed-in users).
  - Added an accessible mobile hamburger toggle (`#mobile-nav-toggle`), backdrop, and slide-down drawer (`#mobile-nav-drawer`) with Escape/backdrop/link-click/resize dismissal in `main.js`.
  - Added `.site-main-wide` modifier for full-bleed homepage sections while preserving existing container width on auth, dashboard, discovery, profile, and admin pages.
  - Replaced the two-line footer with a responsive 4-column SaaS footer (`Brand`, `Product`, `Account`, `Support & Legal`) containing only working internal routes.
- **SaaS Public Homepage (`views/home.php`, `public/assets/css/home.css`, `public/assets/js/home.js`, `controllers/HomeController.php`):**
  - Built Sections A–I: Hero (with embedded live `@handle` availability checker + illustrative UI profile preview mockup), Trust comparison (`Why Toyaab Handle`), 8-card Key Features grid with clean inline stroke SVG icons, 3-step `How It Works`, 7-segment `Who Is It For?` audience cards, Interactive 5-theme Profile Preview Showcase (`Default`, `Clean`, `Professional`, `Creator`, `Dark`) powered by `home.js` and real `.identity` preset tokens, `Privacy & Safety` control pillars, accessible single-open 14-question FAQ accordion with `FAQPage` JSON-LD + progressive `.has-js` fallback, and high-contrast Final CTA.
  - Excluded monetization/pricing features cleanly so Phase 13 monetization can be added later without rework.
- **Static Legal & Support Pages (`controllers/HomeController.php`, `controllers/SeoController.php`, `public/index.php`, `views/legal/*`, `views/auth/register.php`):**
  - Added stateless routes and views for `/privacy`, `/terms`, and `/contact`, included them in `/sitemap-static.xml`, and linked `/terms` and `/privacy` from the registration consent checkbox.
- **Preview & Verification (`/.aistudio/preview-server.mjs`):**
  - Synchronized the AI Studio Node preview server on port `3000` with the upgraded header, mobile drawer, redesigned homepage, footer, `/privacy`, `/terms`, and `/contact`.
  - Verified JavaScript syntax (`node --check`), PHP view/controller CSP & balanced tag hygiene, and HTTP 200 checks across 13 live preview endpoints. Note: `php` / `mysql` binaries, headless Chromium/Playwright, and `.git` / GitHub PAT are not present in this sandbox container.

---

## Phase 12.2 — Official Brand Colour Redesign (2026-12-09)

- **Central Design Token Architecture (`public/assets/css/main.css`):**
  - Replaced legacy emerald-green hex values with centralized `:root` CSS custom properties consumed across all stylesheets (`main.css`, `home.css`, `discovery.css`, `admin.css`), keeping existing semantic aliases (`--brand`, `--ink`, `--surface`, `--line`) mapped cleanly to the new palette:
    - Primary Brand: `--color-primary` (`#123B8A` Deep Royal Blue), `--color-primary-hover` (`#0F3275`), `--color-accent` (`#2563EB` Electric Blue), `--color-accent-hover` (`#1D4ED8`), `--color-secondary` (`#6366F1` Soft Indigo).
    - Surfaces & Backgrounds: `--color-background` (`#FFFFFF`), `--color-surface` (`#F8FAFC`), `--color-surface-blue` (`#EFF6FF`), `--color-surface-indigo` (`#EEF2FF`).
    - Typography & Borders: `--color-heading` (`#101828`), `--color-text` (`#344054`), `--color-muted` (`#64748B`), `--color-border` (`#E2E8F0`), `--color-border-blue` (`#DBEAFE`).
    - Status Tokens: Success (`#16A34A` / `#F0FDF4`), Warning (`#F59E0B` / `#FFFBEB`), Danger (`#DC2626` / `#FEF2F2`).
- **Updated Surfaces & Components:**
  - **Header & Navigation:** White translucent sticky top bar (`rgba(255, 255, 255, .96)`), Deep Royal Blue `@` mark and brand accent, `#101828` nav links with `#2563EB` hover/active states, Electric Blue primary CTA, and matching mobile drawer.
  - **SaaS Homepage (`public/assets/css/home.css`):** Hero H1 in Deep Royal Blue `#123B8A` with restrained Soft Indigo/Electric Blue background glow; Clean White cards across alternating Pale Blue (`#EFF6FF`) and Soft Gray (`#F8FAFC`) section bands; alternating Electric Blue and Soft Indigo feature icon tiles; `#2563EB` interactive Showcase tabs; and a Deep Royal Blue-to-Electric Blue Final CTA band with white CTA contrast.
  - **Footer:** Deep Royal Blue (`#123B8A`) footer background, white headings, Ice Blue (`#DBEAFE`) tagline, and accessible `#EFF6FF` navigation links highlighting cleanly in `#2563EB` on hover.
  - **Auth, Dashboard, Discovery, Legal & Error Views (`main.css`, `discovery.css`, `admin.css`):** Clean White panels/cards over `#F8FAFC`, Electric Blue primary buttons and progress bars, Pale Blue / Royal Blue secondary buttons and active dashboard tabs, WCAG-accessible Success Green / Warning Amber / Danger Red moderation badges and alerts.
  - **Public Profiles & Preserved Customisation:** Updated `.identity.theme-default` accent to `#2563EB` and ensured `.identity-card`, `.identity-avatar`, `.identity-badge`, `.social-chip`, and `.identity-link` consume `--p-*` variables cleanly so existing user-selectable presets (`clean`, `professional`, `creator`, `dark`) retain their intended look without breaking contrast.
  - **Favicon (`public/assets/images/favicon.svg`):** Updated brand mark fill to a Deep Royal Blue (`#123B8A`) to Electric Blue (`#2563EB`) linear gradient.
- **Verification & Deployment Notes:**
  - Verified zero leftover legacy green hex codes across `public/`, `views/`, and `.aistudio/`, balanced CSS braces/syntax across all 4 stylesheets, computed WCAG contrast ratios (`10.40:1` hero H1, `5.17:1` primary CTA, `9.56:1` secondary CTA and footer links), and confirmed live HTTP responses on the Node preview server across 17 HTML, CSS, SVG, and error routes.
  - No PHP controllers, database schemas, authentication logic, API routes, privacy controls, or user-customisation choices were altered. Note: `php`, `mysql`, headless Chromium, and `.git`/GitHub credentials are unavailable in this sandbox container, so visual inspection in a real browser and Git commit/push (`git commit` -> `git push`) should be run in the connected environment. On cPanel deployment, clear CDN/browser cache if needed (`th_asset()` handles automatic `filemtime` cache-busting on PHP routes).

---

## Phase 13 — Pricing, Subscription Plans & Monetization (2026-12-09)

- **Official USD Subscription Plans & Honest Capability Separation:**
  - **Personal (`personal` — Free forever, `$0.00/mo`, `$0.00/yr`):** 1 unique `@username`, 1 profile, full bio & profile details, avatar & cover uploads (`10 MB` storage cap), 8 social platforms + up to `50` custom links, 5 core themes & presets, and privacy/indexing controls (`Available today`).
  - **Pro (`pro` — Paid, `$2.99/mo`, `$29.99/yr`, saving `$5.89` / `16%`):** Higher live limits (`200` custom links, `100 MB` storage) plus server-mapped `planned` entitlements (`advanced_customisation`, `max_profile_sections` = 10, `advanced_analytics`, `custom_seo`, `custom_domain`, `brand_removal`) surfaced transparently as `Planned` on `/pricing` and `/dashboard/subscription` (never advertised as functioning today).
  - **Business (`business` — Paid, `$7.99/mo`, `$79.99/yr`, saving `$15.89` / `16%`):** Higher live limits (`500` custom links, `500 MB` storage) plus Business `planned` entitlements (`max_profiles` = 10, `team_profiles`, `centralised_management`, `lead_capture_forms`, `business_branding`, `max_profile_sections` = 15).
- **Database Schema & Non-Destructive Backfill (`database/migrations/009_monetization_subscriptions.sql`, `database/schema.sql`, `public/downloads/toyaab_handle.sql`):**
  - Added 6 relational tables: `plans`, `plan_features`, `plan_feature_limits`, `subscriptions`, `payments` (`uq_payments_gateway_ref`), and `subscription_events` (`uq_sub_events_gateway_event`).
  - Seeded the 3 USD plans, 18 feature keys (`availability_status = 'available_today' | 'planned'`), and per-plan caps, and non-destructively backfilled existing users onto active `Personal` subscriptions without downgrading or duplicating prior records.
  - Updated `models/User.php` (`user_create()`) so new accounts automatically receive an active `Personal` subscription + `subscription_created` event (safely degrading if migration 009 has not been applied yet).
- **Central Entitlement Engine & Gateway Abstraction (`models/Subscription.php`, `services/SubscriptionService.php`, `services/PaymentGatewayService.php`):**
  - Added `th_user_subscription()`, `th_user_plan()`, `th_user_has_feature()`, `th_user_feature_limit()`, `th_user_can_create_profile()`, `th_user_storage_limit_mb()`, `th_user_storage_usage_bytes()`, `th_user_within_storage_limit()`, `th_user_upgrade_required()`, and `th_user_upgrade_prompt()`.
  - Updated `controllers/DashboardController.php` to display plan/usage allowances in `dashboard_context()` and enforce server-side storage limits on avatar/cover uploads plus `max_custom_links` on adding custom links.
  - Added provider-agnostic `PaymentGatewayService` (`none`, `paystack`, `flutterwave`, `stripe`) requiring live credentials in `.env` (`payment_gateway_is_configured()`), strict checkout URL host validation, server-side gateway verification calls, exact USD amount/currency & user-ownership validation before upgrading, atomic idempotent transaction commits, timing-safe webhook signature checks (`HMAC-SHA512`, constant-time `verif-hash`, timestamped `Stripe-Signature`), automatic downgrade-to-Personal on paid expiry, cancellation at period end, and zero card data or gateway secrets in the repo (`/.env.example`, `/config/config.php`).
- **Public Pricing Page, Dashboard Billing & Admin Controls:**
  - **Public Pricing (`controllers/SubscriptionController.php`, `views/pricing.php`, `public/assets/css/pricing.css`, `public/assets/js/pricing.js`):** Responsive Phase 12.2 Royal/Electric Blue/White `/pricing` page with `SoftwareApplication` + `FAQPage` JSON-LD, interactive Monthly/Annual billing toggle without page reload, highlighted `Pro` card, honest `Available today` / `Planned` / `Not included` feature matrix, billing policies, FAQ accordion, and sitemap/nav/footer integration (`views/layouts/header.php`, `views/layouts/footer.php`, `controllers/SeoController.php`).
  - **Dashboard Billing (`views/dashboard/subscription.php`, `views/dashboard/index.php`, `views/dashboard/partials/nav.php`, `public/assets/css/main.css`):** `Subscription` tab showing active tier, renewal/cancellation state, live link & storage bars, upgrade cards (explicitly displaying gateway-configuration notice rather than fake checkouts when `BILLING_GATEWAY=none`), cancellation form (`POST /dashboard/subscription/cancel`), payment history table, and billing audit timeline, plus `past_due`/`suspended` notices on `/dashboard`.
  - **Admin Subscriptions (`controllers/AdminController.php`, `views/admin/subscriptions.php`, `views/admin/subscription.php`, `views/admin/partials/nav.php`, `views/admin/index.php`, `views/admin/user.php`):** Role-protected search/filter across user subscriptions and recent payments, detailed payment/event inspection, and CSRF-verified suspend/reactivate/expire controls logged to `admin_audit_logs`.
- **Tests & Preview Server (`tests/subscriptions.test.php`, `.aistudio/preview-server.mjs`):**
  - Added pure unit + transactional MySQL tests covering USD pricing math, entitlement helpers, storage/link caps, gateway configuration failure when disabled, webhook signature rejection/acceptance, checkout tampering protection, idempotency, period-end cancellation, and expiry downgrade-to-Personal.
  - Updated `.aistudio/preview-server.mjs` with `/pricing`, `/dashboard/subscription`, nav/footer `Pricing` links, and `/sitemap-static.xml` updates.

---

## Phase 14.1 — Privacy-Conscious Profile Visitor Analytics (2026-12-09)

- **Entitlement Unlock (`advanced_analytics`):**
  - Updated `database/migrations/010_profile_analytics.sql`, `database/schema.sql`, `public/downloads/toyaab_handle.sql`, `services/SubscriptionService.php`, `controllers/SubscriptionController.php`, `views/pricing.php`, and `views/dashboard/subscription.php` so `advanced_analytics` transitions from `Planned` to `Implemented` (`Included`) for active **Pro** and **Business** plans while remaining disabled for **Personal** (Free) and suspended/expired paid plans.
  - Unbuilt Phase 13 features (`advanced_customisation`, `custom_seo`, `custom_domain`, `brand_removal`, `max_profile_sections`, `team_profiles`, `centralised_management`, `lead_capture_forms`, `business_branding`) remain marked `Planned`.
- **Database Schema (`database/migrations/010_profile_analytics.sql`):**
  - Added 6 analytics tables: `analytics_salts`, `analytics_events`, `analytics_daily_visitors`, `analytics_daily_stats`, `analytics_daily_dimensions`, and `analytics_daily_link_stats`.
  - Raw deduplication events (`analytics_events`), daily visitor hashes (`analytics_daily_visitors`), and daily rotating salts (`analytics_salts`) are automatically pruned after `90` days via bounded batch cleanup (`analytics_cleanup_expired()`), while compact daily UTC rollups remain for historical reporting.
- **Privacy-First Collection & Filtering (`models/Analytics.php`, `services/AnalyticsService.php`):**
  - **No cookies, plain IP logs, raw User-Agents, or full referrer URLs:** Visitor uniqueness is approximated per UTC day using a daily rotating HMAC-SHA256 hash (`analytics_pseudonymous_visitor_hash()`). Referrer headers are reduced strictly to 5 broad buckets (`direct`, `search`, `social`, `external`, `other`) and User-Agents strictly to 4 device classes (`mobile`, `desktop`, `tablet`, `unknown`) prior to storage. Geographic IP lookup is intentionally omitted to avoid location profiling or external API dependencies.
  - **Traffic Hygiene:** Excludes signed-in profile owners, signed-in admins/moderators, known bots/crawlers, browser `prefetch`/`prerender` requests, non-active/private/hidden/deleted profiles, 15-minute profile-view refresh loops (`TH_ANALYTICS_VIEW_COOLDOWN_SECONDS = 900`), and 5-second rapid double-clicks (`TH_ANALYTICS_CLICK_COOLDOWN_SECONDS = 5`), plus MySQL-backed IP rate limits (`analytics_view_ip` 60/min, `analytics_click_ip` 30/min).
  - **Link Click Tracking (`ProfileController.php`, `views/profile/public.php`, `public/assets/js/main.js`, `controllers/AnalyticsController.php`):** Social and custom profile links carry numeric `data-track-link` IDs (`profile_links.id`, with `data-track-handle` on `.identity`); `main.js` emits non-blocking same-origin `navigator.sendBeacon('/api/analytics/click', ...)` (or `fetch(..., { keepalive: true })` fallback). `analytics_click_api()` validates `Origin` host, checks handle & profile visibility, verifies link ownership via `analytics_public_link_lookup($profileId, $linkId)`, and responds `204 No Content`. Anonymous `/api/analytics/click` beacons skip `session_start()`, whereas signed-in auth cookie holders boot auth state so owner/admin clicks are excluded.
- **Authenticated Dashboard & Visualization (`controllers/AnalyticsController.php`, `views/dashboard/analytics.php`, `public/assets/css/analytics.css`, `public/assets/js/analytics.js`, `views/dashboard/partials/nav.php`, `views/dashboard/index.php`):**
  - Added `/dashboard/analytics` behind `th_require_auth()` + `th_no_store_headers()`, strict profile ownership check (`analytics_dashboard_data()`), and server-side `th_user_has_feature($userId, 'advanced_analytics')` gating. Personal users see an honest upgrade card; Pro/Business users see real KPI cards (`Views`, `Est. Unique Visitors`, `Link Clicks`, `CTR`), snapshot windows (`Today`, `7d`, `30d`, `90d`), date preset & custom UTC date selector, zero-dependency server-rendered pure SVG views/clicks chart with `analytics.js` interactive hover/focus readout, Source & Device `<progress>` breakdowns, Popular Links table, and genuine empty states with zero fabricated metrics.
- **Tests & Preview Server (`tests/analytics.test.php`, `.aistudio/preview-server.mjs`):**
  - Added pure unit tests (referrer sanitization, device classification, bot/prefetch detection, date-range validation/clamping, trackability/viewer exclusion) and transactional MySQL `_test` assertions (view/click deduplication, owner/admin exclusion, cross-profile link IDOR guard, cross-user dashboard IDOR guard, Personal plan rejection, and 90-day raw cleanup preserving rollups).
  - Updated `.aistudio/preview-server.mjs` with live `advanced_analytics` pricing matrix state, `/dashboard/analytics` (`?plan=personal` upgrade gate and zero-metric UI preview), and silent `204` `POST /api/analytics/click`.
  - Sandbox environment note: `php`, `mysql`, and `.git` remote credentials are unavailable in this container; execute `php -l` and `APP_ENV=test DB_NAME=toyaab_handle_test php tests/analytics.test.php` in a PHP 8.1+ / MySQL environment after running `database/migrations/010_profile_analytics.sql`.

---

## Phase 14.2 — Advanced Profile Customisation & Profile Sections (2026-12-11)

- **Entitlements Unlocked (`advanced_customisation`, `max_profile_sections`):**
  - Updated `database/migrations/011_advanced_customisation_sections.sql`, `database/schema.sql`, `public/downloads/toyaab_handle.sql`, `services/SubscriptionService.php`, `controllers/SubscriptionController.php`, `views/pricing.php`, and `views/dashboard/subscription.php` to mark `advanced_customisation` (`Included` for Pro & Business) and `max_profile_sections` (`Standard layout` for Personal, `Up to 5 sections` for Pro, `Up to 15 sections` for Business) as `implemented`.
  - Remaining Phase 13 roadmap items (`custom_seo`, `custom_domain`, `brand_removal`, `team_profiles`, `centralised_management`, `lead_capture_forms`, `business_branding`, `max_profiles` multi-profile) stay honestly labeled `Planned`.
  - **Downgrade Preservation:** When an account transitions back to Personal, stored rows in `profile_customisations` and `profile_sections` remain preserved in MySQL non-destructively while `customisation_resolve_for_profile()` and `customisation_public_sections()` automatically enforce Personal display bounds on public `/@username` pages until a paid plan is restored.
- **Database Schema (`database/migrations/011_advanced_customisation_sections.sql`):**
  - Widened `profiles.theme` to `VARCHAR(40)`.
  - Added `profile_customisations` (`profile_id` PK/FK `ON DELETE CASCADE`, `font_family`, `title_size`, `content_spacing`, `profile_width`, `avatar_presentation`, and nullable `CHAR(7)` columns `bg_color`, `accent_color`, `text_color`, `button_color`, `card_bg_color`, `border_color`).
  - Added `profile_sections` (`id`, `profile_id` FK `ON DELETE CASCADE`, `section_type`, `title`, `subtitle`, `body`, `items_json`, `position`, `is_visible`). Missing-table (`42S02`) guards preserve uninterrupted rendering before migration `011` is applied.
- **Domain & Security (`services/CustomisationService.php`, `models/Profile.php`, `services/ProfileService.php`, `controllers/DashboardController.php`):**
  - **Preserved Free Experience:** All 5 built-in Personal themes (`default`, `clean`, `professional`, `creator`, `dark`) and all 5 basic preset groups remain free and untouched for Personal accounts.
  - **8 Premium Themes (`public/assets/css/profile-themes.css`):** Added `minimal`, `executive`, `modern_gradient`, `elegant`, `portfolio`, `creator_pro`, `professional_dark`, and `business_modern`, plus 6 native zero-latency font pairings, 3 title scales (`sm`/`md`/`lg`), 3 spacing modes (`compact`/`comfortable`/`spacious`), 3 container widths (`narrow`/`standard`/`wide`), right alignment option, and 3 avatar presentations (`standard`/`ring`/`elevated`). Loaded only on public profiles and `/dashboard/profile/customise`.
  - **Strict Colour & XSS Hardening:** `customisation_normalize_hex()` enforces exact `/^#[0-9A-Fa-f]{6}$/` validation server-side (or explicit `null` default). CSS variables and auto-computed WCAG contrast ink (`--p-accent-ink`, `--p-btn-ink`) are emitted solely from regex-verified hex tokens; zero raw CSS/HTML/JS ever enters templates.
  - **Structured Profile Sections:** Supports 11 safe types (`about_me`, `biography`, `services`, `skills`, `portfolio`, `featured_links`, `achievements`, `education`, `experience`, `projects`, `contact_info`) with add, edit, delete, show/hide, and up/down reordering. Structured `Label | Detail | https://url` lines validate URLs strictly via `profile_normalize_url()` (`http://`/`https://` only) and escape every field via `e()`.
- **Customisation Studio UI & Live Preview (`views/dashboard/customise.php`, `public/assets/css/customise.css`, `public/assets/js/customise.js`, `public/index.php`):**
  - Added dedicated route `/dashboard/profile/customise` (with `/dashboard/customize` preserved seamlessly as an alias), `/dashboard/profile/customise/reset`, and `/dashboard/profile/customise/sections/*`.
  - Features visual theme swatch cards, locked live preview mode for Personal users, colour picker + hex sync with reset-to-theme-default checkboxes, Desktop/Mobile live preview toggle, and full zero-JS fallback via plain POST forms.
- **Tests & Preview Server (`tests/customisation.test.php`, `.aistudio/preview-server.mjs`):**
  - Added pure unit tests and transactional MySQL `_test` assertions covering free vs premium theme gating, `#RRGGBB` / XSS rejection, reset behavior, Personal/Pro(5)/Business(15) section caps, downgrade preservation, and cross-user IDOR protections.
  - Synced `.aistudio/preview-server.mjs` with `/dashboard/profile/customise`, `/dashboard/customize`, updated `/pricing` matrix/cards, and sample profile sections on `/@toheeb`.
  - Sandbox environment note: `php`, `mysql`, and `.git` remote credentials remain unavailable in this container; execute `php -l` across PHP files and run `APP_ENV=test DB_NAME=toyaab_handle_test php tests/customisation.test.php` in a PHP 8.1+ / MySQL environment after applying migration `011`.





---

## Repository Consolidation — Toyaab-Handle-new → toyaab-handle (2026-12-12)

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
