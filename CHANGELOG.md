# COLLABZA Changelog

## [1.0.0] - 2026-12-19 (Phase 10 — Multi-City Franchise, Location Intelligence & Hostinger Readiness)
### Added
- Created Phase 10 architecture, security, Hostinger deployment, database migration, environment, Google Maps setup, rollback, and production checklist guides.
- Added migration `009_phase10_franchise_location_security.sql` (`45` tables total, UTF-8 `database/schema.sql`) and Google Maps configuration in `.env.example` & `config/app.php`.
- Built `PartnerService`, `TerritoryScopeService`, `TerritoryAssignmentService`, `LocationIntelligenceService`, `AdminFranchiseController`, `LocationApiController`, `views/partials/location_picker.php`, and 8 Franchise & Territory Admin views.
- Enforced server-side territory isolation in `AdminUserService` and `AdminPeopleController`, and auto-assigned new registrations in `UserModel`.
- Expanded `tests/run_tests.php` to `273 passed, 0 failed` (`194` PHP files linted) and verified end-to-end in isolated Chrome CDP (`CHROME_CDP_PHASE10_OK`).

## [0.9.0] - 2026-12-19 (Phase 09)
### Added
- Created `PHASE_09_IMPLEMENTATION_PLAN.md`, `PHASE_09_DATABASE_PLAN.md`, `PHASE_09_RBAC_MATRIX.md`, `PHASE_09_ADMIN_WORKFLOW.md`, `PHASE_09_SECURITY_REQUIREMENTS.md`, `PHASE_09_SECURITY_AUDIT.md`, and `PHASE_09_PROGRESS_REPORT.md`.
- Added migration `008_phase09_admin_governance.sql` (`users.status` `'deactivated'`, enriched `admin_logs`, seeded `moderator`/`finance-manager`/`support-manager` roles, updated `operations-manager`, seeded default `platform_settings`) and exported UTF-8 `database/schema.sql`.
- Updated `Auth::hasPermission()`, `Sanitizer`, `AdminLogService` (secret redaction + `listLogs()`), `DashboardController::admin()`, `views/admin/dashboard.php`, and `views/layouts/dashboard.php` (grouped RBAC-gated Admin sidebar).
- Built `AdminRbacService`, `AdminDashboardService`, `AdminUserService`, `AdminTaxonomyLocationService`, `AdminOversightService`, `AdminReportExportService`, and `AdminSettingsService`.
- Built `AdminPeopleController`, `AdminOversightController`, `AdminSystemController`, and 15 new Admin views (`users`, `user_detail`, `brands`, `creators`, `admins`, `roles`, `quotations`, `conversations`, `followers`, `notifications`, `categories`, `locations`, `reports`, `audit_logs`, `settings`).
- Expanded `tests/run_tests.php` to `250 passed, 0 failed` (`179` PHP files linted) and verified end-to-end in isolated Chrome CDP (`CHROME_CDP_PHASE09_OK`).

## [0.8.0] - 2026-12-19 (Phase 08)
### Added
- Created `PHASE_08_IMPLEMENTATION_PLAN.md`, `PHASE_08_DATABASE_PLAN.md`, `PHASE_08_WORKFLOW_RULES.md`, `PHASE_08_PRIVACY_RULES.md`, `PHASE_08_SECURITY_REQUIREMENTS.md`, `PHASE_08_SECURITY_AUDIT.md`, and `PHASE_08_PROGRESS_REPORT.md`.
- Added migration `007_phase08_followers_reviews_analytics.sql` extending `followers`, `quotations` (`completed` status), `reviews` (4 sub-ratings + `quotation_id` + `uq_review_collab_pair`), `profile_views`, and creating `review_moderation_logs` (`39` tables total).
- Built `FollowerModel`, `FollowerService`, `ReviewModel`, `ReviewService`, `QuotationService::markCompleted()`, `ProfileAnalyticsService`, and extended `NotificationService` for Inbox management.
- Built `FollowerController`, `ReviewController`, `NotificationController`, `AdminPhase8Controller`, and 6 new views (`shared/followers`, `shared/reviews`, `shared/notifications`, `shared/analytics`, `admin/reviews`, `admin/engagement`), plus updated public profile, navbar (`Inbox (N)`), dashboard layout, and brand requirement detail (`Mark Collaboration Complete`).
- Expanded `tests/run_tests.php` to `209 passed, 0 failed` (`154` PHP files linted) and verified end-to-end in isolated Chrome CDP (`CHROME_CDP_PHASE08_OK`).

