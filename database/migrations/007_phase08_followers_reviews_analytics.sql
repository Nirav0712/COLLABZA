-- COLLABZA Phase 08 Migration (Migration 007)
-- Followers, Mutual Reviews, Notifications Inbox & Profile Analytics
-- Compatible with MySQL 8.0+ and MariaDB 10.4+

SET NAMES utf8mb4;

-- 1. Extend followers.status with 'cancelled'
ALTER TABLE `followers`
    MODIFY COLUMN `status` ENUM('pending', 'accepted', 'rejected', 'cancelled', 'blocked') NOT NULL DEFAULT 'accepted';

-- 2. Extend quotations for explicit collaboration completion
ALTER TABLE `quotations`
    MODIFY COLUMN `status` ENUM('submitted', 'viewed', 'shortlisted', 'accepted', 'completed', 'rejected', 'withdrawn', 'expired') NOT NULL DEFAULT 'submitted',
    ADD COLUMN `completed_at` DATETIME DEFAULT NULL AFTER `reviewed_at`,
    ADD COLUMN `completed_by` BIGINT UNSIGNED DEFAULT NULL AFTER `completed_at`,
    ADD CONSTRAINT `fk_quotations_completed_by` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 3. Extend reviews with sub-ratings, quotation link, and moderation reason
ALTER TABLE `reviews`
    ADD COLUMN `quotation_id` BIGINT UNSIGNED DEFAULT NULL AFTER `requirement_key`,
    ADD COLUMN `communication_rating` TINYINT UNSIGNED NOT NULL DEFAULT 5 AFTER `rating`,
    ADD COLUMN `professionalism_rating` TINYINT UNSIGNED NOT NULL DEFAULT 5 AFTER `communication_rating`,
    ADD COLUMN `quality_rating` TINYINT UNSIGNED NOT NULL DEFAULT 5 AFTER `professionalism_rating`,
    ADD COLUMN `timeliness_rating` TINYINT UNSIGNED NOT NULL DEFAULT 5 AFTER `quality_rating`,
    ADD COLUMN `moderation_reason` TEXT DEFAULT NULL AFTER `status`,
    ADD KEY `idx_reviews_quotation` (`quotation_id`),
    ADD CONSTRAINT `fk_reviews_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 4. Immutable review moderation history
CREATE TABLE IF NOT EXISTS `review_moderation_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `review_id` BIGINT UNSIGNED NOT NULL,
    `admin_id` BIGINT UNSIGNED NOT NULL,
    `previous_status` VARCHAR(30) NOT NULL,
    `new_status` VARCHAR(30) NOT NULL,
    `reason` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rev_mod_logs_review` (`review_id`, `created_at`),
    CONSTRAINT `fk_rmod_review` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rmod_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Extend profile_views with profile_type, safe source_category, and created_at index
ALTER TABLE `profile_views`
    ADD COLUMN `profile_type` ENUM('creator', 'brand') NOT NULL DEFAULT 'creator' AFTER `viewer_user_id`,
    ADD COLUMN `source_category` VARCHAR(60) DEFAULT 'direct' AFTER `user_agent_hash`,
    ADD KEY `idx_pv_owner_created` (`profile_user_id`, `created_at`);

-- 6. Grant Phase 08 granular permissions to Operations Manager role
UPDATE `admin_roles`
SET `permissions_json` = '["dashboard.view","users.manage","brands.manage","creators.manage","categories.manage","locations.manage","memberships.manage","payments.manage","rankings.manage","verifications.manage","requirements.manage","quotations.manage","leads.manage","moderation.manage","reports.manage","followers.view","followers.manage","reviews.view","reviews.manage","notifications.view","notifications.manage","analytics.view"]'
WHERE `slug` = 'operations-manager';
