# COLLABZA — Phase 06 Implementation Plan
## Creator Ranking Engine, Location-Based Rankings & Automated Lead Distribution

**Date:** 2026-12-18  
**Target Stack:** PHP 8.2+ (PHP 8.0.30 local compatible) · MySQL 8.0+ / MariaDB 10.4+ (PDO) · Hostinger Shared Hosting  

---

## 1. Codebase Audit Summary
- **Existing Tables Reused:**
  - `ranking_allocations` (Phase 01 scaffold with `location_id`, `location_type`, `category_id`, `rank_position`, `slab`)
  - `requirements` (Phase 01 scaffold with `brand_id`, `category_id`, `subcategory_id`, `country_id`, `state_id`, `city_id`, `locality_id`, `status`, `stage_1_sent_at`..`stage_4_sent_at`)
  - `lead_distributions` (Phase 01 scaffold with `UNIQUE(requirement_id, creator_id)` and `stage` enum)
  - `platform_settings` (already seeds `lead_stage_1_delay_minutes`..`lead_stage_4_delay_minutes`)
  - `admin_roles` (already seeds `rankings.manage`, `leads.manage`, `requirements.manage`, `analytics.view`)
- **Existing Core & Services Reused:** `Database::transaction`, `Auth`, `AdminOnlyMiddleware`, `AdminPermissionMiddleware`, `CsrfMiddleware`, `NotificationService`, `AdminLogService`, `LocationModel`, `TaxonomyModel`.

---

## 2. Implementation Stages
1. **Phase 06A — Planning & Rules:** Create implementation, database, ranking rules, and distribution rules documents.
2. **Phase 06B — Migration 005:** Add `ranking_tiers`, `ranking_history`, `lead_distribution_logs`; extend `ranking_allocations` (nullable `membership_id`, `tier_id`, `ranking_score`, override fields, generated `active_slot_key` unique index) and `requirements` (`expires_at`, `distribution_status`, `manual_distribution_allowed`); seed default tiers & configurable settings. Test forward/rollback/re-apply on an isolated DB, then apply to `collabza`.
3. **Phase 06C — Ranking Engine:** Build `RankingTierModel`, `RankingModel`, `RankingSettingsModel`, `RankingService`, and `RankingCalculationService` (eligibility checks, configurable scoring weights, deterministic tie-breaking, independent Country/State/City/Locality & Category scopes, manual override/reset, and recalculation scopes).
4. **Phase 06D — Lead Matching & Distribution Engine:** Build `RequirementModel`, `LeadDistributionModel`, `DistributionSettingsModel`, `LeadEligibilityService`, and `LeadDistributionService` (preview, geo fallback, staged delivery with DB row locking & idempotency, deduplicated notifications) + CLI cron `cron/process_lead_distribution.php`.
5. **Phase 06E — Admin & Creator UI:**
   - Admin: Ranking Tiers (`/admin/ranking-tiers`), Ranking Management & Overrides (`/admin/rankings`), Distribution Settings & Eligibility Preview (`/admin/distribution-settings`), Distribution Analytics (`/admin/lead-analytics`).
   - Creator: Dashboard & dedicated Ranking View (`/creator/rankings`) + Lead Inbox (`/creator/leads`) with filters (`new`, `all`, `active`, `closed`) and privacy-safe requirement detail view (no quotations/chat/mobile unlock — reserved for Phase 07).
6. **Phase 06F — Verification:** Automated CLI + MariaDB test expansion (`tests/run_tests.php --mysql`), PHP lint, isolated Chrome CDP QA across Desktop/Tablet/Mobile, documentation updates, and cleanup.
