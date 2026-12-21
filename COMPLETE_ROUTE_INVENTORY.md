# COLLABZA — Complete Route Inventory & Reconciliation

**Audit Date:** 2026-12-19  
**Source of Truth:** `public/index.php`  
**Unique Registered Routes:** **169** (**89 GET** + **80 POST**)  
**Live Server:** `http://127.0.0.1:8080`

---

## 1. Reconciliation with Previous Audit Counts

- **Exact Registered Count in `public/index.php`:** **169 unique routes** (`89 GET` + `80 POST`).
- **Why the previous audit reported 84/86 GET requests:**
  1. `audit_role_routes.py` tested **1 route twice with two parameter values** for territory verification: `/admin/users/379` (Ahmedabad user) and `/admin/users/381` (Surat user). Different parameter values are **not** separate registered routes (`GET /admin/users/{id}`).
  2. Four registered GET routes were omitted from the initial `audit_role_routes.py` list and have now been added and tested in `verify_all_169_routes.py`:
     - `R-085`: `GET /private/requirements/attachments/{id}`
     - `R-086`: `GET /media/payment-qr`
     - `R-166`: `GET /admin/partner-reports/export`
     - `R-168`: `GET /favicon.ico`
- **Current Full Coverage:** All **89 unique GET routes** (plus the `/admin/users/{id}` territory variant = 90 GET requests × 11 roles = **990 GET checks**) and all **80 unique POST routes** (**186 POST authorization/CSRF/functional checks**) are now accounted for (`1,176` total HTTP checks).

---

## 2. Exact Unique Route Inventory (`R-001` – `R-169`)

