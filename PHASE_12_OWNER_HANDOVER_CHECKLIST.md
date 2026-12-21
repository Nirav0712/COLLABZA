# COLLABZA — Phase 12: Owner Handover Checklist

**Date:** 2026-12-21  
**Handover Status:** **READY FOR OWNER DEPLOYMENT**

---

## Owner Action Items Before & During Go-Live

| # | Action | Status | Reference |
|---|---|---|---|
| 1 | Download/upload `dist/collabza_hostinger_deploy.zip` to Hostinger `public_html/` and extract | **OWNER ACTION REQUIRED** | `PHASE_12_HOSTINGER_FOLDER_STRUCTURE.md` |
| 2 | Set PHP version to **8.2+** in Hostinger hPanel | **OWNER ACTION REQUIRED** | `PHASE_12_DOMAIN_SSL_EMAIL_GUIDE.md` |
| 3 | Copy `.env.example` to `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE=true`, generate fresh 64-char `APP_KEY` & `CRON_SECRET`, add Hostinger DB credentials | **OWNER ACTION REQUIRED** | `PHASE_12_PRODUCTION_ENVIRONMENT_GUIDE.md` |
| 4 | Import `database/schema.sql` into fresh MySQL DB (do **NOT** import `seed.sql` or local demo data) & create production Superadmin | **OWNER ACTION REQUIRED** | `PHASE_12_DATABASE_IMPORT_GUIDE.md` |
| 5 | Enable Let's Encrypt SSL & Force HTTPS in hPanel; configure domain email (`MAIL_FROM_ADDRESS`) | **OWNER ACTION REQUIRED** | `PHASE_12_DOMAIN_SSL_EMAIL_GUIDE.md` |
| 6 | Verify `storage/` (`0755`) returns `403 Forbidden` over HTTP | **OWNER ACTION REQUIRED** | `PHASE_12_STORAGE_SECURITY_GUIDE.md` |
| 7 | Register the 2 Hostinger CLI Cron Jobs (`process_lead_distribution.php`, `expire_memberships.php`) | **OWNER ACTION REQUIRED** | `PHASE_12_CRON_SETUP_GUIDE.md` |
| 8 | Add & restrict Google Maps/Places API keys if live location autocomplete is needed | **BLOCKED (OWNER ACTION REQUIRED)** | `PHASE_12_GOOGLE_MAPS_SETUP.md` |
| 9 | Run the post-deployment live smoke checklist | **OWNER ACTION REQUIRED** | `PHASE_12_POST_DEPLOYMENT_TEST_PLAN.md` |
