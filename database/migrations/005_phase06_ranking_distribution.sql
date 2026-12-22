-- COLLABZA Phase 06 Migration (Migration 005)
-- Creator Ranking Engine, Location-Based Rankings & Staged Lead Distribution
-- Compatible with MySQL 8.0+ and MariaDB 10.4+

SET NAMES utf8mb4;

-- 1. Configurable Ranking Tiers
CREATE TABLE IF NOT EXISTS `ranking_tiers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(60) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `position_min` INT UNSIGNED NOT NULL DEFAULT 1,
    `position_max` INT UNSIGNED DEFAULT NULL,
    `priority_order` INT UNSIGNED NOT NULL DEFAULT 1,
    `eligible_slabs_json` JSON DEFAULT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ranking_tiers_slug` (`slug`),
    KEY `idx_ranking_tiers_active_prio` (`is_active`, `priority_order`, `position_min`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ranking_tiers` (`slug`, `name`, `position_min`, `position_max`, `priority_order`, `eligible_slabs_json`, `description`, `is_active`) VALUES
('tier_1', 'Tier 1 (Top 1–5)', 1, 5, 1, '["pos_1_5"]', 'Priority spotlight positions 1 to 5 for top paid creators', 1),
('tier_2', 'Tier 2 (Top 6–10)', 6, 10, 2, '["pos_6_10"]', 'High-visibility positions 6 to 10 for prime paid creators', 1),
('tier_3', 'Tier 3 (Top 11–15)', 11, 15, 3, '["pos_11_15"]', 'Featured positions 11 to 15 for pro paid creators', 1),
('tier_4', 'Tier 4 (Top 16–20)', 16, 20, 4, '["pos_16_20"]', 'Rising visibility positions 16 to 20', 1),
('general', 'General (21+)', 21, NULL, 5, '["general","free"]', 'General directory listing from position 21 onwards', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `position_min` = VALUES(`position_min`), `position_max` = VALUES(`position_max`), `priority_order` = VALUES(`priority_order`);

-- 2. Extend ranking_allocations for deterministic scoring, overrides & optional free general listing
ALTER TABLE `ranking_allocations`
    DROP FOREIGN KEY `fk_ranking_membership`,
    DROP FOREIGN KEY `fk_ranking_location`,
    DROP FOREIGN KEY `fk_ranking_category`;

ALTER TABLE `ranking_allocations`
    MODIFY COLUMN `membership_id` BIGINT UNSIGNED DEFAULT NULL,
    ADD COLUMN `tier_id` INT UNSIGNED DEFAULT NULL AFTER `membership_id`,
    ADD COLUMN `ranking_score` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `slab`,
    ADD COLUMN `is_manual_override` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`,
    ADD COLUMN `override_reason` VARCHAR(255) DEFAULT NULL AFTER `is_manual_override`,
    ADD COLUMN `previous_rank` INT UNSIGNED DEFAULT NULL AFTER `override_reason`,
    ADD COLUMN `calculated_at` DATETIME DEFAULT NULL AFTER `previous_rank`,
    ADD COLUMN `active_slot_key` VARCHAR(120) DEFAULT NULL AFTER `calculated_at`,
    ADD UNIQUE KEY `uq_ranking_active_slot` (`active_slot_key`),
    ADD KEY `idx_ranking_tier` (`tier_id`, `is_active`),
    ADD CONSTRAINT `fk_ranking_membership` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT `fk_ranking_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
    ADD CONSTRAINT `fk_ranking_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
    ADD CONSTRAINT `fk_ranking_tier` FOREIGN KEY (`tier_id`) REFERENCES `ranking_tiers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

DROP TRIGGER IF EXISTS `trg_ranking_allocations_bi_slot`;
CREATE TRIGGER `trg_ranking_allocations_bi_slot` BEFORE INSERT ON `ranking_allocations`
FOR EACH ROW SET NEW.`active_slot_key` = CASE WHEN NEW.`is_active` = 1 THEN CONCAT(NEW.`location_id`, ':', NEW.`location_type`, ':', COALESCE(NEW.`category_id`, 0), ':', NEW.`rank_position`) ELSE NULL END;

DROP TRIGGER IF EXISTS `trg_ranking_allocations_bu_slot`;
CREATE TRIGGER `trg_ranking_allocations_bu_slot` BEFORE UPDATE ON `ranking_allocations`
FOR EACH ROW SET NEW.`active_slot_key` = CASE WHEN NEW.`is_active` = 1 THEN CONCAT(NEW.`location_id`, ':', NEW.`location_type`, ':', COALESCE(NEW.`category_id`, 0), ':', NEW.`rank_position`) ELSE NULL END;

DROP TRIGGER IF EXISTS `trg_categories_bd_ranking_slot`;
CREATE TRIGGER `trg_categories_bd_ranking_slot` BEFORE DELETE ON `categories`
FOR EACH ROW UPDATE `ranking_allocations` SET `category_id` = NULL WHERE `category_id` = OLD.`id`;

-- 3. Ranking History Audit Table
CREATE TABLE IF NOT EXISTS `ranking_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `location_id` INT UNSIGNED NOT NULL,
    `location_type` ENUM('country', 'state', 'city', 'locality') NOT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `tier_id` INT UNSIGNED DEFAULT NULL,
    `previous_rank` INT UNSIGNED DEFAULT NULL,
    `new_rank` INT UNSIGNED DEFAULT NULL,
    `ranking_score` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `change_type` ENUM('calculated', 'manual_override', 'override_reset', 'expired', 'membership_change') NOT NULL DEFAULT 'calculated',
    `reason` VARCHAR(255) DEFAULT NULL,
    `changed_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ranking_history_user` (`user_id`, `created_at`),
    KEY `idx_ranking_history_scope` (`location_id`, `location_type`, `category_id`, `created_at`),
    CONSTRAINT `fk_rh_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rh_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rh_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_rh_tier` FOREIGN KEY (`tier_id`) REFERENCES `ranking_tiers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_rh_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Extend requirements with distribution status, expiry timestamp, and manual distribution toggle
ALTER TABLE `requirements`
    ADD COLUMN `expires_at` DATETIME DEFAULT NULL AFTER `deadline`,
    ADD COLUMN `distribution_status` ENUM('pending', 'in_progress', 'completed', 'paused', 'closed') NOT NULL DEFAULT 'pending' AFTER `status`,
    ADD COLUMN `manual_distribution_allowed` TINYINT(1) NOT NULL DEFAULT 1 AFTER `distribution_status`,
    ADD KEY `idx_requirements_dist_due` (`status`, `distribution_status`, `published_at`);

-- 5. Lead Distribution Execution Logs
CREATE TABLE IF NOT EXISTS `lead_distribution_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requirement_id` BIGINT UNSIGNED NOT NULL,
    `stage` ENUM('stage_1_top5', 'stage_2_6_10', 'stage_3_paid', 'stage_4_free') NOT NULL,
    `attempted_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `delivered_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `skipped_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('completed', 'partial', 'skipped', 'failed') NOT NULL DEFAULT 'completed',
    `notes` VARCHAR(255) DEFAULT NULL,
    `executed_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_lead_dist_logs_req` (`requirement_id`, `stage`, `created_at`),
    CONSTRAINT `fk_ldl_requirement` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ldl_executed_by` FOREIGN KEY (`executed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Seed Configurable Ranking & Lead Distribution Settings
INSERT INTO `platform_settings` (`setting_key`, `setting_value`, `setting_type`, `group_name`, `description`) VALUES
('ranking_weight_tier', '50', 'integer', 'ranking', 'Weight for membership tier priority in ranking score'),
('ranking_weight_validity', '20', 'integer', 'ranking', 'Weight for remaining membership validity days'),
('ranking_weight_profile', '15', 'integer', 'ranking', 'Weight for creator profile completeness percentage'),
('ranking_weight_portfolio', '15', 'integer', 'ranking', 'Weight for published portfolio item count'),
('ranking_allow_free_general', '1', 'boolean', 'ranking', 'Allow eligible free creators in General (21+) ranking tier'),
('ranking_use_reg_order_tiebreak', '0', 'boolean', 'ranking', 'Use account registration order before user ID as tie-breaker'),
('lead_stage_1_batch_size', '5', 'integer', 'lead_distribution', 'Immediate Stage 1 batch size (top paid creators)'),
('lead_stage_2_delay_minutes', '240', 'integer', 'lead_distribution', 'Minutes after publish for Stage 2 distribution (default 4 hours)'),
('lead_stage_2_batch_size', '5', 'integer', 'lead_distribution', 'Stage 2 batch size (next paid creators)'),
('lead_stage_3_mode', 'all_remaining', 'string', 'lead_distribution', 'Stage 3 distribution mode (all_remaining or batch)'),
('lead_stage_3_batch_size', '50', 'integer', 'lead_distribution', 'Stage 3 batch cap when mode is batch'),
('lead_stage_4_mode', 'all_remaining', 'string', 'lead_distribution', 'Stage 4 free creator mode (all_remaining or batch)'),
('lead_stage_4_batch_size', '100', 'integer', 'lead_distribution', 'Stage 4 batch cap when mode is batch'),
('lead_geo_fallback_enabled', '0', 'boolean', 'lead_distribution', 'Enable geographic fallback when local eligible creators are below minimum'),
('lead_geo_fallback_min_creators', '3', 'integer', 'lead_distribution', 'Minimum eligible creators required before geographic fallback triggers'),
('lead_category_strict_subcategory', '0', 'boolean', 'lead_distribution', 'Require exact subcategory match when requirement specifies a subcategory'),
('lead_allow_manual_distribution', '1', 'boolean', 'lead_distribution', 'Allow admins to manually trigger due distribution preview/dispatch'),
('lead_auto_close_expired_requirements', '1', 'boolean', 'lead_distribution', 'Automatically close expired requirements before lead distribution')
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);
