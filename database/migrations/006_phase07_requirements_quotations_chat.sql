-- COLLABZA Phase 07 Migration (Migration 006)
-- Brand Requirements, Creator Quotations, Conversations & Contact Unlock
-- Compatible with MySQL 8.0+ and MariaDB 10.4+

SET NAMES utf8mb4;

-- 1. Extend requirements for moderation workflow & rich brief fields
ALTER TABLE `requirements`
    MODIFY COLUMN `status` ENUM('draft', 'pending_review', 'open', 'in_progress', 'paused', 'rejected', 'closed', 'expired', 'cancelled') NOT NULL DEFAULT 'draft',
    ADD COLUMN `requirement_type` VARCHAR(80) NOT NULL DEFAULT 'campaign' AFTER `slug`,
    ADD COLUMN `is_remote` TINYINT(1) NOT NULL DEFAULT 0 AFTER `locality_id`,
    ADD COLUMN `is_negotiable` TINYINT(1) NOT NULL DEFAULT 0 AFTER `currency`,
    ADD COLUMN `start_date` DATE DEFAULT NULL AFTER `project_duration`,
    ADD COLUMN `expected_end_date` DATE DEFAULT NULL AFTER `start_date`,
    ADD COLUMN `reference_links_json` JSON DEFAULT NULL AFTER `additional_instructions`,
    ADD COLUMN `moderation_reason` TEXT DEFAULT NULL AFTER `stage_4_sent_at`,
    ADD COLUMN `moderated_by` BIGINT UNSIGNED DEFAULT NULL AFTER `moderation_reason`,
    ADD COLUMN `moderated_at` DATETIME DEFAULT NULL AFTER `moderated_by`,
    ADD CONSTRAINT `fk_req_moderated_by` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 2. Private requirement reference attachments
CREATE TABLE IF NOT EXISTS `requirement_attachments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requirement_id` BIGINT UNSIGNED NOT NULL,
    `uploaded_by` BIGINT UNSIGNED NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `original_name` VARCHAR(191) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_req_attachments_req` (`requirement_id`),
    CONSTRAINT `fk_ra_requirement` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ra_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Requirement moderation audit logs
CREATE TABLE IF NOT EXISTS `requirement_moderation_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requirement_id` BIGINT UNSIGNED NOT NULL,
    `admin_id` BIGINT UNSIGNED NOT NULL,
    `previous_status` VARCHAR(40) NOT NULL,
    `new_status` VARCHAR(40) NOT NULL,
    `action` VARCHAR(60) NOT NULL,
    `reason` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rml_req` (`requirement_id`, `created_at`),
    CONSTRAINT `fk_rml_requirement` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rml_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Extend quotations for proposal workflow & revisions
ALTER TABLE `quotations`
    MODIFY COLUMN `status` ENUM('submitted', 'viewed', 'shortlisted', 'accepted', 'rejected', 'withdrawn', 'expired') NOT NULL DEFAULT 'submitted',
    ADD COLUMN `proposal_title` VARCHAR(180) DEFAULT NULL AFTER `creator_id`,
    ADD COLUMN `proposed_start_date` DATE DEFAULT NULL AFTER `timeline`,
    ADD COLUMN `terms_accepted` TINYINT(1) NOT NULL DEFAULT 1 AFTER `portfolio_links_json`,
    ADD COLUMN `version_no` SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER `terms_accepted`;

-- 5. Immutable quotation revision history
CREATE TABLE IF NOT EXISTS `quotation_versions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `quotation_id` BIGINT UNSIGNED NOT NULL,
    `version_no` SMALLINT UNSIGNED NOT NULL,
    `proposal_title` VARCHAR(180) DEFAULT NULL,
    `proposed_price` DECIMAL(12,2) NOT NULL,
    `project_understanding` TEXT NOT NULL,
    `deliverables` TEXT NOT NULL,
    `timeline` VARCHAR(120) NOT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_qv_quotation` (`quotation_id`, `version_no`),
    CONSTRAINT `fk_qv_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
