# COLLABZA — Role-Wise Test Report

| Role | Account Used | Scope Tested | Status | Report |
|---|---|---|---|---|
| **Superadmin** | `superadmin@collabza.local` | Global dashboard, 35 admin routes, admin/partner creation, payment settings | **PASS** | [SUPERADMIN_TEST_REPORT.md](file:///d:/Wbsite/COLLABZA/SUPERADMIN_TEST_REPORT.md) |
| **Platform Admins (3)** | `demo_admin_full`, `demo_admin_mod`, `demo_admin_support` | RBAC permission matrix, 403 enforcement, payments/KYC/requirements/rankings | **PASS** | [ADMIN_TEST_REPORT.md](file:///d:/Wbsite/COLLABZA/ADMIN_TEST_REPORT.md) |
| **Creators (8)** | `demo_creator_1..8@collabza.local` | Registration, portfolio, links, privacy, payments, KYC, leads, quotes, chat unlock | **PASS** | [CREATOR_TEST_REPORT.md](file:///d:/Wbsite/COLLABZA/CREATOR_TEST_REPORT.md) |
| **Brands (5)** | `demo_brand_1..5@collabza.local` | Registration, requirements, discovery, quotation/chat oversight | **PASS** | [BRAND_TEST_REPORT.md](file:///d:/Wbsite/COLLABZA/BRAND_TEST_REPORT.md) |
| **Partners & Staff** | `demo_pa_amd`, `demo_pa_srt`, `demo_staff_amd` | Partner dashboard, staff creation, territory scoping, cross-city 403 | **PASS** | [PARTNER_TEST_REPORT.md](file:///d:/Wbsite/COLLABZA/PARTNER_TEST_REPORT.md) |

**Capability Note:** Bulk CSV *Import* is not implemented in COLLABZA (Admin Panel provides CSV *Export* and UI create forms). All demo records were populated through actual application UI forms in visible Chrome.
