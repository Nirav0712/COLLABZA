-- COLLABZA Phase 04 Migration: Portfolio Items, Social Links, Extended Profiles & Granular Privacy
-- Safe, additive, non-destructive migration

ALTER TABLE `profiles`
    ADD COLUMN `languages` VARCHAR(255) DEFAULT NULL AFTER `locality_id`,
    ADD COLUMN `experience` VARCHAR(100) DEFAULT NULL AFTER `languages`,
    ADD COLUMN `skills` TEXT DEFAULT NULL AFTER `experience`,
    ADD COLUMN `services_offered` TEXT DEFAULT NULL AFTER `skills`;

CREATE TABLE IF NOT EXISTS `profile_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profile_categories_pair` (`user_id`, `category_id`),
    KEY `idx_profile_categories_cat` (`category_id`),
    CONSTRAINT `fk_profile_categories_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_profile_categories_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `portfolio_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `work_category` ENUM('photography', 'graphic_design', 'video_production', 'social_media_campaigns', 'influencer_collaborations', 'branding', 'other') NOT NULL DEFAULT 'other',
    `media_type` ENUM('image', 'video', 'link') NOT NULL DEFAULT 'image',
    `image_path` VARCHAR(255) DEFAULT NULL,
    `video_url` VARCHAR(500) DEFAULT NULL,
    `project_url` VARCHAR(500) DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_portfolio_items_owner_order` (`user_id`, `is_published`, `is_featured`, `sort_order`),
    KEY `idx_portfolio_items_category` (`category_id`),
    CONSTRAINT `fk_portfolio_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_portfolio_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `social_links` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `platform` ENUM('instagram', 'facebook', 'youtube', 'behance', 'dribbble', 'linkedin', 'website', 'google_drive', 'whatsapp', 'custom') NOT NULL DEFAULT 'custom',
    `title` VARCHAR(120) DEFAULT NULL,
    `url` VARCHAR(500) NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_social_links_user_order` (`user_id`, `is_active`, `sort_order`),
    CONSTRAINT `fk_social_links_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profile_privacy_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `profile_visibility` ENUM('public', 'followers', 'private') NOT NULL DEFAULT 'public',
    `portfolio_visibility` ENUM('public', 'followers', 'private') NOT NULL DEFAULT 'public',
    `social_links_visibility` ENUM('public', 'followers', 'private') NOT NULL DEFAULT 'public',
    `about_visibility` ENUM('public', 'followers', 'private') NOT NULL DEFAULT 'public',
    `contact_visibility` ENUM('private', 'followers', 'public') NOT NULL DEFAULT 'private',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_privacy_settings_user` (`user_id`),
    CONSTRAINT `fk_privacy_settings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
