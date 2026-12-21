<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;

/**
 * Manages non-secret platform settings stored in platform_settings.
 */
final class AdminSettingsService
{
    private PDO $pdo;
    private AdminLogService $logs;

    private const ALLOWED_KEYS = [
        'general' => ['platform_name', 'support_email', 'support_phone', 'default_timezone', 'default_currency', 'maintenance_mode'],
        'notifications' => ['notification_poll_interval', 'system_notifications_enabled'],
        'security' => ['max_upload_mb', 'allowed_upload_mimes', 'login_max_attempts', 'login_lockout_minutes'],
        'seo' => ['seo_default_title', 'seo_default_description'],
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function groupedSettings(): array
    {
        $rows = $this->pdo->query(
            "SELECT `setting_key`, `setting_value`, `setting_type`, `group_name`, `description`
             FROM `platform_settings`
             WHERE `group_name` IN ('general', 'notifications', 'security', 'seo')
             ORDER BY FIELD(`group_name`, 'general', 'notifications', 'security', 'seo'), `id` ASC"
        )->fetchAll() ?: [];

        $grouped = ['general' => [], 'notifications' => [], 'security' => [], 'seo' => []];
        foreach ($rows as $r) {
            $g = (string) $r['group_name'];
            $grouped[$g][] = $r;
        }
        return $grouped;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function saveSettings(int $adminId, array $input, ?string $ip = null): void
    {
        $updated = [];
        $stmt = $this->pdo->prepare(
            "UPDATE `platform_settings` SET `setting_value` = :val, `updated_by` = :aid WHERE `setting_key` = :key"
        );

        foreach (self::ALLOWED_KEYS as $group => $keys) {
            foreach ($keys as $key) {
                if (!array_key_exists($key, $input)) {
                    continue;
                }
                $val = trim((string) $input[$key]);
                if (in_array($key, ['maintenance_mode', 'system_notifications_enabled'], true)) {
                    $val = $val === '1' ? '1' : '0';
                } elseif (in_array($key, ['notification_poll_interval', 'max_upload_mb', 'login_max_attempts', 'login_lockout_minutes'], true)) {
                    $val = (string) max(1, (int) $val);
                } else {
                    $val = Sanitizer::cleanText($val, 255);
                }

                $stmt->execute([':val' => $val, ':aid' => $adminId, ':key' => $key]);
                $updated[$key] = $val;
            }
        }

        if ($updated !== []) {
            $this->logs->record($adminId, 'settings.updated', 'platform_settings', null, [
                'updated_keys' => array_keys($updated),
            ], $ip, 'settings', 'Updated platform settings');
        }
    }
}
