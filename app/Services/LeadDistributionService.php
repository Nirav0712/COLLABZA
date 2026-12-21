<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\DistributionSettingsModel;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Staged, idempotent, transaction-locked Lead Distribution Engine.
 */
final class LeadDistributionService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Cron entry point: closes expired requirements (if enabled) and dispatches all due stages.
     *
     * @return array{closed_expired: int, requirements_processed: int, leads_delivered: int, stages_completed: int}
     */
    public function processDueRequirements(?int $actorId = null): array
    {
        $settings = (new DistributionSettingsModel($this->pdo))->getAll();
        $closedExpired = 0;

        if (($settings['lead_auto_close_expired_requirements'] ?? '1') === '1') {
            $closeStmt = $this->pdo->prepare(
                "UPDATE `requirements`
                 SET `status` = 'closed', `distribution_status` = 'closed'
                 WHERE `status` = 'open'
                   AND ((`expires_at` IS NOT NULL AND `expires_at` <= NOW())
                     OR (`deadline` IS NOT NULL AND `deadline` < CURDATE()))"
            );
            $closeStmt->execute();
            $closedExpired = $closeStmt->rowCount();
        }

        $dueStmt = $this->pdo->query(
            "SELECT `id` FROM `requirements`
             WHERE `status` = 'open'
               AND `distribution_status` IN ('pending', 'in_progress')
               AND `published_at` IS NOT NULL
             ORDER BY `published_at` ASC, `id` ASC"
        );
        $reqIds = array_map(static fn ($r) => (int) $r['id'], $dueStmt->fetchAll());

        $reqsProcessed = 0;
        $leadsDelivered = 0;
        $stagesCompleted = 0;

        foreach ($reqIds as $rid) {
            $res = $this->processDueStagesForRequirement($rid, $actorId, $settings);
            if ($res['stages_run'] > 0) {
                $reqsProcessed++;
                $stagesCompleted += $res['stages_run'];
                $leadsDelivered += $res['delivered'];
            }
        }

        return [
            'closed_expired' => $closedExpired,
            'requirements_processed' => $reqsProcessed,
            'leads_delivered' => $leadsDelivered,
            'stages_completed' => $stagesCompleted,
        ];
    }

    /**
     * Evaluate and run any due stages for one requirement in sequential stage order.
     *
     * @param array<string, string>|null $settings
     * @return array{stages_run: int, delivered: int}
     */
    public function processDueStagesForRequirement(int $requirementId, ?int $actorId = null, ?array $settings = null): array
    {
        $settings = $settings ?? (new DistributionSettingsModel($this->pdo))->getAll();
        $stagesRun = 0;
        $delivered = 0;

        foreach (LeadEligibilityService::STAGES as $stage) {
            $res = $this->distributeStage($requirementId, $stage, $actorId, false, $settings);
            if ($res['executed']) {
                $stagesRun++;
                $delivered += $res['delivered'];
            }
        }

        return ['stages_run' => $stagesRun, 'delivered' => $delivered];
    }

    /**
     * Execute one specific stage for a requirement inside a row-locked transaction.
     *
     * @param array<string, string>|null $settings
     * @return array{executed: bool, delivered: int, skipped: int, status: string, reason: string}
     */
    public function distributeStage(
        int $requirementId,
        string $stage,
        ?int $actorId = null,
        bool $forceManual = false,
        ?array $settings = null
    ): array {
        if (!in_array($stage, LeadEligibilityService::STAGES, true)) {
            throw new RuntimeException('Invalid lead distribution stage.');
        }

        $settings = $settings ?? (new DistributionSettingsModel($this->pdo))->getAll();

        try {
            return Database::transaction(function (PDO $pdo) use ($requirementId, $stage, $actorId, $forceManual, $settings): array {
                $lockStmt = $pdo->prepare("SELECT * FROM `requirements` WHERE `id` = :id FOR UPDATE");
                $lockStmt->execute([':id' => $requirementId]);
                $req = $lockStmt->fetch();

                if (!$req) {
                    return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'skipped', 'reason' => 'Requirement not found.'];
                }
                if ((string) $req['status'] !== 'open' || in_array((string) ($req['distribution_status'] ?? ''), ['paused', 'closed'], true)) {
                    return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'skipped', 'reason' => 'Requirement is not open for distribution.'];
                }
                if (empty($req['published_at'])) {
                    return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'skipped', 'reason' => 'Requirement not published.'];
                }
                if ((!empty($req['expires_at']) && strtotime((string) $req['expires_at']) <= time())
                    || (!empty($req['deadline']) && (string) $req['deadline'] < date('Y-m-d'))) {
                    return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'skipped', 'reason' => 'Requirement has expired.'];
                }

                $sentCol = $this->stageSentColumn($stage);
                if (!empty($req[$sentCol])) {
                    return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'skipped', 'reason' => 'Stage already completed.'];
                }

                if ($forceManual && (int) ($req['manual_distribution_allowed'] ?? 1) === 0) {
                    return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'skipped', 'reason' => 'Manual distribution disabled for this requirement.'];
                }

                if (!$forceManual && !$this->isStageDue($req, $stage, $settings)) {
                    return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'skipped', 'reason' => 'Stage delay not yet elapsed.'];
                }

                $eligService = new LeadEligibilityService($pdo);
                $candidates = $eligService->findEligibleCreatorsForStage($req, $stage, $settings, true);
                $batch = $this->sliceForStage($candidates, $stage, $settings);

                $insStmt = $pdo->prepare(
                    "INSERT IGNORE INTO `lead_distributions` (`requirement_id`, `creator_id`, `stage`, `eligibility_reason`, `delivered_at`)
                     VALUES (:rid, :cid, :stage, :reason, NOW())"
                );
                $notif = new NotificationService($pdo);
                $delivered = 0;
                $skipped = 0;

                foreach ($batch as $cand) {
                    $cid = (int) $cand['user_id'];
                    $insStmt->execute([
                        ':rid' => $requirementId,
                        ':cid' => $cid,
                        ':stage' => $stage,
                        ':reason' => (string) ($cand['eligibility_reason'] ?? 'matched'),
                    ]);
                    if ($insStmt->rowCount() > 0) {
                        $delivered++;
                        $notif->send(
                            $cid,
                            'lead_received',
                            'New Brand Requirement Lead',
                            'You received a matching requirement: ' . (string) $req['title'],
                            '/creator/leads/' . $requirementId,
                            720
                        );
                    } else {
                        $skipped++;
                    }
                }

                $newDistStatus = $stage === 'stage_4_free' ? 'completed' : 'in_progress';
                $pdo->prepare(
                    "UPDATE `requirements` SET `{$sentCol}` = NOW(), `distribution_status` = :dstatus WHERE `id` = :id"
                )->execute([':dstatus' => $newDistStatus, ':id' => $requirementId]);

                $pdo->prepare(
                    "INSERT INTO `lead_distribution_logs`
                     (`requirement_id`, `stage`, `attempted_count`, `delivered_count`, `skipped_count`, `status`, `notes`, `executed_by`)
                     VALUES (:rid, :stage, :att, :del, :skp, 'completed', :notes, :eby)"
                )->execute([
                    ':rid' => $requirementId,
                    ':stage' => $stage,
                    ':att' => count($batch),
                    ':del' => $delivered,
                    ':skp' => $skipped,
                    ':notes' => $forceManual ? 'Manual stage trigger' : 'Automated stage execution',
                    ':eby' => $actorId,
                ]);

                return [
                    'executed' => true,
                    'delivered' => $delivered,
                    'skipped' => $skipped,
                    'status' => 'completed',
                    'reason' => 'Stage processed.',
                ];
            });
        } catch (Throwable $e) {
            Logger::error('Lead distribution stage failed', [
                'requirement_id' => $requirementId,
                'stage' => $stage,
                'error' => $e->getMessage(),
            ], 'cron');

            $this->pdo->prepare(
                "INSERT INTO `lead_distribution_logs`
                 (`requirement_id`, `stage`, `attempted_count`, `delivered_count`, `skipped_count`, `status`, `notes`, `executed_by`)
                 VALUES (:rid, :stage, 0, 0, 0, 'failed', :notes, :eby)"
            )->execute([
                ':rid' => $requirementId,
                ':stage' => $stage,
                ':notes' => substr($e->getMessage(), 0, 240),
                ':eby' => $actorId,
            ]);

            return ['executed' => false, 'delivered' => 0, 'skipped' => 0, 'status' => 'failed', 'reason' => $e->getMessage()];
        }
    }

    private function stageSentColumn(string $stage): string
    {
        switch ($stage) {
            case 'stage_1_top5':
                return 'stage_1_sent_at';
            case 'stage_2_6_10':
                return 'stage_2_sent_at';
            case 'stage_3_paid':
                return 'stage_3_sent_at';
            case 'stage_4_free':
                return 'stage_4_sent_at';
            default:
                throw new RuntimeException('Unsupported stage: ' . $stage);
        }
    }

    /**
     * @param array<string, mixed> $req
     * @param array<string, string> $settings
     */
    private function isStageDue(array $req, string $stage, array $settings): bool
    {
        $pubTs = strtotime((string) $req['published_at']);
        if ($pubTs === false) {
            return false;
        }
        $elapsedMin = (time() - $pubTs) / 60.0;

        switch ($stage) {
            case 'stage_1_top5':
                $delay = (int) ($settings['lead_stage_1_delay_minutes'] ?? 0);
                return $elapsedMin >= $delay;
            case 'stage_2_6_10':
                if (empty($req['stage_1_sent_at'])) {
                    return false;
                }
                $delay = (int) ($settings['lead_stage_2_delay_minutes'] ?? 240);
                return $elapsedMin >= $delay;
            case 'stage_3_paid':
                if (empty($req['stage_2_sent_at'])) {
                    return false;
                }
                $delay = (int) ($settings['lead_stage_3_delay_minutes'] ?? 360);
                return $elapsedMin >= $delay;
            case 'stage_4_free':
                if (empty($req['stage_3_sent_at'])) {
                    return false;
                }
                $delay = (int) ($settings['lead_stage_4_delay_minutes'] ?? 1440);
                return $elapsedMin >= $delay;
            default:
                return false;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $candidates
     * @param array<string, string> $settings
     * @return array<int, array<string, mixed>>
     */
    private function sliceForStage(array $candidates, string $stage, array $settings): array
    {
        switch ($stage) {
            case 'stage_1_top5':
                return array_slice($candidates, 0, max(1, (int) ($settings['lead_stage_1_batch_size'] ?? 5)));
            case 'stage_2_6_10':
                return array_slice($candidates, 0, max(1, (int) ($settings['lead_stage_2_batch_size'] ?? 5)));
            case 'stage_3_paid':
                if (($settings['lead_stage_3_mode'] ?? 'all_remaining') === 'batch') {
                    return array_slice($candidates, 0, max(1, (int) ($settings['lead_stage_3_batch_size'] ?? 50)));
                }
                return $candidates;
            case 'stage_4_free':
                if (($settings['lead_stage_4_mode'] ?? 'all_remaining') === 'batch') {
                    return array_slice($candidates, 0, max(1, (int) ($settings['lead_stage_4_batch_size'] ?? 100)));
                }
                return $candidates;
            default:
                return [];
        }
    }
}
