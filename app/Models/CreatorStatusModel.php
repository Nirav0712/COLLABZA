<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Reads genuine membership, KYC verification, and portfolio counts for Creator dashboard.
 */
final class CreatorStatusModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{membership: ?array<string, mixed>, verification: ?array<string, mixed>, portfolio_count: int}
     */
    public function getSummary(int $userId): array
    {
        $memStmt = $this->pdo->prepare(
            "SELECT m.`id`, m.`status`, m.`start_date`, m.`expiry_date`,
                    mp.`name` AS `package_name`, mp.`rank_slab`
             FROM `memberships` m
             JOIN `membership_packages` mp ON m.`package_id` = mp.`id`
             WHERE m.`user_id` = :uid
             ORDER BY m.`created_at` DESC
             LIMIT 1"
        );
        $memStmt->execute([':uid' => $userId]);
        $membership = $memStmt->fetch() ?: null;

        $verStmt = $this->pdo->prepare(
            "SELECT `id`, `document_type`, `status`, `rejection_reason`, `submitted_at`, `reviewed_at`
             FROM `verifications`
             WHERE `user_id` = :uid
             ORDER BY `created_at` DESC
             LIMIT 1"
        );
        $verStmt->execute([':uid' => $userId]);
        $verification = $verStmt->fetch() ?: null;

        $portStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `portfolio_items` WHERE `user_id` = :uid AND `is_published` = 1"
        );
        $portStmt->execute([':uid' => $userId]);
        $portfolioCount = (int) $portStmt->fetchColumn();

        $socialStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `social_links` WHERE `user_id` = :uid AND `is_active` = 1"
        );
        $socialStmt->execute([':uid' => $userId]);
        $socialCount = (int) $socialStmt->fetchColumn();

        return [
            'membership' => $membership,
            'verification' => $verification,
            'portfolio_count' => $portfolioCount,
            'social_count' => $socialCount,
        ];
    }
}
