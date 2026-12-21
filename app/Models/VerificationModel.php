<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Creator KYC verification submission and review history queries.
 */
final class VerificationModel
{
    /** @var array<string, array{label: string, back_required: bool}> */
    public const DOCUMENT_TYPES = [
        'aadhaar' => ['label' => 'Aadhaar Card (Front & Back required)', 'back_required' => true],
        'pan' => ['label' => 'PAN Card (Front required, Back optional)', 'back_required' => false],
        'passport' => ['label' => 'Passport (Photo page Front required, Back optional)', 'back_required' => false],
        'driving_license' => ['label' => 'Driving License (Front & Back required)', 'back_required' => true],
        'voter_id' => ['label' => 'Voter ID (Front & Back required)', 'back_required' => true],
        'business_id' => ['label' => 'Business Registration / GST ID (Front & Back required)', 'back_required' => true],
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function maskIdNumber(string $raw): string
    {
        $clean = preg_replace('/\s+/', '', trim($raw)) ?? '';
        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('X', max(2, $len));
        }
        return str_repeat('X', $len - 4) . substr($clean, -4);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createSubmission(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `verifications`
             (`user_id`, `document_type`, `id_number_masked`, `confirmation_accepted`,
              `front_file_path`, `back_file_path`, `status`, `submitted_at`)
             VALUES
             (:uid, :doc_type, :masked, :confirmed, :front, :back, 'pending_review', NOW())"
        );
        $stmt->execute([
            ':uid' => $userId,
            ':doc_type' => (string) $data['document_type'],
            ':masked' => (string) $data['id_number_masked'],
            ':confirmed' => !empty($data['confirmation_accepted']) ? 1 : 0,
            ':front' => (string) $data['front_file_path'],
            ':back' => $data['back_file_path'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestByUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `verifications` WHERE `user_id` = :uid ORDER BY `id` DESC LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT v.*, rev.`full_name` AS `reviewer_name`
             FROM `verifications` v
             LEFT JOIN `users` rev ON v.`reviewed_by` = rev.`id`
             WHERE v.`user_id` = :uid
             ORDER BY v.`id` DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function reviewHistoryByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT h.*, rev.`full_name` AS `reviewer_name`
             FROM `kyc_review_history` h
             LEFT JOIN `users` rev ON h.`reviewed_by` = rev.`id`
             WHERE h.`user_id` = :uid
             ORDER BY h.`id` DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT v.*, u.`full_name`, u.`email`, p.`display_name`, p.`username`,
                    rev.`full_name` AS `reviewer_name`
             FROM `verifications` v
             JOIN `users` u ON v.`user_id` = u.`id`
             LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
             LEFT JOIN `users` rev ON v.`reviewed_by` = rev.`id`
             WHERE v.`id` = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string, string> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listForAdmin(array $filters = []): array
    {
        $sql = "SELECT v.*, u.`full_name`, u.`email`, p.`display_name`
                FROM `verifications` v
                JOIN `users` u ON v.`user_id` = u.`id`
                LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND v.`status` = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $sql .= " AND (u.`full_name` LIKE :q1 OR u.`email` LIKE :q2 OR p.`display_name` LIKE :q3)";
            $like = '%' . $filters['q'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql .= " ORDER BY FIELD(v.`status`, 'pending_review', 'reupload_required', 'rejected', 'approved'), v.`id` DESC LIMIT 100";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countPending(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `verifications` WHERE `status` = 'pending_review'"
        )->fetchColumn();
    }
}
