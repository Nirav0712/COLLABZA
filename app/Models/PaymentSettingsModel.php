<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use PDO;

/**
 * Reads and updates manual payment instructions in platform_settings (group_name = 'payment_config').
 */
final class PaymentSettingsModel
{
    public const KEYS = [
        'payment_bank_holder',
        'payment_bank_name',
        'payment_account_number',
        'payment_ifsc',
        'payment_upi_id',
        'payment_qr_path',
        'payment_instructions',
        'payment_support_info',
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
        $defaults = array_fill_keys(self::KEYS, '');
        $stmt = $this->pdo->query(
            "SELECT `setting_key`, `setting_value` FROM `platform_settings`
             WHERE `group_name` = 'payment_config' OR `setting_key` = 'manual_payment_instructions'"
        );
        foreach ($stmt->fetchAll() as $row) {
            $k = (string) $row['setting_key'];
            $v = (string) ($row['setting_value'] ?? '');
            if ($k === 'manual_payment_instructions' && $defaults['payment_instructions'] === '') {
                $defaults['payment_instructions'] = $v;
            } elseif (array_key_exists($k, $defaults)) {
                $defaults[$k] = $v;
            }
        }
        return $defaults;
    }

    /**
     * @param array<string, string> $settings
     */
    public function hasBankTransfer(array $settings): bool
    {
        return trim((string) ($settings['payment_bank_name'] ?? '')) !== ''
            && trim((string) ($settings['payment_account_number'] ?? '')) !== '';
    }

    /**
     * @param array<string, string> $settings
     */
    public function hasUpi(array $settings): bool
    {
        return trim((string) ($settings['payment_upi_id'] ?? '')) !== ''
            || trim((string) ($settings['payment_qr_path'] ?? '')) !== '';
    }

    /**
     * @param array<string, string> $values
     */
    public function save(array $values, int $adminId): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `platform_settings` (`setting_key`, `setting_value`, `setting_type`, `group_name`, `description`, `updated_by`)
             VALUES (:key, :val, 'string', 'payment_config', :desc, :uid)
             ON DUPLICATE KEY UPDATE
             `setting_value` = VALUES(`setting_value`),
             `group_name` = 'payment_config',
             `updated_by` = VALUES(`updated_by`),
             `updated_at` = NOW()"
        );

        foreach (self::KEYS as $key) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $stmt->execute([
                ':key' => $key,
                ':val' => Sanitizer::cleanString((string) $values[$key]),
                ':desc' => 'Admin manual payment setting: ' . $key,
                ':uid' => $adminId,
            ]);
        }
    }
}
