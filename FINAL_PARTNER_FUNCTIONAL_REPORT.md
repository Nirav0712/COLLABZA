# COLLABZA — Final Partner Admin & Staff Functional Report

**Audit Date:** 2026-12-19  
**Tested Accounts:** `PartnerAmd` (`demo_pa_amd@collabza.local`), `PartnerStaffAmd` (`demo_staff_amd@collabza.local`)

---

## Functional Test Matrix

| # | Action Performed | Expected Result | Actual Result | Status | Evidence |
|---|---|---|---|---|---|
| 1 | Partner Admin login & dashboard (`/admin/dashboard`) | Territory-scoped dashboard renders | Rendered cleanly | **PASS** | `24_partner_admin_dashboard.png` |
| 2 | Open `/admin/users` and in-territory user detail (Ahmedabad) | Accessible (`200 OK`) | Accessible | **PASS** | `part3_results.json` |
| 3 | Open `/admin/partner-memberships`, `/admin/partner-payments`, `/admin/partner-reports`, `/admin/partner-logs` | All territory modules render (`200 OK`) | Rendered cleanly | **PASS** | `part3_results.json` |
| 4 | Attempt to open out-of-territory user (Surat) | Denied with `403 Territory Restricted` | `"403 Territory Restricted"` displayed | **PASS** | `25_partner_out_of_territory_403.png` |
| 5 | Create Partner Staff `FUNCTIONAL_QA_2026_PartnerStaff` via `/admin/partner-staff/store` | Staff created under Ahmedabad partner | `"Partner staff account created."` | **PASS** | `26_partner_staff_created.png` |
| 6 | Partner Staff login & attempt `/admin/partners/create` | Dashboard `200`; governance route `403` | `403` enforced | **PASS** | `part3_results.json` |
| 7 | Partner CSV export (`/admin/partner-reports/export?module=overview`) & suspended partner restriction | Export `200`; suspended partner blocked | Verified in HTTP matrix & `tests/run_tests.php --mysql` | **PASS** | `full_route_audit.json`, `run_tests.php` |
