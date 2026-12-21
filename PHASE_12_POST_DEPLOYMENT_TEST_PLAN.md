# COLLABZA — Phase 12: Post-Deployment Test Plan

> **Note:** Production has **not** been accessed or tested. Execute this checklist on the live domain immediately after owner deployment.

---

## Live Verification Checklist

- [ ] **Security Guards:** `https://YOUR_DOMAIN/.env`, `/storage/`, `/app/`, `/config/`, `/database/schema.sql` all return `403 Forbidden`.
- [ ] **Public Website:** `/`, `/creators`, `/requirements`, `/pricing`, `/how-it-works`, `/health` load over HTTPS with `0` console/500 errors across Desktop, Tablet, and Mobile.
- [ ] **Auth & Registration:** Brand & Creator registration, login, logout (`POST /logout` + CSRF), and session cookies (`Secure`, `HttpOnly`, `SameSite=Lax`).
- [ ] **Superadmin & Platform Admins:** Superadmin dashboard, admin/role creation, RBAC `403` enforcement for restricted admins.
- [ ] **Creator Journey:** Profile, portfolio upload, social links, privacy controls, manual payment submission, KYC front/back upload, rankings, lead inbox, quotation, **creator-first-message rule**, **conversation contact unlock**.
- [ ] **Brand Journey:** Requirement creation + attachment upload, moderation approval, quotation comparison/acceptance, collaboration completion, mutual review.
- [ ] **Partner Admin & Staff:** Territory-scoped dashboard, user/payment/report views, staff permission limits, out-of-territory `403 Territory Restricted`.
- [ ] **Private Files & Notifications:** Private KYC, payment receipts, and requirement attachments stream only for authorized users; notifications work cleanly.
- [ ] **Cron & Logs:** Confirm `process_lead_distribution.php` and `expire_memberships.php` run via CLI cron and `storage/logs/error.log` is clean.
- [ ] **Database Integrity:** Verify `45` tables and no unexpected errors.
