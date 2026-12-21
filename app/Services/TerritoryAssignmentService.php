<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Deterministic specificity-based Partner auto-assignment and audited Superadmin reassignment.
 */
final class TerritoryAssignmentService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * Resolves most specific active partner territory:
     * locality > area > city > district > state > country (tie-break: priority ASC, id ASC).
     *
     * @return array{partner_id: ?int, territory_id: ?int}
     */
    public function resolvePartnerForLocation(?int $countryId, ?int $stateId, ?int $cityId, ?int $localityId): array
    {
        $candidates = array_filter([
            'locality' => $localityId,
            'city' => $cityId,
            'state' => $stateId,
            'country' => $countryId,
        ], static fn ($v) => is_int($v) && $v > 0);

        foreach ($candidates as $level => $locId) {
            $stmt = $this->pdo->prepare(
                "SELECT pt.`id` AS `territory_id`, pt.`partner_id`
                 FROM `partner_territories` pt
                 INNER JOIN `partners` p ON p.`id` = pt.`partner_id`
                 WHERE pt.`location_id` = :lid
                   AND pt.`is_active` = 1
                   AND p.`status` = 'active'
                 ORDER BY pt.`priority` ASC, pt.`id` ASC
                 LIMIT 1"
            );
            $stmt->execute([':lid' => $locId]);
            $row = $stmt->fetch();
            if ($row) {
                return [
                    'partner_id' => (int) $row['partner_id'],
                    'territory_id' => (int) $row['territory_id'],
                ];
            }
        }

        return ['partner_id' => null, 'territory_id' => null];
    }

    public function assignUserAuto(int $userId, ?int $countryId, ?int $stateId, ?int $cityId, ?int $localityId): ?int
    {
        $match = $this->resolvePartnerForLocation($countryId, $stateId, $cityId, $localityId);
        $this->pdo->prepare(
            "INSERT INTO `partner_user_assignments` (`user_id`, `partner_id`, `territory_id`, `assignment_type`)
             VALUES (:uid, :pid, :tid, 'auto')
             ON DUPLICATE KEY UPDATE `partner_id` = VALUES(`partner_id`), `territory_id` = VALUES(`territory_id`)"
        )->execute([
            ':uid' => $userId,
            ':pid' => $match['partner_id'],
            ':tid' => $match['territory_id'],
        ]);
        return $match['partner_id'];
    }

    public function reassignUserPartner(int $actorId, int $userId, ?int $newPartnerId, string $reason, ?string $ip = null): void
    {
        $cleanReason = Sanitizer::cleanText($reason, 255);
        if (mb_strlen($cleanReason) < 3) {
            throw new RuntimeException('A reassignment reason (min 3 chars) is required.');
        }

        if ($newPartnerId !== null && $newPartnerId > 0) {
            $pChk = $this->pdo->prepare("SELECT `id` FROM `partners` WHERE `id` = :id LIMIT 1");
            $pChk->execute([':id' => $newPartnerId]);
            if (!$pChk->fetchColumn()) {
                throw new RuntimeException('Target partner not found.');
            }
        } else {
            $newPartnerId = null;
        }

        $prevStmt = $this->pdo->prepare("SELECT `partner_id` FROM `partner_user_assignments` WHERE `user_id` = :uid LIMIT 1");
        $prevStmt->execute([':uid' => $userId]);
        $prevPid = $prevStmt->fetchColumn();
        $prevPid = ($prevPid !== false && $prevPid !== null) ? (int) $prevPid : null;

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO `partner_user_assignments` (`user_id`, `partner_id`, `territory_id`, `assignment_type`, `assigned_by`)
                 VALUES (:uid, :pid, NULL, 'manual', :aid)
                 ON DUPLICATE KEY UPDATE `partner_id` = VALUES(`partner_id`), `territory_id` = NULL, `assignment_type` = 'manual', `assigned_by` = VALUES(`assigned_by`)"
            )->execute([
                ':uid' => $userId,
                ':pid' => $newPartnerId,
                ':aid' => $actorId,
            ]);

            $this->pdo->prepare(
                "INSERT INTO `partner_assignment_history` (`user_id`, `previous_partner_id`, `new_partner_id`, `reason`, `changed_by`)
                 VALUES (:uid, :prev, :next, :reason, :aid)"
            )->execute([
                ':uid' => $userId,
                ':prev' => $prevPid,
                ':next' => $newPartnerId,
                ':reason' => $cleanReason,
                ':aid' => $actorId,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $this->logs->record($actorId, 'user_partner.reassigned', 'user', $userId, [
            'previous_partner_id' => $prevPid,
            'new_partner_id' => $newPartnerId,
        ], $ip, 'franchise', $cleanReason);
    }
}
