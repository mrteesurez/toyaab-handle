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
- Application runs with no PHP errors and without a database configured.
- Awaiting instruction to begin Phase 2.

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

No tables yet. `database/schema.sql` is a placeholder documenting the agreed
conventions: InnoDB, utf8mb4_unicode_ci, `BIGINT UNSIGNED` auto-increment keys,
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

## Current Phase

None in progress. Waiting for explicit instruction to start Phase 2.

## Latest Changes

Initial Phase 1 foundation committed to the repository.

## Bug Fixes

- Phase 1: fixed bootstrap load order (`helpers.php` before config).
- Phase 1: prevented a fatal error on pages when MySQL is not configured by
  making the PDO connection lazy and wrapping the health check in try/catch.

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
- Public API (`/api/v1/...`) is deliberately deferred to Phase 8.

## Security Notes

- PDO prepared statements only; `PDO::ATTR_EMULATE_PREPARES = false`.
- `th_hash_password()` / `th_verify_password()` wrap `password_hash()`.
- CSRF: `th_csrf_field()` in forms, `th_csrf_verify()` server-side (to be
  enforced in Phase 2 when forms start submitting).
- Output escaping via `e()` everywhere user data is printed.
- Sessions: HttpOnly, SameSite=Lax, Secure on HTTPS, regenerated every 30 min.
- Headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`.
- `storage/logs` denied via `.htaccess`; uploads folder is not executable.
- Rate limiting, abuse protection and upload hardening: Phases 2/9.

## Deployment Notes

- Point the domain/subdomain document root at `public/`; otherwise the root
  `.htaccess` forwards requests into `public/`.
- Create `.env` on the server with `APP_DEBUG=false` and real DB credentials.
- `storage/uploads` and `storage/logs` must be writable (0775).
- Verify `https://handle.toyaab.com/health` after deploying.

## Known Issues

- Auth forms are visually present but disabled (Phase 2 will implement them).
- Handle availability check on the homepage is client-side format validation
  only; real availability requires the database (Phase 3).
- No automated test suite yet (manual lint + smoke tests).
- The Lovable preview cannot execute PHP; run the app locally
  (`php -S localhost:8000 -t public`) or on cPanel. The PHP source lives in the
  `toyaab-handle/` folder of the Lovable workspace and is mirrored to the root
  of the GitHub repository.

## Next Steps (Phase 2 backlog)

1. `users` table (id, email UNIQUE, password_hash, status, timestamps) and
   `handles`/username table with a UNIQUE lowercase index.
2. Registration, login, logout with CSRF enforcement and validation.
3. Password reset tokens (hashed, single-use, expiring).
4. Login rate limiting / lockout.
5. `models/User.php` + `services/AuthService.php`.
6. Auth middleware helper for protected routes and a minimal dashboard shell.

## GitHub Commits

| Date | Commit | Message |
| --- | --- | --- |
| 2026-08-18 | `fe68599` | Phase 1: project foundation, architecture and setup |
