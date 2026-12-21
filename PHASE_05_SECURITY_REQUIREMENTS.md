# COLLABZA — Phase 05 Security Requirements

1. **Private Document Storage & Serving (`storage/kyc/`, `storage/payments/`, `storage/payment_qr/`):**
   - Stored strictly outside `public/` in `storage/` (protected by `storage/.htaccess` `Require all denied`).
   - Served exclusively via `PrivateFileController` with `AuthMiddleware`, strict ownership or Admin RBAC permission check (`payments.manage` / `verifications.manage`), `realpath()` path-traversal verification, `X-Content-Type-Options: nosniff`, and `Cache-Control: private, no-store`.
   - Raw filesystem paths and ID numbers are never exposed on public profiles, public JSON, or logs.
2. **Upload Validation (`Uploader::storePrivateDocument()`):**
   - Server-side `finfo_file(FILEINFO_MIME_TYPE)` check (`image/jpeg`, `image/png`, `application/pdf`), image dimension check (`getimagesize()`) for images, `%PDF-` magic header check for PDFs, max size `8 MB`, randomized 32-char hex filenames.
   - Rejects PHP/HTML/SVG/executable payloads even if renamed to `.jpg` or `.pdf`.
3. **Payment Integrity & Anti-Tampering:**
   - Package price and validity duration are always loaded from `membership_packages` on the server and saved as snapshots (`package_price_snapshot`, `validity_days_snapshot`).
   - Uploading proof never activates a membership (`status` starts at `'pending'`).
   - Manual approval uses a database transaction with `SELECT ... FOR UPDATE` row locking to prevent race-condition double approvals.
   - Creators cannot approve/reject their own payments (`AdminPermissionMiddleware('payments.manage')`).
4. **KYC & Payment Decoupling:**
   - Payment approval never sets `is_verified = 1`; KYC approval never activates a membership or approves a payment.
   - `profiles.is_verified` is derived strictly from the creator's latest KYC status (`1` only when latest status is `'approved'`).
5. **RBAC, CSRF & Audit Logging:**
   - All Admin routes enforce `AdminOnlyMiddleware` + granular `AdminPermissionMiddleware` (`memberships.manage`, `payments.manage`, `verifications.manage`).
   - All POST state changes enforce `CsrfMiddleware`.
   - Every payment & KYC review writes to `admin_logs` without logging sensitive ID numbers or file paths.
