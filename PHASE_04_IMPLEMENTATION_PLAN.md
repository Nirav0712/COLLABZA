# COLLABZA — Phase 04 Implementation Plan
## Portfolio, Social Links, Public Profiles & Privacy Controls

**Audit Date:** 2026-12-18  
**Prerequisites Completed:** Phases 01, 02, and 03 (66/66 automated tests & Chrome CDP verified).

---

## 1. Existing Architecture Audit Summary

- **Existing Tables Reused:** `users`, `profiles` (already has `tagline`, `bio`, `avatar_path`, `cover_path`, `website_url`, `privacy_level`, `starting_price`, `currency`, `is_verified`), `categories`, `subcategories`, `locations`, `followers`.
- **Existing Uploader (`app/Core/Uploader.php`):** Already validates `UPLOAD_ERR_OK`, `finfo_file` MIME, `getimagesize()`, file size, and randomized 32-char hex filenames into `public/uploads/<subdir>/`. Will extend with `Uploader::deletePublicImage()` (with `realpath` path-traversal checks) and separate directories: `avatars/`, `covers/`, `portfolios/`, `logos/`.
- **Existing Profiles & Auth (`ProfileController`, `ProfileModel`, `Auth`, `Middleware/*`):** Strictly owner-scoped (`Auth::id()`), RBAC-enforced (`BrandOnlyMiddleware`, `CreatorOnlyMiddleware`), CSRF-protected (`CsrfMiddleware`).

---

## 2. Database Migration Plan (`003_phase04_portfolio_privacy.sql`)

1. **Extend `profiles` (additive nullable columns):**
   - `languages VARCHAR(255) DEFAULT NULL`
   - `experience VARCHAR(100) DEFAULT NULL`
   - `skills TEXT DEFAULT NULL`
   - `services_offered TEXT DEFAULT NULL`
2. **New `profile_categories` table (additional professional categories):**
   - `id`, `user_id` (FK `users` CASCADE), `category_id` (FK `categories` CASCADE), `created_at`
   - `UNIQUE KEY uq_profile_categories_pair (user_id, category_id)`
3. **New `portfolio_items` table:**
   - `id`, `user_id` (FK `users` CASCADE), `title`, `description`, `category_id` (FK `categories` SET NULL), `work_category`, `media_type` (`image`, `video`, `link`), `image_path`, `video_url`, `project_url`, `sort_order`, `is_featured`, `is_published`, `created_at`, `updated_at`
4. **New `social_links` table:**
   - `id`, `user_id` (FK `users` CASCADE), `platform` (`instagram`, `facebook`, `youtube`, `behance`, `dribbble`, `linkedin`, `website`, `google_drive`, `whatsapp`, `custom`), `title`, `url`, `sort_order`, `is_active`, `created_at`, `updated_at`
5. **New `profile_privacy_settings` table:**
   - `id`, `user_id` (UNIQUE FK `users` CASCADE), `profile_visibility` (`public`, `followers`, `private`), `portfolio_visibility` (`public`, `followers`, `private`), `social_links_visibility` (`public`, `followers`, `private`), `about_visibility` (`public`, `followers`, `private`), `contact_visibility` (`private`, `followers`, `public` — default `private`), `updated_at`, `created_at`
   - Kept synchronized with `profiles.privacy_level`.
6. **Backward compatibility & rollback:**
   - Zero existing tables dropped or truncated; `003` tested on isolated DB `_collabza_mig03_test` first, then applied to `collabza`. `database/schema.sql` updated for fresh installs.

---

## 3. Services, Models, Controllers & Routes

### Services (`app/Services/`)
- `PrivacyFilterService.php`:
  - Detects and rejects phone numbers, emails, word-encoded phone numbers, obfuscated contacts (`[at]`, `dot`), and WhatsApp leaks inside public text fields (`tagline`, `bio`, `skills`, `services_offered`, `portfolio_items.description`).
- `ProfilePrivacyService.php`:
  - Centralizes server-side authorization for viewing profiles (`canViewProfile`, `canViewSection`, `canViewEmailAndWhatsApp`, `canViewMobile`).
  - Checks `followers` table (`status = 'accepted'`) for `followers`-only visibility.
  - **Strict rule:** `mobile_number` is NEVER exposed on public/follower profile pages or JSON responses (only owner/admin on own profile, preserving Phase 07 conversation-specific mobile unlock).
- `LinkValidatorService.php`:
  - Validates and normalizes platform URLs for Instagram, Facebook, YouTube, Behance, Dribbble, LinkedIn, Personal Website, Google Drive, Personal WhatsApp URL, and Custom URL; parses safe YouTube/Vimeo embed URLs for portfolio video modal previews.

### Models (`app/Models/`)
- Update `ProfileModel.php`: support full Creator & Brand Phase 04 fields (`tagline`, `cover_path`, `starting_price`, `languages`, `experience`, `skills`, `services_offered`, `additional_categories`, `privacy_level`), public lookup by `username` slug, and database-backed directory search (returning safe public fields only).
- `PortfolioModel.php`: owner-scoped CRUD, display ordering (`sort_order`), featured toggle, published filtering.
- `SocialLinkModel.php`: owner-scoped CRUD, ordering, active filtering.
- `PrivacySettingsModel.php`: load/create/update granular privacy settings + sync `profiles.privacy_level`.

### Controllers & Routes
- `ProfileController.php`: expand `editCreator`/`updateCreator` & `editBrand`/`updateBrand` with cover upload, logo (`logos/`), avatar (`avatars/`), additional categories, skills, services, languages, experience, starting price, and anti-contact-leak validation.
- `PortfolioController.php`: `GET /creator/portfolio`, `POST /creator/portfolio/store`, `POST /creator/portfolio/{id}/update`, `POST /creator/portfolio/{id}/delete`, `POST /creator/portfolio/{id}/move` (`CreatorOnlyMiddleware` + `CsrfMiddleware`).
- `SocialLinkController.php`: `GET /creator/links`, `POST /creator/links/store`, `POST /creator/links/{id}/update`, `POST /creator/links/{id}/delete` (`CreatorOnlyMiddleware` + `CsrfMiddleware`), plus `GET /brand/links` & POST endpoints (`BrandOnlyMiddleware` + `CsrfMiddleware`).
- `PrivacyController.php`: `GET /creator/privacy`, `POST /creator/privacy`, `GET /brand/privacy`, `POST /brand/privacy`.
- `PublicProfileController.php`: `GET /creators/{slug}` and `GET /brands/{slug}` enforcing `ProfilePrivacyService` on the server, SEO title/meta/canonical tags, `404` for nonexistent/hidden profiles, `403` for private profiles with zero leaked HTML/meta data.
