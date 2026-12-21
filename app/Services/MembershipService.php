<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Sanitizer;
use App\Core\Uploader;
use App\Models\MembershipModel;
use App\Models\PackageModel;
use App\Models\PaymentModel;
use PDO;
use RuntimeException;

/**
 * Handles manual membership payment submissions, transactional admin approvals/rejections,
 * renewal date calculations, and idempotent membership expiry.
 */
final class MembershipService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $receiptFile
     * @param array<string, mixed> $uploadConfig
     * @return array{ok: bool, payment_id?: int, errors?: array<string, string>}
     */
    public function submitPayment(
        int $creatorId,
        int $packageId,
        array $input,
        ?array $receiptFile,
        string $storageBaseDir,
        array $uploadConfig,
        bool $requireHttpUpload = true
    ): array {
        $errors = [];
        $pkg = (new PackageModel($this->pdo))->findById($packageId);
        if ($pkg === null || (int) $pkg['is_active'] !== 1 || (string) ($pkg['access_status'] ?? 'open') !== 'open') {
            $errors['package_id'] = 'Selected membership package is not available for purchase.';
            return ['ok' => false, 'errors' => $errors];
        }

        $paymentModel = new PaymentModel($this->pdo);
        if ($paymentModel->hasPendingForUser($creatorId)) {
            $errors['package_id'] = 'You already have a membership payment pending review.';
            return ['ok' => false, 'errors' => $errors];
        }

        $method = (string) ($input['payment_method'] ?? '');
        if (!in_array($method, ['bank_transfer', 'upi', 'cash', 'cheque', 'other'], true)) {
            $errors['payment_method'] = 'Please select a valid manual payment method.';
        }

        $txnRef = trim((string) ($input['transaction_reference'] ?? ''));
        if (strlen($txnRef) < 4 || strlen($txnRef) > 160) {
            $errors['transaction_reference'] = 'Transaction reference number must be between 4 and 160 characters.';
        }

        $paymentDate = trim((string) ($input['payment_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate) || strtotime($paymentDate) === false || $paymentDate > date('Y-m-d')) {
            $errors['payment_date'] = 'Please enter a valid payment date (not in the future).';
        }

        $packagePrice = (float) $pkg['price'];
        $submittedAmount = is_numeric($input['amount'] ?? null) ? (float) $input['amount'] : -1.0;
        if ($submittedAmount <= 0 || abs($submittedAmount - $packagePrice) > 0.01) {
            $errors['amount'] = 'Amount paid must match the package price (INR ' . number_format($packagePrice, 2) . ').';
        }

        $proofPath = null;
        if ($receiptFile !== null && (int) ($receiptFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::storePrivateDocument(
                $receiptFile,
                $storageBaseDir,
                'payments',
                (int) ($uploadConfig['max_kyc_bytes'] ?? (8 * 1024 * 1024)),
                (array) ($uploadConfig['allowed_kyc_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf']),
                $requireHttpUpload
            );
            if (!$up['ok']) {
                $errors['receipt'] = (string) ($up['error'] ?? 'Invalid payment receipt file.');
            } else {
                $proofPath = $up['path'];
            }
        } else {
            $errors['receipt'] = 'Please upload your payment screenshot or receipt (JPG, PNG, or PDF).';
        }

        if ($errors !== []) {
            if ($proofPath !== null) {
                Uploader::deletePrivateFile($proofPath, $storageBaseDir);
            }
            return ['ok' => false, 'errors' => $errors];
        }

        $isRenewal = (new MembershipModel($this->pdo))->getLatestByUser($creatorId) !== null;

        $paymentId = $paymentModel->createSubmission($creatorId, [
            'package_id' => $packageId,
            'amount' => $packagePrice, // Always enforce server-side DB package price
            'package_price_snapshot' => $packagePrice,
            'validity_days_snapshot' => (int) $pkg['duration_days'],
            'currency' => (string) $pkg['currency'],
            'payment_method' => $method,
            'transaction_reference' => $txnRef,
            'payment_date' => $paymentDate,
            'proof_note' => $input['proof_note'] ?? null,
            'proof_file_path' => $proofPath,
            'is_renewal' => $isRenewal,
        ]);

        (new NotificationService($this->pdo))->send(
            $creatorId,
            'payment_submitted',
            'Membership Payment Submitted',
            'Your offline payment for ' . (string) $pkg['name'] . ' (Ref: ' . Sanitizer::cleanString($txnRef) . ') is pending admin review.',
            '/creator/membership'
        );

        return ['ok' => true, 'payment_id' => $paymentId];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function markUnderReview(int $paymentId, int $adminId, string $remarks, string $ip): array
    {
        Database::setInstance($this->pdo);
        return Database::transaction(function (PDO $db) use ($paymentId, $adminId, $remarks, $ip): array {
            $stmt = $db->prepare("SELECT * FROM `payments` WHERE `id` = :id FOR UPDATE");
            $stmt->execute([':id' => $paymentId]);
            $pay = $stmt->fetch();

            if (!$pay) {
                return ['ok' => false, 'error' => 'Payment record not found.'];
            }
            if ((string) $pay['status'] !== 'pending') {
                return ['ok' => false, 'error' => 'Only pending payments can be marked under review.'];
            }

            $upd = $db->prepare(
                "UPDATE `payments`
                 SET `status` = 'under_review', `admin_remarks` = :remarks, `reviewed_by` = :admin_id, `updated_at` = NOW()
                 WHERE `id` = :id"
            );
            $upd->execute([
                ':remarks' => trim($remarks) !== '' ? Sanitizer::cleanString($remarks) : ($pay['admin_remarks'] ?? null),
                ':admin_id' => $adminId,
                ':id' => $paymentId,
            ]);

            (new AdminLogService($db))->record($adminId, 'payment.under_review', 'payment', $paymentId, [
                'previous_status' => 'pending',
                'new_status' => 'under_review',
            ], $ip);

            return ['ok' => true];
        });
    }

    /**
     * Transactional manual payment approval + membership activation/renewal.
     *
     * Renewal rule:
     * - Active membership (expiry_date >= today): extends expiry_date by validity_days from existing expiry_date,
     *   preserving previous_expiry_date, and marks the superseded active membership row 'expired'.
     * - New or expired membership: start_date = today, expiry_date = today + validity_days.
     *
     * @return array{ok: bool, membership_id?: int, error?: string}
     */
    public function approvePayment(int $paymentId, int $adminId, string $remarks, string $ip): array
    {
        Database::setInstance($this->pdo);

        return Database::transaction(function (PDO $db) use ($paymentId, $adminId, $remarks, $ip): array {
            $stmt = $db->prepare("SELECT * FROM `payments` WHERE `id` = :id FOR UPDATE");
            $stmt->execute([':id' => $paymentId]);
            $pay = $stmt->fetch();

            if (!$pay) {
                return ['ok' => false, 'error' => 'Payment record not found.'];
            }

            $prevStatus = (string) $pay['status'];
            if (!in_array($prevStatus, ['pending', 'under_review'], true)) {
                return ['ok' => false, 'error' => 'This payment has already been processed (' . $prevStatus . ').'];
            }

            $pkgStmt = $db->prepare("SELECT * FROM `membership_packages` WHERE `id` = :pid LIMIT 1");
            $pkgStmt->execute([':pid' => (int) $pay['package_id']]);
            $pkg = $pkgStmt->fetch();
            if (!$pkg) {
                throw new RuntimeException('Referenced membership package missing.');
            }

            $creatorId = (int) $pay['user_id'];
            $validityDays = (int) ($pay['validity_days_snapshot'] ?: $pkg['duration_days'] ?: 365);
            $priceSnapshot = (string) ($pay['package_price_snapshot'] ?? $pay['amount']);
            $packageName = (string) $pkg['name'];

            // Lock any existing active membership for this creator
            $activeStmt = $db->prepare(
                "SELECT * FROM `memberships`
                 WHERE `user_id` = :uid AND `status` = 'active' AND `expiry_date` >= CURDATE()
                 ORDER BY `expiry_date` DESC, `id` DESC
                 LIMIT 1
                 FOR UPDATE"
            );
            $activeStmt->execute([':uid' => $creatorId]);
            $activeMem = $activeStmt->fetch();

            $today = date('Y-m-d');
            $isRenewal = false;
            $prevExpiry = null;

            if ($activeMem) {
                $isRenewal = true;
                $prevExpiry = (string) $activeMem['expiry_date'];
                $startDate = $today;
                $expiryDate = date('Y-m-d', strtotime($prevExpiry . ' +' . $validityDays . ' days'));

                $closeOld = $db->prepare(
                    "UPDATE `memberships` SET `status` = 'expired', `notes` = :notes, `updated_at` = NOW() WHERE `id` = :id"
                );
                $closeOld->execute([
                    ':notes' => 'Superseded by approved renewal payment #' . $paymentId,
                    ':id' => (int) $activeMem['id'],
                ]);
            } else {
                $priorStmt = $db->prepare("SELECT `expiry_date` FROM `memberships` WHERE `user_id` = :uid ORDER BY `id` DESC LIMIT 1");
                $priorStmt->execute([':uid' => $creatorId]);
                $priorExpiry = $priorStmt->fetchColumn();
                if (is_string($priorExpiry) && $priorExpiry !== '') {
                    $isRenewal = true;
                    $prevExpiry = $priorExpiry;
                }
                $startDate = $today;
                $expiryDate = date('Y-m-d', strtotime($startDate . ' +' . $validityDays . ' days'));
            }

            $insMem = $db->prepare(
                "INSERT INTO `memberships`
                 (`user_id`, `package_id`, `package_name_snapshot`, `package_price_snapshot`, `validity_days_snapshot`,
                  `status`, `start_date`, `expiry_date`, `previous_expiry_date`, `is_renewal`, `approved_by`, `approved_at`, `notes`)
                 VALUES
                 (:uid, :pid, :pname, :pprice, :vdays,
                  'active', :start_date, :expiry_date, :prev_expiry, :is_renewal, :admin_id, NOW(), :notes)"
            );
            $insMem->execute([
                ':uid' => $creatorId,
                ':pid' => (int) $pay['package_id'],
                ':pname' => $packageName,
                ':pprice' => $priceSnapshot,
                ':vdays' => $validityDays,
                ':start_date' => $startDate,
                ':expiry_date' => $expiryDate,
                ':prev_expiry' => $prevExpiry,
                ':is_renewal' => $isRenewal ? 1 : 0,
                ':admin_id' => $adminId,
                ':notes' => 'Activated via approved manual payment #' . $paymentId,
            ]);
            $membershipId = (int) $db->lastInsertId();

            $updPay = $db->prepare(
                "UPDATE `payments`
                 SET `status` = 'approved',
                     `membership_id` = :mid,
                     `admin_remarks` = :remarks,
                     `reviewed_by` = :admin_id,
                     `reviewed_at` = NOW(),
                     `updated_at` = NOW()
                 WHERE `id` = :id"
            );
            $updPay->execute([
                ':mid' => $membershipId,
                ':remarks' => trim($remarks) !== '' ? Sanitizer::cleanString($remarks) : ($pay['admin_remarks'] ?? null),
                ':admin_id' => $adminId,
                ':id' => $paymentId,
            ]);

            $hist = $db->prepare(
                "INSERT INTO `membership_history`
                 (`membership_id`, `user_id`, `package_id`, `payment_id`, `event_type`,
                  `start_date`, `expiry_date`, `package_name_snapshot`, `price_snapshot`, `validity_days_snapshot`,
                  `notes`, `actor_id`)
                 VALUES
                 (:mid, :uid, :pid, :pay_id, :event_type,
                  :start_date, :expiry_date, :pname, :price, :vdays,
                  :notes, :actor)"
            );
            $hist->execute([
                ':mid' => $membershipId,
                ':uid' => $creatorId,
                ':pid' => (int) $pay['package_id'],
                ':pay_id' => $paymentId,
                ':event_type' => $isRenewal ? 'renewed' : 'activated',
                ':start_date' => $startDate,
                ':expiry_date' => $expiryDate,
                ':pname' => $packageName,
                ':price' => $priceSnapshot,
                ':vdays' => $validityDays,
                ':notes' => $isRenewal && $prevExpiry !== null ? 'Renewed from prior expiry ' . $prevExpiry : 'Initial membership activation',
                ':actor' => $adminId,
            ]);

            $notif = new NotificationService($db);
            $notif->send(
                $creatorId,
                'payment_approved',
                'Membership Payment Approved',
                "Your payment for {$packageName} has been approved. Valid until {$expiryDate}.",
                '/creator/membership',
                10
            );
            $notif->send(
                $creatorId,
                'membership_activated',
                $isRenewal ? 'Membership Renewed' : 'Membership Activated',
                "{$packageName} is active from {$startDate} to {$expiryDate}.",
                '/creator/membership',
                10
            );

            (new AdminLogService($db))->record($adminId, 'payment.approved', 'payment', $paymentId, [
                'previous_status' => $prevStatus,
                'new_status' => 'approved',
                'membership_id' => $membershipId,
                'remarks' => trim($remarks) !== '' ? Sanitizer::cleanString($remarks) : null,
            ], $ip);

            return ['ok' => true, 'membership_id' => $membershipId];
        });
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function rejectPayment(int $paymentId, int $adminId, string $reason, string $remarks, string $ip): array
    {
        $cleanReason = Sanitizer::cleanString($reason);
        if ($cleanReason === '') {
            return ['ok' => false, 'error' => 'Rejection reason is required.'];
        }

        Database::setInstance($this->pdo);
        return Database::transaction(function (PDO $db) use ($paymentId, $adminId, $cleanReason, $remarks, $ip): array {
            $stmt = $db->prepare("SELECT * FROM `payments` WHERE `id` = :id FOR UPDATE");
            $stmt->execute([':id' => $paymentId]);
            $pay = $stmt->fetch();

            if (!$pay) {
                return ['ok' => false, 'error' => 'Payment record not found.'];
            }

            $prevStatus = (string) $pay['status'];
            if (!in_array($prevStatus, ['pending', 'under_review'], true)) {
                return ['ok' => false, 'error' => 'This payment has already been processed (' . $prevStatus . ').'];
            }

            $upd = $db->prepare(
                "UPDATE `payments`
                 SET `status` = 'rejected',
                     `rejection_reason` = :reason,
                     `admin_remarks` = :remarks,
                     `reviewed_by` = :admin_id,
                     `reviewed_at` = NOW(),
                     `updated_at` = NOW()
                 WHERE `id` = :id"
            );
            $upd->execute([
                ':reason' => $cleanReason,
                ':remarks' => trim($remarks) !== '' ? Sanitizer::cleanString($remarks) : ($pay['admin_remarks'] ?? null),
                ':admin_id' => $adminId,
                ':id' => $paymentId,
            ]);

            (new NotificationService($db))->send(
                (int) $pay['user_id'],
                'payment_rejected',
                'Membership Payment Rejected',
                'Your payment submission was rejected: ' . $cleanReason,
                '/creator/membership'
            );

            (new AdminLogService($db))->record($adminId, 'payment.rejected', 'payment', $paymentId, [
                'previous_status' => $prevStatus,
                'new_status' => 'rejected',
                'reason' => $cleanReason,
            ], $ip);

            return ['ok' => true];
        });
    }

    /**
     * Idempotent expiry and 7-day nearing-expiry processor (safe for cron & dashboard reads).
     *
     * @return array{expired_count: int, nearing_count: int}
     */
    public function expireDueMemberships(?int $actorId = null): array
    {
        $expiredCount = 0;
        $nearingCount = 0;
        $notif = new NotificationService($this->pdo);

        $dueStmt = $this->pdo->query(
            "SELECT * FROM `memberships` WHERE `status` = 'active' AND `expiry_date` < CURDATE()"
        );
        foreach ($dueStmt->fetchAll() as $mem) {
            $mid = (int) $mem['id'];
            Database::setInstance($this->pdo);
            $didExpire = Database::transaction(static function (PDO $db) use ($mid, $actorId): bool {
                $lock = $db->prepare("SELECT * FROM `memberships` WHERE `id` = :id AND `status` = 'active' AND `expiry_date` < CURDATE() FOR UPDATE");
                $lock->execute([':id' => $mid]);
                $row = $lock->fetch();
                if (!$row) {
                    return false;
                }

                $db->prepare("UPDATE `memberships` SET `status` = 'expired', `updated_at` = NOW() WHERE `id` = :id")
                    ->execute([':id' => $mid]);

                // Avoid duplicate expiry history row
                $chk = $db->prepare("SELECT `id` FROM `membership_history` WHERE `membership_id` = :mid AND `event_type` = 'expired' LIMIT 1");
                $chk->execute([':mid' => $mid]);
                if (!$chk->fetchColumn()) {
                    $db->prepare(
                        "INSERT INTO `membership_history`
                         (`membership_id`, `user_id`, `package_id`, `event_type`, `start_date`, `expiry_date`,
                          `package_name_snapshot`, `price_snapshot`, `validity_days_snapshot`, `notes`, `actor_id`)
                         VALUES (:mid, :uid, :pid, 'expired', :sd, :ed, :pname, :pprice, :vdays, 'Annual membership expired automatically', :actor)"
                    )->execute([
                        ':mid' => $mid,
                        ':uid' => (int) $row['user_id'],
                        ':pid' => (int) $row['package_id'],
                        ':sd' => $row['start_date'],
                        ':ed' => $row['expiry_date'],
                        ':pname' => $row['package_name_snapshot'],
                        ':pprice' => $row['package_price_snapshot'],
                        ':vdays' => $row['validity_days_snapshot'],
                        ':actor' => $actorId,
                    ]);
                }
                return true;
            });

            if ($didExpire) {
                $expiredCount++;
                $notif->send(
                    (int) $mem['user_id'],
                    'membership_expired',
                    'Membership Expired',
                    'Your COLLABZA membership expired on ' . (string) $mem['expiry_date'] . '. Renew anytime from your dashboard.',
                    '/creator/membership',
                    1440
                );
            }
        }

        // Nearing expiry within 7 days (once per membership)
        $nearStmt = $this->pdo->query(
            "SELECT * FROM `memberships`
             WHERE `status` = 'active'
               AND `expiry_notified_at` IS NULL
               AND `expiry_date` BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)"
        );
        foreach ($nearStmt->fetchAll() as $mem) {
            $mid = (int) $mem['id'];
            $upd = $this->pdo->prepare("UPDATE `memberships` SET `expiry_notified_at` = NOW() WHERE `id` = :id AND `expiry_notified_at` IS NULL");
            $upd->execute([':id' => $mid]);
            if ($upd->rowCount() > 0) {
                $nearingCount++;
                $notif->send(
                    (int) $mem['user_id'],
                    'membership_nearing_expiry',
                    'Membership Expiring Soon',
                    'Your COLLABZA membership expires on ' . (string) $mem['expiry_date'] . '. Renew early to keep uninterrupted validity.',
                    '/creator/membership',
                    1440
                );
            }
        }

        return ['expired_count' => $expiredCount, 'nearing_count' => $nearingCount];
    }
}
