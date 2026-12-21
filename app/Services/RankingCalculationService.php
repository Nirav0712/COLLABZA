<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\MembershipModel;
use App\Models\ProfileModel;
use App\Models\RankingSettingsModel;
use App\Models\RankingTierModel;
use DateTimeImmutable;
use PDO;
use RuntimeException;

/**
 * Deterministic location- & category-scoped Creator Ranking Engine.
 */
final class RankingCalculationService
{
    public const LOCATION_LEVELS = ['country', 'state', 'city', 'locality'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Evaluate a creator's paid and general ranking eligibility with honest reasons.
     *
     * @return array{
     *   eligible_paid: bool,
     *   eligible_general: bool,
     *   reasons: array<int, string>,
     *   creator: ?array<string, mixed>,
     *   membership: ?array<string, mixed>
     * }
     */
    public function evaluateCreatorEligibility(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.`id`, u.`role`, u.`status` AS `user_status`, u.`created_at` AS `user_created_at`,
                    p.*,
                    (SELECT COUNT(*) FROM `portfolio_items` pi WHERE pi.`user_id` = u.`id` AND pi.`is_published` = 1) AS `portfolio_count`,
                    (SELECT COUNT(*) FROM `social_links` sl WHERE sl.`user_id` = u.`id` AND sl.`is_active` = 1) AS `social_count`
             FROM `users` u
             JOIN `profiles` p ON p.`user_id` = u.`id`
             WHERE u.`id` = :uid
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $creator = $stmt->fetch();

        if (!$creator || (string) $creator['role'] !== 'creator') {
            return [
                'eligible_paid' => false,
                'eligible_general' => false,
                'reasons' => ['Not a valid creator account.'],
                'creator' => null,
                'membership' => null,
            ];
        }

        $reasons = [];
        $activeAccount = (string) $creator['user_status'] === 'active'
            && !in_array((string) ($creator['moderation_status'] ?? 'approved'), ['rejected', 'suspended'], true);
        if (!$activeAccount) {
            $reasons[] = 'Account is suspended or inactive.';
        }

        $hasCategory = !empty($creator['category_id']);
        if (!$hasCategory) {
            $reasons[] = 'Category missing.';
        }

        $hasLocation = !empty($creator['country_id']) || !empty($creator['state_id']) || !empty($creator['city_id']) || !empty($creator['locality_id']);
        if (!$hasLocation) {
            $reasons[] = 'Location incomplete.';
        }

        $kycApproved = (int) ($creator['is_verified'] ?? 0) === 1;
        if (!$kycApproved) {
            $reasons[] = 'KYC pending or not approved.';
        }

        $membership = (new MembershipModel($this->pdo))->getActiveByUser($userId);
        $hasActiveMembership = $membership !== null;
        if (!$hasActiveMembership) {
            $reasons[] = 'Membership expired or not active.';
        }

        $settings = (new RankingSettingsModel($this->pdo))->getAll();
        $allowFreeGeneral = ($settings['ranking_allow_free_general'] ?? '1') === '1';

        $eligiblePaid = $activeAccount && $hasCategory && $hasLocation && $kycApproved && $hasActiveMembership;
        $eligibleGeneral = $activeAccount && $hasCategory && $hasLocation && $allowFreeGeneral;

        return [
            'eligible_paid' => $eligiblePaid,
            'eligible_general' => $eligibleGeneral,
            'reasons' => $reasons,
            'creator' => $creator,
            'membership' => $membership,
        ];
    }

    /**
     * Recalculate deterministic positions for one (location_id, location_type, category_id) scope.
     *
     * @return array{scope: array<string, mixed>, assigned: int, deactivated: int}
     */
    public function recalculateScope(
        int $locationId,
        string $locationType,
        ?int $categoryId,
        ?int $actorId = null,
        string $changeType = 'calculated',
        string $reason = 'Automated ranking recalculation'
    ): array {
        if (!in_array($locationType, self::LOCATION_LEVELS, true)) {
            throw new RuntimeException('Invalid location_type for ranking scope.');
        }

        $settings = (new RankingSettingsModel($this->pdo))->getAll();
        $tierModel = new RankingTierModel($this->pdo);
        $tiers = $tierModel->active();
        $generalTier = $tierModel->matchSlab('general') ?? $tierModel->matchSlab('free');

        $locCol = $locationType . '_id';
        $today = date('Y-m-d');

        return Database::transaction(function (PDO $pdo) use (
            $locationId,
            $locationType,
            $categoryId,
            $actorId,
            $changeType,
            $reason,
            $settings,
            $tiers,
            $generalTier,
            $locCol,
            $today
        ): array {
            // 1. Lock existing active rows in this scope
            $catCond = $categoryId !== null ? "ra.`category_id` = :cid" : "ra.`category_id` IS NULL";
            $lockStmt = $pdo->prepare(
                "SELECT ra.* FROM `ranking_allocations` ra
                 WHERE ra.`location_id` = :lid AND ra.`location_type` = :ltype AND {$catCond} AND ra.`is_active` = 1
                 FOR UPDATE"
            );
            $lockParams = [':lid' => $locationId, ':ltype' => $locationType];
            if ($categoryId !== null) {
                $lockParams[':cid'] = $categoryId;
            }
            $lockStmt->execute($lockParams);
            $existingActive = $lockStmt->fetchAll();

            $prevRanks = [];
            $manualOverrides = [];
            foreach ($existingActive as $row) {
                $uid = (int) $row['user_id'];
                $prevRanks[$uid] = (int) $row['rank_position'];
                if ((int) $row['is_manual_override'] === 1) {
                    $manualOverrides[$uid] = [
                        'rank' => (int) $row['rank_position'],
                        'reason' => (string) ($row['override_reason'] ?? 'Admin override'),
                        'assigned_by' => $row['assigned_by'] !== null ? (int) $row['assigned_by'] : $actorId,
                    ];
                }
            }

            // 2. Fetch candidate creators in this location & category
            $catJoin = $categoryId !== null
                ? "AND (p.`category_id` = :cat_main OR EXISTS (SELECT 1 FROM `profile_categories` pc WHERE pc.`user_id` = u.`id` AND pc.`category_id` = :cat_sub))"
                : "";

            $candStmt = $pdo->prepare(
                "SELECT u.`id` AS `user_id`, u.`status` AS `user_status`, u.`created_at` AS `user_created_at`,
                        p.*,
                        (SELECT COUNT(*) FROM `portfolio_items` pi WHERE pi.`user_id` = u.`id` AND pi.`is_published` = 1) AS `portfolio_count`,
                        (SELECT COUNT(*) FROM `social_links` sl WHERE sl.`user_id` = u.`id` AND sl.`is_active` = 1) AS `social_count`
                 FROM `users` u
                 JOIN `profiles` p ON p.`user_id` = u.`id`
                 WHERE u.`role` = 'creator'
                   AND u.`status` = 'active'
                   AND p.`moderation_status` NOT IN ('rejected', 'suspended')
                   AND p.`{$locCol}` = :lid
                   {$catJoin}"
            );
            $candParams = [':lid' => $locationId];
            if ($categoryId !== null) {
                $candParams[':cat_main'] = $categoryId;
                $candParams[':cat_sub'] = $categoryId;
            }
            $candStmt->execute($candParams);
            $candidates = $candStmt->fetchAll();

            $allowFreeGeneral = ($settings['ranking_allow_free_general'] ?? '1') === '1';
            $useRegOrder = ($settings['ranking_use_reg_order_tiebreak'] ?? '0') === '1';

            $eligibleList = [];
            $eligibleIds = [];
            $memModel = new MembershipModel($pdo);

            foreach ($candidates as $cand) {
                $uid = (int) $cand['user_id'];
                $kycApproved = (int) ($cand['is_verified'] ?? 0) === 1;
                $membership = $memModel->getActiveByUser($uid);
                $isPaidEligible = $kycApproved && $membership !== null;

                if (!$isPaidEligible && !$allowFreeGeneral) {
                    continue;
                }

                if ($isPaidEligible) {
                    $slab = (string) $membership['rank_slab'];
                    $tier = $this->findTierForSlab($tiers, $slab) ?? $generalTier;
                    $membershipId = (int) $membership['id'];
                    $startsAt = (string) ($membership['start_date'] ?: $today);
                    $expiresAt = (string) ($membership['expiry_date'] ?: date('Y-m-d', strtotime('+365 days')));
                    $remainingDays = max(0, (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($expiresAt))->days);
                } else {
                    // Eligible free creator -> General tier only
                    $slab = 'general';
                    $tier = $generalTier;
                    $membershipId = null;
                    $startsAt = $today;
                    $expiresAt = date('Y-m-d', strtotime('+365 days'));
                    $remainingDays = 0;
                }

                if ($tier === null) {
                    continue;
                }

                $completion = ProfileModel::calculateCompletion($cand, 'creator', (int) $cand['portfolio_count'], (int) $cand['social_count']);
                $score = $this->computeScore(
                    $settings,
                    (int) $tier['priority_order'],
                    $remainingDays,
                    $completion['percent'],
                    (int) $cand['portfolio_count'],
                    $isPaidEligible
                );

                $override = $manualOverrides[$uid] ?? null;

                $eligibleList[] = [
                    'user_id' => $uid,
                    'user_created_at' => (string) $cand['user_created_at'],
                    'membership_id' => $membershipId,
                    'slab' => $slab,
                    'tier_id' => (int) $tier['id'],
                    'tier_prio' => (int) $tier['priority_order'],
                    'tier_min' => max(1, (int) $tier['position_min']),
                    'tier_max' => $tier['position_max'] !== null ? (int) $tier['position_max'] : null,
                    'score' => $score,
                    'starts_at' => $startsAt,
                    'expires_at' => $expiresAt,
                    'is_manual_override' => $override !== null ? 1 : 0,
                    'override_rank' => $override !== null ? $override['rank'] : null,
                    'override_reason' => $override !== null ? $override['reason'] : null,
                    'assigned_by' => $override !== null ? $override['assigned_by'] : $actorId,
                ];
                $eligibleIds[$uid] = true;
            }

            // 3. Deactivate all old active rows in this scope cleanly
            $deactStmt = $pdo->prepare(
                "UPDATE `ranking_allocations` ra
                 SET ra.`is_active` = 0
                 WHERE ra.`location_id` = :lid AND ra.`location_type` = :ltype AND {$catCond} AND ra.`is_active` = 1"
            );
            $deactStmt->execute($lockParams);

            // Log expired/removed entries for previously ranked creators no longer eligible
            $histStmt = $pdo->prepare(
                "INSERT INTO `ranking_history`
                 (`user_id`, `location_id`, `location_type`, `category_id`, `tier_id`, `previous_rank`, `new_rank`, `ranking_score`, `change_type`, `reason`, `changed_by`)
                 VALUES (:uid, :lid, :ltype, :cid, :tid, :prev, :newr, :score, :ctype, :reason, :cby)"
            );
            foreach ($existingActive as $oldRow) {
                $oldUid = (int) $oldRow['user_id'];
                if (!isset($eligibleIds[$oldUid])) {
                    $histStmt->execute([
                        ':uid' => $oldUid,
                        ':lid' => $locationId,
                        ':ltype' => $locationType,
                        ':cid' => $categoryId,
                        ':tid' => $oldRow['tier_id'] !== null ? (int) $oldRow['tier_id'] : null,
                        ':prev' => (int) $oldRow['rank_position'],
                        ':newr' => null,
                        ':score' => (float) $oldRow['ranking_score'],
                        ':ctype' => 'expired',
                        ':reason' => 'Creator no longer meets ranking eligibility in this scope',
                        ':cby' => $actorId,
                    ]);
                }
            }

            // 4. Deterministic sorting & collision-free slot assignment
            $manualItems = array_values(array_filter($eligibleList, static fn ($i) => $i['is_manual_override'] === 1));
            $autoItems = array_values(array_filter($eligibleList, static fn ($i) => $i['is_manual_override'] === 0));

            usort($manualItems, static function (array $a, array $b): int {
                return ($a['override_rank'] <=> $b['override_rank']) ?: ($a['user_id'] <=> $b['user_id']);
            });

            usort($autoItems, static function (array $a, array $b) use ($useRegOrder): int {
                $c = $a['tier_prio'] <=> $b['tier_prio'];
                if ($c !== 0) {
                    return $c;
                }
                $c = $b['score'] <=> $a['score'];
                if ($c !== 0) {
                    return $c;
                }
                if ($useRegOrder) {
                    $c = strcmp($a['user_created_at'], $b['user_created_at']);
                    if ($c !== 0) {
                        return $c;
                    }
                }
                return $a['user_id'] <=> $b['user_id'];
            });

            $occupied = [];
            $finalAssignments = [];

            foreach ($manualItems as $item) {
                $pos = max(1, (int) $item['override_rank']);
                while (isset($occupied[$pos])) {
                    $pos++;
                }
                $occupied[$pos] = true;
                $item['final_rank'] = $pos;
                $finalAssignments[] = $item;
            }

            foreach ($autoItems as $item) {
                $pos = max(1, (int) $item['tier_min']);
                while (isset($occupied[$pos])) {
                    $pos++;
                }
                $occupied[$pos] = true;
                $item['final_rank'] = $pos;
                $finalAssignments[] = $item;
            }

            // 5. Insert fresh active allocations & record changes in ranking_history
            $insStmt = $pdo->prepare(
                "INSERT INTO `ranking_allocations`
                 (`user_id`, `membership_id`, `tier_id`, `location_id`, `location_type`, `category_id`,
                  `rank_position`, `slab`, `ranking_score`, `starts_at`, `expires_at`, `is_active`,
                  `is_manual_override`, `override_reason`, `previous_rank`, `calculated_at`, `assigned_by`)
                 VALUES
                 (:uid, :mid, :tid, :lid, :ltype, :cid, :rank, :slab, :score, :starts, :expires, 1,
                  :is_ov, :ov_reason, :prev_rank, NOW(), :aby)"
            );

            foreach ($finalAssignments as $row) {
                $uid = (int) $row['user_id'];
                $prev = $prevRanks[$uid] ?? null;
                $insStmt->execute([
                    ':uid' => $uid,
                    ':mid' => $row['membership_id'],
                    ':tid' => $row['tier_id'],
                    ':lid' => $locationId,
                    ':ltype' => $locationType,
                    ':cid' => $categoryId,
                    ':rank' => $row['final_rank'],
                    ':slab' => $row['slab'],
                    ':score' => $row['score'],
                    ':starts' => $row['starts_at'],
                    ':expires' => $row['expires_at'],
                    ':is_ov' => $row['is_manual_override'],
                    ':ov_reason' => $row['override_reason'],
                    ':prev_rank' => $prev,
                    ':aby' => $row['assigned_by'],
                ]);

                if ($prev === null || $prev !== (int) $row['final_rank']) {
                    $histStmt->execute([
                        ':uid' => $uid,
                        ':lid' => $locationId,
                        ':ltype' => $locationType,
                        ':cid' => $categoryId,
                        ':tid' => $row['tier_id'],
                        ':prev' => $prev,
                        ':newr' => $row['final_rank'],
                        ':score' => $row['score'],
                        ':ctype' => $row['is_manual_override'] === 1 ? 'manual_override' : $changeType,
                        ':reason' => $row['is_manual_override'] === 1 ? (string) $row['override_reason'] : $reason,
                        ':cby' => $actorId,
                    ]);
                }
            }

            return [
                'scope' => ['location_id' => $locationId, 'location_type' => $locationType, 'category_id' => $categoryId],
                'assigned' => count($finalAssignments),
                'deactivated' => count($existingActive),
            ];
        });
    }

    /**
     * Recalculate all scopes belonging to one creator (and clean up stale ones).
     *
     * @return array{scopes_processed: int, total_assigned: int}
     */
    public function recalculateForCreator(int $userId, ?int $actorId = null, string $changeType = 'calculated', string $reason = 'Creator ranking recalculation'): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `category_id`, `country_id`, `state_id`, `city_id`, `locality_id`
             FROM `profiles` WHERE `user_id` = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $profile = $stmt->fetch();

        $scopes = [];
        if ($profile) {
            $catIds = [];
            if (!empty($profile['category_id'])) {
                $catIds[] = (int) $profile['category_id'];
            }
            $extraStmt = $this->pdo->prepare("SELECT `category_id` FROM `profile_categories` WHERE `user_id` = :uid");
            $extraStmt->execute([':uid' => $userId]);
            foreach ($extraStmt->fetchAll() as $er) {
                $catIds[] = (int) $er['category_id'];
            }
            $catIds = array_values(array_unique($catIds));

            foreach (self::LOCATION_LEVELS as $lvl) {
                $lid = (int) ($profile[$lvl . '_id'] ?? 0);
                if ($lid > 0) {
                    foreach ($catIds as $cid) {
                        $scopes["{$lid}:{$lvl}:{$cid}"] = [$lid, $lvl, $cid];
                    }
                }
            }
        }

        // Also include any previously active scopes for this user in case they moved location/category
        $oldStmt = $this->pdo->prepare(
            "SELECT DISTINCT `location_id`, `location_type`, `category_id`
             FROM `ranking_allocations` WHERE `user_id` = :uid AND `is_active` = 1"
        );
        $oldStmt->execute([':uid' => $userId]);
        foreach ($oldStmt->fetchAll() as $or) {
            $lid = (int) $or['location_id'];
            $lvl = (string) $or['location_type'];
            $cid = $or['category_id'] !== null ? (int) $or['category_id'] : null;
            $scopes["{$lid}:{$lvl}:" . ($cid ?? 0)] = [$lid, $lvl, $cid];
        }

        $totalAssigned = 0;
        foreach ($scopes as [$lid, $lvl, $cid]) {
            $res = $this->recalculateScope($lid, $lvl, $cid, $actorId, $changeType, $reason);
            $totalAssigned += $res['assigned'];
        }

        return ['scopes_processed' => count($scopes), 'total_assigned' => $totalAssigned];
    }

