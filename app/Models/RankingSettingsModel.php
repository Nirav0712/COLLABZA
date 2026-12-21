<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Admin-configurable ranking factor weights & tie-breaker rules.
 */
final class RankingSettingsModel
{
    public const DEFAULTS = [
        'ranking_weight_tier' => '50',
        'ranking_weight_validity' => '20',
        'ranking_weight_profile' => '15',
        'ranking_weight_portfolio' => '15',
        'ranking_allow_free_general' => '1',
        'ranking_use_reg_order_tiebreak' => '0',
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
     * @param array<string, string|int|bool> $values
     */
    public function save(array $values, int $adminId): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `platform_settings` (`setting_key`, `setting_value`, `setting_type`, `group_name`, `updated_by`)
             VALUES (:key, :val, :type, 'ranking', :uid)
             ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`), `updated_by` = VALUES(`updated_by`)"
        );

        foreach (self::DEFAULTS as $key => $default) {
            $isBool = in_array($key, ['ranking_allow_free_general', 'ranking_use_reg_order_tiebreak'], true);
            $val = $isBool
                ? (!empty($values[$key]) && $values[$key] !== '0' ? '1' : '0')
                : (string) max(0, min(100, (int) ($values[$key] ?? $default)));

            $stmt->execute([
                ':key' => $key,
                ':val' => $val,
                ':type' => $isBool ? 'boolean' : 'integer',
                ':uid' => $adminId,
            ]);
        }
    }
}
