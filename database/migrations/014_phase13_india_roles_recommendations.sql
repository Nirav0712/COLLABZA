-- COLLABZA Phase 13 Additive Migration:
-- 1. Expanded Creator Account Types (Model, Food Blogger, Travel/Fashion/Lifestyle/Tech Bloggers, UGC, Performer, Animator)
-- 2. Creator Recommendations table with duplicate protection (`uq_rec_req_sender_creator`)
-- 3. Additional normalized subcategories under Influencers & Content Creators for Models & Bloggers
-- Note: India-wide 28 States + 8 UTs + 270+ cities synced idempotently via IndiaLocationCatalog::syncInto($pdo).

-- 1. Expand `profiles.account_type` ENUM safely preserving all existing rows
ALTER TABLE `profiles`
    MODIFY COLUMN `account_type` ENUM(
        'brand',
        'influencer',
        'content_creator',
        'model',
        'food_blogger',
        'travel_blogger',
        'fashion_blogger',
        'lifestyle_blogger',
        'beauty_blogger',
        'tech_blogger',
        'fitness_creator',
        'ugc_creator',
        'actor_performer',
        'designer',
        'ui_ux_designer',
        'animator',
        'photographer',
        'videographer',
        'production_team',
        'agency',
        'other'
    ) NOT NULL DEFAULT 'influencer';

-- 2. Creator Recommendations table
CREATE TABLE IF NOT EXISTS `creator_recommendations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requirement_id` BIGINT UNSIGNED NOT NULL,
    `recommender_user_id` BIGINT UNSIGNED NOT NULL,
    `creator_user_id` BIGINT UNSIGNED NOT NULL,
    `message` VARCHAR(600) DEFAULT NULL,
    `status` ENUM('pending', 'viewed', 'applied', 'dismissed', 'flagged') NOT NULL DEFAULT 'pending',
    `moderation_note` VARCHAR(255) DEFAULT NULL,
    `viewed_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rec_req_sender_creator` (`requirement_id`, `recommender_user_id`, `creator_user_id`),
    KEY `idx_rec_creator_status` (`creator_user_id`, `status`, `created_at`),
    KEY `idx_rec_req` (`requirement_id`, `created_at`),
    CONSTRAINT `fk_rec_requirement` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rec_recommender` FOREIGN KEY (`recommender_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rec_creator` FOREIGN KEY (`creator_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Add Modeling, Performer & Blogger Subcategories under existing `influencers-creators` category (additive INSERT IGNORE)
SET @cz13_inf_cat := (SELECT `id` FROM `categories` WHERE `slug` = 'influencers-creators' LIMIT 1);
INSERT IGNORE INTO `subcategories` (`category_id`, `name`, `slug`, `is_active`, `sort_order`)
SELECT @cz13_inf_cat, t.`name`, t.`slug`, 1, t.`ord`
FROM (
    SELECT 'Social Media Influencers' AS `name`, 'social-media-influencers' AS `slug`, 21 AS `ord`
    UNION ALL SELECT 'Content Creators', 'content-creators', 22
    UNION ALL SELECT 'Travel Bloggers', 'travel-bloggers', 23
    UNION ALL SELECT 'Fashion Bloggers', 'fashion-bloggers', 24
    UNION ALL SELECT 'Lifestyle Bloggers', 'lifestyle-bloggers', 25
    UNION ALL SELECT 'Beauty Bloggers', 'beauty-bloggers', 26
    UNION ALL SELECT 'Tech Bloggers', 'tech-bloggers', 27
    UNION ALL SELECT 'Fashion Models', 'fashion-models', 28
    UNION ALL SELECT 'Commercial Models', 'commercial-models', 29
    UNION ALL SELECT 'Print Models', 'print-models', 30
    UNION ALL SELECT 'Ramp / Runway Models', 'ramp-runway-models', 31
    UNION ALL SELECT 'Fitness Models', 'fitness-models', 32
    UNION ALL SELECT 'Actors & Performers', 'actors-performers', 33
) t
WHERE @cz13_inf_cat IS NOT NULL;
