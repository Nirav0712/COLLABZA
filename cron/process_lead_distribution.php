<?php

declare(strict_types=1);

/**
 * COLLABZA Hostinger-Compatible Staged Lead Distribution Cron Job
 *
 * Recommended Hostinger hPanel Cron Command (Every 15 minutes):
 *   /usr/bin/php /home/YOUR_USER/public_html/cron/process_lead_distribution.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Bootstrap.php';

use App\Core\Bootstrap;
use App\Core\Logger;
use App\Services\LeadDistributionService;

Bootstrap::init($rootDir);
$pdo = Bootstrap::db();

$result = (new LeadDistributionService($pdo))->processDueRequirements(null);
Logger::info('Lead distribution cron completed', $result, 'cron');

echo sprintf(
    "[OK] Closed expired: %d | Requirements processed: %d | Stages run: %d | Leads delivered: %d\n",
    $result['closed_expired'],
    $result['requirements_processed'],
    $result['stages_completed'],
    $result['leads_delivered']
);
