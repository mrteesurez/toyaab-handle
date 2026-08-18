# Database

Toyaab Handle uses MySQL through PDO with prepared statements.

- `schema.sql` - the full schema. Phase 1 ships an empty placeholder; the real
  tables (`users`, `handles`, `profiles`, ...) are created in Phase 2.
- `migrations/` - incremental `.sql` files, named `NNN_description.sql`, applied
  in order. Each phase that changes the database adds a migration here and
  records it in `Project_Notebook.md`.

Import on cPanel: phpMyAdmin > select the database > Import > choose the file.