    /**
     * Recalculate scopes filtered by optional category, location, or platform-wide.
     *
     * @return array{scopes_processed: int, total_assigned: int}
     */
    public function recalculateByFilter(?int $categoryId = null, ?int $locationId = null, ?string $locationType = null, ?int $actorId = null): array
    {
        $sql = "SELECT p.`category_id`, p.`country_id`, p.`state_id`, p.`city_id`, p.`locality_id`,
                       GROUP_CONCAT(DISTINCT pc.`category_id`) AS `extra_cats`
                FROM `users` u
                JOIN `profiles` p ON p.`user_id` = u.`id`
                LEFT JOIN `profile_categories` pc ON pc.`user_id` = u.`id`
                WHERE u.`role` = 'creator'
                GROUP BY u.`id`, p.`category_id`, p.`country_id`, p.`state_id`, p.`city_id`, p.`locality_id`";

        $rows = $this->pdo->query($sql)->fetchAll();
        $scopes = [];

        foreach ($rows as $r) {
            $cats = [];
            if (!empty($r['category_id'])) {
                $cats[] = (int) $r['category_id'];
            }
            if (!empty($r['extra_cats'])) {
                foreach (explode(',', (string) $r['extra_cats']) as $ec) {
                    if ((int) $ec > 0) {
                        $cats[] = (int) $ec;
                    }
                }
            }
            $cats = array_values(array_unique($cats));

            foreach (self::LOCATION_LEVELS as $lvl) {
                if ($locationType !== null && $locationType !== '' && $lvl !== $locationType) {
                    continue;
                }
                $lid = (int) ($r[$lvl . '_id'] ?? 0);
                if ($lid <= 0) {
                    continue;
                }
                if ($locationId !== null && $locationId > 0 && $lid !== $locationId) {
                    continue;
                }
                foreach ($cats as $cid) {
                    if ($categoryId !== null && $categoryId > 0 && $cid !== $categoryId) {
                        continue;
                    }
                    $scopes["{$lid}:{$lvl}:{$cid}"] = [$lid, $lvl, $cid];
                }
            }
        }

        // Include any currently active scopes matching filter so stale allocations get cleared
        $actWhere = ["`is_active` = 1"];
        $actParams = [];
        if ($categoryId !== null && $categoryId > 0) {
            $actWhere[] = "`category_id` = :cid";
            $actParams[':cid'] = $categoryId;
        }
        if ($locationId !== null && $locationId > 0) {
            $actWhere[] = "`location_id` = :lid";
            $actParams[':lid'] = $locationId;
        }
        if ($locationType !== null && $locationType !== '') {
            $actWhere[] = "`location_type` = :ltype";
            $actParams[':ltype'] = $locationType;
        }
        $actStmt = $this->pdo->prepare(
            "SELECT DISTINCT `location_id`, `location_type`, `category_id` FROM `ranking_allocations` WHERE " . implode(' AND ', $actWhere)
        );
        $actStmt->execute($actParams);
        foreach ($actStmt->fetchAll() as $ar) {
            $lid = (int) $ar['location_id'];
            $lvl = (string) $ar['location_type'];
            $cid = $ar['category_id'] !== null ? (int) $ar['category_id'] : null;
            $scopes["{$lid}:{$lvl}:" . ($cid ?? 0)] = [$lid, $lvl, $cid];
        }

        $totalAssigned = 0;
        foreach ($scopes as [$lid, $lvl, $cid]) {
            $res = $this->recalculateScope($lid, $lvl, $cid, $actorId, 'calculated', 'Admin-triggered ranking recalculation');
            $totalAssigned += $res['assigned'];
        }

        return ['scopes_processed' => count($scopes), 'total_assigned' => $totalAssigned];
    }

