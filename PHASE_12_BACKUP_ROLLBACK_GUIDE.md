# COLLABZA — Phase 12: Backup & Rollback Guide

---

## 1. Full Pre-Change Backup Procedure

1. **Database Backup:**
   ```bash
   mysqldump -u YOUR_DB_USER -p --single-transaction --routines --triggers YOUR_DB_NAME > collabza_prod_$(date +%F_%H%M).sql
   ```
2. **Application & `.env` Backup:** Archive `public_html/app/`, `config/`, `views/`, `public/`, `cron/`, `.htaccess`, `.env`.
3. **Private Storage Backup:** Archive `public_html/storage/` (`kyc/`, `payments/`, `requirements/`, `logs/`).
4. **Migration Snapshot:** Keep a copy of the exact migration SQL being applied.

---

## 2. Application Rollback vs. Database Rollback

- **Application Rollback (Code Only):** If a PHP/view/asset update causes an issue without breaking schema compatibility, restore the previous code archive (`app/`, `views/`, `public/`) and clear `storage/cache/`. **Zero production data is lost.**
- **Database Rollback (Destructive if Newer Data Exists):** Restoring an older SQL dump **overwrites any new registrations, payments, messages, or quotations created after that backup**. Never restore an old database backup over newer production data without an explicit owner recovery decision and maintenance window.
- **Post-Restore Verification:** Check `/health` (`200`), verify `storage/` returns `403`, test Superadmin login, and inspect `storage/logs/error.log`.