| ID | Method | Path Pattern | Domain |
|---|---|---|---|
| R-001 | GET | `/` | Public |
| R-002 | GET | `/creators` | Public |
| R-003 | GET | `/creators/{slug}` | Public |
| R-004 | GET | `/brands/{slug}` | Public |
| R-005 | GET | `/requirements` | Public |
| R-006 | GET | `/pricing` | Public |
| R-007 | GET | `/how-it-works` | Public |
| R-008 | GET | `/register` | Auth / Guest |
| R-009 | GET | `/register/brand` | Auth / Guest |
| R-010 | POST | `/register/brand` | Auth / Guest |
| R-011 | GET | `/register/creator` | Auth / Guest |
| R-012 | POST | `/register/creator` | Auth / Guest |
| R-013 | GET | `/login` | Auth / Guest |
| R-014 | POST | `/login` | Auth / Guest |
| R-015 | POST | `/logout` | Auth |
| R-016 | GET | `/dashboard` | Auth |
| R-017 | GET | `/brand/dashboard` | Brand |
| R-018 | GET | `/brand/profile` | Brand |
| R-019 | POST | `/brand/profile` | Brand |
| R-020 | GET | `/brand/portfolio` | Brand |
| R-021 | POST | `/brand/portfolio/store` | Brand |
| R-022 | POST | `/brand/portfolio/{id}/update` | Brand |
| R-023 | POST | `/brand/portfolio/{id}/delete` | Brand |
| R-024 | POST | `/brand/portfolio/{id}/move` | Brand |
| R-025 | GET | `/brand/links` | Brand |
| R-026 | POST | `/brand/links/store` | Brand |
| R-027 | POST | `/brand/links/{id}/update` | Brand |
| R-028 | POST | `/brand/links/{id}/delete` | Brand |
| R-029 | GET | `/brand/privacy` | Brand |
| R-030 | POST | `/brand/privacy` | Brand |
| R-031 | GET | `/creator/dashboard` | Creator |
| R-032 | GET | `/creator/profile` | Creator |
| R-033 | POST | `/creator/profile` | Creator |
| R-034 | GET | `/creator/portfolio` | Creator |
| R-035 | POST | `/creator/portfolio/store` | Creator |
| R-036 | POST | `/creator/portfolio/{id}/update` | Creator |
| R-037 | POST | `/creator/portfolio/{id}/delete` | Creator |
| R-038 | POST | `/creator/portfolio/{id}/move` | Creator |
| R-039 | GET | `/creator/links` | Creator |
| R-040 | POST | `/creator/links/store` | Creator |
| R-041 | POST | `/creator/links/{id}/update` | Creator |
| R-042 | POST | `/creator/links/{id}/delete` | Creator |
| R-043 | GET | `/creator/privacy` | Creator |
| R-044 | POST | `/creator/privacy` | Creator |
| R-045 | GET | `/creator/membership` | Creator |
| R-046 | GET | `/creator/membership/pay/{packageId}` | Creator |
| R-047 | POST | `/creator/membership/pay` | Creator |
| R-048 | GET | `/creator/kyc` | Creator |
| R-049 | POST | `/creator/kyc` | Creator |
| R-050 | GET | `/brand/requirements` | Brand |
| R-051 | GET | `/brand/requirements/create` | Brand |
| R-052 | POST | `/brand/requirements/store` | Brand |
| R-053 | GET | `/brand/requirements/{id}/edit` | Brand |
| R-054 | POST | `/brand/requirements/{id}/update` | Brand |
| R-055 | GET | `/brand/requirements/{id}` | Brand |
| R-056 | POST | `/brand/requirements/{id}/status` | Brand |
| R-057 | POST | `/brand/quotations/{id}/{action}` | Brand |
| R-058 | GET | `/creator/rankings` | Creator |
| R-059 | GET | `/creator/leads` | Creator |
| R-060 | GET | `/creator/leads/{id}` | Creator |
| R-061 | GET | `/creator/quotations` | Creator |
| R-062 | POST | `/creator/leads/{id}/quote` | Creator |
| R-063 | POST | `/creator/quotations/{id}/withdraw` | Creator |
| R-064 | POST | `/creator/quotations/{id}/start-chat` | Creator |
| R-065 | GET | `/conversations` | Shared Auth |
| R-066 | GET | `/conversations/{id}` | Shared Auth |
| R-067 | POST | `/conversations/{id}/messages` | Shared Auth |
| R-068 | GET | `/followers` | Shared Auth |
| R-069 | GET | `/following` | Shared Auth |
| R-070 | POST | `/follow/{userId}` | Shared Auth |
| R-071 | POST | `/unfollow/{userId}` | Shared Auth |
| R-072 | POST | `/follow-requests/{id}/accept` | Shared Auth |
| R-073 | POST | `/follow-requests/{id}/reject` | Shared Auth |
| R-074 | POST | `/followers/{userId}/remove` | Shared Auth |
| R-075 | GET | `/reviews` | Shared Auth |
| R-076 | POST | `/collaborations/{quotationId}/complete` | Shared Auth |
| R-077 | POST | `/reviews/{quotationId}` | Shared Auth |
| R-078 | GET | `/notifications` | Shared Auth |
| R-079 | POST | `/notifications/read-all` | Shared Auth |
| R-080 | POST | `/notifications/{id}/read` | Shared Auth |
| R-081 | POST | `/notifications/{id}/delete` | Shared Auth |
| R-082 | GET | `/analytics` | Shared Auth |
| R-083 | GET | `/private/payments/{id}/receipt` | Private File |
| R-084 | GET | `/private/kyc/{id}/{side}` | Private File |
| R-085 | GET | `/private/requirements/attachments/{id}` | Private File |
| R-086 | GET | `/media/payment-qr` | Private/Media |
| R-087 | GET | `/admin/dashboard` | Admin / Partner |
| R-088 | GET | `/admin/packages` | Admin |
| R-089 | POST | `/admin/packages/store` | Admin |
| R-090 | POST | `/admin/packages/{id}/update` | Admin |
| R-091 | POST | `/admin/packages/{id}/toggle` | Admin |
| R-092 | GET | `/admin/memberships` | Admin |
| R-093 | GET | `/admin/payment-settings` | Admin |
| R-094 | POST | `/admin/payment-settings` | Admin |
| R-095 | GET | `/admin/payments` | Admin |
| R-096 | GET | `/admin/payments/{id}` | Admin |
| R-097 | POST | `/admin/payments/{id}/review` | Admin |
| R-098 | POST | `/admin/payments/{id}/approve` | Admin |
| R-099 | POST | `/admin/payments/{id}/reject` | Admin |
| R-100 | GET | `/admin/kyc` | Admin |
| R-101 | GET | `/admin/kyc/{id}` | Admin |
| R-102 | POST | `/admin/kyc/{id}/{decision}` | Admin |
| R-103 | GET | `/admin/ranking-tiers` | Admin |
| R-104 | POST | `/admin/ranking-tiers/store` | Admin |
| R-105 | POST | `/admin/ranking-tiers/{id}/update` | Admin |
| R-106 | POST | `/admin/ranking-tiers/{id}/toggle` | Admin |
| R-107 | POST | `/admin/ranking-settings` | Admin |
| R-108 | GET | `/admin/rankings` | Admin |
| R-109 | POST | `/admin/rankings/recalculate` | Admin |
| R-110 | POST | `/admin/rankings/override` | Admin |
| R-111 | POST | `/admin/rankings/{id}/reset` | Admin |
| R-112 | GET | `/admin/distribution-settings` | Admin |
| R-113 | POST | `/admin/distribution-settings` | Admin |
| R-114 | POST | `/admin/distribution/trigger` | Admin |
| R-115 | GET | `/admin/lead-analytics` | Admin |
| R-116 | GET | `/admin/requirements` | Admin |
| R-117 | GET | `/admin/requirements/{id}` | Admin |
| R-118 | POST | `/admin/requirements/{id}/moderate` | Admin |
| R-119 | GET | `/admin/collaboration-analytics` | Admin |
| R-120 | GET | `/admin/reviews` | Admin |
| R-121 | POST | `/admin/reviews/{id}/moderate` | Admin |
| R-122 | GET | `/admin/engagement` | Admin |
| R-123 | GET | `/admin/users` | Admin / Partner |
| R-124 | GET | `/admin/users/{id}` | Admin / Partner |
| R-125 | POST | `/admin/users/{id}/status` | Admin / Partner |
| R-126 | GET | `/admin/brands` | Admin / Partner |
| R-127 | GET | `/admin/creators` | Admin / Partner |
| R-128 | GET | `/admin/admins` | Superadmin |
| R-129 | POST | `/admin/admins/store` | Superadmin |
| R-130 | POST | `/admin/admins/{id}/update` | Superadmin |
| R-131 | GET | `/admin/roles` | Superadmin |
| R-132 | POST | `/admin/roles/store` | Superadmin |
| R-133 | POST | `/admin/roles/{id}/update` | Superadmin |
| R-134 | GET | `/admin/quotations` | Admin |
| R-135 | GET | `/admin/conversations` | Admin |
| R-136 | POST | `/admin/conversations/reports/{id}/resolve` | Admin |
| R-137 | GET | `/admin/followers` | Admin |
| R-138 | GET | `/admin/notifications` | Admin |
| R-139 | GET | `/admin/categories` | Admin |
| R-140 | POST | `/admin/categories/store` | Admin |
| R-141 | POST | `/admin/categories/{id}/toggle` | Admin |
| R-142 | POST | `/admin/subcategories/store` | Admin |
| R-143 | POST | `/admin/subcategories/{id}/toggle` | Admin |
| R-144 | GET | `/admin/locations` | Admin / Partner |
| R-145 | POST | `/admin/locations/store` | Admin |
| R-146 | POST | `/admin/locations/{id}/toggle` | Admin |
| R-147 | GET | `/admin/reports` | Admin / Partner |
| R-148 | GET | `/admin/reports/export` | Admin / Partner |
| R-149 | GET | `/admin/audit-logs` | Admin |
| R-150 | GET | `/admin/settings` | Admin |
| R-151 | POST | `/admin/settings` | Admin |
| R-152 | GET | `/api/location/reverse-geocode` | Public API |
| R-153 | GET | `/admin/partners` | Superadmin / Partner |
| R-154 | GET | `/admin/partners/create` | Superadmin |
| R-155 | POST | `/admin/partners/store` | Superadmin |
| R-156 | POST | `/admin/partners/{id}/status` | Superadmin |
| R-157 | GET | `/admin/territories` | Superadmin |
| R-158 | POST | `/admin/territories/assign` | Superadmin |
| R-159 | POST | `/admin/territories/transfer` | Superadmin |
| R-160 | POST | `/admin/territories/reassign-user` | Superadmin |
| R-161 | GET | `/admin/partner-staff` | Superadmin / Partner |
| R-162 | POST | `/admin/partner-staff/store` | Superadmin / Partner |
| R-163 | GET | `/admin/partner-memberships` | Superadmin / Partner |
| R-164 | GET | `/admin/partner-payments` | Superadmin / Partner |
| R-165 | GET | `/admin/partner-reports` | Superadmin / Partner |
| R-166 | GET | `/admin/partner-reports/export` | Superadmin / Partner |
| R-167 | GET | `/admin/partner-logs` | Superadmin / Partner |
| R-168 | GET | `/favicon.ico` | System / Public |
| R-169 | GET | `/health` | System / Public |