    /**
     * Admin manual rank override (never bypasses KYC or active membership for paid positions).
     */
    public function setManualOverride(
        int $userId,
        int $locationId,
        string $locationType,
        ?int $categoryId,
        int $targetRank,
        string $reason,
        int $adminId
    ): void {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Manual rank override requires a mandatory reason.');
        }
        if ($targetRank < 1) {
            throw new RuntimeException('Target rank must be at least 1.');
        }

        $elig = $this->evaluateCreatorEligibility($userId);
        if (!$elig['eligible_paid'] && !$elig['eligible_general']) {
            throw new RuntimeException('Creator is not eligible for ranking: ' . implode(' ', $elig['reasons']));
        }
        if (!$elig['eligible_paid'] && $targetRank <= 20) {
            throw new RuntimeException('Paid priority ranks (1–20) require active membership and approved KYC.');
        }

        // First mark override on existing/synthetic active row, then recalculate scope so slots stay collision-free
        $catCond = $categoryId !== null ? "`category_id` = :cid" : "`category_id` IS NULL";
        $findStmt = $this->pdo->prepare(
            "SELECT `id`, `rank_position` FROM `ranking_allocations`
             WHERE `user_id` = :uid AND `location_id` = :lid AND `location_type` = :ltype AND {$catCond} AND `is_active` = 1
             LIMIT 1"
        );
        $params = [':uid' => $userId, ':lid' => $locationId, ':ltype' => $locationType];
        if ($categoryId !== null) {
            $params[':cid'] = $categoryId;
        }
        $findStmt->execute($params);
        $existing = $findStmt->fetch();

