<?php

declare(strict_types=1);

/**
 * CLI-only Phase 15 Owner Configuration & Zero-Secret Environment Readiness Audit.
 * Sets official TDC URL in CMS footer settings (when unset) and reports non-secret env/cron/storage health.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Bootstrap.php';

use App\Core\Bootstrap;
use App\Services\CmsService;

Bootstrap::init($rootDir);
$pdo = Bootstrap::db();
$cms = new CmsService($pdo);

$actions = [];
$tdcUrl = 'https://www.thedigitalconnect.in/';
$superId = (int) ($pdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' ORDER BY `id` ASC LIMIT 1")->fetchColumn() ?: 0);

// Ensure footer.brand CMS record stores the official TDC URL when currently unset
$existingRow = $pdo->query("SELECT * FROM `cms_sections` WHERE `page_key` = 'footer' AND `section_key` = 'brand' LIMIT 1")->fetch();
$currentExtra = [];
if ($existingRow && !empty($existingRow['extra_json'])) {
    $dec = json_decode((string) $existingRow['extra_json'], true);
    if (is_array($dec)) {
        $currentExtra = $dec;
    }
}

$currentUrl = trim((string) ($currentExtra['tdc_url'] ?? ''));
if ($currentUrl === '' && $superId > 0) {
    $defFooterBrand = CmsService::defaultCatalog()['footer']['brand'];
    $mergedExtra = array_merge($defFooterBrand['extra'], $currentExtra, [
        'tdc_prefix' => 'Developed by',
        'tdc_label' => 'TDC',
        'tdc_full_name' => 'The Digital Connect',
        'tdc_url' => $tdcUrl,
    ]);
    $cms->saveSection($superId, 'footer', 'brand', [
        'title' => (string) ($existingRow['title'] ?? $defFooterBrand['title']),
        'subtitle' => (string) ($existingRow['subtitle'] ?? $defFooterBrand['subtitle']),
        'display_order' => (int) ($existingRow['display_order'] ?? 1),
        'is_visible' => (int) ($existingRow['is_visible'] ?? 1),
        'extra' => $mergedExtra,
    ], 'publish', 'Phase 15: Configured official TDC website URL', '127.0.0.1');
    $actions[] = 'footer_tdc_url_saved_in_cms';
} else {
    $actions[] = $currentUrl !== '' ? 'footer_tdc_url_already_present' : 'footer_tdc_url_default_active';
}

$resolvedFooter = $cms->footerData();
$appCfg = Bootstrap::config('app');
$secCfg = Bootstrap::config('security');

$pathsToCheck = [
    'storage_logs' => $rootDir . '/storage/logs',
    'storage_sessions' => $rootDir . '/storage/sessions',
    'storage_kyc' => $rootDir . '/storage/kyc',
    'storage_payments' => $rootDir . '/storage/payments',
    'storage_support' => $rootDir . '/storage/support',
    'storage_inquiries' => $rootDir . '/storage/inquiries',
    'public_uploads' => $rootDir . '/public/uploads',
];
$writable = [];
foreach ($pathsToCheck as $k => $dir) {
    $writable[$k] = is_dir($dir) && is_writable($dir);
}

$mailHost = trim((string) Env::get('MAIL_HOST', ''));
$mailPort = trim((string) Env::get('MAIL_PORT', ''));
$mailUser = trim((string) Env::get('MAIL_USERNAME', ''));
$mailPass = trim((string) Env::get('MAIL_PASSWORD', ''));
$mailFrom = trim((string) Env::get('MAIL_FROM_ADDRESS', ''));

$appKeyVal = (string) ($appCfg['key'] ?? '');
$isCustomKey = $appKeyVal !== '' && !str_contains($appKeyVal, 'collabza-dev-fallback-key');

$statesCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` WHERE `type` = 'state' AND `is_active` = 1")->fetchColumn();
$citiesCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` WHERE `type` = 'city' AND `is_active` = 1")->fetchColumn();
$acquiredCount = (int) $pdo->query("SELECT COUNT(*) FROM `locations` WHERE `type` = 'city' AND `is_active` = 1 AND `is_acquired` = 1")->fetchColumn();

echo json_encode([
    'ok' => true,
    'actions' => $actions,
    'footer_tdc_url' => $resolvedFooter['tdc_url'] ?? '',
    'env_summary' => [
        'app_env' => (string) ($appCfg['env'] ?? ''),
        'app_debug' => (bool) ($appCfg['debug'] ?? false),
        'app_url' => (string) ($appCfg['url'] ?? ''),
        'timezone' => (string) ($appCfg['timezone'] ?? ''),
        'app_key_customized' => $isCustomKey,
        'cron_secret_set' => trim((string) ($secCfg['cron_secret'] ?? '')) !== '',
        'session_secure_env' => (bool) ($secCfg['session']['secure'] ?? false),
        'https_cookie_auto_enabled' => method_exists(\App\Core\Session::class, 'isHttpsRequest'),
        'google_maps_key_set' => trim((string) ($appCfg['google_maps']['api_key'] ?? '')) !== '' || trim((string) ($appCfg['google_maps']['places_key'] ?? '')) !== '',
    ],
    'smtp_summary' => [
        'mail_host_set' => $mailHost !== '',
        'mail_port' => $mailPort !== '' ? $mailPort : 'unset',
        'mail_username_set' => $mailUser !== '',
        'mail_password_set' => $mailPass !== '',
        'mail_from_set' => $mailFrom !== '',
    ],
    'locations' => [
        'india_states' => $statesCount,
        'india_cities' => $citiesCount,
        'acquired_cities' => $acquiredCount,
    ],
    'storage_writable' => $writable,
], JSON_PRETTY_PRINT) . PHP_EOL;
