# COLLABZA — Phase 03 Implementation Plan
## Authentication, Registration, Role Management & Onboarding

**Audit Date:** 2026-12-18  
**Local Runtime:** PHP `8.0.30` + MariaDB `10.4.32` (Production Target: PHP `8.2+`, Hostinger Shared Hosting)

---

## 1. Existing Architecture Audit Summary

- **Core Foundation (`app/Core/`):** `Autoloader`, `Bootstrap`, `Database` (PDO with `ATTR_EMULATE_PREPARES = false` and `STRICT_TRANS_TABLES`), `Session` (local `storage/sessions` save path, `httponly`, `samesite=Lax`), `Csrf` (64-char hex token + `hash_equals`), `Sanitizer`, `Validator`, `Logger`, `Request`, `Response`, `Router` (supports route middleware), `View`, and `Helpers`.
- **Database Schema (`001_initial_schema.sql`):** 26 InnoDB tables already exist, including `users`, `admin_roles`, `profiles`, `categories`, `subcategories`, `locations`, `memberships`, `payments`, `verifications`, `portfolios`, and `rate_limits`.
- **Public UI (`views/layouts/main.php`, `views/partials/navbar.php`, `public/assets/css/app.css`):** Existing Phase 02 SaaS design system and routes (`/`, `/creators`, `/requirements`, `/pricing`, `/how-it-works`, `/health`, plus temporary `/login` and `/register` preview routes).

---

## 2. Database Migration Plan (`002_phase03_auth_profile_fields.sql`)

1. **Why the change is required:**
   - Brand and Creator registration both capture **Full Name** (`users.full_name`) separately from the business/professional display name (`profiles.display_name`) and require explicit **Terms & Privacy Acceptance** (`users.terms_accepted_at`).
   - Normalized **Mobile Number** must be enforced unique across registered accounts (`profiles.mobile_number` `UNIQUE KEY`) to prevent duplicate mobile registrations at the database level as well as application validation.
2. **Tables affected:**
   - `users`: add nullable `full_name VARCHAR(150) DEFAULT NULL AFTER uuid` and nullable `terms_accepted_at DATETIME DEFAULT NULL AFTER email_verified_at`.
   - `profiles`: add `UNIQUE KEY uq_profiles_mobile_number (mobile_number)` (nullable column allows multiple `NULL`s for admin accounts while enforcing uniqueness for all non-null mobile values).
3. **Backward compatibility:**
   - 100% additive and non-destructive; existing rows remain valid without modification.
4. **Rollback strategy:**
   - `ALTER TABLE profiles DROP INDEX uq_profiles_mobile_number;`
   - `ALTER TABLE users DROP COLUMN terms_accepted_at, DROP COLUMN full_name;`
5. **Testing policy:**
   - Test `002_phase03_auth_profile_fields.sql` against a separate temporary database first before applying to `collabza`.

---

## 3. Modules & Files to Implement

### Core Security & Infrastructure
- `app/Core/Bootstrap.php`: Add `Bootstrap::db()` lazy PDO connector + share authenticated user summary safely with views (`Auth::user()`).
- `app/Core/Auth.php`: Session authentication state (`check()`, `id()`, `user()`, `role()`, `login()`, `logout()`, `hasPermission()`).
- `app/Core/RateLimiter.php`: DB-backed `rate_limits` throttling for login, registration, and sensitive actions with fail-safe cleanup.
- `app/Core/Uploader.php`: Safe image upload validator (`UPLOAD_ERR_OK`, size limit from `config/security.php`, `finfo_file` MIME check, `getimagesize()` image verification, randomized `bin2hex(random_bytes(16))` filenames, non-executable `public/uploads/avatars/` storage).

### Middleware (`app/Middleware/`)
- `CsrfMiddleware.php`: Enforces `Csrf::verify()` on POST routes (`419` / flash redirect on failure).
- `AuthMiddleware.php`: Requires authenticated active user; redirects guests to `/login` (or `401` JSON for AJAX).
- `GuestMiddleware.php`: Redirects already-authenticated users away from `/login` and `/register` to `/dashboard`.
- `RoleMiddleware.php` + `BrandOnlyMiddleware.php` / `CreatorOnlyMiddleware.php` / `AdminOnlyMiddleware.php`: Enforces role-based access (`403 Forbidden` via safe error page on unauthorized role access).

### Models (`app/Models/`)
- `UserModel.php`: User lookup by email/id, transactional account creation, `last_login_at` update, admin role permissions lookup.
- `ProfileModel.php`: Profile lookup by `user_id`, normalized mobile uniqueness check, unique username generation, safe profile update (strictly field-whitelisted, preserving omitted optional fields), and profile completion calculation.
- `TaxonomyModel.php`: Fetches active `categories` and `subcategories` directly from MySQL/MariaDB.
- `LocationModel.php`: Fetches active `city` and `locality` records (with parent state/country resolution) directly from MySQL/MariaDB.
- `CreatorStatusModel.php`: Reads actual `memberships` (with `membership_packages`), `verifications` (KYC), and `portfolios` counts for the Creator Dashboard (honest pending/not-submitted states).

### Controllers (`app/Controllers/`)
- `AuthController.php`:
  - `GET /register` — Role chooser (Brand vs. Creator)
  - `GET /register/brand`, `POST /register/brand` — Brand registration
  - `GET /register/creator`, `POST /register/creator` — Creator registration
  - `GET /login`, `POST /login` — Email/password authentication with throttling, status check, session regeneration, and safe auth logging
  - `POST /logout` — CSRF-protected logout
- `DashboardController.php`:
  - `GET /dashboard` — Role-based dispatcher (`brand` → `/brand/dashboard`, `creator` → `/creator/dashboard`, `admin`/`superadmin` → `/admin/dashboard`)
  - `GET /brand/dashboard` — Brand dashboard (welcome, profile completion %, summary, account status, Phase 04/07 empty states)
  - `GET /creator/dashboard` — Creator dashboard (welcome, profile completion %, real DB membership/KYC status, quick links, honest guidance)
  - `GET /admin/dashboard` — Admin/Superadmin RBAC-protected overview shell (Admin/Superadmin only)
- `ProfileController.php`:
  - `GET /brand/profile`, `POST /brand/profile` — Brand onboarding & profile edit (strictly `Auth::id()` owner-scoped)
  - `GET /creator/profile`, `POST /creator/profile` — Creator onboarding & profile edit (strictly `Auth::id()` owner-scoped)

### Views & Assets
- `views/auth/register_choice.php`, `views/auth/register_brand.php`, `views/auth/register_creator.php`, `views/auth/login.php`
- `views/layouts/dashboard.php`, `views/brand/dashboard.php`, `views/brand/profile.php`, `views/creator/dashboard.php`, `views/creator/profile.php`, `views/admin/dashboard.php`
- `views/partials/navbar.php` updated to show Dashboard + CSRF POST Logout when logged in, and Sign In / Join COLLABZA when logged out.
- `public/assets/css/app.css` + `public/assets/js/app.js`: Form layouts, field error states, password visibility toggles, dependent City → Locality selector helper, submit loading/disabled states, and dashboard cards/sidebar layout.

---

## 4. Production Notes (Pending Post-Phase-03)
- Email verification (`email_verified_at`) remains `NULL` on registration in local environments where SMTP/mailer delivery is not configured; status is stored honestly as `Unverified Email` (pending SMTP configuration in Phase 10 / production). No fake verification flag will be written.
