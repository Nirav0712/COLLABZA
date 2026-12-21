# COLLABZA — Hostinger Database Migration Guide

1. **Backup First**: Export a full `.sql` backup via phpMyAdmin or `mysqldump` before any schema change.
2. **Fresh Installation**:
   - Create database & user in Hostinger hPanel.
   - Import `database/schema.sql` (UTF-8, **45 tables**).
   - Import `database/seeds/001_initial_seed.sql` once for initial categories, locations, packages, and roles.
3. **Incremental Upgrade (Phase 09 -> Phase 10)**:
   - Do **not** drop tables or re-run `001_initial_seed.sql`.
   - Run `database/migrations/009_phase10_franchise_location_security.sql` via phpMyAdmin or `mysql` CLI.
   - Record batch in `schema_migrations`: `INSERT IGNORE INTO schema_migrations (migration, batch) VALUES ('009_phase10_franchise_location_security.sql', 10);`
