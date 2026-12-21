<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use PDO;

/**
 * Manual payment submission and admin review queries.
 */
final class PaymentModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createSubmission(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `payments`
             (`user_id`, `package_id`, `amount`, `package_price_snapshot`, `validity_days_snapshot`,
              `currency`, `payment_method`, `transaction_reference`, `payment_date`,
              `proof_note`, `proof_file_path`, `is_renewal`, `status`)
             VALUES
             (:user_id, :package_id, :amount, :price_snapshot, :validity_snapshot,
              :currency, :payment_method, :txn_ref, :payment_date,
              :proof_note, :proof_file_path, :is_renewal, 'pending')"
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':package_id' => (int) $data['package_id'],
            ':amount' => number_format((float) $data['amount'], 2, '.', ''),
            ':price_snapshot' => number_format((float) $data['package_price_snapshot'], 2, '.', ''),
            ':validity_snapshot' => (int) $data['validity_days_snapshot'],
            ':currency' => (string) ($data['currency'] ?? 'INR'),
            ':payment_method' => (string) $data['payment_method'],
            ':txn_ref' => Sanitizer::cleanString((string) $data['transaction_reference']),
            ':payment_date' => (string) $data['payment_date'],
            ':proof_note' => !empty($data['proof_note']) ? Sanitizer::cleanString((string) $data['proof_note']) : null,
            ':proof_file_path' => $data['proof_file_path'] ?? null,
            ':is_renewal' => !empty($data['is_renewal']) ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT pay.*, mp.`name` AS `package_name`
             FROM `payments` pay
             JOIN `membership_packages` mp ON pay.`package_id` = mp.`id`
             WHERE pay.`user_id` = :uid
             ORDER BY pay.`created_at` DESC, pay.`id` DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function hasPendingForUser(int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `id` FROM `payments` WHERE `user_id` = :uid AND `status` IN ('pending', 'under_review') LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT pay.*, mp.`name` AS `package_name`, mp.`rank_slab`,
                    u.`full_name`, u.`email`, p.`display_name`, p.`username`,
                    rev.`full_name` AS `reviewer_name`
             FROM `payments` pay
             JOIN `membership_packages` mp ON pay.`package_id` = mp.`id`
             JOIN `users` u ON pay.`user_id` = u.`id`
             LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
             LEFT JOIN `users` rev ON pay.`reviewed_by` = rev.`id`
             WHERE pay.`id` = :id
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
        $sql = "SELECT pay.*, mp.`name` AS `package_name`,
                       u.`full_name`, u.`email`, p.`display_name`
                FROM `payments` pay
                JOIN `membership_packages` mp ON pay.`package_id` = mp.`id`
                JOIN `users` u ON pay.`user_id` = u.`id`
                LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND pay.`status` = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $sql .= " AND (u.`full_name` LIKE :q1 OR u.`email` LIKE :q2 OR p.`display_name` LIKE :q3 OR pay.`transaction_reference` LIKE :q4)";
            $like = '%' . $filters['q'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        if (!empty($filters['date_from'])) {
            $sql .= " AND pay.`payment_date` >= :df";
            $params[':df'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND pay.`payment_date` <= :dt";
            $params[':dt'] = $filters['date_to'];
        }

        $sql .= " ORDER BY FIELD(pay.`status`, 'pending', 'under_review', 'approved', 'rejected'), pay.`created_at` DESC LIMIT 100";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countPending(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `payments` WHERE `status` IN ('pending', 'under_review')"
        )->fetchColumn();
    }
}
