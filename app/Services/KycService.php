<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Sanitizer;
use App\Core\Uploader;
use App\Models\VerificationModel;
use PDO;

/**
 * Mandatory Creator KYC verification service.
 * Strictly decoupled from payment approval and membership activation.
 */
final class KycService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $frontFile
     * @param array<string, mixed>|null $backFile
     * @param array<string, mixed> $uploadConfig
     * @return array{ok: bool, verification_id?: int, errors?: array<string, string>}
     */
    public function submitKyc(
        int $creatorId,
        array $input,
        ?array $frontFile,
        ?array $backFile,
        string $storageBaseDir,
        array $uploadConfig,
        bool $requireHttpUpload = true
    ): array {
        $errors = [];
        $verModel = new VerificationModel($this->pdo);
        $latest = $verModel->latestByUser($creatorId);

        if ($latest !== null && (string) $latest['status'] === 'pending_review') {
            $errors['document_type'] = 'Your KYC submission is already pending admin review.';
            return ['ok' => false, 'errors' => $errors];
        }

        $docType = (string) ($input['document_type'] ?? '');
        if (!isset(VerificationModel::DOCUMENT_TYPES[$docType])) {
            $errors['document_type'] = 'Please select a supported identity document type.';
        }

        $rawId = trim((string) ($input['id_number'] ?? ''));
        if (strlen($rawId) < 4 || strlen($rawId) > 40) {
            $errors['id_number'] = 'Please enter a valid document identification number (4–40 characters).';
        }

        if (($input['confirmation_accepted'] ?? '') !== '1') {
            $errors['confirmation_accepted'] = 'You must confirm that the submitted identity details are accurate.';
        }

        $maxBytes = (int) ($uploadConfig['max_kyc_bytes'] ?? (8 * 1024 * 1024));
        $allowedMimes = (array) ($uploadConfig['allowed_kyc_mimes'] ?? [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        ]);

        $frontPath = null;
        if ($frontFile !== null && (int) ($frontFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $frontRes = Uploader::storePrivateDocument($frontFile, $storageBaseDir, 'kyc', $maxBytes, $allowedMimes, $requireHttpUpload);
            if (!$frontRes['ok']) {
                $errors['front_file'] = (string) ($frontRes['error'] ?? 'Invalid front document.');
            } else {
                $frontPath = $frontRes['path'];
            }
        } else {
            $errors['front_file'] = 'Front side document upload is required.';
        }

        $backRequired = isset(VerificationModel::DOCUMENT_TYPES[$docType])
            ? VerificationModel::DOCUMENT_TYPES[$docType]['back_required']
            : true;

        $backPath = null;
        $hasBack = $backFile !== null && (int) ($backFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasBack) {
            $backRes = Uploader::storePrivateDocument($backFile, $storageBaseDir, 'kyc', $maxBytes, $allowedMimes, $requireHttpUpload);
            if (!$backRes['ok']) {
                $errors['back_file'] = (string) ($backRes['error'] ?? 'Invalid back document.');
            } else {
                $backPath = $backRes['path'];
            }
        } elseif ($backRequired) {
            $errors['back_file'] = 'Back side document upload is required for this document type.';
        }

        if ($errors !== []) {
            if ($frontPath !== null) {
                Uploader::deletePrivateFile($frontPath, $storageBaseDir);
            }
            if ($backPath !== null) {
                Uploader::deletePrivateFile($backPath, $storageBaseDir);
            }
            return ['ok' => false, 'errors' => $errors];
        }

        $prevStatus = $latest !== null ? (string) $latest['status'] : 'not_submitted';
        $maskedId = VerificationModel::maskIdNumber($rawId);

        Database::setInstance($this->pdo);
        $verificationId = Database::transaction(function (PDO $db) use ($creatorId, $docType, $maskedId, $frontPath, $backPath, $prevStatus): int {
            $vid = (new VerificationModel($db))->createSubmission($creatorId, [
                'document_type' => $docType,
                'id_number_masked' => $maskedId,
                'confirmation_accepted' => true,
                'front_file_path' => $frontPath,
                'back_file_path' => $backPath,
            ]);

            $hist = $db->prepare(
                "INSERT INTO `kyc_review_history` (`verification_id`, `user_id`, `previous_status`, `new_status`, `reason`)
                 VALUES (:vid, :uid, :prev, 'pending_review', 'Creator submitted KYC documents')"
            );
            $hist->execute([
                ':vid' => $vid,
                ':uid' => $creatorId,
                ':prev' => $prevStatus,
            ]);

            // Reset verified badge whenever a new unapproved KYC submission replaces prior state
            $db->prepare("UPDATE `profiles` SET `is_verified` = 0, `updated_at` = NOW() WHERE `user_id` = :uid")
                ->execute([':uid' => $creatorId]);

            (new NotificationService($db))->send(
                $creatorId,
                'kyc_submitted',
                'KYC Documents Submitted',
                'Your identity verification documents have been received and are pending admin review.',
                '/creator/kyc'
            );

            return $vid;
        });

        return ['ok' => true, 'verification_id' => $verificationId];
    }

    /**
     * Admin KYC review action ('approved', 'rejected', or 'reupload_required').
     *
     * @return array{ok: bool, error?: string}
     */
    public function reviewKyc(
        int $verificationId,
        int $adminId,
        string $decision,
        string $reason,
        string $remarks,
        string $ip
    ): array {
        if (!in_array($decision, ['approved', 'rejected', 'reupload_required'], true)) {
            return ['ok' => false, 'error' => 'Invalid KYC review decision.'];
        }

        $cleanReason = Sanitizer::cleanString($reason);
        if (in_array($decision, ['rejected', 'reupload_required'], true) && $cleanReason === '') {
            return ['ok' => false, 'error' => 'A reason is required when rejecting or requesting re-upload.'];
        }

        Database::setInstance($this->pdo);
        return Database::transaction(function (PDO $db) use ($verificationId, $adminId, $decision, $cleanReason, $remarks, $ip): array {
            $stmt = $db->prepare("SELECT * FROM `verifications` WHERE `id` = :id FOR UPDATE");
            $stmt->execute([':id' => $verificationId]);
            $ver = $stmt->fetch();

            if (!$ver) {
                return ['ok' => false, 'error' => 'KYC submission not found.'];
            }

            $prevStatus = (string) $ver['status'];
            $creatorId = (int) $ver['user_id'];

            $upd = $db->prepare(
                "UPDATE `verifications`
                 SET `status` = :status,
                     `rejection_reason` = :reason,
                     `admin_remarks` = :remarks,
                     `reviewed_by` = :admin_id,
                     `reviewed_at` = NOW(),
                     `updated_at` = NOW()
                 WHERE `id` = :id"
            );
            $upd->execute([
                ':status' => $decision,
                ':reason' => $cleanReason !== '' ? $cleanReason : null,
                ':remarks' => trim($remarks) !== '' ? Sanitizer::cleanString($remarks) : null,
                ':admin_id' => $adminId,
                ':id' => $verificationId,
            ]);

            $hist = $db->prepare(
                "INSERT INTO `kyc_review_history` (`verification_id`, `user_id`, `previous_status`, `new_status`, `reason`, `remarks`, `reviewed_by`)
                 VALUES (:vid, :uid, :prev, :new_st, :reason, :remarks, :admin_id)"
            );
            $hist->execute([
                ':vid' => $verificationId,
                ':uid' => $creatorId,
                ':prev' => $prevStatus,
                ':new_st' => $decision,
                ':reason' => $cleanReason !== '' ? $cleanReason : null,
                ':remarks' => trim($remarks) !== '' ? Sanitizer::cleanString($remarks) : null,
                ':admin_id' => $adminId,
            ]);

            // Sync verified badge strictly from the creator's LATEST verification state
            $latestIdStmt = $db->prepare("SELECT `id` FROM `verifications` WHERE `user_id` = :uid ORDER BY `id` DESC LIMIT 1");
            $latestIdStmt->execute([':uid' => $creatorId]);
            $latestId = (int) $latestIdStmt->fetchColumn();
            if ($latestId === $verificationId) {
                $db->prepare("UPDATE `profiles` SET `is_verified` = :ver, `updated_at` = NOW() WHERE `user_id` = :uid")
                    ->execute([
                        ':ver' => $decision === 'approved' ? 1 : 0,
                        ':uid' => $creatorId,
                    ]);
            }

            $notif = new NotificationService($db);
            if ($decision === 'approved') {
                $notif->send(
                    $creatorId,
                    'kyc_approved',
                    'KYC Verification Approved',
                    'Your identity verification is approved. Your KYC Verified badge is now active on COLLABZA.',
                    '/creator/kyc'
                );
            } elseif ($decision === 'reupload_required') {
                $notif->send(
                    $creatorId,
                    'kyc_reupload_required',
                    'KYC Re-upload Required',
                    'Admin requested a document re-upload: ' . $cleanReason,
                    '/creator/kyc'
                );
            } else {
                $notif->send(
                    $creatorId,
                    'kyc_rejected',
                    'KYC Verification Rejected',
                    'Your KYC submission was rejected: ' . $cleanReason,
                    '/creator/kyc'
                );
            }

            (new AdminLogService($db))->record($adminId, 'kyc.' . $decision, 'verification', $verificationId, [
                'previous_status' => $prevStatus,
                'new_status' => $decision,
                'reason' => $cleanReason !== '' ? $cleanReason : null,
            ], $ip);

            return ['ok' => true];
        });
    }
}
