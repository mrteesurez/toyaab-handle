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
- **Phase 7.1 (Handle discovery): IMPLEMENTED; rate limiting deferred by owner**
- **Phase 8.2 (Trusted-service API security): IMPLEMENTED; deployment/provisioning pending**
- Application runs with no PHP errors; auth pages render without a database and
  operate fully once `.env` DB credentials are set.
- Service quotas were approved for Phase 8.2; the separate public discovery
  request limiter remains deferred. No real Toyaab service is connected.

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
