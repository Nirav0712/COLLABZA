# COLLABZA — Phase 11: Hostinger Shared Hosting Compatibility

**Audit Date:** 2026-12-19

---

## Compatibility Matrix

| Requirement | Hostinger Target | Verified Status |
|---|---|---|
| **PHP Version** | PHP 8.2+ (Local tested on PHP 8.0.30) | **PASS** (`194` files scanned, `0` PHP 8.2 deprecations) |
| **Required Extensions** | `pdo`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `json`, `curl`, `session` (+ `gd`) | **PASS** (Local `gd=false` not required; all core extensions loaded) |
| **No Forbidden Stack** | Zero Node.js, VPS, Docker, MongoDB, WebSockets, or payment gateways | **PASS** |
| **Apache `.htaccess` & Routing** | Root `.htaccess` blocks internal dirs/dotfiles/`.sql`/`.md`/`.log` and rewrites to `public/`; `public/.htaccess` routes to `index.php` | **PASS** |
| **Public/Private Separation** | `storage/` protected by `storage/.htaccess` (`Require all denied`, `Deny from all`) | **PASS** |
| **File Permissions (Hostinger)** | Directories `0755`, PHP/static files `0644`, writable `storage/` (`logs`, `kyc`, `payments`, `requirements`, `cache`) `0755` | **OWNER ACTION REQUIRED** (verify on upload) |
| **HTTPS & Secure Cookies** | `SESSION_SECURE=true` and `APP_URL=https://...` | **OWNER ACTION REQUIRED** |
| **Mail / SMTP** | Hostinger SMTP / `MAIL_FROM_ADDRESS` configuration | **OWNER ACTION REQUIRED** |
| **Google Maps / Places API** | Manual/GPS fallback works (`PASS`); live Places/Geocoding API requires owner keys | **BLOCKED (OWNER ACTION REQUIRED)** |
