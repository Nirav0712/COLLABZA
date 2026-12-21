# COLLABZA — Admin RBAC Test Report

1. **`DEMO_2026_Admin_Moderation` (`moderator`)**:
   - Approved Brand requirements on `/admin/requirements` (triggering Stage 1 distribution).
   - Attempted `/admin/payments` -> blocked with HTTP **403 Insufficient Permissions** (`05_admin_mod_403_payments.png`).
2. **`DEMO_2026_Admin_Support` (`support-manager`)**:
   - Accessed `/admin/conversations` metadata overview.
   - Attempted `/admin/roles` -> blocked with HTTP **403 Insufficient Permissions**.
3. **`DEMO_2026_Admin_Full` (`operations-manager`)**:
   - Approved manual payments on `/admin/payments/{id}/approve` (`4` memberships activated).
   - Approved KYC submissions on `/admin/kyc/{id}/approved` (`2` verified creators).
   - Recalculated creator rankings on `/admin/rankings` (`06_admin_full_rankings_recalculated.png`).
- **Status:** **PASS**
