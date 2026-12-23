<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Sanitizer;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\LocationModel;
use App\Models\RequirementModel;
use App\Models\TaxonomyModel;
use PDO;
use RuntimeException;

/**
 * Brand requirement authoring & Admin moderation lifecycle integrated with Phase 06 distribution.
 */
final class RequirementService
{
    public const BRAND_STATUSES = [
        'draft',
        'pending_review',
        'open',
        'in_progress',
        'paused',
        'rejected',
        'closed',
        'expired',
        'cancelled',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create or update a brand's requirement (brands cannot self-approve to 'open').
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $attachmentFile
     * @param array<string, mixed> $uploadCfg
     * @return array{ok: bool, requirement_id?: int, errors?: array<string, string>}
     */
    public function saveForBrand(
        int $brandId,
        array $input,
        ?array $attachmentFile,
        string $storageDir,
        array $uploadCfg,
        ?int $editId = null
    ): array {
        $validator = new Validator();
        $validator->validate($input, [
            'title' => 'required|min:5|max:200',
            'description' => 'required|min:20|max:4000',
        ]);

        $taxModel = new TaxonomyModel($this->pdo);
        $rawCatIds = isset($input['service_category_ids']) && is_array($input['service_category_ids'])
            ? $input['service_category_ids']
            : (!empty($input['category_id']) ? [$input['category_id']] : []);
        $rawSubIds = isset($input['service_subcategory_ids']) && is_array($input['service_subcategory_ids'])
            ? $input['service_subcategory_ids']
            : (!empty($input['subcategory_id']) ? [$input['subcategory_id']] : []);

        $explicitCat = (int) ($input['category_id'] ?? 0);
        if ($explicitCat > 0 && !in_array($explicitCat, array_map('intval', $rawCatIds), true)) {
            array_unshift($rawCatIds, $explicitCat);
        }

        $sel = $taxModel->validateMultiSelection($rawCatIds, $rawSubIds);
        $selectedCatIds = $sel['category_ids'];
        $subToCatMap = $sel['sub_to_cat'];

        if ($selectedCatIds === []) {
            $validator->addError('category_id', 'Please select at least one active category.');
        }
        if ($sel['invalid_subcategories'] !== []) {
            $validator->addError('subcategory_id', 'One or more selected subcategories are invalid or do not match a selected parent category.');
        }

        $catId = ($explicitCat > 0 && in_array($explicitCat, $selectedCatIds, true))
            ? $explicitCat
            : (int) ($selectedCatIds[0] ?? 0);
        $subcatId = 0;
        $explicitSub = (int) ($input['subcategory_id'] ?? 0);
        if ($explicitSub > 0 && ($subToCatMap[$explicitSub] ?? 0) === $catId) {
            $subcatId = $explicitSub;
        } else {
            foreach ($subToCatMap as $sid => $parentCid) {
                if ((int) $parentCid === $catId) {
                    $subcatId = (int) $sid;
                    break;
                }
            }
        }

        $isRemote = ($input['is_remote'] ?? '') === '1' ? 1 : 0;
        $cityId = (int) ($input['city_id'] ?? 0);
        $localityId = (int) ($input['locality_id'] ?? 0);
        $resolvedLoc = ['country_id' => null, 'state_id' => null, 'city_id' => null, 'locality_id' => null];
        if ($cityId > 0) {
            $locRes = (new LocationModel($this->pdo))->resolveCityAndLocality($cityId, $localityId > 0 ? $localityId : null);
            if ($locRes === null) {
                $validator->addError('city_id', 'Selected city or locality is invalid.');
            } else {
                $resolvedLoc = $locRes;
            }
        } elseif ($isRemote === 0) {
            $validator->addError('city_id', 'Select a target city or mark the requirement as Remote/Online.');
        }

        $bMin = isset($input['budget_min']) && $input['budget_min'] !== '' ? (float) $input['budget_min'] : null;
        $bMax = isset($input['budget_max']) && $input['budget_max'] !== '' ? (float) $input['budget_max'] : null;
        if ($bMin !== null && $bMin < 0) {
            $validator->addError('budget_min', 'Minimum budget cannot be negative.');
        }
        if ($bMax !== null && $bMin !== null && $bMax < $bMin) {
            $validator->addError('budget_max', 'Maximum budget must be >= minimum budget.');
        }

        $refLinks = [];
        $rawLinks = trim((string) ($input['reference_links_text'] ?? ''));
        if ($rawLinks !== '') {
            foreach (preg_split('/\r?\n/', $rawLinks) ?: [] as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $safe = Sanitizer::safeUrl($line);
                if ($safe === null) {
                    $validator->addError('reference_links_text', 'One or more reference URLs are invalid.');
                    break;
                }
                $refLinks[] = $safe;
            }
        }

        if ($validator->errors() !== []) {
            return ['ok' => false, 'errors' => $validator->errors()];
        }

        $reqModel = new RequirementModel($this->pdo);
        $existing = null;
        if ($editId !== null) {
            $existing = $reqModel->findForBrand($editId, $brandId);
            if ($existing === null) {
                return ['ok' => false, 'errors' => ['general' => 'Requirement not found or access denied.']];
            }
            if (!in_array((string) $existing['status'], ['draft', 'rejected'], true)) {
                return ['ok' => false, 'errors' => ['general' => 'Only Draft or Rejected requirements can be edited.']];
            }
        }

        $action = (string) ($input['submit_action'] ?? 'submit');
        $targetStatus = $action === 'draft' ? 'draft' : 'pending_review';

        $storedFile = null;
        if ($attachmentFile !== null && (int) ($attachmentFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::storePrivateDocument(
                $attachmentFile,
                $storageDir,
                'requirements',
                (int) ($uploadCfg['max_kyc_bytes'] ?? (8 * 1024 * 1024)),
                (array) ($uploadCfg['allowed_kyc_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'])
            );
            if (!$up['ok']) {
                return ['ok' => false, 'errors' => ['attachment' => (string) ($up['error'] ?? 'Invalid attachment file.')]];
            }
            $storedFile = $up;
        }

        $profType = (string) ($input['required_professional_type'] ?? 'any');
        if (!in_array($profType, ['any', 'influencer', 'designer', 'photographer', 'videographer', 'production_team', 'agency', 'other'], true)) {
            $profType = 'any';
        }

        $title = mb_substr(Sanitizer::cleanString((string) $input['title']), 0, 200);
        $reqType = mb_substr(Sanitizer::cleanString((string) ($input['requirement_type'] ?? 'campaign')), 0, 80) ?: 'campaign';

        $reqId = Database::transaction(function (PDO $pdo) use (
            $existing,
            $brandId,
            $title,
            $reqType,
            $catId,
            $subcatId,
            $selectedCatIds,
            $subToCatMap,
            $profType,
            $resolvedLoc,
            $isRemote,
            $input,
            $bMin,
            $bMax,
            $refLinks,
            $targetStatus,
            $storedFile
        ): int {
            if ($existing === null) {
                $slug = Sanitizer::slugify($title) . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
                $stmt = $pdo->prepare(
                    "INSERT INTO `requirements`
                     (`brand_id`, `title`, `slug`, `requirement_type`, `category_id`, `subcategory_id`,
                      `required_professional_type`, `country_id`, `state_id`, `city_id`, `locality_id`, `is_remote`,
                      `creators_needed`, `budget_min`, `budget_max`, `currency`, `is_negotiable`,
                      `description`, `deliverables`, `project_duration`, `start_date`, `expected_end_date`,
                      `deadline`, `expires_at`, `additional_instructions`, `reference_links_json`,
                      `status`, `distribution_status`, `manual_distribution_allowed`)
                     VALUES
                     (:bid, :title, :slug, :rtype, :cat, :subcat, :ptype, :co, :st, :ci, :lo, :rem,
                      :needed, :bmin, :bmax, 'INR', :neg, :desc, :deliv, :pdur, :sdate, :edate,
                      :deadline, :expires, :instr, :links, :status, 'pending', 1)"
                );
                $stmt->execute([
                    ':bid' => $brandId,
                    ':title' => $title,
                    ':slug' => $slug,
                    ':rtype' => $reqType,
                    ':cat' => $catId,
                    ':subcat' => $subcatId > 0 ? $subcatId : null,
                    ':ptype' => $profType,
                    ':co' => $resolvedLoc['country_id'],
                    ':st' => $resolvedLoc['state_id'],
                    ':ci' => $resolvedLoc['city_id'],
                    ':lo' => $resolvedLoc['locality_id'],
                    ':rem' => $isRemote,
                    ':needed' => max(1, (int) ($input['creators_needed'] ?? 1)),
                    ':bmin' => $bMin,
                    ':bmax' => $bMax,
                    ':neg' => ($input['is_negotiable'] ?? '') === '1' ? 1 : 0,
                    ':desc' => mb_substr(Sanitizer::cleanString((string) $input['description']), 0, 4000),
                    ':deliv' => !empty($input['deliverables']) ? mb_substr(Sanitizer::cleanString((string) $input['deliverables']), 0, 2000) : null,
                    ':pdur' => !empty($input['project_duration']) ? mb_substr(Sanitizer::cleanString((string) $input['project_duration']), 0, 100) : null,
                    ':sdate' => !empty($input['start_date']) ? (string) $input['start_date'] : null,
                    ':edate' => !empty($input['expected_end_date']) ? (string) $input['expected_end_date'] : null,
                    ':deadline' => !empty($input['deadline']) ? (string) $input['deadline'] : null,
                    ':expires' => !empty($input['deadline']) ? (string) $input['deadline'] . ' 23:59:59' : null,
                    ':instr' => !empty($input['additional_instructions']) ? mb_substr(Sanitizer::cleanString((string) $input['additional_instructions']), 0, 2000) : null,
                    ':links' => $refLinks !== [] ? json_encode($refLinks) : null,
                    ':status' => $targetStatus,
                ]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $id = (int) $existing['id'];
                $stmt = $pdo->prepare(
                    "UPDATE `requirements`
                     SET `title` = :title, `requirement_type` = :rtype, `category_id` = :cat, `subcategory_id` = :subcat,
                         `required_professional_type` = :ptype, `country_id` = :co, `state_id` = :st, `city_id` = :ci,
                         `locality_id` = :lo, `is_remote` = :rem, `creators_needed` = :needed, `budget_min` = :bmin,
                         `budget_max` = :bmax, `is_negotiable` = :neg, `description` = :desc, `deliverables` = :deliv,
                         `project_duration` = :pdur, `start_date` = :sdate, `expected_end_date` = :edate,
                         `deadline` = :deadline, `expires_at` = :expires, `additional_instructions` = :instr,
                         `reference_links_json` = :links, `status` = :status, `moderation_reason` = NULL
                     WHERE `id` = :id AND `brand_id` = :bid"
                );
                $stmt->execute([
                    ':id' => $id,
                    ':bid' => $brandId,
                    ':title' => $title,
                    ':rtype' => $reqType,
                    ':cat' => $catId,
                    ':subcat' => $subcatId > 0 ? $subcatId : null,
                    ':ptype' => $profType,
                    ':co' => $resolvedLoc['country_id'],
                    ':st' => $resolvedLoc['state_id'],
                    ':ci' => $resolvedLoc['city_id'],
                    ':lo' => $resolvedLoc['locality_id'],
                    ':rem' => $isRemote,
                    ':needed' => max(1, (int) ($input['creators_needed'] ?? 1)),
                    ':bmin' => $bMin,
                    ':bmax' => $bMax,
                    ':neg' => ($input['is_negotiable'] ?? '') === '1' ? 1 : 0,
                    ':desc' => mb_substr(Sanitizer::cleanString((string) $input['description']), 0, 4000),
                    ':deliv' => !empty($input['deliverables']) ? mb_substr(Sanitizer::cleanString((string) $input['deliverables']), 0, 2000) : null,
                    ':pdur' => !empty($input['project_duration']) ? mb_substr(Sanitizer::cleanString((string) $input['project_duration']), 0, 100) : null,
                    ':sdate' => !empty($input['start_date']) ? (string) $input['start_date'] : null,
                    ':edate' => !empty($input['expected_end_date']) ? (string) $input['expected_end_date'] : null,
                    ':deadline' => !empty($input['deadline']) ? (string) $input['deadline'] : null,
                    ':expires' => !empty($input['deadline']) ? (string) $input['deadline'] . ' 23:59:59' : null,
                    ':instr' => !empty($input['additional_instructions']) ? mb_substr(Sanitizer::cleanString((string) $input['additional_instructions']), 0, 2000) : null,
                    ':links' => $refLinks !== [] ? json_encode($refLinks) : null,
                    ':status' => $targetStatus,
                ]);
            }

            if ($storedFile !== null) {
                $pdo->prepare(
                    "INSERT INTO `requirement_attachments` (`requirement_id`, `uploaded_by`, `file_path`, `original_name`, `mime_type`, `file_size`)
                     VALUES (:rid, :uid, :path, :orig, :mime, :size)"
                )->execute([
                    ':rid' => $id,
                    ':uid' => $brandId,
                    ':path' => (string) ($storedFile['relative_path'] ?? $storedFile['path'] ?? ''),
                    ':orig' => mb_substr(basename((string) ($attachmentFile['name'] ?? 'attachment')), 0, 180),
                    ':mime' => (string) ($attachmentFile['type'] ?? 'application/octet-stream'),
                    ':size' => (int) ($attachmentFile['size'] ?? 0),
                ]);
            }

            (new RequirementModel($pdo))->syncServices($id, $catId, $selectedCatIds, $subToCatMap);

            return $id;
        });

        if ($targetStatus === 'pending_review') {
            (new NotificationService($this->pdo))->send(
                $brandId,
                'requirement_submitted',
                'Requirement Submitted for Review',
                "Your requirement '{$title}' is pending administrator moderation.",
                '/brand/requirements/' . $reqId,
                10
            );
        }

        return ['ok' => true, 'requirement_id' => $reqId];
    }

    public function brandChangeStatus(int $requirementId, int $brandId, string $action): void
    {
        $req = (new RequirementModel($this->pdo))->findForBrand($requirementId, $brandId);
        if ($req === null) {
            throw new RuntimeException('Requirement not found or access denied.');
        }

        $cur = (string) $req['status'];
        if ($action === 'close' && in_array($cur, ['open', 'in_progress', 'paused'], true)) {
            $new = 'closed';
            $dist = 'closed';
        } elseif ($action === 'cancel' && in_array($cur, ['draft', 'pending_review', 'rejected', 'open', 'paused'], true)) {
            $new = 'cancelled';
            $dist = 'closed';
        } elseif ($action === 'pause' && $cur === 'open') {
            $new = 'paused';
            $dist = 'paused';
        } elseif ($action === 'resume' && $cur === 'paused') {
            $new = 'open';
            $dist = 'in_progress';
        } else {
            throw new RuntimeException('Invalid status transition from ' . $cur . '.');
        }

        $this->pdo->prepare("UPDATE `requirements` SET `status` = :st, `distribution_status` = :ds WHERE `id` = :id AND `brand_id` = :bid")
            ->execute([':st' => $new, ':ds' => $dist, ':id' => $requirementId, ':bid' => $brandId]);

        if ($new === 'closed') {
            (new NotificationService($this->pdo))->send(
                $brandId,
                'requirement_closed',
                'Requirement Closed',
                "Requirement '{$req['title']}' has been closed.",
                '/brand/requirements/' . $requirementId,
                10
            );
        }
    }

    /**
     * Admin moderation decision ('approve', 'reject', 'request_edits', 'pause', 'close').
     *
     * @return array{ok: bool, message: string}
     */
    public function adminModerate(int $requirementId, int $adminId, string $decision, string $reason = '', string $ip = '0.0.0.0'): array
    {
        $req = (new RequirementModel($this->pdo))->findById($requirementId);
        if ($req === null) {
            throw new RuntimeException('Requirement not found.');
        }

        $prev = (string) $req['status'];
        $reason = trim($reason);

        if (in_array($decision, ['reject', 'request_edits'], true) && $reason === '') {
            throw new RuntimeException('A clear reason is mandatory when rejecting or requesting edits.');
        }

        switch ($decision) {
            case 'approve':
                $newStatus = 'open';
                $newDist = !empty($req['stage_1_sent_at']) ? 'in_progress' : 'pending';
                $notifType = 'requirement_approved';
                $notifTitle = 'Requirement Approved & Active';
                $notifMsg = "Your requirement '{$req['title']}' has been approved and queued for creator distribution.";
                break;
            case 'reject':
            case 'request_edits':
                $newStatus = 'rejected';
                $newDist = 'paused';
                $notifType = $decision === 'request_edits' ? 'requirement_edit_requested' : 'requirement_rejected';
                $notifTitle = $decision === 'request_edits' ? 'Requirement Edits Requested' : 'Requirement Rejected';
                $notifMsg = "Update needed for '{$req['title']}': {$reason}";
                break;
            case 'pause':
                $newStatus = 'paused';
                $newDist = 'paused';
                $notifType = 'requirement_paused';
                $notifTitle = 'Requirement Paused';
                $notifMsg = "Requirement '{$req['title']}' was paused by moderation.";
                break;
            case 'close':
                $newStatus = 'closed';
                $newDist = 'closed';
                $notifType = 'requirement_closed';
                $notifTitle = 'Requirement Closed';
                $notifMsg = "Requirement '{$req['title']}' was closed by administration.";
                break;
            default:
                throw new RuntimeException('Unsupported moderation action.');
        }

        Database::transaction(function (PDO $pdo) use ($requirementId, $adminId, $prev, $newStatus, $newDist, $decision, $reason): void {
            $pubSql = $newStatus === 'open' ? ", `published_at` = COALESCE(`published_at`, NOW())" : "";
            $pdo->prepare(
                "UPDATE `requirements`
                 SET `status` = :st, `distribution_status` = :ds, `moderation_reason` = :reason,
                     `moderated_by` = :aby, `moderated_at` = NOW() {$pubSql}
                 WHERE `id` = :id"
            )->execute([
                ':st' => $newStatus,
                ':ds' => $newDist,
                ':reason' => $reason !== '' ? $reason : null,
                ':aby' => $adminId,
                ':id' => $requirementId,
            ]);

            $pdo->prepare(
                "INSERT INTO `requirement_moderation_logs` (`requirement_id`, `admin_id`, `previous_status`, `new_status`, `action`, `reason`)
                 VALUES (:rid, :aid, :prev, :new, :act, :reason)"
            )->execute([
                ':rid' => $requirementId,
                ':aid' => $adminId,
                ':prev' => $prev,
                ':new' => $newStatus,
                ':act' => $decision,
                ':reason' => $reason !== '' ? $reason : null,
            ]);
        });

        (new AdminLogService($this->pdo))->record($adminId, 'requirement.' . $decision, 'requirement', $requirementId, [
            'previous_status' => $prev,
            'new_status' => $newStatus,
            'reason' => $reason,
        ], $ip);

        (new NotificationService($this->pdo))->send(
            (int) $req['brand_id'],
            $notifType,
            $notifTitle,
            $notifMsg,
            '/brand/requirements/' . $requirementId,
            5
        );

        $extraMsg = '';
        if ($decision === 'approve') {
            $distRes = (new LeadDistributionService($this->pdo))->distributeStage($requirementId, 'stage_1_top5', $adminId, false);
            if ($distRes['executed']) {
                $extraMsg = " Stage 1 distributed to {$distRes['delivered']} creator(s).";
                (new NotificationService($this->pdo))->send(
                    (int) $req['brand_id'],
                    'requirement_distributed',
                    'Requirement Distributed to Creators',
                    "Stage 1 delivered '{$req['title']}' to {$distRes['delivered']} top matching creator(s).",
                    '/brand/requirements/' . $requirementId,
                    60
                );
            }
        }

        return ['ok' => true, 'message' => 'Moderation action applied (' . $newStatus . ').' . $extraMsg];
    }
}
