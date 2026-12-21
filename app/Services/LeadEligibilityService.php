<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DistributionSettingsModel;
use App\Models\RequirementModel;
use PDO;

/**
 * Matches open requirements to eligible creators using category, location/fallback, KYC, and ranking.
 */
final class LeadEligibilityService
{
    public const STAGES = ['stage_1_top5', 'stage_2_6_10', 'stage_3_paid', 'stage_4_free'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Find eligible creators for a requirement and stage, preserving ranking order.
     *
     * @param array<string, mixed> $requirement
     * @param array<string, string> $settings
     * @return array<int, array<string, mixed>>
     */
    public function findEligibleCreatorsForStage(
        array $requirement,
        string $stage,
        array $settings,
        bool $excludeAlreadyDistributed = true
    ): array {
        if ((string) ($requirement['status'] ?? '') !== 'open') {
            return [];
        }

        $scopes = $this->buildLocationChain($requirement);
        if ($scopes === []) {
            return [];
        }

        $fallbackEnabled = ($settings['lead_geo_fallback_enabled'] ?? '0') === '1';
        $minCreators = max(1, (int) ($settings['lead_geo_fallback_min_creators'] ?? 3));
        $strictSubcat = ($settings['lead_category_strict_subcategory'] ?? '0') === '1';
        $isPaidStage = $stage !== 'stage_4_free';

        $collected = [];
        $seenIds = [];

        foreach ($scopes as $idx => [$locType, $locId]) {
            $rows = $this->queryScopeCandidates(
                $requirement,
                $locType,
                $locId,
                $isPaidStage,
                $strictSubcat,
                $excludeAlreadyDistributed,
                $idx === 0 ? 'exact_' . $locType : 'fallback_' . $locType
            );

            foreach ($rows as $row) {
                $uid = (int) $row['user_id'];
                if (!isset($seenIds[$uid])) {
                    $seenIds[$uid] = true;
                    $collected[] = $row;
                }
            }

            if (!$fallbackEnabled) {
                break;
            }
            if (count($collected) >= $minCreators) {
                break;
            }
        }

        return $collected;
    }

    /**
     * Read-only Admin preview of how many creators qualify per stage (no DB writes).
     *
     * @return array<string, mixed>
     */
    public function previewEligibility(int $requirementId): array
    {
        $req = (new RequirementModel($this->pdo))->findById($requirementId);
        if ($req === null) {
            return ['error' => 'Requirement not found.'];
        }

        $settings = (new DistributionSettingsModel($this->pdo))->getAll();
        $paidPool = $this->findEligibleCreatorsForStage($req, 'stage_1_top5', $settings, true);
        $freePool = $this->findEligibleCreatorsForStage($req, 'stage_4_free', $settings, true);

        $b1 = max(1, (int) ($settings['lead_stage_1_batch_size'] ?? 5));
        $b2 = max(1, (int) ($settings['lead_stage_2_batch_size'] ?? 5));
        $s3Mode = (string) ($settings['lead_stage_3_mode'] ?? 'all_remaining');
        $b3 = max(1, (int) ($settings['lead_stage_3_batch_size'] ?? 50));
        $s4Mode = (string) ($settings['lead_stage_4_mode'] ?? 'all_remaining');
        $b4 = max(1, (int) ($settings['lead_stage_4_batch_size'] ?? 100));

        $stage1 = array_slice($paidPool, 0, $b1);
        $stage2 = array_slice($paidPool, $b1, $b2);
        $remPaid = array_slice($paidPool, $b1 + $b2);
        $stage3 = $s3Mode === 'batch' ? array_slice($remPaid, 0, $b3) : $remPaid;
        $stage4 = $s4Mode === 'batch' ? array_slice($freePool, 0, $b4) : $freePool;

        $distStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `lead_distributions` WHERE `requirement_id` = :rid");
        $distStmt->execute([':rid' => $requirementId]);

        return [
            'requirement' => $req,
            'already_distributed' => (int) $distStmt->fetchColumn(),
            'paid_eligible_total' => count($paidPool),
            'free_eligible_total' => count($freePool),
            'stage_1_count' => count($stage1),
            'stage_2_count' => count($stage2),
            'stage_3_count' => count($stage3),
            'stage_4_count' => count($stage4),
            'geo_fallback_enabled' => ($settings['lead_geo_fallback_enabled'] ?? '0') === '1',
            'strict_subcategory' => ($settings['lead_category_strict_subcategory'] ?? '0') === '1',
            'sample_paid' => array_slice($paidPool, 0, 10),
        ];
    }

    /**
     * @param array<string, mixed> $requirement
     * @return array<int, array{0: string, 1: int}>
     */
    private function buildLocationChain(array $requirement): array
    {
        $chain = [];
        foreach (['locality', 'city', 'state', 'country'] as $lvl) {
            $id = (int) ($requirement[$lvl . '_id'] ?? 0);
            if ($id > 0) {
                $chain[] = [$lvl, $id];
            }
        }
        return $chain;
    }

    /**
     * @param array<string, mixed> $requirement
     * @return array<int, array<string, mixed>>
     */
    private function queryScopeCandidates(
        array $requirement,
        string $locType,
        int $locId,
        bool $isPaidStage,
        bool $strictSubcat,
        bool $excludeAlreadyDistributed,
        string $matchReason
    ): array {
        $locCol = $locType . '_id';
        $catId = (int) $requirement['category_id'];
        $subcatId = !empty($requirement['subcategory_id']) ? (int) $requirement['subcategory_id'] : null;
        $profType = (string) ($requirement['required_professional_type'] ?? 'any');
        $reqId = (int) $requirement['id'];

        $where = [
            "u.`role` = 'creator'",
            "u.`status` = 'active'",
            "p.`moderation_status` NOT IN ('rejected', 'suspended')",
            "p.`{$locCol}` = :loc_id",
            "(p.`category_id` = :cat_main OR EXISTS (SELECT 1 FROM `profile_categories` pc WHERE pc.`user_id` = u.`id` AND pc.`category_id` = :cat_sub))",
        ];
        $params = [
            ':loc_id' => $locId,
            ':cat_main' => $catId,
            ':cat_sub' => $catId,
            ':ra_loc_id' => $locId,
            ':ra_loc_type' => $locType,
            ':ra_cat_id' => $catId,
        ];

        if ($strictSubcat && $subcatId !== null) {
            $where[] = "p.`subcategory_id` = :subcat_id";
            $params[':subcat_id'] = $subcatId;
        }

        if ($profType !== 'any') {
            $where[] = "p.`account_type` = :prof_type";
            $params[':prof_type'] = $profType;
        }

        if ($isPaidStage) {
            $where[] = "p.`is_verified` = 1";
            $joinMem = "JOIN `memberships` m ON m.`user_id` = u.`id` AND m.`status` = 'active' AND m.`expiry_date` >= CURDATE()
                        JOIN `membership_packages` mp ON m.`package_id` = mp.`id`";
            $slabSelect = "mp.`rank_slab`, m.`id` AS `membership_id`, m.`expiry_date`";
            $orderSlab = "FIELD(mp.`rank_slab`, 'pos_1_5', 'pos_6_10', 'pos_11_15', 'pos_16_20', 'general'),";
        } else {
            $where[] = "NOT EXISTS (SELECT 1 FROM `memberships` am WHERE am.`user_id` = u.`id` AND am.`status` = 'active' AND am.`expiry_date` >= CURDATE())";
            $joinMem = "";
            $slabSelect = "'free' AS `rank_slab`, NULL AS `membership_id`, NULL AS `expiry_date`";
            $orderSlab = "";
        }

        if ($excludeAlreadyDistributed) {
            $where[] = "NOT EXISTS (SELECT 1 FROM `lead_distributions` ld WHERE ld.`requirement_id` = :req_id AND ld.`creator_id` = u.`id`)";
            $params[':req_id'] = $reqId;
        }

        $sql = "SELECT u.`id` AS `user_id`, p.`display_name`, p.`username`, p.`account_type`, p.`is_verified`,
                       {$slabSelect},
                       ra.`rank_position`, ra.`ranking_score`,
                       :match_reason AS `eligibility_reason`
                FROM `users` u
                JOIN `profiles` p ON p.`user_id` = u.`id`
                {$joinMem}
                LEFT JOIN `ranking_allocations` ra
                  ON ra.`user_id` = u.`id`
                 AND ra.`location_id` = :ra_loc_id
                 AND ra.`location_type` = :ra_loc_type
                 AND ra.`category_id` = :ra_cat_id
                 AND ra.`is_active` = 1
                 AND ra.`expires_at` >= CURDATE()
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.`id`
                ORDER BY COALESCE(ra.`rank_position`, 999999) ASC, {$orderSlab} COALESCE(ra.`ranking_score`, 0) DESC, u.`id` ASC";

        $params[':match_reason'] = $matchReason;
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
