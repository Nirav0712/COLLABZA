# COLLABZA — Phase 11: Backup & Recovery Plan

**Audit Date:** 2026-12-19  
**Existing Pre-QA Local Backup Preserved:** `scratch/collabza_backup_before_functional_qa.json` (`316,186` bytes, `45` tables, `20` users).

---

## 1. Pre-Deployment Backup Procedures

1. **Database Backup (Hostinger hPanel / phpMyAdmin / SSH):**
   ```bash
   mysqldump -u YOUR_DB_USER -p --single-transaction --routines --triggers YOUR_DB_NAME > collabza_backup_$(date +%F_%H%M).sql
   ```
2. **Application & Private Storage Backup:**
   - Archive `public_html/storage/` (`kyc/`, `payments/`, `requirements/`, `logs/`) and `.env` before any code update.

## 2. Migration Rollback Instructions

1. Put the site in maintenance mode (or pause cron jobs in hPanel).
2. Restore the pre-migration SQL dump into the target database.
3. Restore the previous application code archive and clear `storage/cache/`.

## 3. Recovery & Verification Checklist

- [ ] Verify database connectivity and `SELECT COUNT(*) FROM users`.
- [ ] Verify `/health` returns `200 OK` and `APP_DEBUG=false` hides stack traces.
- [ ] Verify `storage/` returns `403 Forbidden` over HTTP.
- [ ] Verify Superadmin login and cron execution logs.
