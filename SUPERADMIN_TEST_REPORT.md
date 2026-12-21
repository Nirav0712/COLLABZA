# COLLABZA — Superadmin Test Report

- **Account:** `superadmin@collabza.local` (`id = 308`, `status = active`, `admin_role_id = 1`)
- **Actions Verified in Visible Chrome:**
  1. Logged in via `/login` -> redirected to `/admin/dashboard` (`01_superadmin_dashboard.png`).
  2. Configured manual Bank/UPI payment instructions on `/admin/payment-settings`.
  3. Created 3 RBAC Admin accounts (`DEMO_2026_Admin_Full`, `DEMO_2026_Admin_Moderation`, `DEMO_2026_Admin_Support`) via `/admin/admins` (`02_superadmin_created_admins.png`).
  4. Created 2 Franchise Partners (`DEMO_2026_Ahmedabad_Partner`, `DEMO_2026_Surat_Partner`) with city territories via `/admin/partners/create` (`03_superadmin_partners_created.png`).
  5. Verified all 35 Admin routes across `1920×1080` and `1440×900` with 0 console/network/overflow errors.
- **Status:** **PASS**
