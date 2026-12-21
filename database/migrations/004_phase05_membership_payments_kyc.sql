-- COLLABZA Phase 05 Migration: Membership Management, Manual Payments & KYC Verification
-- Safe, additive, non-destructive migration

ALTER TABLE `membership_packages`
    ADD COLUMN `is_visible` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_active`,
    ADD COLUMN `access_status` ENUM('open', 'invite_only', 'closed') NOT NULL DEFAULT 'open' AFTER `is_visible`;

ALTER TABLE `memberships`
    ADD COLUMN `package_name_snapshot` VARCHAR(120) DEFAULT NULL AFTER `package_id`,
    ADD COLUMN `package_price_snapshot` DECIMAL(10,2) DEFAULT NULL AFTER `package_name_snapshot`,
    ADD COLUMN `validity_days_snapshot` SMALLINT UNSIGNED DEFAULT NULL AFTER `package_price_snapshot`,
    ADD COLUMN `previous_expiry_date` DATE DEFAULT NULL AFTER `expiry_date`,
    ADD COLUMN `is_renewal` TINYINT(1) NOT NULL DEFAULT 0 AFTER `auto_renew`,
    ADD COLUMN `expiry_notified_at` DATETIME DEFAULT NULL AFTER `approved_at`;

ALTER TABLE `payments`
    MODIFY COLUMN `status` ENUM('pending', 'under_review', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    ADD COLUMN `package_price_snapshot` DECIMAL(10,2) DEFAULT NULL AFTER `amount`,
    ADD COLUMN `validity_days_snapshot` SMALLINT UNSIGNED DEFAULT NULL AFTER `package_price_snapshot`,
    ADD COLUMN `proof_file_path` VARCHAR(255) DEFAULT NULL AFTER `proof_note`,
    ADD COLUMN `is_renewal` TINYINT(1) NOT NULL DEFAULT 0 AFTER `proof_file_path`,
    ADD COLUMN `admin_remarks` TEXT DEFAULT NULL AFTER `rejection_reason`;

ALTER TABLE `verifications`
    MODIFY COLUMN `back_file_path` VARCHAR(255) DEFAULT NULL,
    ADD COLUMN `confirmation_accepted` TINYINT(1) NOT NULL DEFAULT 0 AFTER `id_number_masked`,
    ADD COLUMN `admin_remarks` TEXT DEFAULT NULL AFTER `rejection_reason`;

CREATE TABLE IF NOT EXISTS `membership_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `membership_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `package_id` INT UNSIGNED NOT NULL,
    `payment_id` BIGINT UNSIGNED DEFAULT NULL,
    `event_type` ENUM('activated', 'renewed', 'expired', 'suspended', 'cancelled') NOT NULL,
    `start_date` DATE DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `package_name_snapshot` VARCHAR(120) DEFAULT NULL,
    `price_snapshot` DECIMAL(10,2) DEFAULT NULL,
    `validity_days_snapshot` SMALLINT UNSIGNED DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `actor_id` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mem_history_user` (`user_id`, `created_at`),
    KEY `idx_mem_history_membership` (`membership_id`, `event_type`),
    CONSTRAINT `fk_mem_history_membership` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_mem_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_mem_history_package` FOREIGN KEY (`package_id`) REFERENCES `membership_packages` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_mem_history_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_mem_history_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kyc_review_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `verification_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `previous_status` VARCHAR(40) NOT NULL,
    `new_status` VARCHAR(40) NOT NULL,
    `reason` TEXT DEFAULT NULL,
    `remarks` TEXT DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_kyc_history_verification` (`verification_id`, `created_at`),
    KEY `idx_kyc_history_user` (`user_id`, `created_at`),
    CONSTRAINT `fk_kyc_history_verification` FOREIGN KEY (`verification_id`) REFERENCES `verifications` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_kyc_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_kyc_history_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
