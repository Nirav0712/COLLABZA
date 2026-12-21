<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Creator memberships & historical lifecycle queries.
 */
final class MembershipModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getActiveByUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT m.*, COALESCE(m.`package_name_snapshot`, mp.`name`) AS `package_name`, mp.`rank_slab`
             FROM `memberships` m
             JOIN `membership_packages` mp ON m.`package_id` = mp.`id`
             WHERE m.`user_id` = :uid AND m.`status` = 'active' AND m.`expiry_date` >= CURDATE()
             ORDER BY m.`expiry_date` DESC, m.`id` DESC
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLatestByUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT m.*, COALESCE(m.`package_name_snapshot`, mp.`name`) AS `package_name`, mp.`rank_slab`
             FROM `memberships` m
             JOIN `membership_packages` mp ON m.`package_id` = mp.`id`
             WHERE m.`user_id` = :uid
             ORDER BY m.`id` DESC
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listHistoryByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT mh.*, COALESCE(mh.`package_name_snapshot`, mp.`name`) AS `package_name`
             FROM `membership_history` mh
             LEFT JOIN `membership_packages` mp ON mh.`package_id` = mp.`id`
             WHERE mh.`user_id` = :uid
             ORDER BY mh.`created_at` DESC, mh.`id` DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForAdmin(string $statusFilter = ''): array
    {
        $sql = "SELECT m.*, COALESCE(m.`package_name_snapshot`, mp.`name`) AS `package_name`,
                       u.`full_name`, u.`email`, p.`display_name`
                FROM `memberships` m
                JOIN `users` u ON m.`user_id` = u.`id`
                LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
                JOIN `membership_packages` mp ON m.`package_id` = mp.`id`
                WHERE 1=1";
        $params = [];
        if ($statusFilter !== '') {
            $sql .= " AND m.`status` = :st";
            $params[':st'] = $statusFilter;
        }
        $sql .= " ORDER BY m.`id` DESC LIMIT 100";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array{active: int, expired: int}
     */
    public function countSummary(): array
    {
        $active = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `memberships` WHERE `status` = 'active' AND `expiry_date` >= CURDATE()"
        )->fetchColumn();
        $expired = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `memberships` WHERE `status` = 'expired' OR (`status` = 'active' AND `expiry_date` < CURDATE())"
        )->fetchColumn();
        return ['active' => $active, 'expired' => $expired];
    }

    public static function remainingDays(?string $expiryDate): int
    {
        if ($expiryDate === null || $expiryDate === '') {
            return 0;
        }
        $today = strtotime(date('Y-m-d'));
        $exp = strtotime($expiryDate);
        if ($exp === false || $exp < $today) {
            return 0;
        }
        return (int) floor(($exp - $today) / 86400) + 1;
    }
}
