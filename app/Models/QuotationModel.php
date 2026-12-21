<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Creator quotations & immutable revision versions (privacy-safe).
 */
final class QuotationModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT q.*, r.`brand_id`, r.`title` AS `requirement_title`, r.`status` AS `requirement_status`,
                    p.`display_name` AS `creator_name`, p.`username` AS `creator_username`, p.`is_verified` AS `creator_verified`,
                    c.`id` AS `conversation_id`, c.`creator_started`
             FROM `quotations` q
             JOIN `requirements` r ON q.`requirement_id` = r.`id`
             JOIN `profiles` p ON p.`user_id` = q.`creator_id`
             LEFT JOIN `conversations` c ON c.`quotation_id` = q.`id`
             WHERE q.`id` = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByRequirementAndCreator(int $reqId, int $creatorId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT q.*, c.`id` AS `conversation_id`, c.`creator_started`
             FROM `quotations` q
             LEFT JOIN `conversations` c ON c.`quotation_id` = q.`id`
             WHERE q.`requirement_id` = :rid AND q.`creator_id` = :cid
             LIMIT 1"
        );
        $stmt->execute([':rid' => $reqId, ':cid' => $creatorId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Fetch all quotations on a brand's requirement (no creator mobile/email exposed).
     *
     * @return array<int, array<string, mixed>>
     */
    public function forRequirementBrand(int $reqId, int $brandId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT q.*, p.`display_name` AS `creator_name`, p.`username` AS `creator_username`,
                    p.`is_verified` AS `creator_verified`, p.`account_type` AS `creator_type`,
                    lci.`name` AS `creator_city`,
                    c.`id` AS `conversation_id`, c.`creator_started`
             FROM `quotations` q
             JOIN `requirements` r ON q.`requirement_id` = r.`id`
             JOIN `profiles` p ON p.`user_id` = q.`creator_id`
             LEFT JOIN `locations` lci ON p.`city_id` = lci.`id`
             LEFT JOIN `conversations` c ON c.`quotation_id` = q.`id`
             WHERE q.`requirement_id` = :rid AND r.`brand_id` = :bid
             ORDER BY FIELD(q.`status`, 'accepted', 'shortlisted', 'submitted', 'viewed', 'rejected', 'withdrawn', 'expired'), q.`created_at` DESC"
        );
        $stmt->execute([':rid' => $reqId, ':bid' => $brandId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forCreator(int $creatorId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT q.*, r.`title` AS `requirement_title`, r.`status` AS `requirement_status`,
                    bp.`display_name` AS `brand_name`, c.`id` AS `conversation_id`, c.`creator_started`
             FROM `quotations` q
             JOIN `requirements` r ON q.`requirement_id` = r.`id`
             LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             LEFT JOIN `conversations` c ON c.`quotation_id` = q.`id`
             WHERE q.`creator_id` = :cid
             ORDER BY q.`updated_at` DESC, q.`id` DESC"
        );
        $stmt->execute([':cid' => $creatorId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function versions(int $quotationId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `quotation_versions` WHERE `quotation_id` = :qid ORDER BY `version_no` DESC"
        );
        $stmt->execute([':qid' => $quotationId]);
        return $stmt->fetchAll();
    }
}
