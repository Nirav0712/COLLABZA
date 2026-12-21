# COLLABZA — Partner & Territory Route Audit

**Audit Date:** 2026-12-19  
**Tested Accounts:** `PartnerAmd` (Ahmedabad Partner Admin), `PartnerStaffAmd` (Ahmedabad Partner Staff)

---

## 1. Territory Enforcement Verification

| Route | PartnerAmd | PartnerStaffAmd | Superadmin | Notes |
|---|---|---|---|---|
| `/admin/dashboard` | **200 OK** | **200 OK** | **200 OK** | Partner-scoped dashboard |
| `/admin/users` | **200 OK** | **200 OK** | **200 OK** | Filtered to Ahmedabad territory |
| `/admin/users/379` (Ahmedabad) | **200 OK** | **200 OK** | **200 OK** | In-territory user accessible |
| `/admin/users/381` (Surat) | **403** | **403** | **200 OK** | `403 Territory Restricted` enforced |
| `/admin/partners` | **200 OK** | **200 OK** | **200 OK** | Partner overview |
| `/admin/partners/create` | **403** | **403** | **200 OK** | Superadmin only |
| `/admin/territories` | **403** | **403** | **200 OK** | Superadmin only |
| `/admin/partner-staff` | **200 OK** | **200 OK** | **200 OK** | Partner staff list |
| `/admin/partner-memberships` | **200 OK** | **200 OK** | **200 OK** | Territory memberships |
| `/admin/partner-payments` | **200 OK** | **200 OK** | **200 OK** | Territory payments |
| `/admin/partner-reports` | **200 OK** | **200 OK** | **200 OK** | Territory reports |
| `/admin/partner-logs` | **200 OK** | **200 OK** | **200 OK** | Territory logs |
| `/private/payments/72/receipt` | **200 OK** | **200 OK** | **200 OK** | In-territory payment receipt |
| `/private/kyc/55/front` | **403** | **403** | **200 OK** | KYC documents restricted to KYC reviewers / Superadmin |
| `/admin/admins`, `/admin/roles`, `/admin/settings`, `/admin/audit-logs` | **403** | **403** | **200 OK** | Global governance restricted |
| `/brand/*`, `/creator/*` | **403** | **403** | **403** | Cross-role isolation enforced |

**Summary:** Territory isolation (`200` for Ahmedabad user `379`, `403 Territory Restricted` for Surat user `381`) and Superadmin-only governance restrictions are intact.