## [0.7.1] - 2026-12-19 (Phase 07 Final Security & Regression Audit)
### Fixed
- Added `Database::transaction()` + `SELECT ... FOR UPDATE` row locking in `QuotationService::brandAction()` and `QuotationService::withdraw()` to prevent simultaneous accept/reject/withdraw race overwrites.
- Enforced expired requirement rejection (`deadline`/`expires_at`) in `QuotationService::submitOrRevise()`.
- Synchronized MySQL/MariaDB session timezone (`SET time_zone = '+05:30'`) in `Database::connect()` to match PHP `Asia/Kolkata` on Hostinger Shared Hosting.
- Expanded `tests/run_tests.php` to `192 passed, 0 failed` and published `PHASE_07_FINAL_AUDIT_PLAN.md`, `PHASE_07_FINAL_SECURITY_AUDIT.md`, and `PHASE_07_FINAL_AUDIT_REPORT.md`.

## [0.7.0] - 2026-12-18 (Phase 07)
### Added
- Created `PHASE_07_IMPLEMENTATION_PLAN.md`, `PHASE_07_DATABASE_PLAN.md`, `PHASE_07_WORKFLOW_RULES.md`, `PHASE_07_PRIVACY_RULES.md`, `PHASE_07_SECURITY_REQUIREMENTS.md`, `PHASE_07_SECURITY_AUDIT.md`, and `PHASE_07_PROGRESS_REPORT.md`.
- Added migration `006_phase07_requirements_quotations_chat.sql` extending `requirements` & `quotations` and creating `requirement_attachments`, `requirement_moderation_logs`, and `quotation_versions` (`38` tables total).
- Built `RequirementService`, `QuotationModel`, `QuotationService`, `ConversationModel`, `ConversationService`, and `ConversationContactUnlockService` (authoritative backend mobile-unlock gatekeeper).
- Built `BrandRequirementController`, `QuotationController`, `ConversationController`, `AdminRequirementController`, private attachment streaming in `PrivateFileController`, and 9 new/updated Brand, Creator, Shared, and Admin views.
- Expanded `tests/run_tests.php` to `187 passed, 0 failed` (`139` PHP files linted) and completed full end-to-end Chrome CDP verification.

## [0.6.0] - 2026-12-18 (Phase 06)
### Added
- Created `PHASE_06_IMPLEMENTATION_PLAN.md`, `PHASE_06_DATABASE_PLAN.md`, `PHASE_06_RANKING_RULES.md`, `PHASE_06_DISTRIBUTION_RULES.md`, `PHASE_06_SECURITY_AUDIT.md`, and `PHASE_06_PROGRESS_REPORT.md`.
- Added migration `005_phase06_ranking_distribution.sql` (`ranking_tiers`, `ranking_history`, `lead_distribution_logs`, `ranking_allocations` extensions with `active_slot_key` unique constraint, `requirements` distribution/expiry extensions, and configurable `platform_settings` keys; `35` tables total).
- Built `RankingTierModel`, `RankingSettingsModel`, `RankingModel`, `DistributionSettingsModel`, `RequirementModel`, and `LeadDistributionModel`.
- Built `RankingCalculationService`, `LeadEligibilityService`, `LeadDistributionService`, and Hostinger-compatible CLI cron `cron/process_lead_distribution.php`.
- Built `AdminRankingController`, `AdminDistributionController`, and `CreatorRankingController`, plus 7 responsive views (`admin/ranking_tiers`, `admin/rankings`, `admin/distribution_settings`, `admin/lead_analytics`, `creator/rankings`, `creator/leads`, `creator/lead_detail`) and `.kpi-grid` / `.kpi-card` UI styles.
- Expanded `tests/run_tests.php` to `160 passed, 0 failed` (`120` PHP files linted) and verified end-to-end in isolated Chrome CDP across Desktop, Tablet, and Mobile.

