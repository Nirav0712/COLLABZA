<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Participant-scoped conversation & message queries (no private contact leakage).
 */
final class ConversationModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, r.`title` AS `requirement_title`, r.`status` AS `requirement_status`,
                    q.`status` AS `quotation_status`, q.`proposed_price`,
                    bp.`display_name` AS `brand_name`, cp.`display_name` AS `creator_name`,
                    (SELECT m.`body` FROM `messages` m WHERE m.`conversation_id` = c.`id` ORDER BY m.`id` DESC LIMIT 1) AS `last_message`,
                    (SELECT COUNT(*) FROM `messages` um WHERE um.`conversation_id` = c.`id` AND um.`sender_id` != :u_cnt AND um.`is_read` = 0) AS `unread_count`
             FROM `conversations` c
             LEFT JOIN `requirements` r ON c.`requirement_id` = r.`id`
             LEFT JOIN `quotations` q ON c.`quotation_id` = q.`id`
             LEFT JOIN `profiles` bp ON bp.`user_id` = c.`brand_id`
             LEFT JOIN `profiles` cp ON cp.`user_id` = c.`creator_id`
             WHERE c.`brand_id` = :u_b OR c.`creator_id` = :u_c
             ORDER BY COALESCE(c.`last_message_at`, c.`created_at`) DESC, c.`id` DESC"
        );
        $stmt->execute([':u_cnt' => $userId, ':u_b' => $userId, ':u_c' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForParticipant(int $convId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, r.`title` AS `requirement_title`, r.`status` AS `requirement_status`,
                    q.`proposal_title`, q.`proposed_price`, q.`status` AS `quotation_status`,
                    bp.`display_name` AS `brand_name`, cp.`display_name` AS `creator_name`
             FROM `conversations` c
             LEFT JOIN `requirements` r ON c.`requirement_id` = r.`id`
             LEFT JOIN `quotations` q ON c.`quotation_id` = q.`id`
             LEFT JOIN `profiles` bp ON bp.`user_id` = c.`brand_id`
             LEFT JOIN `profiles` cp ON cp.`user_id` = c.`creator_id`
             WHERE c.`id` = :cid AND (c.`brand_id` = :u_b OR c.`creator_id` = :u_c)
             LIMIT 1"
        );
        $stmt->execute([':cid' => $convId, ':u_b' => $userId, ':u_c' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function messagesPaginated(int $convId, int $page = 1, int $perPage = 30): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));
        $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `messages` WHERE `conversation_id` = :cid");
        $cntStmt->execute([':cid' => $convId]);
        $total = (int) $cntStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            "SELECT m.*, p.`display_name` AS `sender_name`
             FROM `messages` m
             LEFT JOIN `profiles` p ON p.`user_id` = m.`sender_id`
             WHERE m.`conversation_id` = :cid
             ORDER BY m.`id` ASC
             LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':cid', $convId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function markRead(int $convId, int $readerId): void
    {
        $this->pdo->prepare(
            "UPDATE `messages` SET `is_read` = 1, `read_at` = NOW()
             WHERE `conversation_id` = :cid AND `sender_id` != :uid AND `is_read` = 0"
        )->execute([':cid' => $convId, ':uid' => $readerId]);
    }
}