        Database::transaction(function (PDO $pdo) use ($existing, $userId, $locationId, $locationType, $categoryId, $targetRank, $reason, $adminId, $elig): void {
            $catCond = $categoryId !== null ? "`category_id` = :cid" : "`category_id` IS NULL";
            $clearParams = [':lid' => $locationId, ':ltype' => $locationType, ':rank' => $targetRank, ':uid' => $userId];
            if ($categoryId !== null) {
                $clearParams[':cid'] = $categoryId;
            }
            $pdo->prepare(
                "UPDATE `ranking_allocations` SET `is_active` = 0
                 WHERE `location_id` = :lid AND `location_type` = :ltype AND {$catCond} AND `rank_position` = :rank AND `is_active` = 1 AND `user_id` != :uid"
            )->execute($clearParams);

            if ($existing) {
                $pdo->prepare(
                    "UPDATE `ranking_allocations`
                     SET `is_manual_override` = 1, `override_reason` = :reason, `rank_position` = :rank,
                         `previous_rank` = :prev, `assigned_by` = :aby
                     WHERE `id` = :id"
                )->execute([
                    ':reason' => $reason,
                    ':rank' => $targetRank,
                    ':prev' => (int) $existing['rank_position'],
                    ':aby' => $adminId,
                    ':id' => (int) $existing['id'],
                ]);
            } else {

                $today = date('Y-m-d');
                $pdo->prepare(
                    "INSERT INTO `ranking_allocations`
                     (`user_id`, `membership_id`, `location_id`, `location_type`, `category_id`, `rank_position`, `slab`, `starts_at`, `expires_at`, `is_active`, `is_manual_override`, `override_reason`, `assigned_by`)
                     VALUES (:uid, :mid, :lid, :ltype, :cid, :rank, :slab, :starts, :exp, 1, 1, :reason, :aby)"
                )->execute([
                    ':uid' => $userId,
                    ':mid' => $elig['membership'] ? (int) $elig['membership']['id'] : null,
                    ':lid' => $locationId,
                    ':ltype' => $locationType,
                    ':cid' => $categoryId,
                    ':rank' => $targetRank,
                    ':slab' => $elig['membership'] ? (string) $elig['membership']['rank_slab'] : 'general',
                    ':starts' => $elig['membership'] ? (string) ($elig['membership']['start_date'] ?: $today) : $today,
                    ':exp' => $elig['membership'] ? (string) ($elig['membership']['expiry_date'] ?: date('Y-m-d', strtotime('+365 days'))) : date('Y-m-d', strtotime('+365 days')),
                    ':reason' => $reason,
                    ':aby' => $adminId,
                ]);
            }
        });

