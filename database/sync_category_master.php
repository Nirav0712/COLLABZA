<?php

declare(strict_types=1);

/**
 * CLI tool for safely auditing and synchronizing COLLABZA's 12-Category Master Taxonomy.
 *
 * Usage:
 *   php database/sync_category_master.php --dry-run
 *   php database/sync_category_master.php
 */

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/app/Core/Database.php';
require_once dirname(__DIR__) . '/app/Core/Sanitizer.php';
require_once dirname(__DIR__) . '/app/Services/CategoryMasterSyncService.php';

use App\Core\Database;
use App\Services\CategoryMasterSyncService;

Env::load(dirname(__DIR__) . '/.env');
$dbConfig = require dirname(__DIR__) . '/config/database.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);

try {
    $pdo = Database::connect($dbConfig);
    $report = CategoryMasterSyncService::sync($pdo, $dryRun);
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] Taxonomy sync failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
