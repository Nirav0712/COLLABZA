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
        $reqId = (int) $requirement['id'];
        $profType = (string) ($requirement['required_professional_type'] ?? 'any');

        $reqCatIds = $this->resolveActiveRequirementCategoryIds($requirement);
        if ($reqCatIds === []) {
            return [];
        }
        $reqSubIds = $this->resolveActiveRequirementSubcategoryIds($requirement, $reqCatIds);

        $hasProfSubs = $this->tableExists('profile_subcategories');
        $params = [
            ':loc_id' => $locId,
            ':ra_loc_id' => $locId,
            ':ra_loc_type' => $locType,
            ':match_reason' => $matchReason,
        ];

        $catPh1 = $this->bindIntList($reqCatIds, 'rcm', $params);
        $catPh2 = $this->bindIntList($reqCatIds, 'rcs', $params);
        $catPhRa = $this->bindIntList($reqCatIds, 'rra', $params);

        $where = [
            "u.`role` = 'creator'",
            "u.`status` = 'active'",
            "p.`moderation_status` NOT IN ('rejected', 'suspended')",
            "p.`{$locCol}` = :loc_id",
            "(
                (p.`category_id` IN ({$catPh1}) AND EXISTS (SELECT 1 FROM `categories` cp WHERE cp.`id` = p.`category_id` AND cp.`is_active` = 1))
                OR EXISTS (
                    SELECT 1
                    FROM `profile_categories` pc
                    JOIN `categories` ac ON ac.`id` = pc.`category_id` AND ac.`is_active` = 1
                    WHERE pc.`user_id` = u.`id` AND pc.`category_id` IN ({$catPh2})
                )
            )",
        ];

        if ($strictSubcat && $reqSubIds !== []) {
            $subPh1 = $this->bindIntList($reqSubIds, 'rsm', $params);
            if ($hasProfSubs) {
                $subPh2 = $this->bindIntList($reqSubIds, 'rss', $params);
                $where[] = "(
                    (p.`subcategory_id` IN ({$subPh1}) AND EXISTS (SELECT 1 FROM `subcategories` sc0 JOIN `categories` c0 ON c0.`id` = sc0.`category_id` AND c0.`is_active` = 1 WHERE sc0.`id` = p.`subcategory_id` AND sc0.`is_active` = 1))
                    OR EXISTS (
                        SELECT 1
                        FROM `profile_subcategories` ps
                        JOIN `subcategories` sc ON sc.`id` = ps.`subcategory_id` AND sc.`is_active` = 1
                        JOIN `categories` pc2 ON pc2.`id` = sc.`category_id` AND pc2.`is_active` = 1
                        WHERE ps.`user_id` = u.`id` AND ps.`subcategory_id` IN ({$subPh2})
                    )
                )";
            } else {
                $where[] = "(p.`subcategory_id` IN ({$subPh1}) AND EXISTS (SELECT 1 FROM `subcategories` sc0 JOIN `categories` c0 ON c0.`id` = sc0.`category_id` AND c0.`is_active` = 1 WHERE sc0.`id` = p.`subcategory_id` AND sc0.`is_active` = 1))";
            }
        }

        // Compute multi-service match score (ranking remains primary sort; service overlap acts as tie-breaker)
        $catPhScore1 = $this->bindIntList($reqCatIds, 'ms_c1', $params);
        $catPhScore2 = $this->bindIntList($reqCatIds, 'ms_c2', $params);
        $scoreExpr = "(
            CASE WHEN p.`category_id` IN ({$catPhScore1}) THEN 1 ELSE 0 END
            + (SELECT COUNT(DISTINCT pc_m.`category_id`) FROM `profile_categories` pc_m WHERE pc_m.`user_id` = u.`id` AND pc_m.`category_id` IN ({$catPhScore2}) AND pc_m.`category_id` <> COALESCE(p.`category_id`, 0))
        )";
        if ($reqSubIds !== []) {
            $subPhScore = $this->bindIntList($reqSubIds, 'ms_s1', $params);
            if ($hasProfSubs) {
                $scoreExpr = "({$scoreExpr} + (
                    SELECT COUNT(DISTINCT sc_m.`id`)
                    FROM `subcategories` sc_m
                    WHERE sc_m.`id` IN ({$subPhScore})
                      AND sc_m.`is_active` = 1
                      AND (
                          p.`subcategory_id` = sc_m.`id`
                          OR EXISTS (
                              SELECT 1 FROM `profile_subcategories` ps_m
                              WHERE ps_m.`user_id` = u.`id` AND ps_m.`subcategory_id` = sc_m.`id`
                          )
                      )
                ) * 10)";
            } else {
                $scoreExpr = "({$scoreExpr} + (CASE WHEN p.`subcategory_id` IN ({$subPhScore}) THEN 10 ELSE 0 END))";
            }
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
                       MIN(ra.`rank_position`) AS `rank_position`,
                       MAX(ra.`ranking_score`) AS `ranking_score`,
                       {$scoreExpr} AS `service_match_score`,
                       :match_reason AS `eligibility_reason`
                FROM `users` u
                JOIN `profiles` p ON p.`user_id` = u.`id`
                {$joinMem}
                LEFT JOIN `ranking_allocations` ra
                  ON ra.`user_id` = u.`id`
                 AND ra.`location_id` = :ra_loc_id
                 AND ra.`location_type` = :ra_loc_type
                 AND ra.`category_id` IN ({$catPhRa})
                 AND ra.`is_active` = 1
                 AND ra.`expires_at` >= CURDATE()
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.`id`
                ORDER BY COALESCE(MIN(ra.`rank_position`), 999999) ASC, {$orderSlab} COALESCE(MAX(ra.`ranking_score`), 0) DESC, `service_match_score` DESC, u.`id` ASC";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $requirement
     * @return array<int, int>
     */
    private function resolveActiveRequirementCategoryIds(array $requirement): array
    {
        $ids = [];
        $reqId = (int) ($requirement['id'] ?? 0);
        if ($reqId > 0 && $this->tableExists('requirement_categories')) {
            $stmt = $this->pdo->prepare(
                "SELECT rc.`category_id`
                 FROM `requirement_categories` rc
                 INNER JOIN `categories` c ON c.`id` = rc.`category_id` AND c.`is_active` = 1
                 WHERE rc.`requirement_id` = :rid
                 ORDER BY rc.`is_primary` DESC, rc.`id` ASC"
            );
            $stmt->execute([':rid' => $reqId]);
            $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }
        if (!empty($requirement['category_id'])) {
            $mainCid = (int) $requirement['category_id'];
            $chk = $this->pdo->prepare("SELECT `id` FROM `categories` WHERE `id` = :id AND `is_active` = 1 LIMIT 1");
            $chk->execute([':id' => $mainCid]);
            if ($chk->fetchColumn() && !in_array($mainCid, $ids, true)) {
                $ids[] = $mainCid;
            }
        }
        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @param array<string, mixed> $requirement
     * @param array<int, int> $activeCatIds
     * @return array<int, int>
     */
    private function resolveActiveRequirementSubcategoryIds(array $requirement, array $activeCatIds): array
    {
        if ($activeCatIds === []) {
            return [];
        }
        $ids = [];
        $reqId = (int) ($requirement['id'] ?? 0);
        if ($reqId > 0 && $this->tableExists('requirement_subcategories')) {
            $stmt = $this->pdo->prepare(
                "SELECT rs.`subcategory_id`
                 FROM `requirement_subcategories` rs
                 INNER JOIN `subcategories` sc ON sc.`id` = rs.`subcategory_id` AND sc.`is_active` = 1
                 INNER JOIN `categories` c ON c.`id` = sc.`category_id` AND c.`is_active` = 1
                 WHERE rs.`requirement_id` = :rid"
            );
            $stmt->execute([':rid' => $reqId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                $ids[] = (int) $sid;
            }
        }
        if (!empty($requirement['subcategory_id'])) {
            $mainSid = (int) $requirement['subcategory_id'];
            $chk = $this->pdo->prepare(
                "SELECT sc.`id`
                 FROM `subcategories` sc
                 INNER JOIN `categories` c ON c.`id` = sc.`category_id` AND c.`is_active` = 1
                 WHERE sc.`id` = :id AND sc.`is_active` = 1 LIMIT 1"
            );
            $chk->execute([':id' => $mainSid]);
            if ($chk->fetchColumn() && !in_array($mainSid, $ids, true)) {
                $ids[] = $mainSid;
            }
        }
        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @param array<int, int> $ints
     * @param array<string, mixed> $params
     */
    private function bindIntList(array $ints, string $prefix, array &$params): string
    {
        $holders = [];
        foreach (array_values($ints) as $i => $val) {
            $key = ':' . $prefix . '_' . $i;
            $holders[] = $key;
            $params[$key] = (int) $val;
        }
        return implode(',', $holders);
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t"
        );
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
