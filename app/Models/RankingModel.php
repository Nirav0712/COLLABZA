<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Reads active creator rankings, admin ranking filters, tier counts, and ranking history.
 */
final class RankingModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forCreator(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT ra.*, l.`name` AS `location_name`, l.`type` AS `loc_type_label`,
                    c.`name` AS `category_name`, rt.`name` AS `tier_name`, rt.`slug` AS `tier_slug`
             FROM `ranking_allocations` ra
             JOIN `locations` l ON ra.`location_id` = l.`id`
             LEFT JOIN `categories` c ON ra.`category_id` = c.`id`
             LEFT JOIN `ranking_tiers` rt ON ra.`tier_id` = rt.`id`
             WHERE ra.`user_id` = :uid AND ra.`is_active` = 1 AND ra.`expires_at` >= CURDATE()
             ORDER BY c.`name` ASC, FIELD(ra.`location_type`, 'country', 'state', 'city', 'locality'), ra.`rank_position` ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function historyForCreator(int $userId, int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT rh.*, l.`name` AS `location_name`, c.`name` AS `category_name`,
                    rt.`name` AS `tier_name`, u.`full_name` AS `changed_by_name`
             FROM `ranking_history` rh
             JOIN `locations` l ON rh.`location_id` = l.`id`
             LEFT JOIN `categories` c ON rh.`category_id` = c.`id`
             LEFT JOIN `ranking_tiers` rt ON rh.`tier_id` = rt.`id`
             LEFT JOIN `users` u ON rh.`changed_by` = u.`id`
             WHERE rh.`user_id` = :uid
             ORDER BY rh.`created_at` DESC, rh.`id` DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function adminList(array $filters = [], int $limit = 100): array
    {
        $where = ["ra.`is_active` = 1", "ra.`expires_at` >= CURDATE()"];
        $params = [];

        if (!empty($filters['tier_id'])) {
            $where[] = "ra.`tier_id` = :tier_id";
            $params[':tier_id'] = (int) $filters['tier_id'];
        }
        if (!empty($filters['location_type'])) {
            $where[] = "ra.`location_type` = :loc_type";
            $params[':loc_type'] = (string) $filters['location_type'];
        }
        if (!empty($filters['location_id'])) {
            $where[] = "ra.`location_id` = :loc_id";
            $params[':loc_id'] = (int) $filters['location_id'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = "ra.`category_id` = :cat_id";
            $params[':cat_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['membership_status'])) {
            if ($filters['membership_status'] === 'paid') {
                $where[] = "m.`status` = 'active' AND m.`expiry_date` >= CURDATE()";
            } elseif ($filters['membership_status'] === 'free') {
                $where[] = "ra.`membership_id` IS NULL";
            }
        }
        if (!empty($filters['kyc_status'])) {
            if ($filters['kyc_status'] === 'verified') {
                $where[] = "p.`is_verified` = 1";
            } elseif ($filters['kyc_status'] === 'unverified') {
                $where[] = "p.`is_verified` = 0";
            }
        }
        if (!empty($filters['search'])) {
            $where[] = "(p.`display_name` LIKE :q1 OR u.`email` LIKE :q2 OR p.`username` LIKE :q3)";
            $q = '%' . trim((string) $filters['search']) . '%';
            $params[':q1'] = $q;
            $params[':q2'] = $q;
            $params[':q3'] = $q;
        }

        $sql = "SELECT ra.*, u.`email`, u.`full_name`, p.`display_name`, p.`username`, p.`is_verified`,
                       l.`name` AS `location_name`, c.`name` AS `category_name`,
                       rt.`name` AS `tier_name`, m.`status` AS `membership_status`, m.`expiry_date`
                FROM `ranking_allocations` ra
                JOIN `users` u ON ra.`user_id` = u.`id`
                JOIN `profiles` p ON p.`user_id` = u.`id`
                JOIN `locations` l ON ra.`location_id` = l.`id`
                LEFT JOIN `categories` c ON ra.`category_id` = c.`id`
                LEFT JOIN `ranking_tiers` rt ON ra.`tier_id` = rt.`id`
                LEFT JOIN `memberships` m ON ra.`membership_id` = m.`id`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY ra.`location_type` ASC, l.`name` ASC, c.`name` ASC, ra.`rank_position` ASC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function adminHistory(int $limit = 40): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT rh.*, p.`display_name`, u.`email`, l.`name` AS `location_name`,
                    c.`name` AS `category_name`, rt.`name` AS `tier_name`, adm.`full_name` AS `changed_by_name`
             FROM `ranking_history` rh
             JOIN `users` u ON rh.`user_id` = u.`id`
             JOIN `profiles` p ON p.`user_id` = u.`id`
             JOIN `locations` l ON rh.`location_id` = l.`id`
             LEFT JOIN `categories` c ON rh.`category_id` = c.`id`
             LEFT JOIN `ranking_tiers` rt ON rh.`tier_id` = rt.`id`
             LEFT JOIN `users` adm ON rh.`changed_by` = adm.`id`
             ORDER BY rh.`created_at` DESC, rh.`id` DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function tierDistribution(): array
    {
        $stmt = $this->pdo->query(
            "SELECT rt.`id`, rt.`name`, rt.`position_min`, rt.`position_max`,
                    COUNT(DISTINCT ra.`user_id`) AS `creator_count`,
                    COUNT(ra.`id`) AS `slot_count`
             FROM `ranking_tiers` rt
             LEFT JOIN `ranking_allocations` ra
               ON ra.`tier_id` = rt.`id` AND ra.`is_active` = 1 AND ra.`expires_at` >= CURDATE()
             GROUP BY rt.`id`, rt.`name`, rt.`position_min`, rt.`position_max`, rt.`priority_order`
             ORDER BY rt.`priority_order` ASC, rt.`position_min` ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function geographicCoverage(): array
    {
        $stmt = $this->pdo->query(
            "SELECT `location_type`, COUNT(DISTINCT `location_id`) AS `location_count`,
                    COUNT(DISTINCT `user_id`) AS `creator_count`, COUNT(*) AS `active_slots`
             FROM `ranking_allocations`
             WHERE `is_active` = 1 AND `expires_at` >= CURDATE()
             GROUP BY `location_type`
             ORDER BY FIELD(`location_type`, 'country', 'state', 'city', 'locality')"
        );
        return $stmt->fetchAll();
    }
}
