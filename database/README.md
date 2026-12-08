# Database

Toyaab Handle uses MySQL through PDO with prepared statements.

- `schema.sql` - the full fresh-install schema through Phase 8.2, including
  service credential hashes, quota counters and redacted request logs.
  It drops/recreates tables: never import it over live data.
- `migrations/` - incremental `.sql` files, named `NNN_description.sql`, applied
  in order. Each phase that changes the database adds a migration here and
  records it in `Project_Notebook.md`.

Import on cPanel: phpMyAdmin > select the database > Import > choose the file.

For an existing Phase 7 installation apply only `006_service_api.sql` once.
Fresh imports already include migrations 001–006; do not apply them again.
No credential secret or production service row is seeded. See
`docs/SERVICE_API.md` for private CLI credential provisioning after deployment.
