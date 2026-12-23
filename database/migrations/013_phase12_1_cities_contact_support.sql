-- COLLABZA Phase 12.1 Additive Migration:
-- 1. Location acquisition flags (`is_acquired`, `acquisition_notes`, `acquired_at`) + 35 Gujarat master cities
-- 2. Contact Inquiries optional `mobile_number`, `user_type`, and expanded statuses (`replied`, `resolved`)
-- 3. Guest + Logged-In Support Tickets (`user_id` nullable, `guest_name`, `guest_email`, `access_code_hash`)
-- Strictly additive & idempotent for MariaDB 10.4+ / 12.3+ / MySQL 8.0+.

-- 1A. Locations acquisition columns
SET @cz121_loc_acq := (
    SELECT COUNT(*)
    FROM `information_schema`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'locations'
      AND `COLUMN_NAME` = 'is_acquired'
);
SET @cz121_sql_loc := IF(
    @cz121_loc_acq = 0,
    'ALTER TABLE `locations`
        ADD COLUMN `is_acquired` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`,
        ADD COLUMN `acquisition_notes` VARCHAR(255) NULL DEFAULT NULL AFTER `formatted_address`,
        ADD COLUMN `acquired_at` DATETIME NULL DEFAULT NULL AFTER `acquisition_notes`,
        ADD KEY `idx_locations_type_acq_active` (`type`, `is_acquired`, `is_active`)',
    'SELECT 1'
);
PREPARE `cz121_stmt_loc` FROM @cz121_sql_loc;
EXECUTE `cz121_stmt_loc`;
DEALLOCATE PREPARE `cz121_stmt_loc`;

-- 1B. Ensure Country=India & State=Gujarat exist and seed normalized Gujarat cities (all start unacquired: is_acquired=0)
INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`)
VALUES (NULL, 'country', 'India', 'india', 'IN', 1, 0);

SET @cz121_india_id := (SELECT `id` FROM `locations` WHERE `type` = 'country' AND `slug` = 'india' LIMIT 1);

INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`)
VALUES (@cz121_india_id, 'state', 'Gujarat', 'gujarat', 'GJ', 1, 0);

SET @cz121_gujarat_id := (SELECT `id` FROM `locations` WHERE `type` = 'state' AND `slug` = 'gujarat' AND `parent_id` = @cz121_india_id LIMIT 1);

INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`) VALUES
(@cz121_gujarat_id, 'city', 'Ahmedabad', 'ahmedabad', 'AMD', 1, 0),
(@cz121_gujarat_id, 'city', 'Surat', 'surat', 'STV', 1, 0),
(@cz121_gujarat_id, 'city', 'Vadodara', 'vadodara', 'BDQ', 1, 0),
(@cz121_gujarat_id, 'city', 'Rajkot', 'rajkot', 'RAJ', 1, 0),
(@cz121_gujarat_id, 'city', 'Gandhinagar', 'gandhinagar', 'GNR', 1, 0),
(@cz121_gujarat_id, 'city', 'Bhavnagar', 'bhavnagar', 'BHU', 1, 0),
(@cz121_gujarat_id, 'city', 'Jamnagar', 'jamnagar', 'JGA', 1, 0),
(@cz121_gujarat_id, 'city', 'Junagadh', 'junagadh', 'JND', 1, 0),
(@cz121_gujarat_id, 'city', 'Anand', 'anand', 'AND', 1, 0),
(@cz121_gujarat_id, 'city', 'Nadiad', 'nadiad', 'ND', 1, 0),
(@cz121_gujarat_id, 'city', 'Bharuch', 'bharuch', 'BH', 1, 0),
(@cz121_gujarat_id, 'city', 'Valsad', 'valsad', 'BL', 1, 0),
(@cz121_gujarat_id, 'city', 'Navsari', 'navsari', 'NVS', 1, 0),
(@cz121_gujarat_id, 'city', 'Mehsana', 'mehsana', 'MSH', 1, 0),
(@cz121_gujarat_id, 'city', 'Morbi', 'morbi', 'MBI', 1, 0),
(@cz121_gujarat_id, 'city', 'Surendranagar', 'surendranagar', 'SUN', 1, 0),
(@cz121_gujarat_id, 'city', 'Porbandar', 'porbandar', 'PBD', 1, 0),
(@cz121_gujarat_id, 'city', 'Amreli', 'amreli', 'AMR', 1, 0),
(@cz121_gujarat_id, 'city', 'Palanpur', 'palanpur', 'PNU', 1, 0),
(@cz121_gujarat_id, 'city', 'Godhra', 'godhra', 'GDR', 1, 0),
(@cz121_gujarat_id, 'city', 'Dahod', 'dahod', 'DHD', 1, 0),
(@cz121_gujarat_id, 'city', 'Botad', 'botad', 'BTD', 1, 0),
(@cz121_gujarat_id, 'city', 'Patan', 'patan', 'PTN', 1, 0),
(@cz121_gujarat_id, 'city', 'Deesa', 'deesa', 'DSA', 1, 0),
(@cz121_gujarat_id, 'city', 'Veraval', 'veraval', 'VRL', 1, 0),
(@cz121_gujarat_id, 'city', 'Bhuj', 'bhuj', 'BHJ', 1, 0),
(@cz121_gujarat_id, 'city', 'Gandhidham', 'gandhidham', 'GIM', 1, 0),
(@cz121_gujarat_id, 'city', 'Vapi', 'vapi', 'VPI', 1, 0),
(@cz121_gujarat_id, 'city', 'Ankleshwar', 'ankleshwar', 'AKV', 1, 0),
(@cz121_gujarat_id, 'city', 'Himatnagar', 'himatnagar', 'HMT', 1, 0),
(@cz121_gujarat_id, 'city', 'Modasa', 'modasa', 'MDS', 1, 0),
(@cz121_gujarat_id, 'city', 'Vyara', 'vyara', 'VYA', 1, 0),
(@cz121_gujarat_id, 'city', 'Chhota Udaipur', 'chhota-udaipur', 'CUD', 1, 0),
(@cz121_gujarat_id, 'city', 'Rajpipla', 'rajpipla', 'RJP', 1, 0),
(@cz121_gujarat_id, 'city', 'Kalol', 'kalol', 'KLL', 1, 0);

