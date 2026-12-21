<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Admin-configurable staged lead distribution timings, batches, and fallback rules.
 */
final class DistributionSettingsModel
{
    public const DEFAULTS = [
        'lead_stage_1_delay_minutes' => '0',
        'lead_stage_1_batch_size' => '5',
        'lead_stage_2_delay_minutes' => '240',
        'lead_stage_2_batch_size' => '5',
        'lead_stage_3_delay_minutes' => '360',
        'lead_stage_3_mode' => 'all_remaining',
        'lead_stage_3_batch_size' => '50',
        'lead_stage_4_delay_minutes' => '1440',
        'lead_stage_4_mode' => 'all_remaining',
        'lead_stage_4_batch_size' => '100',
        'lead_geo_fallback_enabled' => '0',
        'lead_geo_fallback_min_creators' => '3',
        'lead_category_strict_subcategory' => '0',
        'lead_allow_manual_distribution' => '1',
        'lead_auto_close_expired_requirements' => '1',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, string>
     */
    public function getAll(): array
    {
        $keys = array_keys(self::DEFAULTS);
        $in = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $this->pdo->prepare("SELECT `setting_key`, `setting_value` FROM `platform_settings` WHERE `setting_key` IN ({$in})");
        $stmt->execute($keys);

        $out = self::DEFAULTS;
        foreach ($stmt->fetchAll() as $row) {
            $out[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '0');
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function save(array $values, int $adminId): void
    {
        $boolKeys = [
            'lead_geo_fallback_enabled',
            'lead_category_strict_subcategory',
            'lead_allow_manual_distribution',
            'lead_auto_close_expired_requirements',
        ];
        $modeKeys = ['lead_stage_3_mode', 'lead_stage_4_mode'];

        $stmt = $this->pdo->prepare(
            "INSERT INTO `platform_settings` (`setting_key`, `setting_value`, `setting_type`, `group_name`, `updated_by`)
             VALUES (:key, :val, :type, 'lead_distribution', :uid)
             ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`), `updated_by` = VALUES(`updated_by`)"
        );

        foreach (self::DEFAULTS as $key => $default) {
            if (in_array($key, $boolKeys, true)) {
                $type = 'boolean';
                $val = !empty($values[$key]) && $values[$key] !== '0' ? '1' : '0';
            } elseif (in_array($key, $modeKeys, true)) {
                $type = 'string';
                $raw = (string) ($values[$key] ?? $default);
                $val = in_array($raw, ['all_remaining', 'batch'], true) ? $raw : 'all_remaining';
            } else {
                $type = 'integer';
                $min = str_contains($key, 'batch_size') || str_contains($key, 'min_creators') ? 1 : 0;
                $val = (string) max($min, min(10080, (int) ($values[$key] ?? $default)));
            }

            $stmt->execute([
                ':key' => $key,
                ':val' => $val,
                ':type' => $type,
                ':uid' => $adminId,
            ]);
        }
    }
}
