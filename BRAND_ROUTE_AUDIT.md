# COLLABZA — Brand Route Audit (`/brand/*`)

**Audit Date:** 2026-12-19  
**Tested Account:** `Brand1` (`DEMO_2026_Aurelia_Fashion`)

---

## 1. Route Results

| Route | Brand1 Result | Non-Brand Roles | Notes |
|---|---|---|---|
| `/brand/dashboard` | **200 OK** | **403** | Dashboard loads cleanly |
| `/brand/profile` | **200 OK** | **403** | Brand profile management |
| `/brand/portfolio` | **200 OK** | **403** | Portfolio items management |
| `/brand/links` | **200 OK** | **403** | Social & external links |
| `/brand/privacy` | **200 OK** | **403** | Privacy settings |
| `/brand/requirements` | **200 OK** | **403** | Requirements list |
| `/brand/requirements/create` | **200 OK** | **403** | Create requirement form |
| `/brand/requirements/99` | **200 OK** | **403** | Owning brand views requirement & quotations |
| `/brand/requirements/99/edit` | **302 -> `/brand/requirements/99`** | **403** | Published/active requirement cannot be edited directly |
| `/conversations/35` | **200 OK** | **403** (except Creator1) | Brand1 is participant |
| `/private/payments/72/receipt` | **403** | — | Brand cannot access creator payment receipts |
| `/private/kyc/55/front` | **403** | — | Brand cannot access creator KYC documents |

**Summary:** Zero unexpected 403s, zero 500s, zero 404s.
