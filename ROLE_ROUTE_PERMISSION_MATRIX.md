# COLLABZA — Role vs. Route Permission Matrix

**Audit Date:** 2026-12-19  
**Unique Registered Routes:** **169** (**89 GET** + **80 POST**)  
**HTTP Matrix Scope:** **990 GET checks** (`90 GET requests × 11 role/account states`) + **186 POST checks** = **1,176 Total HTTP Checks**  
**Result Summary:** `0` HTTP `500` errors, `0` unexpected `403`s, `0` unexpected `200`s.

---

## 1. Tested Role / Account Matrix (11 States)

1. `Guest` (Unauthenticated)
2. `Superadmin` (`superadmin@collabza.local`, user_id=308)
3. `FullAdmin` (`DEMO_Admin_Full`)
4. `ModAdmin` (`DEMO_Admin_Moderation`)
5. `SupportAdmin` (`DEMO_Admin_Support`)
6. `PartnerAmd` (Ahmedabad Partner Admin)
7. `PartnerStaffAmd` (Ahmedabad Partner Staff)
8. `Creator1_PaidKYC` (Paid Membership + Approved KYC + Distributed Lead + Conversation)
9. `Creator3_PaidPendingKYC` (Paid Membership + Pending KYC, Owner of KYC `55`)
10. `Creator5_Free` (Free Membership, No KYC)
11. `Brand1` (`DEMO_2026_Aurelia_Fashion`, Owner of Requirement & Conversation)

---

## 2. Newly Reconciled GET Routes (Added in Final Matrix Run)

| Route | Guest | Superadmin | PartnerAmd | Creator1 | Brand1 | Notes |
|---|---|---|---|---|---|---|
| `/private/requirements/attachments/999999` | `302->/login` | `404` | `404` | `404` | `404` | Expected `404`: 0 attachment rows in local DB |
| `/media/payment-qr` | `302->/login` | `404` | `404` | `404` | `403` | Expected `404`: no QR image uploaded in local DB; `403` for Brand |
| `/admin/partner-reports/export?module=overview` | `302->/login` | `200` | `200` | `403` | `403` | Partner & Superadmin export works |
| `/favicon.ico` | `200` | `200` | `200` | `200` | `200` | Public asset OK |

---

## 3. Core GET Matrix Results

- **Public Routes (`/`, `/creators`, `/creators/{slug}`, `/brands/{slug}`, `/requirements`, `/pricing`, `/how-it-works`, `/api/location/reverse-geocode`, `/health`, `/favicon.ico`):** `200 OK` across all 11 states.
- **Auth Entry (`/register`, `/register/brand`, `/register/creator`, `/login`):** `200 OK` for `Guest`; `302` to respective role dashboard when signed in.
- **Brand Workspace (`/brand/*`):** `200 OK` for `Brand1` (`302` on `/edit` for published brief); `302->/login` for `Guest`; **EXPECTED `403`** for all Admins, Partners, and Creators.
- **Creator Workspace (`/creator/*`):** `200 OK` for all 3 Creator states on `/creator/dashboard`, `/profile`, `/portfolio`, `/links`, `/privacy`, `/membership`, `/membership/pay/1`, `/kyc`, `/rankings`, `/leads`, `/quotations`. On `/creator/leads/{id}`, `200 OK` for `Creator1_PaidKYC` (distributed), **EXPECTED `403`** for `Creator3` and `Creator5` (not distributed). `302->/login` for `Guest`; **EXPECTED `403`** for `Superadmin`, Admins, Partners, and `Brand1`.
- **Shared Authenticated (`/conversations`, `/followers`, `/following`, `/reviews`, `/notifications`, `/analytics`):** `200 OK` for all 10 authenticated roles; `/conversations/{id}` `200 OK` only for `Creator1` and `Brand1` participants, **EXPECTED `403`** for all other roles.
- **Private Files (`/private/payments/{id}/receipt`, `/private/kyc/{id}/{side}`):** Enforces strict ownership + `payments.view`/`kyc.view` permissions + territory scope.
- **Admin & Partner Governance (`/admin/*`):** Enforces granular RBAC (`Superadmin`, `FullAdmin`, `ModAdmin`, `SupportAdmin`) and Partner territory isolation (`200 OK` for Ahmedabad user `379`, **EXPECTED `403 Territory Restricted`** for Surat user `381`).

---

## 4. POST Route Authorization & CSRF Matrix (`186` Checks Across All `80` POST Routes)

| Check Group | Checks Run | Observed Statuses | Result |
|---|---:|---|---|
| **Guest without CSRF across all 80 POST routes** | 80 | `77` × `302->/login`, `3` × `419` (CSRF rejected on `/login`, `/register/brand`, `/register/creator`) | **PASS** |
| **Creator1 with valid CSRF on `/brand/*` & `/admin/*` POST routes** | 51 | `51` × `403` | **PASS** |
| **Brand1 with valid CSRF on `/creator/*` & `/admin/*` POST routes** | 52 | `52` × `403` | **PASS** |
| **Safe Functional POSTs (`/login` invalid creds, `/notifications/read-all`, `/logout`)** | 3 | `302->/login`, `302->/notifications`, `302->/login` | **PASS** |

> **State-Mutating POST Disclosure:** To preserve the local demo database and `superadmin@collabza.local` without resets, state-mutating POST workflows (e.g., `/admin/users/{id}/status`, `/admin/packages/store`, `/creator/kyc`, `/creator/membership/pay`) were verified for **Guest/CSRF/Cross-Role `403` enforcement** in the live HTTP matrix and functionally verified inside the **285** automated PHP tests (`tests/run_tests.php --mysql`).
