<?php

declare(strict_types=1);

/**
 * COLLABZA Phase 12.1 Idempotent Production Migration Runner.
 * Strictly CLI-only, additive, and safe against pre-populated live databases.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.' . PHP_EOL);
}

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/app/Core/Database.php';

use App\Core\Database;

Env::load(dirname(__DIR__) . '/.env');
$dbConfig = require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = Database::connect($dbConfig);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] Database connection failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$hasColumn = static function (PDO $db, string $table, string $column): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
         WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t AND `COLUMN_NAME` = :c"
    );
    $stmt->execute([':t' => $table, ':c' => $column]);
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
$actions = [];

// 1. `locations` acquisition columns
if (!$hasColumn($pdo, 'locations', 'is_acquired')) {
    $pdo->exec("
        ALTER TABLE `locations`
            ADD COLUMN `is_acquired` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`,
            ADD COLUMN `acquisition_notes` VARCHAR(255) NULL DEFAULT NULL AFTER `formatted_address`,
            ADD COLUMN `acquired_at` DATETIME NULL DEFAULT NULL AFTER `acquisition_notes`,
            ADD KEY `idx_locations_type_acq_active` (`type`, `is_acquired`, `is_active`)
    ");
    $actions[] = 'locations_acquisition_columns_added';
}

// 2. Ensure India + Gujarat + 35 normalized Gujarat cities exist safely
$pdo->exec("INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`) VALUES (NULL, 'country', 'India', 'india', 'IN', 1, 0)");
$indiaId = (int) $pdo->query("SELECT `id` FROM `locations` WHERE `type` = 'country' AND `slug` = 'india' LIMIT 1")->fetchColumn();
if ($indiaId > 0) {
    $stIns = $pdo->prepare("INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`) VALUES (:pid, 'state', 'Gujarat', 'gujarat', 'GJ', 1, 0)");
    $stIns->execute([':pid' => $indiaId]);
    $gujaratId = (int) $pdo->query("SELECT `id` FROM `locations` WHERE `type` = 'state' AND `slug` = 'gujarat' AND `parent_id` = {$indiaId} LIMIT 1")->fetchColumn();
    if ($gujaratId > 0) {
        $gujCities = [
            ['Ahmedabad', 'ahmedabad', 'AMD'],
            ['Surat', 'surat', 'STV'],
            ['Vadodara', 'vadodara', 'BDQ'],
            ['Rajkot', 'rajkot', 'RAJ'],
            ['Gandhinagar', 'gandhinagar', 'GNR'],
            ['Bhavnagar', 'bhavnagar', 'BHU'],
            ['Jamnagar', 'jamnagar', 'JGA'],
            ['Junagadh', 'junagadh', 'JND'],
            ['Anand', 'anand', 'AND'],
            ['Nadiad', 'nadiad', 'ND'],
            ['Bharuch', 'bharuch', 'BH'],
            ['Valsad', 'valsad', 'BL'],
            ['Navsari', 'navsari', 'NVS'],
            ['Mehsana', 'mehsana', 'MSH'],
            ['Morbi', 'morbi', 'MBI'],
            ['Surendranagar', 'surendranagar', 'SUN'],
            ['Porbandar', 'porbandar', 'PBD'],
            ['Amreli', 'amreli', 'AMR'],
            ['Palanpur', 'palanpur', 'PNU'],
            ['Godhra', 'godhra', 'GDR'],
            ['Dahod', 'dahod', 'DHD'],
            ['Botad', 'botad', 'BTD'],
            ['Patan', 'patan', 'PTN'],
            ['Deesa', 'deesa', 'DSA'],
            ['Veraval', 'veraval', 'VRL'],
            ['Bhuj', 'bhuj', 'BHJ'],
            ['Gandhidham', 'gandhidham', 'GIM'],
            ['Vapi', 'vapi', 'VPI'],
            ['Ankleshwar', 'ankleshwar', 'AKV'],
            ['Himatnagar', 'himatnagar', 'HMT'],
            ['Modasa', 'modasa', 'MDS'],
            ['Vyara', 'vyara', 'VYA'],
            ['Chhota Udaipur', 'chhota-udaipur', 'CUD'],
            ['Rajpipla', 'rajpipla', 'RJP'],
            ['Kalol', 'kalol', 'KLL'],
        ];
        $cIns = $pdo->prepare("INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`) VALUES (:pid, 'city', :n, :s, :c, 1, 0)");
        $inserted = 0;
        foreach ($gujCities as [$cName, $cSlug, $cCode]) {
            $cIns->execute([':pid' => $gujaratId, ':n' => $cName, ':s' => $cSlug, ':c' => $cCode]);
            if ($cIns->rowCount() > 0) {
                $inserted++;
            }
        }
        $actions[] = 'gujarat_cities_synced:' . $inserted;
    }
}

// 3. `contact_inquiries` additive columns + status ENUM
if (!$hasColumn($pdo, 'contact_inquiries', 'mobile_number')) {
    $pdo->exec("
        ALTER TABLE `contact_inquiries`
            ADD COLUMN `mobile_number` VARCHAR(30) NULL DEFAULT NULL AFTER `email`,
            ADD COLUMN `user_type` VARCHAR(40) NULL DEFAULT 'other' AFTER `organization`,
            MODIFY COLUMN `status` ENUM('new', 'under_review', 'in_progress', 'replied', 'responded', 'resolved', 'closed', 'archived') NOT NULL DEFAULT 'new'
    ");
    $actions[] = 'contact_inquiries_updated';
}

// 4. `support_tickets` additive columns for guest verification
if (!$hasColumn($pdo, 'support_tickets', 'guest_email')) {
    $pdo->exec("
        ALTER TABLE `support_tickets`
            MODIFY COLUMN `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
            ADD COLUMN `guest_name` VARCHAR(120) NULL DEFAULT NULL AFTER `user_role`,
            ADD COLUMN `guest_email` VARCHAR(191) NULL DEFAULT NULL AFTER `guest_name`,
            ADD COLUMN `access_code_hash` CHAR(64) NULL DEFAULT NULL AFTER `guest_email`,
            ADD COLUMN `guest_city_name` VARCHAR(120) NULL DEFAULT NULL AFTER `locality_id`,
            ADD KEY `idx_st_guest_email` (`guest_email`)
    ");
    $actions[] = 'support_tickets_guest_support_added';
}

$pdo->prepare("INSERT IGNORE INTO `schema_migrations` (`migration`, `batch`) VALUES (:m, :b)")
    ->execute([':m' => '013_phase12_1_cities_contact_support.sql', ':b' => $batch]);

$gujCityCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` c INNER JOIN `locations` s ON s.`id` = c.`parent_id` WHERE c.`type` = 'city' AND s.`slug` = 'gujarat'")->fetchColumn();
$acqCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` c INNER JOIN `locations` s ON s.`id` = c.`parent_id` WHERE c.`type` = 'city' AND s.`slug` = 'gujarat' AND c.`is_active` = 1 AND c.`is_acquired` = 1")->fetchColumn();

echo json_encode([
    'ok' => true,
    'database' => $pdo->query("SELECT DATABASE()")->fetchColumn(),
    'mariadb_version' => $pdo->query("SELECT VERSION()")->fetchColumn(),
    'gujarat_cities_total' => $gujCityCount,
    'gujarat_cities_acquired' => $acqCount,
    'actions' => $actions,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
