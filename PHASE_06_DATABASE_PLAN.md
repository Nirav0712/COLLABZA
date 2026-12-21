# COLLABZA — Phase 06 Database Plan

## 1. Migration `005_phase06_ranking_distribution.sql`
Applies backward-compatible schema additions while preserving all Phase 01–05 tables and data.

### New Tables
1. **`ranking_tiers`**
   - `id` (`INT UNSIGNED PK`), `slug` (`VARCHAR(60) UNIQUE`), `name` (`VARCHAR(100)`), `position_min` (`INT UNSIGNED`), `position_max` (`INT UNSIGNED NULL`), `priority_order` (`INT UNSIGNED`), `eligible_slabs_json` (`JSON`), `description` (`VARCHAR(255) NULL`), `is_active` (`TINYINT(1)`), timestamps.
   - Default seeded rows: `Tier 1 (1–5)`, `Tier 2 (6–10)`, `Tier 3 (11–15)`, `Tier 4 (16–20)`, `General (21+)`.
2. **`ranking_history`**
   - `id` (`BIGINT UNSIGNED PK`), `user_id` (FK -> `users`), `location_id` (FK -> `locations`), `location_type`, `category_id` (FK -> `categories` nullable), `tier_id` (FK -> `ranking_tiers` nullable), `previous_rank`, `new_rank`, `ranking_score` (`DECIMAL(10,2)`), `change_type` (`calculated`, `manual_override`, `override_reset`, `expired`, `membership_change`), `reason` (`VARCHAR(255)`), `changed_by` (FK -> `users` nullable), `created_at`.
3. **`lead_distribution_logs`**
   - `id` (`BIGINT UNSIGNED PK`), `requirement_id` (FK -> `requirements`), `stage` (`stage_1_top5`, `stage_2_6_10`, `stage_3_paid`, `stage_4_free`), `attempted_count`, `delivered_count`, `skipped_count`, `status` (`completed`, `partial`, `skipped`, `failed`), `notes`, `executed_by` (FK -> `users` nullable), `created_at`.

### Altered Tables
1. **`ranking_allocations`**
   - `membership_id` altered to `NULL` (supports optional general listing for eligible free creators).
   - Added `tier_id` (`INT UNSIGNED NULL`), `ranking_score` (`DECIMAL(10,2) DEFAULT 0.00`), `is_manual_override` (`TINYINT(1) DEFAULT 0`), `override_reason` (`VARCHAR(255) NULL`), `previous_rank` (`INT UNSIGNED NULL`), `calculated_at` (`DATETIME NULL`).
   - Added generated column `active_slot_key VARCHAR(120) AS (IF(is_active = 1, CONCAT(location_id, ':', location_type, ':', COALESCE(category_id, 0), ':', rank_position), NULL)) STORED` with `UNIQUE KEY uq_ranking_active_slot (active_slot_key)` to enforce zero duplicate active ranks per `(location_id, location_type, category_id)` at the database layer.
2. **`requirements`**
   - Added `expires_at` (`DATETIME NULL`), `distribution_status` (`ENUM('pending','in_progress','completed','paused','closed') DEFAULT 'pending'`), `manual_distribution_allowed` (`TINYINT(1) DEFAULT 1`).

### Seeded `platform_settings`
- Ranking factor weights & toggles (`ranking_weight_tier`, `ranking_weight_validity`, `ranking_weight_profile`, `ranking_weight_portfolio`, `ranking_allow_free_general`, `ranking_use_reg_order_tiebreak`).
- Distribution stage batches, delays, geographic fallback, subcategory strictness, expiry automation, and manual distribution toggle (`lead_stage_1_batch_size` = `5`, `lead_stage_2_delay_minutes` = `240`, `lead_stage_2_batch_size` = `5`, `lead_stage_3_delay_minutes` = `360`, `lead_stage_3_mode` = `all_remaining`, `lead_stage_4_delay_minutes` = `1440`, `lead_stage_4_mode` = `all_remaining`, `lead_geo_fallback_enabled` = `0`, `lead_geo_fallback_min_creators` = `3`, `lead_category_strict_subcategory` = `0`, `lead_allow_manual_distribution` = `1`, `lead_auto_close_expired_requirements` = `1`).

## 2. Rollback Strategy
Each new column/index/table in `005` can be reversed cleanly via `DROP TABLE lead_distribution_logs, ranking_history, ranking_tiers;` and `ALTER TABLE` drops on `ranking_allocations` / `requirements` without touching Phase 01–05 records.
