<?php

declare(strict_types=1);

/**
 * COLLABZA Phase 11 & 12 Idempotent Production Migration & Category Master Sync Runner.
 *
 * Strictly CLI-only, strictly additive, and safe against partial/pre-seeded databases
 * where schema_migrations may not contain earlier entries (001-009).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.' . PHP_EOL);
}

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/app/Core/Database.php';
require_once dirname(__DIR__) . '/app/Core/Sanitizer.php';
require_once dirname(__DIR__) . '/app/Services/CategoryMasterSyncService.php';

use App\Core\Database;
use App\Services\CategoryMasterSyncService;

Env::load(dirname(__DIR__) . '/.env');
$dbConfig = require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = Database::connect($dbConfig);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] Database connection failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$hasTable = static function (PDO $db, string $table): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM `information_schema`.`TABLES`
         WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t"
    );
    $stmt->execute([':t' => $table]);
    return ((int) $stmt->fetchColumn()) > 0;
};

$hasColumn = static function (PDO $db, string $table, string $column): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
         WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t AND `COLUMN_NAME` = :c"
    );
    $stmt->execute([':t' => $table, ':c' => $column]);
    return ((int) $stmt->fetchColumn()) > 0;
};

$hasIndex = static function (PDO $db, string $table, string $index): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM `information_schema`.`STATISTICS`
         WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t AND `INDEX_NAME` = :i"
    );
    $stmt->execute([':t' => $table, ':i' => $index]);
    return ((int) $stmt->fetchColumn()) > 0;
};

$hasConstraint = static function (PDO $db, string $table, string $constraint): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM `information_schema`.`TABLE_CONSTRAINTS`
         WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t AND `CONSTRAINT_NAME` = :c"
    );
    $stmt->execute([':t' => $table, ':c' => $constraint]);
    return ((int) $stmt->fetchColumn()) > 0;
};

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
$log = ['actions' => []];

// 1. Phase 11 Additive Tables (Migration 010 parts 1-5)
$pdo->exec("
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
");

$pdo->exec("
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
");

$pdo->exec("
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
");

$pdo->exec("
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
");

$pdo->exec("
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
");
$log['actions'][] = 'ensured_phase11_tables';

// 2. Phase 11 portfolio_items columns + backfill
if (!$hasColumn($pdo, 'portfolio_items', 'subcategory_id')) {
    $pdo->exec("ALTER TABLE `portfolio_items` ADD COLUMN `subcategory_id` INT UNSIGNED DEFAULT NULL AFTER `category_id`");
    $log['actions'][] = 'added_portfolio_items.subcategory_id';
}
if (!$hasColumn($pdo, 'portfolio_items', 'metadata_json')) {
    $pdo->exec("ALTER TABLE `portfolio_items` ADD COLUMN `metadata_json` LONGTEXT DEFAULT NULL AFTER `project_url`");
    $log['actions'][] = 'added_portfolio_items.metadata_json';
}
if (!$hasIndex($pdo, 'portfolio_items', 'idx_portfolio_items_subcat')) {
    $pdo->exec("ALTER TABLE `portfolio_items` ADD KEY `idx_portfolio_items_subcat` (`subcategory_id`)");
    $log['actions'][] = 'added_idx_portfolio_items_subcat';
}
if (!$hasConstraint($pdo, 'portfolio_items', 'fk_p11_pi_subcategory')) {
    $pdo->exec("ALTER TABLE `portfolio_items` ADD CONSTRAINT `fk_p11_pi_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `subcategories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE");
    $log['actions'][] = 'added_fk_p11_pi_subcategory';
}

$pdo->exec("
    INSERT IGNORE INTO `profile_subcategories` (`user_id`, `category_id`, `subcategory_id`, `is_primary`)
    SELECT p.`user_id`, s.`category_id`, p.`subcategory_id`, 1
    FROM `profiles` p
    INNER JOIN `subcategories` s ON s.`id` = p.`subcategory_id`
    WHERE p.`subcategory_id` IS NOT NULL
");
$pdo->exec("
    INSERT IGNORE INTO `requirement_categories` (`requirement_id`, `category_id`, `is_primary`)
    SELECT r.`id`, r.`category_id`, 1
    FROM `requirements` r
    WHERE r.`category_id` IS NOT NULL
");
$pdo->exec("
    INSERT IGNORE INTO `requirement_subcategories` (`requirement_id`, `category_id`, `subcategory_id`)
    SELECT r.`id`, s.`category_id`, r.`subcategory_id`
    FROM `requirements` r
    INNER JOIN `subcategories` s ON s.`id` = r.`subcategory_id`
    WHERE r.`subcategory_id` IS NOT NULL
");
$log['actions'][] = 'backfilled_phase11_relations';

// 3. Phase 12 social_links widening + custom_icon + legacy canonicalization (Migration 011)
$pdo->exec("ALTER TABLE `social_links` MODIFY COLUMN `platform` VARCHAR(64) NOT NULL DEFAULT 'custom'");
$log['actions'][] = 'widened_social_links.platform';

if (!$hasColumn($pdo, 'social_links', 'custom_icon')) {
    $pdo->exec("ALTER TABLE `social_links` ADD COLUMN `custom_icon` VARCHAR(64) NULL DEFAULT NULL AFTER `platform`");
    $log['actions'][] = 'added_social_links.custom_icon';
}

$pdo->exec("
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
    WHERE `platform` IS NOT NULL
");
$log['actions'][] = 'normalized_social_links.platform';

// Record 010 & 011 idempotently in schema_migrations
$recStmt = $pdo->prepare("INSERT IGNORE INTO `schema_migrations` (`migration`, `batch`) VALUES (:m, :b)");
foreach ([
    '010_phase11_category_master_multiservice_portfolios.sql',
    '011_phase12_social_platforms_and_custom_icons.sql',
] as $migName) {
    $recStmt->execute([':m' => $migName, ':b' => $batch]);
}

// 4. Sync 12-Category Master Taxonomy & Portfolio Configs idempotently
$syncReport = CategoryMasterSyncService::sync($pdo, false);

// 5. Verification summary (zero credentials / PII)
$summary = [
    'ok' => true,
    'database_version' => (string) $pdo->query("SELECT VERSION()")->fetchColumn(),
    'table_count' => (int) $pdo->query("SELECT COUNT(*) FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE()")->fetchColumn(),
    'actions' => $log['actions'],
    'categories_active' => (int) $pdo->query("SELECT COUNT(*) FROM `categories` WHERE `is_active` = 1")->fetchColumn(),
    'subcategories_active' => (int) $pdo->query("SELECT COUNT(*) FROM `subcategories` WHERE `is_active` = 1")->fetchColumn(),
    'portfolio_configs_active' => (int) $pdo->query("SELECT COUNT(*) FROM `portfolio_category_configs` WHERE `is_active` = 1")->fetchColumn(),
    'social_links_total' => (int) $pdo->query("SELECT COUNT(*) FROM `social_links`")->fetchColumn(),
    'social_links_has_custom_icon' => $hasColumn($pdo, 'social_links', 'custom_icon'),
    'portfolio_items_has_subcategory_id' => $hasColumn($pdo, 'portfolio_items', 'subcategory_id'),
    'sync_summary' => [
        'mapped_categories' => count($syncReport['mapped_categories'] ?? []),
        'inserted_categories' => count($syncReport['inserted_categories'] ?? []),
        'mapped_subcategories' => count($syncReport['mapped_subcategories'] ?? []),
        'inserted_subcategories' => count($syncReport['inserted_subcategories'] ?? []),
        'portfolio_configs_synced' => (int) ($syncReport['portfolio_configs_synced'] ?? 0),
    ],
];

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
