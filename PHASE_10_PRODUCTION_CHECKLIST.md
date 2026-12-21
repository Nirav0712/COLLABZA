# COLLABZA — Phase 10 Production Readiness Checklist

- [ ] `.env` configured (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE=true`, strong `APP_KEY`)
- [ ] HTTPS SSL active on domain (required for secure cookies & browser GPS)
- [ ] `database/schema.sql` / `009_phase10_franchise_location_security.sql` applied cleanly (`45` tables)
- [ ] Initial Superadmin account created via CLI / secure bootstrap and default passwords rotated
- [ ] `storage/` & `public/uploads/` `.htaccess` protections verified (`403` on direct access)
- [ ] Hostinger cron jobs scheduled for `expire_memberships.php` and `process_lead_distribution.php`
- [ ] Google Maps keys restricted by HTTP referrer (`GOOGLE_MAPS_BROWSER_KEY`) and server IP (`GOOGLE_GEOCODING_API_KEY`)
- [ ] Smoke test `/health` (`phase: "10"`) and Superadmin login post-deploy
