<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Bootstrap;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Sanitizer;
use App\Core\Validator;
use App\Models\QuotationModel;
use PDO;
use RuntimeException;

/**
 * Creator quotation submission/revision & Brand review workflow.
 */
final class QuotationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, quotation_id?: int, errors?: array<string, string>}
     */
    public function submitOrRevise(int $creatorId, int $requirementId, array $input): array
    {
        $sec = Bootstrap::config('security');
        $qMax = (int) ($sec['rate_limits']['quotation']['max'] ?? 20);
        $qWin = (int) ($sec['rate_limits']['quotation']['window_seconds'] ?? 3600);
        $limiter = new RateLimiter($this->pdo);
        $rKey = 'quotation:' . $creatorId;
        if ($limiter->tooManyAttempts($rKey, $qMax)) {
            return ['ok' => false, 'errors' => ['general' => 'Too many quotation submissions. Please wait before submitting again.']];
        }

        // Verify distributed lead eligibility
        $distStmt = $this->pdo->prepare(
            "SELECT ld.`id`, r.`brand_id`, r.`title`, r.`status`, r.`deadline`, r.`expires_at`
             FROM `lead_distributions` ld
             JOIN `requirements` r ON ld.`requirement_id` = r.`id`
             WHERE ld.`requirement_id` = :rid AND ld.`creator_id` = :cid
             LIMIT 1"
        );
        $distStmt->execute([':rid' => $requirementId, ':cid' => $creatorId]);
        $lead = $distStmt->fetch();
        if (!$lead) {
            return ['ok' => false, 'errors' => ['general' => 'You can only submit quotations for requirements distributed to your account.']];
        }
        if (!in_array((string) $lead['status'], ['open', 'in_progress'], true)) {
            return ['ok' => false, 'errors' => ['general' => 'This requirement is no longer accepting quotations.']];
        }
        if ((!empty($lead['expires_at']) && strtotime((string) $lead['expires_at']) <= time())
            || (!empty($lead['deadline']) && (string) $lead['deadline'] < date('Y-m-d'))) {
            return ['ok' => false, 'errors' => ['general' => 'This requirement has expired and is no longer accepting quotations.']];
        }

        $validator = new Validator();
        $validator->validate($input, [
            'proposal_title' => 'required|min:4|max:180',
            'proposed_price' => 'required|numeric',
            'project_understanding' => 'required|min:15|max:4000',
            'deliverables' => 'required|min:5|max:2000',
            'timeline' => 'required|min:2|max:120',
        ]);

        if ((float) ($input['proposed_price'] ?? 0) <= 0) {
            $validator->addError('proposed_price', 'Quoted amount must be greater than zero.');
        }
        if (($input['terms_accepted'] ?? '') !== '1') {
            $validator->addError('terms_accepted', 'Please acknowledge the proposal terms.');
        }

        if ($validator->errors() !== []) {
            return ['ok' => false, 'errors' => $validator->errors()];
        }

        $qModel = new QuotationModel($this->pdo);
        $existing = $qModel->findByRequirementAndCreator($requirementId, $creatorId);

        if ($existing !== null && !in_array((string) $existing['status'], ['submitted', 'viewed'], true)) {
            return ['ok' => false, 'errors' => ['general' => 'Your quotation can no longer be revised in its current status (' . $existing['status'] . ').']];
        }

        $title = mb_substr(Sanitizer::cleanString((string) $input['proposal_title']), 0, 180);
        $price = round((float) $input['proposed_price'], 2);
        $understanding = mb_substr(Sanitizer::cleanString((string) $input['project_understanding']), 0, 4000);
        $deliverables = mb_substr(Sanitizer::cleanString((string) $input['deliverables']), 0, 2000);
        $timeline = mb_substr(Sanitizer::cleanString((string) $input['timeline']), 0, 120);
        $notes = !empty($input['notes']) ? mb_substr(Sanitizer::cleanString((string) $input['notes']), 0, 2000) : null;
        $startDate = !empty($input['proposed_start_date']) ? (string) $input['proposed_start_date'] : null;

        $links = [];
        if (!empty($input['portfolio_links_text'])) {
            foreach (preg_split('/\r?\n/', (string) $input['portfolio_links_text']) ?: [] as $ln) {
                $safe = Sanitizer::safeUrl(trim($ln));
                if ($safe !== null) {
                    $links[] = $safe;
                }
            }
        }

        $quotationId = Database::transaction(function (PDO $pdo) use (
            $existing,
            $requirementId,
            $creatorId,
            $title,
            $price,
            $understanding,
            $deliverables,
            $timeline,
            $startDate,
            $notes,
            $links
        ): int {
            if ($existing === null) {
                $ver = 1;
                $stmt = $pdo->prepare(
                    "INSERT INTO `quotations`
                     (`requirement_id`, `creator_id`, `proposal_title`, `proposed_price`, `currency`,
                      `project_understanding`, `deliverables`, `timeline`, `proposed_start_date`,
                      `notes`, `portfolio_links_json`, `terms_accepted`, `version_no`, `status`)
                     VALUES
                     (:rid, :cid, :title, :price, 'INR', :und, :del, :tl, :sd, :notes, :links, 1, 1, 'submitted')"
                );
                $stmt->execute([
                    ':rid' => $requirementId,
                    ':cid' => $creatorId,
                    ':title' => $title,
                    ':price' => $price,
                    ':und' => $understanding,
                    ':del' => $deliverables,
                    ':tl' => $timeline,
                    ':sd' => $startDate,
                    ':notes' => $notes,
                    ':links' => $links !== [] ? json_encode($links) : null,
                ]);
                $qid = (int) $pdo->lastInsertId();
            } else {
                $qid = (int) $existing['id'];
                $ver = ((int) $existing['version_no']) + 1;
                $stmt = $pdo->prepare(
                    "UPDATE `quotations`
                     SET `proposal_title` = :title, `proposed_price` = :price, `project_understanding` = :und,
                         `deliverables` = :del, `timeline` = :tl, `proposed_start_date` = :sd,
                         `notes` = :notes, `portfolio_links_json` = :links, `version_no` = :ver
                     WHERE `id` = :id AND `creator_id` = :cid"
                );
                $stmt->execute([
                    ':id' => $qid,
                    ':cid' => $creatorId,
                    ':title' => $title,
                    ':price' => $price,
                    ':und' => $understanding,
                    ':del' => $deliverables,
                    ':tl' => $timeline,
                    ':sd' => $startDate,
                    ':notes' => $notes,
                    ':links' => $links !== [] ? json_encode($links) : null,
                    ':ver' => $ver,
                ]);
            }

            $pdo->prepare(
                "INSERT INTO `quotation_versions`
                 (`quotation_id`, `version_no`, `proposal_title`, `proposed_price`, `project_understanding`, `deliverables`, `timeline`, `notes`)
                 VALUES (:qid, :ver, :title, :price, :und, :del, :tl, :notes)"
            )->execute([
                ':qid' => $qid,
                ':ver' => $ver,
                ':title' => $title,
                ':price' => $price,
                ':und' => $understanding,
                ':del' => $deliverables,
                ':tl' => $timeline,
                ':notes' => $notes,
            ]);

            return $qid;
        });

        $limiter->hit($rKey, $qWin);

        (new NotificationService($this->pdo))->send(
            (int) $lead['brand_id'],
            'new_quotation',
            'New Creator Quotation Received',
            "A creator submitted a proposal ({$title}) for '{$lead['title']}'.",
            '/brand/requirements/' . $requirementId,
            $existing === null ? 60 : 5
        );

        return ['ok' => true, 'quotation_id' => $quotationId];
    }

    public function withdraw(int $quotationId, int $creatorId): void
    {
        $q = Database::transaction(function (PDO $pdo) use ($quotationId, $creatorId): array {
            $lock = $pdo->prepare(
                "SELECT q.*, r.`brand_id`, r.`title` AS `requirement_title`
                 FROM `quotations` q
                 JOIN `requirements` r ON q.`requirement_id` = r.`id`
                 WHERE q.`id` = :id
                 LIMIT 1 FOR UPDATE"
            );
            $lock->execute([':id' => $quotationId]);
            $row = $lock->fetch();
            if (!$row || (int) $row['creator_id'] !== $creatorId) {
                throw new RuntimeException('Quotation not found or access denied.');
            }
            if (!in_array((string) $row['status'], ['submitted', 'viewed', 'shortlisted'], true)) {
                throw new RuntimeException('Quotation cannot be withdrawn from status ' . $row['status'] . '.');
            }

            $pdo->prepare("UPDATE `quotations` SET `status` = 'withdrawn' WHERE `id` = :id AND `creator_id` = :cid")
                ->execute([':id' => $quotationId, ':cid' => $creatorId]);

            return $row;
        });

        (new NotificationService($this->pdo))->send(
            (int) $q['brand_id'],
            'quotation_withdrawn',
            'Creator Quotation Withdrawn',
            "A creator withdrew their proposal on '{$q['requirement_title']}'.",
            '/brand/requirements/' . (int) $q['requirement_id'],
            10
        );
    }

    public function brandAction(int $quotationId, int $brandId, string $action, string $brandNote = ''): void
    {
        $note = trim($brandNote) !== '' ? mb_substr(Sanitizer::cleanString($brandNote), 0, 1000) : null;

        $q = Database::transaction(function (PDO $pdo) use ($quotationId, $brandId, $action, $note): array {
            $lock = $pdo->prepare(
                "SELECT q.*, r.`brand_id`, r.`title` AS `requirement_title`
                 FROM `quotations` q
                 JOIN `requirements` r ON q.`requirement_id` = r.`id`
                 WHERE q.`id` = :id
                 LIMIT 1 FOR UPDATE"
            );
            $lock->execute([':id' => $quotationId]);
            $row = $lock->fetch();
            if (!$row || (int) $row['brand_id'] !== $brandId) {
                throw new RuntimeException('Quotation not found or access denied.');
            }

            $cur = (string) $row['status'];
            $allowed = [
                'viewed' => ['submitted'],
                'shortlisted' => ['submitted', 'viewed'],
                'accepted' => ['submitted', 'viewed', 'shortlisted'],
                'rejected' => ['submitted', 'viewed', 'shortlisted'],
            ];
            if (!isset($allowed[$action]) || !in_array($cur, $allowed[$action], true)) {
                throw new RuntimeException("Cannot transition quotation from {$cur} to {$action}.");
            }

            $pdo->prepare(
                "UPDATE `quotations` SET `status` = :st, `brand_note` = COALESCE(:note, `brand_note`), `reviewed_at` = NOW() WHERE `id` = :id"
            )->execute([':st' => $action, ':note' => $note, ':id' => $quotationId]);

            return $row;
        });

        (new NotificationService($this->pdo))->send(
            (int) $q['creator_id'],
            'quotation_' . $action,
            'Quotation ' . ucfirst($action),
            "Your proposal on '{$q['requirement_title']}' was marked " . ucfirst($action) . '.',
            '/creator/leads/' . (int) $q['requirement_id'],
            5
        );
    }

    /**
     * Explicit collaboration completion by owning Brand (unlocks mutual reviews).
     */
    public function markCompleted(int $quotationId, int $brandId): void
    {
        $q = Database::transaction(function (PDO $pdo) use ($quotationId, $brandId): array {
            $lock = $pdo->prepare(
                "SELECT q.*, r.`brand_id`, r.`title` AS `requirement_title`
                 FROM `quotations` q
                 JOIN `requirements` r ON q.`requirement_id` = r.`id`
                 WHERE q.`id` = :id
                 LIMIT 1 FOR UPDATE"
            );
            $lock->execute([':id' => $quotationId]);
            $row = $lock->fetch();
            if (!$row || (int) $row['brand_id'] !== $brandId) {
                throw new RuntimeException('Quotation not found or access denied.');
            }
            if ((string) $row['status'] !== 'accepted') {
                throw new RuntimeException('Only an accepted quotation can be marked completed.');
            }

            $pdo->prepare(
                "UPDATE `quotations` SET `status` = 'completed', `completed_at` = NOW(), `completed_by` = :bid WHERE `id` = :id"
            )->execute([':bid' => $brandId, ':id' => $quotationId]);

            return $row;
        });

        (new NotificationService($this->pdo))->send(
            (int) $q['creator_id'],
            'collaboration_completed',
            'Collaboration Marked Completed',
            "'{$q['requirement_title']}' is marked complete. You can now leave a mutual review.",
            '/reviews',
            10
        );
    }
}
