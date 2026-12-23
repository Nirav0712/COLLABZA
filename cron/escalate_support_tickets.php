<?php

declare(strict_types=1);

/**
 * COLLABZA Hostinger-Compatible Support Ticket 24-Hour SLA Escalation Cron Job
 *
 * Recommended Hostinger hPanel Cron Command (Every 5 minutes):
 *   /usr/bin/php /home/YOUR_USER/public_html/cron/escalate_support_tickets.php
 */

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Bootstrap.php';

use App\Core\Bootstrap;
use App\Core\Logger;
use App\Services\SupportService;

Bootstrap::init($rootDir);

if (PHP_SAPI !== 'cli') {
    $expected = (string) (Bootstrap::config('security')['cron_secret'] ?? '');
    $provided = (string) ($_SERVER['HTTP_X_CRON_SECRET'] ?? ($_GET['secret'] ?? ''));
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized cron trigger.']);
        exit(1);
    }
}

try {
    $pdo = Bootstrap::db();
    $stats = (new SupportService($pdo))->escalateOverdueTickets();
    Logger::info('Support SLA escalation cron completed', $stats, 'cron');
    if (PHP_SAPI === 'cli') {
        echo sprintf(
            "[OK] Overdue due checked: %d | Tickets escalated: %d\n",
            $stats['checked_due'],
            $stats['escalated_count']
        );
    } else {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'stats' => $stats]);
    }
    exit(0);
} catch (Throwable $e) {
    Logger::error('Support SLA escalation cron failed', ['error' => $e->getMessage()], 'cron');
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, '[ERROR] ' . $e->getMessage() . PHP_EOL);
    } else {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false]);
    }
    exit(1);
}
