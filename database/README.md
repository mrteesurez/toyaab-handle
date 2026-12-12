# Database

Toyaab Handle uses MySQL through PDO with prepared statements.

- `schema.sql` - the full fresh-install schema through Phase 14.2, including
  service credential hashes, rate limits, admin roles, profile moderation,
  reserved handles, reports, admin audit logs, subscriptions/plans, visitor
  analytics, advanced profile customisations, and structured profile sections.
  It drops/recreates tables: never import it over live data.
- `migrations/` - incremental `.sql` files, named `NNN_description.sql`, applied
  in order. Each phase that changes the database adds a migration here and
  records it in `Project_Notebook.md`.

Import on cPanel: phpMyAdmin > select the database > Import > choose the file.

For an existing Phase 14.1 installation apply only `011_advanced_customisation_sections.sql` once.
For an existing Phase 13 installation apply `010_profile_analytics.sql` and `011_advanced_customisation_sections.sql` in order.
For an existing Phase 11 installation apply `009_monetization_subscriptions.sql`, `010_profile_analytics.sql`, and `011_advanced_customisation_sections.sql` in order.
Fresh imports already include migrations 001–011; do not apply them again.
No admin account, credential secret or production service row is seeded.
Use `php bin/admin-users.php grant <email-or-handle> admin` via CLI to promote
an administrator after setup, and see `docs/SERVICE_API.md` for service credentials.
