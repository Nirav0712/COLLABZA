-- COLLABZA Phase 10 Migration: Multi-City Franchise Partners, Territory Scoping & Location Intelligence
-- Engine: MySQL 8.0+ / MariaDB 10.4+ (Hostinger Shared Hosting Compatible)

-- 1. Extend locations hierarchy & Google/GPS intelligence fields
ALTER TABLE `locations`
    MODIFY COLUMN `type` ENUM('country', 'state', 'district', 'city', 'area', 'locality', 'sub_locality') NOT NULL,
    ADD COLUMN `postal_code` VARCHAR(20) DEFAULT NULL AFTER `code`,
    ADD COLUMN `google_place_id` VARCHAR(191) DEFAULT NULL AFTER `postal_code`,
    ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL AFTER `google_place_id`,
    ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL AFTER `latitude`,
    ADD COLUMN `formatted_address` VARCHAR(255) DEFAULT NULL AFTER `longitude`,
    ADD UNIQUE KEY `uq_locations_google_place_id` (`google_place_id`);

-- 2. Extend profiles with normalized coordinates & Place ID
ALTER TABLE `profiles`
    ADD COLUMN `postal_code` VARCHAR(20) DEFAULT NULL AFTER `locality_id`,
    ADD COLUMN `google_place_id` VARCHAR(191) DEFAULT NULL AFTER `postal_code`,
    ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL AFTER `google_place_id`,
    ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL AFTER `latitude`,
    ADD COLUMN `formatted_address` VARCHAR(255) DEFAULT NULL AFTER `longitude`;

-- 3. Franchise / City Partners table
CREATE TABLE IF NOT EXISTS `partners` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `partner_code` VARCHAR(40) NOT NULL,
    `partner_name` VARCHAR(150) NOT NULL,
    `business_name` VARCHAR(180) NOT NULL,
    `contact_person` VARCHAR(150) NOT NULL,
    `contact_email` VARCHAR(191) NOT NULL,
    `contact_mobile` VARCHAR(30) DEFAULT NULL,
    `partner_admin_user_id` BIGINT UNSIGNED DEFAULT NULL,
    `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `commission_type` ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
    `start_date` DATE DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `status` ENUM('active', 'suspended', 'deactivated') NOT NULL DEFAULT 'active',
    `notes` TEXT DEFAULT NULL,
    `created_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_partners_code` (`partner_code`),
    KEY `idx_partners_status` (`status`),
    KEY `idx_partners_admin_uid` (`partner_admin_user_id`),
    CONSTRAINT `fk_partners_admin_user` FOREIGN KEY (`partner_admin_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_partners_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Partner Territories (supports non-contiguous multi-level territories)
CREATE TABLE IF NOT EXISTS `partner_territories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `partner_id` BIGINT UNSIGNED NOT NULL,
    `location_id` INT UNSIGNED NOT NULL,
    `scope_level` ENUM('country', 'state', 'district', 'city', 'area', 'locality') NOT NULL,
    `priority` INT UNSIGNED NOT NULL DEFAULT 100,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `assigned_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pt_partner_location` (`partner_id`, `location_id`),
    KEY `idx_pt_location_active` (`location_id`, `is_active`),
    CONSTRAINT `fk_pt_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pt_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pt_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Partner Subordinate Staff Accounts
CREATE TABLE IF NOT EXISTS `partner_staff` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `partner_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `staff_role_name` VARCHAR(100) NOT NULL DEFAULT 'City Manager',
    `assigned_by` BIGINT UNSIGNED DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ps_user` (`user_id`),
    KEY `idx_ps_partner_active` (`partner_id`, `is_active`),
    CONSTRAINT `fk_ps_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ps_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. User -> Partner Attribution (separated from user's mutable profile location)
CREATE TABLE IF NOT EXISTS `partner_user_assignments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `partner_id` BIGINT UNSIGNED DEFAULT NULL,
    `territory_id` BIGINT UNSIGNED DEFAULT NULL,
    `assignment_type` ENUM('auto', 'manual', 'transfer') NOT NULL DEFAULT 'auto',
    `assigned_by` BIGINT UNSIGNED DEFAULT NULL,
    `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pua_user` (`user_id`),
    KEY `idx_pua_partner` (`partner_id`),
    CONSTRAINT `fk_pua_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pua_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pua_territory` FOREIGN KEY (`territory_id`) REFERENCES `partner_territories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Auditable Assignment & Territory Transfer Histories
CREATE TABLE IF NOT EXISTS `partner_assignment_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `previous_partner_id` BIGINT UNSIGNED DEFAULT NULL,
    `new_partner_id` BIGINT UNSIGNED DEFAULT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `changed_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pah_user` (`user_id`, `created_at`),
    CONSTRAINT `fk_pah_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `territory_assignment_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `location_id` INT UNSIGNED NOT NULL,
    `previous_partner_id` BIGINT UNSIGNED DEFAULT NULL,
    `new_partner_id` BIGINT UNSIGNED DEFAULT NULL,
    `action` ENUM('assigned', 'removed', 'transferred') NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `changed_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_tah_loc` (`location_id`, `created_at`),
    CONSTRAINT `fk_tah_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Historical Partner Attribution on Memberships & Payments (never rewritten by future territory transfers)
ALTER TABLE `memberships`
    ADD COLUMN `partner_id` BIGINT UNSIGNED DEFAULT NULL AFTER `package_id`,
    ADD KEY `idx_memberships_partner` (`partner_id`),
    ADD CONSTRAINT `fk_memberships_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `payments`
    ADD COLUMN `partner_id` BIGINT UNSIGNED DEFAULT NULL AFTER `package_id`,
    ADD KEY `idx_payments_partner` (`partner_id`),
    ADD CONSTRAINT `fk_payments_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 9. Seed Partner Roles (idempotent)
INSERT IGNORE INTO `admin_roles` (`name`, `slug`, `permissions_json`, `description`) VALUES
(
    'Partner Admin',
    'partner-admin',
    '["dashboard.view","partners.view","users.view","users.suspend","users.activate","brands.view","creators.view","memberships.view","memberships.manage","payments.view","payments.review","locations.view","locations.manage","partner_staff.manage","partner_reports.view","reports.view","reports.export"]',
    'Geographically scoped Franchise/City Partner administrator.'
),
(
    'Partner City Manager',
    'partner-city-manager',
    '["dashboard.view","users.view","brands.view","creators.view","memberships.view","payments.view","locations.view","partner_reports.view","reports.view"]',
    'Territory-scoped city operations manager.'
),
(
    'Partner Sales Executive',
    'partner-sales-executive',
    '["dashboard.view","users.view","creators.view","memberships.view","memberships.manage","payments.view","partner_reports.view"]',
    'Territory-scoped membership & subscription sales executive.'
),
(
    'Partner Support Executive',
    'partner-support-executive',
    '["dashboard.view","users.view","brands.view","creators.view","partner_reports.view"]',
    'Territory-scoped brand & creator support executive.'
);
