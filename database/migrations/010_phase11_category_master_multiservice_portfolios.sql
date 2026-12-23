-- COLLABZA Phase 11 Migration: Category Master, Custom Service Requests,
-- Multi-Service Profiles & Requirements, and Category-Specific Portfolios.
-- Engine: MariaDB 10.4+ / 12.3+ / MySQL 8.0+ Compatible (Strictly Additive, Non-Destructive)

-- 1. User Multi-Subcategory Selection (normalizes subcategories per user & parent category)
CREATE TABLE IF NOT EXISTS `profile_subcategories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `subcategory_id` INT UNSIGNED NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profile_subcategories_pair` (`user_id`, `subcategory_id`),
    KEY `idx_ps_user_cat` (`user_id`, `category_id`),
    KEY `idx_ps_subcat` (`subcategory_id`),
    CONSTRAINT `fk_p11_ps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_ps_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_ps_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `subcategories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Brand Requirement Multi-Category Selection
CREATE TABLE IF NOT EXISTS `requirement_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requirement_id` BIGINT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_req_cat_pair` (`requirement_id`, `category_id`),
    KEY `idx_rc_category` (`category_id`),
    CONSTRAINT `fk_p11_rc_requirement` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_rc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Brand Requirement Multi-Subcategory Selection
CREATE TABLE IF NOT EXISTS `requirement_subcategories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requirement_id` BIGINT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `subcategory_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_req_subcat_pair` (`requirement_id`, `subcategory_id`),
    KEY `idx_rs_req_cat` (`requirement_id`, `category_id`),
    KEY `idx_rs_subcat` (`subcategory_id`),
    CONSTRAINT `fk_p11_rs_requirement` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_rs_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_rs_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `subcategories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Pending Custom Service Requests (Moderator-Gated Subcategory Proposals)
CREATE TABLE IF NOT EXISTS `custom_service_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requester_id` BIGINT UNSIGNED NOT NULL,
    `requester_role` ENUM('creator', 'brand') NOT NULL,
    `parent_category_id` INT UNSIGNED NOT NULL,
    `requested_name` VARCHAR(120) NOT NULL,
    `normalized_slug` VARCHAR(140) NOT NULL,
    `description` VARCHAR(500) DEFAULT NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `approved_subcategory_id` INT UNSIGNED DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
    `reviewed_at` DATETIME DEFAULT NULL,
    `review_notes` VARCHAR(500) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_csr_status_created` (`status`, `created_at`),
    KEY `idx_csr_requester` (`requester_id`, `status`),
    KEY `idx_csr_cat_slug` (`parent_category_id`, `normalized_slug`),
    CONSTRAINT `fk_p11_csr_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_csr_parent_cat` FOREIGN KEY (`parent_category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_csr_approved_sub` FOREIGN KEY (`approved_subcategory_id`) REFERENCES `subcategories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_csr_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Manageable Category-Specific Portfolio Field Schemas
CREATE TABLE IF NOT EXISTS `portfolio_category_configs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `config_label` VARCHAR(120) NOT NULL,
    `fields_json` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`fields_json`)),
    `allowed_media_types` VARCHAR(80) NOT NULL DEFAULT 'image,video,link',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pcc_category` (`category_id`),
    KEY `fk_p11_pcc_updated_by` (`updated_by`),
    CONSTRAINT `fk_p11_pcc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_p11_pcc_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Additive Category-Specific Metadata & Subcategory Columns on portfolio_items
ALTER TABLE `portfolio_items`
    ADD COLUMN `subcategory_id` INT UNSIGNED DEFAULT NULL AFTER `category_id`,
    ADD COLUMN `metadata_json` LONGTEXT DEFAULT NULL AFTER `project_url`,
    ADD KEY `idx_portfolio_items_subcat` (`subcategory_id`),
    ADD CONSTRAINT `fk_p11_pi_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `subcategories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 7. Additive Non-Destructive Backfill for Existing Profiles & Requirements
INSERT IGNORE INTO `profile_subcategories` (`user_id`, `category_id`, `subcategory_id`, `is_primary`)
SELECT p.`user_id`, s.`category_id`, p.`subcategory_id`, 1
FROM `profiles` p
INNER JOIN `subcategories` s ON s.`id` = p.`subcategory_id`
WHERE p.`subcategory_id` IS NOT NULL;

INSERT IGNORE INTO `requirement_categories` (`requirement_id`, `category_id`, `is_primary`)
SELECT r.`id`, r.`category_id`, 1
FROM `requirements` r
WHERE r.`category_id` IS NOT NULL;

INSERT IGNORE INTO `requirement_subcategories` (`requirement_id`, `category_id`, `subcategory_id`)
SELECT r.`id`, s.`category_id`, r.`subcategory_id`
FROM `requirements` r
INNER JOIN `subcategories` s ON s.`id` = r.`subcategory_id`
WHERE r.`subcategory_id` IS NOT NULL;
