-- COLLABZA Phase 12 Migration: Canonical Social Platforms & Custom Icon Support
-- Engine: MariaDB 10.4+ / 12.3+ / MySQL 8.0+ Compatible (Strictly Additive & Preserving Existing Records)

-- 1. Widen `social_links.platform` from legacy 10-value ENUM to VARCHAR(64)
--    preserving every existing value identically.
ALTER TABLE `social_links`
    MODIFY COLUMN `platform` VARCHAR(64) NOT NULL DEFAULT 'custom';

-- 2. Add nullable `custom_icon` column if it does not yet exist
SET @cz_has_custom_icon := (
    SELECT COUNT(*)
    FROM `information_schema`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'social_links'
      AND `COLUMN_NAME` = 'custom_icon'
);
SET @cz_add_col_sql := IF(
    @cz_has_custom_icon = 0,
    'ALTER TABLE `social_links` ADD COLUMN `custom_icon` VARCHAR(64) NULL DEFAULT NULL AFTER `platform`',
    'SELECT 1'
);
PREPARE `cz_stmt_add_col` FROM @cz_add_col_sql;
EXECUTE `cz_stmt_add_col`;
DEALLOCATE PREPARE `cz_stmt_add_col`;

-- 3. Safely normalize legacy platform keys / capitalization without duplicating records
UPDATE `social_links`
SET `platform` = CASE LOWER(TRIM(`platform`))
    WHEN 'twitter' THEN 'x'
    WHEN 'x (twitter)' THEN 'x'
    WHEN 'x-twitter' THEN 'x'
    WHEN 'x_twitter' THEN 'x'
    WHEN 'gmb' THEN 'google_business'
    WHEN 'google_my_business' THEN 'google_business'
    WHEN 'google business' THEN 'google_business'
    WHEN 'google business profile' THEN 'google_business'
    WHEN 'google-business' THEN 'google_business'
    WHEN 'gdrive' THEN 'google_drive'
    WHEN 'google drive' THEN 'google_drive'
    WHEN 'google-drive' THEN 'google_drive'
    WHEN 'official website' THEN 'website'
    WHEN 'personal website' THEN 'website'
    WHEN 'official_website' THEN 'website'
    WHEN 'web' THEN 'website'
    WHEN 'other' THEN 'custom'
    WHEN 'other / custom url' THEN 'custom'
    WHEN 'custom url' THEN 'custom'
    WHEN 'fb' THEN 'facebook'
    WHEN 'ig' THEN 'instagram'
    WHEN 'yt' THEN 'youtube'
    WHEN 'wa' THEN 'whatsapp'
    ELSE LOWER(TRIM(`platform`))
END
WHERE `platform` IS NOT NULL;
