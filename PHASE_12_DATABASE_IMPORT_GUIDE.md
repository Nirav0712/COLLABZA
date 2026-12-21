# COLLABZA — Phase 12: Production Database Import Guide

**Schema Baseline:** `45` tables, `103` foreign keys, `190` indexes (`001`–`009` migrations).

---

## 1. Fresh Hostinger Database Installation (Recommended for New Launch)

1. Create a new MySQL database (`utf8mb4_unicode_ci`) and user in Hostinger hPanel.
2. Import **`database/schema.sql`** via phpMyAdmin or MySQL CLI:
   ```bash
   mysql -u YOUR_DB_USER -p YOUR_DB_NAME < database/schema.sql
   ```
3. **Do NOT import `seed.sql` or local demo data** (`DEMO_2026_*`) into production.
4. Create the initial production **Superadmin** account securely (via PHP CLI using `password_hash($password, PASSWORD_DEFAULT)` and assigning `role = 'superadmin'` + `admin_roles` Super Admin role).

## 2. Existing Production Database Upgrade (Never Reset / Never Drop Tables)

1. **Take a full backup first:**
   ```bash
   mysqldump -u YOUR_DB_USER -p --single-transaction --routines --triggers YOUR_DB_NAME > pre_migration_backup.sql
   ```
2. Inspect `SHOW TABLES;` to confirm which of `001`–`009` are already applied.
3. Apply **only** missing incremental migration files in strict numerical order (`001` -> `009`). **Never run `seed.sql` on an existing database.**

## 3. Post-Import Verification SQL

```sql
SELECT COUNT(*) AS table_count FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE();
-- Expected: 45

SELECT id, email, role, status FROM users WHERE role = 'superadmin';
-- Expected: 1 active production Superadmin
```
