# COLLABZA — Hostinger Shared Hosting Deployment Guide

1. **Prerequisites**: Hostinger Shared Hosting with **PHP 8.2+** (or 8.3), **MySQL / MariaDB**, HTTPS SSL enabled (required for browser GPS Geolocation), and cPanel File Manager / SSH access.
2. **Upload & Document Root**:
   - Upload the repository to `/home/<user>/collabza/`.
   - Point your domain's document root to `/home/<user>/collabza/public` (or copy `public/` contents into `public_html/` and update `dirname(__DIR__)` path in `public_html/index.php`).
3. **File Permissions**:
   - Directories: `0755` (`storage/`, `storage/kyc/`, `storage/payments/`, `storage/payment_qr/`, `storage/requirements/`, `storage/logs/`, `public/uploads/`).
   - Files: `0644` (`.env` `0600`).
   - Verify `.htaccess` rules in `storage/` and `public/uploads/` remain intact (`Deny from all` / `php_flag engine off`).
4. **Database & Migrations**: Follow `HOSTINGER_DATABASE_MIGRATION.md` (`schema.sql` + `001_initial_seed.sql` for fresh installs, or `009` for upgrades).
5. **Cron Jobs (cPanel -> Cron Jobs)**:
   - Membership expiry (daily): `0 2 * * * /usr/bin/php /home/<user>/collabza/cron/expire_memberships.php >/dev/null 2>&1`
   - Staged lead distribution (every 15 min): `*/15 * * * * /usr/bin/php /home/<user>/collabza/cron/process_lead_distribution.php >/dev/null 2>&1`
6. **Production Error Logging**: Set `APP_ENV=production` and `APP_DEBUG=false` in `.env` so errors log to `storage/logs/` instead of displaying stack traces.