        // Wait: if $existing updated rank_position to an already-taken rank inside same scope, active_slot_key would collide unless we clear/recalculate cleanly!
        // Let's handle that safely by setting is_manual_override on a temp high rank or recalculating directly.
        $this->recalculateScope($locationId, $locationType, $categoryId, $adminId, 'manual_override', $reason);

        (new AdminLogService($this->pdo))->record($adminId, 'ranking.manual_override', 'ranking_scope', $userId, [
            'location_id' => $locationId,
            'location_type' => $locationType,
            'category_id' => $categoryId,
            'target_rank' => $targetRank,
            'reason' => $reason,
        ]);
    }

    public function resetManualOverride(int $allocationId, int $adminId): void
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `ranking_allocations` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $allocationId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Ranking allocation not found.');
        }

        $this->pdo->prepare("UPDATE `ranking_allocations` SET `is_manual_override` = 0, `override_reason` = NULL WHERE `id` = :id")
            ->execute([':id' => $allocationId]);

        $this->recalculateScope(
            (int) $row['location_id'],
            (string) $row['location_type'],
            $row['category_id'] !== null ? (int) $row['category_id'] : null,
            $adminId,
            'override_reset',
            'Manual rank override reset by administrator'
        );

        (new AdminLogService($this->pdo))->record($adminId, 'ranking.override_reset', 'ranking_allocation', $allocationId, [
            'user_id' => (int) $row['user_id'],
            'previous_rank' => (int) $row['rank_position'],
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $tiers
     * @return array<string, mixed>|null
     */
    private function findTierForSlab(array $tiers, string $slab): ?array
    {
        foreach ($tiers as $t) {
            if (in_array($slab, $t['eligible_slabs'], true)) {
                return $t;
            }
        }
        return null;
    }

    /**
     * @param array<string, string> $settings
     */
    private function computeScore(
        array $settings,
        int $tierPriority,
        int $remainingDays,
        int $profilePercent,
        int $portfolioCount,
        bool $isPaid
    ): float {
        $wTier = (float) ($settings['ranking_weight_tier'] ?? 50);
        $wVal = (float) ($settings['ranking_weight_validity'] ?? 20);
        $wProf = (float) ($settings['ranking_weight_profile'] ?? 15);
        $wPort = (float) ($settings['ranking_weight_portfolio'] ?? 15);

        $tierFactor = $isPaid ? (1.0 / max(1, $tierPriority)) : 0.1;
        $valFactor = $isPaid ? min(1.0, max(0, $remainingDays) / 365.0) : 0.0;
        $profFactor = min(1.0, max(0, $profilePercent) / 100.0);
        $portFactor = min(1.0, max(0, $portfolioCount) / 6.0);

        $score = ($tierFactor * $wTier) + ($valFactor * $wVal) + ($profFactor * $wProf) + ($portFactor * $wPort);
        return round($score, 2);
    }
}
