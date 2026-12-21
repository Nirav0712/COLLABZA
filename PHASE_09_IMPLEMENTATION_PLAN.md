# COLLABZA — Phase 09 Implementation Plan
## Complete Admin & Superadmin Governance Panel, RBAC & Platform Management

### 1. Audit Summary of Existing Modules (Reused, Not Duplicated)
- **Memberships, Packages & Payments (Phase 05):** `AdminMembershipController`, `PackageModel`, `MembershipModel`, `PaymentModel`, `PaymentSettingsModel`, `MembershipService`, `KycService`, `PrivateFileController` (`/admin/packages`, `/admin/memberships`, `/admin/payments`, `/admin/payment-settings`, `/admin/kyc`).
- **Rankings & Lead Distribution (Phase 06):** `AdminRankingController`, `AdminDistributionController`, `RankingCalculationService`, `LeadDistributionService` (`/admin/rankings`, `/admin/ranking-tiers`, `/admin/distribution-settings`, `/admin/lead-analytics`).
- **Requirements, Quotations & Conversations (Phase 07):** `AdminRequirementController`, `RequirementService`, `QuotationModel`, `ConversationModel` (`/admin/requirements`, `/admin/collaboration-analytics`).
- **Followers, Reviews & Engagement (Phase 08):** `AdminPhase8Controller`, `FollowerModel`, `ReviewModel`, `ReviewService`, `NotificationService`, `ProfileAnalyticsService` (`/admin/reviews`, `/admin/engagement`).
- **Core RBAC & Logging:** `Auth::hasPermission()`, `AdminOnlyMiddleware`, `AdminPermissionMiddleware`, `admin_roles`, `admin_logs`, `AdminLogService`.

### 2. New Phase 09 Modules to Build
1. **Migration `008_phase09_admin_governance.sql`**:
   - Extend `users.status` with `'deactivated'`.
   - Extend `admin_logs` with `module`, `reason`, `request_id`, and `idx_admin_logs_module_created`.
   - Seed/ensure standard RBAC roles (`moderator`, `finance-manager`, `support-manager`) alongside `superadmin`, `operations-manager`, `kyc-reviewer`.
   - Ensure default `platform_settings` keys for General, Membership, Notifications, Security, and SEO.
2. **Services & Models**:
   - `AdminRbacService` (permission catalog, role CRUD, custom roles, permission assignment, last-active-superadmin protection, alias resolution in `Auth::hasPermission`).
   - `AdminDashboardService` (live DB platform overview KPIs, date-range filters `today|7d|30d|90d|custom`, growth trends).
   - `AdminUserService` (user search/filter, brand & creator management views, status transitions `active|suspended|pending|deactivated` with reason & audit log, admin account CRUD).
   - `AdminTaxonomyLocationService` (categories, subcategories, and `locations` country/state/city/locality CRUD & safe deactivation).
   - `AdminOversightService` (quotations metadata, conversation metadata + `conversation_reports` handling without blanket message body/mobile exposure, followers overview, notifications overview, failed lead distribution retry).
   - `AdminReportExportService` (permission-checked, formula-injection-safe CSV exports for all permitted modules + audit log recording).
   - `AdminSettingsService` (General, Membership, Notifications, Security, SEO settings via `platform_settings`, secret-safe).
   - Extended `AdminLogService` (`module`, `reason`, `request_id`, automatic secret/PII redaction, read-only filtering).
3. **Controllers, Views & Navigation**:
   - `AdminGovernanceController`, `AdminPeopleController`, `AdminOversightController`, `AdminSystemController`.
   - Grouped responsive Admin sidebar in `views/layouts/dashboard.php` (Overview, People, Business, Marketplace, Community, Platform, System) with permission-gated links.
   - Upgraded `views/admin/dashboard.php` + new Admin views (`users`, `user_detail`, `brands`, `creators`, `admins`, `roles`, `quotations`, `conversations`, `followers`, `notifications`, `categories`, `locations`, `reports`, `audit_logs`, `settings`).
