<?php

declare(strict_types=1);

/**
 * CLI-only read-only database integrity & migration verification script.
 * Returns ONLY aggregate counts and schema checks — never exports private user data or credentials.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Bootstrap.php';

use App\Core\Bootstrap;

Bootstrap::init($rootDir);
$pdo = Bootstrap::db();

$version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
$dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
$tables = $pdo->query("SELECT `TABLE_NAME` FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() ORDER BY `TABLE_NAME`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
$fkCount = (int) $pdo->query("SELECT COUNT(*) FROM `information_schema`.`TABLE_CONSTRAINTS` WHERE `CONSTRAINT_SCHEMA` = DATABASE() AND `CONSTRAINT_TYPE` = 'FOREIGN KEY'")->fetchColumn();
$migrations = $pdo->query("SELECT `migration` FROM `schema_migrations` ORDER BY `migration` ASC")->fetchAll(PDO::FETCH_COLUMN) ?: [];

$orphans = [
    'profiles_without_user' => (int) $pdo->query('SELECT COUNT(*) FROM `profiles` p LEFT JOIN `users` u ON p.`user_id` = u.`id` WHERE u.`id` IS NULL')->fetchColumn(),
    'requirements_without_brand' => (int) $pdo->query('SELECT COUNT(*) FROM `requirements` r LEFT JOIN `users` u ON r.`brand_id` = u.`id` WHERE u.`id` IS NULL')->fetchColumn(),
    'quotations_without_requirement' => (int) $pdo->query('SELECT COUNT(*) FROM `quotations` q LEFT JOIN `requirements` r ON q.`requirement_id` = r.`id` WHERE r.`id` IS NULL')->fetchColumn(),
    'recommendations_without_requirement' => (int) $pdo->query('SELECT COUNT(*) FROM `creator_recommendations` cr LEFT JOIN `requirements` r ON cr.`requirement_id` = r.`id` WHERE r.`id` IS NULL')->fetchColumn(),
    'cities_without_parent_state' => (int) $pdo->query("SELECT COUNT(*) FROM `locations` c LEFT JOIN `locations` s ON c.`parent_id` = s.`id` WHERE c.`type` = 'city' AND s.`id` IS NULL")->fetchColumn(),
    'duplicate_emails' => (int) $pdo->query('SELECT COUNT(*) FROM (SELECT `email` FROM `users` GROUP BY `email` HAVING COUNT(*) > 1) t')->fetchColumn(),
    'duplicate_usernames' => (int) $pdo->query('SELECT COUNT(*) FROM (SELECT `username` FROM `profiles` GROUP BY `username` HAVING COUNT(*) > 1) t')->fetchColumn(),
    'duplicate_category_slugs' => (int) $pdo->query('SELECT COUNT(*) FROM (SELECT `slug` FROM `categories` GROUP BY `slug` HAVING COUNT(*) > 1) t')->fetchColumn(),
    'duplicate_state_slugs' => (int) $pdo->query("SELECT COUNT(*) FROM (SELECT `slug` FROM `locations` WHERE `type` = 'state' GROUP BY `slug` HAVING COUNT(*) > 1) t")->fetchColumn(),
    'duplicate_city_slugs_per_state' => (int) $pdo->query("SELECT COUNT(*) FROM (SELECT `parent_id`, `slug` FROM `locations` WHERE `type` = 'city' GROUP BY `parent_id`, `slug` HAVING COUNT(*) > 1) t")->fetchColumn(),
];

$roleCounts = $pdo->query('SELECT `role`, `status`, COUNT(*) AS `total` FROM `users` GROUP BY `role`, `status` ORDER BY `role`, `status`')->fetchAll(PDO::FETCH_ASSOC) ?: [];
$statesCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` WHERE `type` = 'state' AND `is_active` = 1")->fetchColumn();
$citiesCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` WHERE `type` = 'city' AND `is_active` = 1")->fetchColumn();
$acquiredCitiesCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` WHERE `type` = 'city' AND `is_active` = 1 AND `is_acquired` = 1")->fetchColumn();

echo json_encode([
    'ok' => array_sum($orphans) === 0,
    'database' => $dbName,
    'mariadb_version' => $version,
    'table_count' => count($tables),
    'foreign_key_count' => $fkCount,
    'migrations_count' => count($migrations),
    'latest_migration' => $migrations !== [] ? end($migrations) : null,
    'india_states' => $statesCount,
    'india_cities' => $citiesCount,
    'acquired_cities' => $acquiredCitiesCount,
    'role_counts' => $roleCounts,
    'integrity_checks' => $orphans,
], JSON_PRETTY_PRINT) . PHP_EOL;
