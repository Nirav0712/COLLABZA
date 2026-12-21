<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Granular profile privacy settings synchronized with profiles.privacy_level.
 */
final class PrivacySettingsModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrDefault(int $userId, string $fallbackLevel = 'public'): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `profile_privacy_settings` WHERE `user_id` = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        if ($row) {
            return $row;
        }

        $safeFallback = in_array($fallbackLevel, ['public', 'followers', 'private'], true) ? $fallbackLevel : 'public';
        return [
            'user_id' => $userId,
            'profile_visibility' => $safeFallback,
            'portfolio_visibility' => $safeFallback,
            'social_links_visibility' => $safeFallback,
            'about_visibility' => $safeFallback,
            'contact_visibility' => 'private',
        ];
    }

    /**
     * @param array<string, string> $settings
     */
    public function saveForUser(int $userId, array $settings): void
    {
        Database::setInstance($this->pdo);
        Database::transaction(static function (PDO $db) use ($userId, $settings): void {
            $stmt = $db->prepare(
                "INSERT INTO `profile_privacy_settings`
                 (`user_id`, `profile_visibility`, `portfolio_visibility`, `social_links_visibility`, `about_visibility`, `contact_visibility`)
                 VALUES
                 (:uid, :pv, :portv, :sv, :av, :cv)
                 ON DUPLICATE KEY UPDATE
                 `profile_visibility` = VALUES(`profile_visibility`),
                 `portfolio_visibility` = VALUES(`portfolio_visibility`),
                 `social_links_visibility` = VALUES(`social_links_visibility`),
                 `about_visibility` = VALUES(`about_visibility`),
                 `contact_visibility` = VALUES(`contact_visibility`),
                 `updated_at` = NOW()"
            );
            $stmt->execute([
                ':uid' => $userId,
                ':pv' => $settings['profile_visibility'],
                ':portv' => $settings['portfolio_visibility'],
                ':sv' => $settings['social_links_visibility'],
                ':av' => $settings['about_visibility'],
                ':cv' => $settings['contact_visibility'],
            ]);

            // Sync top-level profile privacy_level
            $sync = $db->prepare("UPDATE `profiles` SET `privacy_level` = :pl, `updated_at` = NOW() WHERE `user_id` = :uid");
            $sync->execute([
                ':pl' => $settings['profile_visibility'],
                ':uid' => $userId,
            ]);
        });
    }
}
