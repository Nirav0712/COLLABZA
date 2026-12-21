# COLLABZA — Admin Route Audit (`/admin/*`)

**Audit Date:** 2026-12-19  
**Scope:** All Admin & Superadmin routes tested across `Superadmin`, `FullAdmin`, `ModAdmin`, `SupportAdmin`.

---

## 1. Summary of Findings

- **Superadmin (`superadmin@collabza.local`):** `200 OK` on all 30 tested `/admin/*` GET routes, plus `/private/payments/72/receipt` and `/private/kyc/55/front`.
- **FullAdmin (`DEMO_Admin_Full`):** `200 OK` on operational admin modules; **EXPECTED 403** on governance-restricted routes (`/admin/admins`, `/admin/roles`, `/admin/partners*`, `/admin/territories`, `/admin/partner-*`).
- **ModAdmin (`DEMO_Admin_Moderation`):** `200 OK` on `/admin/dashboard`, `/admin/requirements`, `/admin/requirements/99`, `/admin/reviews`, `/admin/conversations`, `/admin/followers`; **EXPECTED 403** on finance, KYC, users, settings, audit logs, and partner routes.
- **SupportAdmin (`DEMO_Admin_Support`):** `200 OK` on `/admin/dashboard`, `/admin/users`, `/admin/users/379`, `/admin/users/381`, `/admin/brands`, `/admin/creators`, `/admin/conversations`, `/admin/followers`, `/admin/notifications`; **EXPECTED 403** on finance, KYC, requirements, rankings, settings, and partner routes.

## 2. Security Verification

- **Private Conversation Content:** Superadmin and all Admins received `403` on `/conversations/35` (participant-only message thread), while `/admin/conversations` (metadata/reports oversight) returned `200` for permitted roles.
- **Private Files:** `/private/payments/72/receipt` and `/private/kyc/55/front` returned `200` for `Superadmin` and `FullAdmin`, and `403` for `ModAdmin` and `SupportAdmin` (who lack finance/KYC permissions).
- **Zero 500s / Zero 404s** across all admin routes.