## [0.5.0] - 2026-12-18 (Phase 05)
### Added
- Created `PHASE_05_IMPLEMENTATION_PLAN.md`, `PHASE_05_DATABASE_PLAN.md`, `PHASE_05_SECURITY_REQUIREMENTS.md`, `PHASE_05_SECURITY_AUDIT.md`, and `PHASE_05_PROGRESS_REPORT.md`.
- Added migration `004_phase05_membership_payments_kyc.sql` (`is_visible`/`access_status` on packages, snapshot/renewal/expiry notification fields on `memberships`, `under_review` & proof/snapshot fields on `payments`, optional `back_file_path`/confirmation/remarks on `verifications`, plus `membership_history` and `kyc_review_history` tables; `32` tables total).
- Extended `Uploader` with private non-public storage helpers (`storePrivateDocument`, `resolvePrivateFile`, `deletePrivateFile`) and created protected `storage/payments/`, `storage/payment_qr/` directories.
- Built `PackageModel`, `PaymentSettingsModel`, `MembershipModel`, `PaymentModel`, `VerificationModel`, and `NotificationService`, `AdminLogService`, `MembershipService`, `KycService`.
- Built `PrivateFileController` (`/private/payments/{id}/receipt`, `/private/kyc/{id}/{side}`, `/media/payment-qr`) enforcing authenticated ownership or RBAC permissions (`payments.manage`, `verifications.manage`) with `no-store` and `nosniff` headers.
- Built creator membership/payment/KYC views (`views/creator/membership.php`, `membership_pay.php`, `kyc.php`), admin panel views (`views/admin/packages.php`, `payment_settings.php`, `payments.php`, `payment_detail.php`, `kyc_list.php`, `kyc_detail.php`, `memberships.php`), DB-driven `/pricing`, and Hostinger-compatible CLI expiry cron (`cron/expire_memberships.php`).
- Expanded `tests/run_tests.php` to `132 passed, 0 failed` across `100` PHP files and completed Chrome CDP verification across Desktop, Tablet, and Mobile.

## [0.4.0] - 2026-12-18 (Phase 04)
### Added
- Created `PHASE_04_IMPLEMENTATION_PLAN.md`, `PHASE_04_SECURITY_AUDIT.md`, and `PHASE_04_PROGRESS_REPORT.md`.
- Added migration `003_phase04_portfolio_privacy.sql` extending `profiles` (`languages`, `experience`, `skills`, `services_offered`) and adding `profile_categories`, `portfolio_items`, `social_links`, and `profile_privacy_settings`.
- Built `PrivacyFilterService`, `ProfilePrivacyService`, and `LinkValidatorService`.
- Built `PortfolioModel`, `SocialLinkModel`, `PrivacySettingsModel`, and controllers (`PortfolioController`, `SocialLinkController`, `PrivacyController`, `PublicProfileController`).
- Added safe upload deletion (`Uploader::deletePublicImage`) and separated upload directories (`avatars/`, `logos/`, `covers/`, `portfolios/`).
- Built responsive Portfolio Manager (with image/video Lightbox modal), Social Links manager (10 platforms including Google Drive & Personal WhatsApp), Granular Privacy Controls, and SEO-friendly public profile pages (`/creators/{slug}`, `/brands/{slug}`).
- Updated `/creators` directory to query live database public profiles.
- Expanded `tests/run_tests.php` to 105 automated checks and verified end-to-end in Chrome CDP.

