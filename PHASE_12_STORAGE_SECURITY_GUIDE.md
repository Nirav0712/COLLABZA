# COLLABZA — Phase 12: Storage & File Security Guide

---

## 1. Public vs. Private Storage Separation

| Content Type | Storage Location | Public URL Access? | Access Mechanism |
|---|---|---|---|
| KYC Front/Back Documents | `storage/kyc/` | **NO** (`403` via `storage/.htaccess`) | `GET /private/kyc/{id}/{side}` (`PrivateFileController` — owner or `kyc.view` admin only) |
| Payment Proofs / Receipts | `storage/payments/` | **NO** (`403`) | `GET /private/payments/{id}/receipt` (owner or `payments.view` + territory) |
| Payment QR Code | `storage/payment_qr/` | **NO** (`403`) | `GET /media/payment-qr` (authenticated creator/admin/partner) |
| Requirement Attachments | `storage/requirements/` | **NO** (`403`) | `GET /private/requirements/attachments/{id}` (owning brand, distributed creator, or admin) |
| Application Logs & Sessions | `storage/logs/`, `storage/sessions/` | **NO** (`403`) | Server-side only |
| Portfolio & Profile Images | `public/uploads/` | **YES** (public assets) | Served directly under `/uploads/...` |

---

## 2. Upload Validation & Backup

- **Validation (`Uploader.php`):** Enforces `finfo` MIME inspection, `getimagesize()` for images, `%PDF-` header check for PDFs, `max_image_bytes` (`5 MB`), `max_kyc_bytes` (`8 MB`), randomized filenames (`bin2hex(random_bytes(16))`), and path-traversal blocking.
- **Permissions:** `0755` on `storage/` and all subdirectories, `0644` on `.htaccess` and uploaded files.
- **Backup & Restore:** Always archive `public_html/storage/` (`kyc/`, `payments/`, `requirements/`, `logs/`) alongside database dumps so file paths in DB match stored files.
