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
| Database and authentication | Phase 2 - planned |
| Handle claiming and username system | Phase 3 - planned |
| Profile creation and editing | Phase 4 - planned |
| Public profile pages | Phase 5 - planned |
| Profile links and customization | Phase 6 - planned |
| Handle search and discovery | Phase 7 - planned |
| Public API | Phase 8 - planned |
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
- `/login`, `/register` placeholders
- `/@yourname` public handle placeholder
- `/health` JSON health check (PHP version + database reachability)

## Database setup

Phase 1 does not require a database - the app runs without one and `/health`
simply reports `database: unavailable`. From Phase 2:

1. Create a database and user (cPanel > MySQL Databases).
2. Import `database/schema.sql`, then any files in `database/migrations/`.
3. Fill the `DB_*` values in `.env`.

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

The public REST API arrives in Phase 8 under `/api/`. Planned shape:

```
GET /api/v1/handles/{username}   # public profile data
GET /api/v1/handles/check        # availability check
```

Phase 1 only exposes `/health`. API responses will be JSON, never include
private fields, and will be rate limited.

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

**Phase 1 complete** - foundation, architecture, configuration, routing, error
handling, security helpers, layout, homepage, auth placeholders and the
`/@username` route placeholder.

## How to continue development

1. Read `Project_Notebook.md` (it records exactly where work stopped).
2. Confirm the repository is up to date.
3. Implement the next requested phase only.
4. Update the notebook and README, then commit and push.
