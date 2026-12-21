<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Creator Lead Inbox queries (strictly owner-scoped, privacy-safe) & Admin analytics.
 */
final class LeadDistributionModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Fetch requirements already distributed to this creator (no brand contact details exposed).
     *
     * @return array<int, array<string, mixed>>
     */
    public function forCreator(int $creatorId, string $filter = 'all', int $limit = 60): array
    {
        $where = ["ld.`creator_id` = :cid"];
        switch ($filter) {
            case 'new':
                $where[] = "ld.`viewed_at` IS NULL";
                break;
            case 'active':
                $where[] = "r.`status` IN ('open', 'in_progress')";
                break;
            case 'closed':
                $where[] = "r.`status` IN ('closed', 'cancelled')";
                break;
            default:
                break;
        }

        $sql = "SELECT ld.`id` AS `distribution_id`, ld.`stage`, ld.`eligibility_reason`, ld.`delivered_at`, ld.`viewed_at`,
                       r.`id` AS `requirement_id`, r.`title`, r.`budget_min`, r.`budget_max`, r.`currency`,
                       r.`status` AS `requirement_status`, r.`deadline`, r.`published_at`,
                       c.`name` AS `category_name`, sc.`name` AS `subcategory_name`,
                       lci.`name` AS `city_name`, llo.`name` AS `locality_name`,
                       bp.`display_name` AS `brand_name`, bp.`username` AS `brand_username`, bp.`privacy_level` AS `brand_privacy`
                FROM `lead_distributions` ld
                JOIN `requirements` r ON ld.`requirement_id` = r.`id`
                JOIN `categories` c ON r.`category_id` = c.`id`
                LEFT JOIN `subcategories` sc ON r.`subcategory_id` = sc.`id`
                LEFT JOIN `locations` lci ON r.`city_id` = lci.`id`
                LEFT JOIN `locations` llo ON r.`locality_id` = llo.`id`
                LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY ld.`delivered_at` DESC, ld.`id` DESC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':cid', $creatorId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Fetch one lead detail ONLY if genuinely distributed to $creatorId (prevents IDOR).
     *
     * @return array<string, mixed>|null
     */
    public function findCreatorLeadDetail(int $creatorId, int $requirementId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT ld.`id` AS `distribution_id`, ld.`stage`, ld.`eligibility_reason`, ld.`delivered_at`, ld.`viewed_at`,
                    r.`id` AS `requirement_id`, r.`title`, r.`description`, r.`required_services`, r.`deliverables`,
                    r.`project_duration`, r.`deadline`, r.`budget_min`, r.`budget_max`, r.`currency`,
                    r.`creators_needed`, r.`required_professional_type`, r.`status` AS `requirement_status`, r.`published_at`,
                    c.`name` AS `category_name`, sc.`name` AS `subcategory_name`,
                    lc.`name` AS `country_name`, ls.`name` AS `state_name`, lci.`name` AS `city_name`, llo.`name` AS `locality_name`,
                    bp.`display_name` AS `brand_name`, bp.`username` AS `brand_username`, bp.`privacy_level` AS `brand_privacy`
             FROM `lead_distributions` ld
             JOIN `requirements` r ON ld.`requirement_id` = r.`id`
             JOIN `categories` c ON r.`category_id` = c.`id`
             LEFT JOIN `subcategories` sc ON r.`subcategory_id` = sc.`id`
             LEFT JOIN `locations` lc ON r.`country_id` = lc.`id`
             LEFT JOIN `locations` ls ON r.`state_id` = ls.`id`
             LEFT JOIN `locations` lci ON r.`city_id` = lci.`id`
             LEFT JOIN `locations` llo ON r.`locality_id` = llo.`id`
             LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             WHERE ld.`creator_id` = :cid AND ld.`requirement_id` = :rid
             LIMIT 1"
        );
        $stmt->execute([':cid' => $creatorId, ':rid' => $requirementId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        if ($row['viewed_at'] === null) {
            $this->pdo->prepare("UPDATE `lead_distributions` SET `viewed_at` = NOW() WHERE `id` = :id")
                ->execute([':id' => (int) $row['distribution_id']]);
            $row['viewed_at'] = date('Y-m-d H:i:s');
        }

        return $row;
    }

    /**
     * Real database analytics for Admin Lead Distribution Dashboard.
     *
     * @return array<string, mixed>
     */
    public function analyticsSummary(): array
    {
        $totalReq = (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements`")->fetchColumn();
        $awaitingReq = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `requirements` WHERE `status` = 'open' AND `distribution_status` IN ('pending', 'in_progress')"
        )->fetchColumn();
        $distributedReq = (int) $this->pdo->query(
            "SELECT COUNT(DISTINCT `requirement_id`) FROM `lead_distributions`"
        )->fetchColumn();

        $paidReached = (int) $this->pdo->query(
            "SELECT COUNT(DISTINCT `creator_id`) FROM `lead_distributions` WHERE `stage` IN ('stage_1_top5', 'stage_2_6_10', 'stage_3_paid')"
        )->fetchColumn();
        $freeReached = (int) $this->pdo->query(
            "SELECT COUNT(DISTINCT `creator_id`) FROM `lead_distributions` WHERE `stage` = 'stage_4_free'"
        )->fetchColumn();

        $stageRows = $this->pdo->query(
            "SELECT `stage`, COUNT(*) AS `total` FROM `lead_distributions` GROUP BY `stage`"
        )->fetchAll();
        $stageCounts = [
            'stage_1_top5' => 0,
            'stage_2_6_10' => 0,
            'stage_3_paid' => 0,
            'stage_4_free' => 0,
        ];
        foreach ($stageRows as $sr) {
            $stageCounts[(string) $sr['stage']] = (int) $sr['total'];
        }

        $failedRuns = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `lead_distribution_logs` WHERE `status` = 'failed'"
        )->fetchColumn();

        $eligiblePaidCount = (int) $this->pdo->query(
            "SELECT COUNT(DISTINCT u.`id`)
             FROM `users` u
             JOIN `profiles` p ON p.`user_id` = u.`id`
             JOIN `memberships` m ON m.`user_id` = u.`id` AND m.`status` = 'active' AND m.`expiry_date` >= CURDATE()
             WHERE u.`role` = 'creator' AND u.`status` = 'active' AND p.`is_verified` = 1
               AND p.`moderation_status` NOT IN ('rejected', 'suspended')"
        )->fetchColumn();

        $recentLogs = $this->pdo->query(
            "SELECT ldl.*, r.`title` AS `requirement_title`
             FROM `lead_distribution_logs` ldl
             JOIN `requirements` r ON ldl.`requirement_id` = r.`id`
             ORDER BY ldl.`created_at` DESC, ldl.`id` DESC
             LIMIT 25"
        )->fetchAll();

        return [
            'total_requirements' => $totalReq,
            'awaiting_distribution' => $awaitingReq,
            'distributed_requirements' => $distributedReq,
            'paid_creators_reached' => $paidReached,
            'free_creators_reached' => $freeReached,
            'stage_counts' => $stageCounts,
            'failed_runs' => $failedRuns,
            'eligible_paid_creators' => $eligiblePaidCount,
            'recent_logs' => $recentLogs,
        ];
    }
}
