# COLLABZA Hostinger Deployment Guide

## Requirements
- Hostinger Shared Hosting (hPanel / cPanel)
- PHP `8.2+` (codebase is also tested on local PHP `8.0.30` for XAMPP compatibility)
- MySQL `8.0+` / MariaDB `10.4+` (Hostinger MariaDB `10.6+` compatible; uses `InnoDB`, `utf8mb4_unicode_ci`, and standard `STORED` generated keys)
- Extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`, `session`

## Deployment Steps (Summary — Expanded in Phase 10)
1. Upload the project files to your hosting account.
   - **Recommended:** Point the domain's document root to `/public` if supported, OR upload directly to `public_html/` where root `.htaccess` protects internal folders and routes requests to `/public`.
2. Copy `.env.example` to `.env` and update:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://yourdomain.com`
   - `APP_KEY` (64-character random string)
   - `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `SESSION_SECURE=true` (when HTTPS is enabled)
3. Import `database/migrations/001_initial_schema.sql` and `database/seeds/001_initial_seed.sql` via phpMyAdmin (or run `php database/migrate.php --seed` via SSH).
4. Verify writable permissions (`755`) on `storage/logs`, `storage/kyc`, `storage/cache`, and `public/uploads`.
5. Configure Hostinger Cron Jobs (added in Phase 06):
   - Lead distribution (every 5–10 minutes): `php /home/USER/public_html/cron/distribute_leads.php`
   - Membership expiry (daily): `php /home/USER/public_html/cron/expire_memberships.php`
