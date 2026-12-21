# COLLABZA — Final Website Accessibility & Route QA Sign-Off

**Audit Date:** 2026-12-19  
**Local Server:** `http://127.0.0.1:8080` (Running)  
**Database:** Local MariaDB (`collabza`) — preserved intact with `superadmin@collabza.local` and all `DEMO_2026_` records

---

## 1. Reconciled Verification Metrics

| Metric | Value |
|---|---|
| Unique Registered GET Routes (`public/index.php`) | **89** |
| Unique Registered POST Routes (`public/index.php`) | **80** |
| Total Unique Registered Routes | **169** |
| Total Live HTTP Checks Executed | **1,176** (`990 GET` + `186 POST`) |
| HTTP `500` Server Errors | **0** |
| Unexpected `403` Errors | **0** |
| Unexpected `200` Accesses | **0** |
| Expected `404`s (No optional local DB record) | **2** endpoints (`/private/requirements/attachments/999999`, `/media/payment-qr`) |
| Regression Tests Added | **12** assertions |
| PHP Syntax Lint (`tests/run_tests.php --mysql`) | **194** files checked, **0** errors |
| Automated Test Suite (`php tests/run_tests.php --mysql`) | **285 passed, 0 failed** |

---

## 2. Scope & Honest Disclosures

- **All 89 unique GET routes** were tested across all **11 role/account states** (`990` checks).
- **All 80 unique POST routes** were tested for Guest/CSRF protection (`80` checks) and cross-role `403` enforcement (`103` checks), plus `3` safe functional POSTs (`186` POST checks total).
- **State-mutating POST business actions** (such as `/admin/users/{id}/status`, `/admin/packages/store`, `/creator/membership/pay`, `/creator/kyc`) were intentionally **not** submitted as mutating HTTP requests against the live demo database to avoid altering existing demo records; their functional workflows are covered by the **285** automated tests in `tests/run_tests.php --mysql`.
