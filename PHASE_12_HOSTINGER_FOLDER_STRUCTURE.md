# COLLABZA — Phase 12: Hostinger Folder Structure & Mapping

**Target:** Hostinger Shared Hosting (`public_html/`)

---

## Folder Mapping & Permissions

| Local / Package Path | Hostinger Destination | Access Classification | Required Permissions |
|---|---|---|---|
| `.htaccess` | `public_html/.htaccess` | Apache Rewrite & Security Guard | `0644` |
| `index.php` | `public_html/index.php` | Root Entry Fallback | `0644` |
| `.env.example` -> `.env` | `public_html/.env` | **Private** (blocked by `.htaccess`) | `0600` or `0644` |
| `public/` | `public_html/public/` | **Public Web Root Target** (via root `.htaccess`) | `0755` dirs / `0644` files |
| `public/uploads/` | `public_html/public/uploads/` | **Public** (Portfolio/Avatar images only) | `0755` |
| `app/` | `public_html/app/` | **Private** (blocked `403` by `.htaccess`) | `0755` dirs / `0644` files |
| `config/` | `public_html/config/` | **Private** (blocked `403` by `.htaccess`) | `0755` dirs / `0644` files |
| `views/` | `public_html/views/` | **Private** (blocked `403` by `.htaccess`) | `0755` dirs / `0644` files |
| `cron/` | `public_html/cron/` | **Private CLI-Only** (`403` over HTTP) | `0755` dirs / `0644` files |
| `database/` | `public_html/database/` | **Private** (`.sql` & `database/` blocked `403`) | `0755` dirs / `0644` files |
| `storage/` | `public_html/storage/` | **Private** (`storage/.htaccess` `Require all denied`) | `0755` |
| `storage/{kyc,payments,payment_qr,requirements,logs,sessions,cache}/` | `public_html/storage/*/` | **Private Writable Storage** | `0755` |

> **Critical Post-Upload Check:** Visit `https://YOUR_DOMAIN/storage/` and `https://YOUR_DOMAIN/.env` — both **must** return `403 Forbidden`.
