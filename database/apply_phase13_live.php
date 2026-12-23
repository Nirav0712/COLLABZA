<?php

declare(strict_types=1);

/**
 * COLLABZA Phase 13 Idempotent Live & Local Database Synchronizer.
 * Strictly CLI-only, strictly additive:
 * - Expands profiles.account_type ENUM (Model, Food Blogger, etc.)
 * - Creates `creator_recommendations` table
 * - Adds Model/Performer/Blogger subcategories via CategoryMasterSyncService / INSERT IGNORE
 * - Syncs complete India 28 States + 8 Union Territories + 270+ Cities (`is_active=1`, `is_acquired=0` for new nodes)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.' . PHP_EOL);
}

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/app/Core/Database.php';
require_once dirname(__DIR__) . '/app/Core/Sanitizer.php';
require_once dirname(__DIR__) . '/app/Services/IndiaLocationCatalog.php';

use App\Core\Database;
use App\Services\IndiaLocationCatalog;

Env::load(dirname(__DIR__) . '/.env');
$dbConfig = require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = Database::connect($dbConfig);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] Database connection failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `schema_migrations` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `migration` VARCHAR(191) NOT NULL,
        `batch` INT UNSIGNED NOT NULL DEFAULT 1,
        `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_schema_migrations_migration` (`migration`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$batch = ((int) $pdo->query("SELECT COALESCE(MAX(`batch`), 0) FROM `schema_migrations`")->fetchColumn()) + 1;
$actions = [];

// 1. Expand `profiles.account_type` ENUM safely
$colType = (string) ($pdo->query(
    "SELECT `COLUMN_TYPE` FROM `information_schema`.`COLUMNS`
     WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'profiles' AND `COLUMN_NAME` = 'account_type' LIMIT 1"
)->fetchColumn() ?: '');
if ($colType !== '' && !str_contains($colType, "'food_blogger'")) {
    $pdo->exec("
        ALTER TABLE `profiles`
            MODIFY COLUMN `account_type` ENUM(
                'brand','influencer','content_creator','model','food_blogger','travel_blogger',
                'fashion_blogger','lifestyle_blogger','beauty_blogger','tech_blogger','fitness_creator',
                'ugc_creator','actor_performer','designer','ui_ux_designer','animator',
                'photographer','videographer','production_team','agency','other'
            ) NOT NULL DEFAULT 'influencer'
    ");
    $actions[] = 'profiles_account_type_expanded';
}

// 2. Create `creator_recommendations` table
$pdo->exec("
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
");
$actions[] = 'creator_recommendations_verified';

// 3. Add Model, Performer & Blogger Subcategories under `influencers-creators`
$infCatId = (int) ($pdo->query("SELECT `id` FROM `categories` WHERE `slug` = 'influencers-creators' LIMIT 1")->fetchColumn() ?: 0);
if ($infCatId > 0) {
    $newSubs = [
        ['Social Media Influencers', 'social-media-influencers', 21],
        ['Content Creators', 'content-creators', 22],
        ['Travel Bloggers', 'travel-bloggers', 23],
        ['Fashion Bloggers', 'fashion-bloggers', 24],
        ['Lifestyle Bloggers', 'lifestyle-bloggers', 25],
        ['Beauty Bloggers', 'beauty-bloggers', 26],
        ['Tech Bloggers', 'tech-bloggers', 27],
        ['Fashion Models', 'fashion-models', 28],
        ['Commercial Models', 'commercial-models', 29],
        ['Print Models', 'print-models', 30],
        ['Ramp / Runway Models', 'ramp-runway-models', 31],
        ['Fitness Models', 'fitness-models', 32],
        ['Actors & Performers', 'actors-performers', 33],
    ];
    $sIns = $pdo->prepare("INSERT IGNORE INTO `subcategories` (`category_id`, `name`, `slug`, `is_active`, `sort_order`) VALUES (:cid, :n, :s, 1, :o)");
    $subInserted = 0;
    foreach ($newSubs as [$sName, $sSlug, $sOrd]) {
        $sIns->execute([':cid' => $infCatId, ':n' => $sName, ':s' => $sSlug, ':o' => $sOrd]);
        if ($sIns->rowCount() > 0) {
            $subInserted++;
        }
    }
    $actions[] = 'subcategories_added:' . $subInserted;
}

// 4. Sync All 28 Indian States + 8 UTs + normalized Cities
$indiaStats = IndiaLocationCatalog::syncInto($pdo);
$actions[] = 'india_states_added:' . $indiaStats['states_added'];
$actions[] = 'india_cities_added:' . $indiaStats['cities_added'];

$pdo->prepare("INSERT IGNORE INTO `schema_migrations` (`migration`, `batch`) VALUES (:m, :b)")
    ->execute([':m' => '014_phase13_india_roles_recommendations.sql', ':b' => $batch]);

echo json_encode([
    'ok' => true,
    'database' => $pdo->query("SELECT DATABASE()")->fetchColumn(),
    'mariadb_version' => $pdo->query("SELECT VERSION()")->fetchColumn(),
    'total_tables' => (int) $pdo->query("SELECT COUNT(*) FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE()")->fetchColumn(),
    'india_total_states' => $indiaStats['total_states'],
    'india_total_cities' => $indiaStats['total_cities'],
    'actions' => $actions,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