## [0.3.0] - 2026-12-18 (Phase 03)
### Added
- Created `PHASE_03_IMPLEMENTATION_PLAN.md`, `PHASE_03_SECURITY_AUDIT.md`, and `PHASE_03_PROGRESS_REPORT.md`.
- Added migration `002_phase03_auth_profile_fields.sql` (`users.full_name`, `users.terms_accepted_at`, unique `profiles.mobile_number`).
- Built `Auth`, `RateLimiter`, `Uploader`, and RBAC middleware (`CsrfMiddleware`, `AuthMiddleware`, `GuestMiddleware`, `RoleMiddleware`, `BrandOnlyMiddleware`, `CreatorOnlyMiddleware`, `AdminOnlyMiddleware`, `AdminPermissionMiddleware`).
- Built `TaxonomyModel`, `LocationModel`, `UserModel`, `ProfileModel`, and `CreatorStatusModel`.
- Built `AuthController`, `DashboardController`, and `ProfileController` with Brand/Creator registration, login throttling, POST CSRF logout, role dashboards, and owner-scoped profile onboarding.
- Built auth views, dashboard layout, Brand/Creator dashboards & profile settings views, and Admin RBAC overview shell.
- Added password visibility toggles, dependent City→Locality / Category→Subcategory selectors, and submit loading states in `app.js` and `app.css`.

## [0.2.1] - 2026-12-18 (Phase 02 Verification & UI Polish)
### Fixed
- Prevented price wrapping on `Pro Top 15 & Top 20` card and aligned `.price-amount` across all 4 membership cards.
- Added `flex-wrap: wrap` on `/requirements` card badge and action rows to eliminate desktop card overflow and `390px` mobile horizontal overflow.
- Added `white-space: nowrap` on `.pill` badges, tightened hero/directory input placeholders, balanced mobile hero CTA button widths, and aligned `/creators` card heights and subtitles.
- Executed `applyFilters()` on initial `/creators` page load so hero search query parameters filter immediately.
- Added `public/favicon.svg` and `/favicon.ico` `204` handler to eliminate browser `404` console noise.
- Updated `database/migrate.php`, `database/schema.sql`, `database/migrations/001_initial_schema.sql`, and `app/Core/Database.php` for idempotent MariaDB seeding (`STORED` generated keys) and `STRICT_TRANS_TABLES`.

## [0.2.0] - 2026-12-18 (Phase 02)
### Added
- Created SaaS design system tokens (`public/assets/css/tokens.css`) and responsive stylesheet (`public/assets/css/app.css`).
- Added Vanilla JS interactivity (`public/assets/js/app.js`) for mobile navigation drawer, Brand/Creator workflow tabs, and client-side directory filters.
- Built shared layout and partials (`views/layouts/main.php`, `views/partials/navbar.php`, `views/partials/footer.php`, `views/partials/flash.php`).
- Built `app/Controllers/HomeController.php` and public views (`home`, `creators`, `requirements`, `pricing`, `how_it_works`, `auth_notice`).
- Wired Phase 02 routes (`/`, `/creators`, `/requirements`, `/pricing`, `/how-it-works`, `/login`, `/register`, `/health`) in `public/index.php`.

## [0.1.0] - 2026-12-18 (Phase 01)
### Added
- Initialized modular PHP folder structure (`app/`, `config/`, `database/`, `public/`, `storage/`, `views/`, `cron/`, `tests/`).
- Added Hostinger shared hosting `.htaccess` security rules protecting internal directories and disabling PHP execution in `public/uploads/`.
- Created zero-dependency `.env` loader (`config/env.php`) and configuration modules (`app.php`, `database.php`, `security.php`).
- Built Core PHP framework classes: `Autoloader`, `Bootstrap`, `Database`, `Session`, `Csrf`, `Sanitizer`, `Validator`, `Logger`, `Request`, `Response`, `Router`, `View`, and `Helpers`.
- Designed normalized MySQL/MariaDB schema (`database/migrations/001_initial_schema.sql`), `database/schema.sql`, idempotent `database/seeds/001_initial_seed.sql`, and CLI `database/migrate.php`.
- Added automated CLI test suite (`tests/run_tests.php`).
