# COLLABZA — Phase 05 Implementation Plan
## Membership Management, Manual Payments & KYC Verification

**Audit Date:** 2026-12-18  
**Prerequisites Completed:** Phases 01–04 (105/105 automated tests & Chrome CDP verified).

---

## 1. Existing Codebase Audit Summary

- **Existing Tables Reused:** `membership_packages` (5 seeded slabs), `memberships`, `payments`, `verifications`, `notifications`, `admin_logs`, `platform_settings`, `admin_roles` (already defines `memberships.manage`, `payments.manage`, `verifications.manage`, `dashboard.view`).
- **Existing Core & Middleware:** `Database` (PDO strict mode + transactions), `Auth` (`hasPermission()`), `CsrfMiddleware`, `CreatorOnlyMiddleware`, `AdminOnlyMiddleware`, `AdminPermissionMiddleware`, `Uploader`, `Logger`.
- **Existing Creator Dashboard & Public Profile:** `DashboardController::creator()`, `CreatorStatusModel`, `views/creator/dashboard.php`, `views/public/profile.php` (`is_verified` badge gated by DB flag).

---

## 2. Architecture & Modules to Implement

### A. Private Storage & Uploader Extensions (`app/Core/Uploader.php`, `app/Controllers/PrivateFileController.php`)
- Extend `Uploader` with `storePrivateDocument()` supporting `image/jpeg`, `image/png`, `application/pdf` (with `finfo_file()`, `getimagesize()` for images, magic-byte `%PDF-` check for PDFs, `<= 8 MB`, randomized 32-char hex filenames) into `storage/kyc/` and `storage/payments/` (protected by `storage/.htaccess` `Require all denied`).
- Implement `PrivateFileController`:
  - `GET /private/payments/{id}/receipt` — accessible ONLY to payment owner (`user_id === Auth::id()`) or Admin with `payments.manage`.
  - `GET /private/kyc/{id}/{side}` (`front` / `back`) — accessible ONLY to KYC owner (`user_id === Auth::id()`) or Admin with `verifications.manage`.
  - `GET /media/payment-qr` — accessible to authenticated Creators and Admins (`storage/payment_qr/`).
  - Streams file with `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, and strict `realpath()` path-traversal checks.

### B. Services (`app/Services/`)
- `NotificationService.php`: Writes internal notifications to `notifications` with idempotent key/window deduplication.
- `AdminLogService.php`: Writes immutable audit entries to `admin_logs` (`admin_id`, `action`, `target_type`, `target_id`, `details_json`, `ip_address`).
- `MembershipService.php`:
  - **Renewal Calculation Rule:**
    - If Creator has an active membership whose `expiry_date >= CURDATE()`, renewal extends from `previous_expiry_date + 1 day` (`DATE_ADD(expiry_date, INTERVAL validity_days DAY)`), marking the prior membership row `expired`/`superseded` or updating cleanly while recording a separate `membership_history` row (`event_type = 'renewed'`, `previous_expiry_date` preserved).
    - If Creator has no active membership or prior membership is expired (`expiry_date < CURDATE()`), `start_date = approval_date (CURDATE())`, `expiry_date = DATE_ADD(CURDATE(), INTERVAL (validity_days - 1) DAY)` (or `+ validity_days` consistently: e.g. `start_date = today`, `expiry_date = today + validity_days`). Let's use `expiry_date = start_date + validity_days` cleanly and document it clearly!
  - **Manual Payment Approval (Transactional + Row-Locked):**
    - Uses `SELECT ... FOR UPDATE` on `payments` inside `Database::transaction()`.
    - Rejects duplicate approval if `status` is already `approved` or `rejected`.
    - Updates `payments` (`status = 'approved'`, `reviewed_by`, `reviewed_at`), creates/activates `memberships` with price & validity snapshots, records `membership_history`, inserts notification, and records `admin_logs`.
  - **Idempotent Expiry Evaluation (`expireDueMemberships()`):**
    - Finds `memberships` where `status = 'active' AND expiry_date < CURDATE()`.
    - Updates status to `'expired'`, inserts `membership_history` (`event_type = 'expired'`) only if not already logged for that membership+expiry, and sends non-duplicate expiry notification.
    - Called by `cron/expire_memberships.php` AND checked server-side on Creator membership reads.
- `KycService.php`:
  - Per-document-type validation rules:
    - `aadhaar`, `driving_license`, `voter_id`, `business_id`, `other`: Front + Back required.
    - `pan`, `passport`: Front required; Back optional.
  - Strictly decoupled from payment approval!
  - Updates `profiles.is_verified` (`1` ONLY when latest KYC submission status is `approved`; resets to `0` if a new submission moves latest status to `pending_review` / `reupload_required` / `rejected`).
  - Records every review decision in `kyc_review_history`, notifies creator, and writes `admin_logs`.

### C. Models (`app/Models/`)
- `PackageModel.php`: CRUD for `membership_packages`, active/visible filtering, price & validity validation.
- `PaymentSettingsModel.php`: Reads/saves admin payment configuration in `platform_settings` (`group_name = 'payment_config'`).
- `PaymentModel.php`: Payment submission, server-side package price snapshot, search/filter by status/date/creator, private lookup.
- `MembershipModel.php`: Active/latest membership lookup, remaining days, renewal eligibility, membership history.
- `VerificationModel.php`: Latest KYC status, submission history, `kyc_review_history` audit trail, search/filter for admin.

### D. Creator & Admin Controllers + Views
- **Creator:**
  - `GET /creator/membership` (`MembershipController::index`) — Overview, Available Packages, Payment History, Membership History.
  - `GET /creator/membership/pay/{packageId}`, `POST /creator/membership/pay` — Configured manual payment instructions + proof submission.
  - `GET /creator/kyc`, `POST /creator/kyc` (`KycController::index`, `submit`) — KYC submission & re-upload workflow + history.
- **Admin (RBAC-Protected):**
  - `GET /admin/dashboard` — Live pending payments count, pending KYC count, active/expired memberships, quick links.
  - `GET /admin/packages`, `POST /admin/packages/store`, `POST /admin/packages/{id}/update`, `POST /admin/packages/{id}/toggle` (`memberships.manage`).
  - `GET /admin/payments`, `GET /admin/payments/{id}`, `POST /admin/payments/{id}/review`, `POST /admin/payments/{id}/approve`, `POST /admin/payments/{id}/reject` (`payments.manage`).
  - `GET /admin/kyc`, `GET /admin/kyc/{id}`, `POST /admin/kyc/{id}/approve`, `POST /admin/kyc/{id}/reject`, `POST /admin/kyc/{id}/reupload` (`verifications.manage`).
  - `GET /admin/payment-settings`, `POST /admin/payment-settings` (`payments.manage`).
- **Cron:** `cron/expire_memberships.php` (Hostinger CLI cron script).