-- 2. Contact Inquiries additive columns + expanded status ENUM
SET @cz121_ci_mob := (
    SELECT COUNT(*)
    FROM `information_schema`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'contact_inquiries'
      AND `COLUMN_NAME` = 'mobile_number'
);
SET @cz121_sql_ci := IF(
    @cz121_ci_mob = 0,
    'ALTER TABLE `contact_inquiries`
        ADD COLUMN `mobile_number` VARCHAR(30) NULL DEFAULT NULL AFTER `email`,
        ADD COLUMN `user_type` VARCHAR(40) NULL DEFAULT ''other'' AFTER `organization`,
        MODIFY COLUMN `status` ENUM(''new'', ''under_review'', ''in_progress'', ''replied'', ''responded'', ''resolved'', ''closed'', ''archived'') NOT NULL DEFAULT ''new''',
    'SELECT 1'
);
PREPARE `cz121_stmt_ci` FROM @cz121_sql_ci;
EXECUTE `cz121_stmt_ci`;
DEALLOCATE PREPARE `cz121_stmt_ci`;

-- 3. Support Tickets additive columns for guest submission & secure verification
SET @cz121_st_guest := (
    SELECT COUNT(*)
    FROM `information_schema`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'support_tickets'
      AND `COLUMN_NAME` = 'guest_email'
);
SET @cz121_sql_st := IF(
    @cz121_st_guest = 0,
    'ALTER TABLE `support_tickets`
        MODIFY COLUMN `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        ADD COLUMN `guest_name` VARCHAR(120) NULL DEFAULT NULL AFTER `user_role`,
        ADD COLUMN `guest_email` VARCHAR(191) NULL DEFAULT NULL AFTER `guest_name`,
        ADD COLUMN `access_code_hash` CHAR(64) NULL DEFAULT NULL AFTER `guest_email`,
        ADD COLUMN `guest_city_name` VARCHAR(120) NULL DEFAULT NULL AFTER `locality_id`,
        ADD KEY `idx_st_guest_email` (`guest_email`)',
    'SELECT 1'
);
PREPARE `cz121_stmt_st` FROM @cz121_sql_st;
EXECUTE `cz121_stmt_st`;
DEALLOCATE PREPARE `cz121_stmt_st`;
