<?php

declare(strict_types=1);

/**
 * COLLABZA Hostinger-Compatible Membership Expiry Cron Job
 *
 * Recommended Hostinger cPanel / hPanel Cron Command (Daily at 01:00 AM):
 *   php /home/YOUR_USER/public_html/cron/expire_memberships.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Bootstrap.php';

use App\Core\Bootstrap;
use App\Core\Logger;
use App\Services\MembershipService;

Bootstrap::init($rootDir);

try {
    $pdo = Bootstrap::db();
    $stats = (new MembershipService($pdo))->expireDueMemberships();
    Logger::info('Membership expiry cron completed', $stats, 'cron');
    echo sprintf(
        "[OK] Expired: %d, Nearing-expiry notified: %d\n",
        $stats['expired_count'],
        $stats['nearing_count']
    );
    exit(0);
} catch (Throwable $e) {
    Logger::error('Membership expiry cron failed', ['error' => $e->getMessage()], 'cron');
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
