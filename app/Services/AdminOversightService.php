<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use App\Models\FollowerModel;
use PDO;
use RuntimeException;

/**
 * Privacy-respecting admin oversight for Quotations, Conversations (metadata + reports only),
 * Followers, and Notifications.
 */
final class AdminOversightService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listQuotations(string $status = '', int $limit = 100): array
    {
        $where = ['1=1'];
        $params = [];
        if ($status !== '') {
            $where[] = 'q.`status` = :status';
            $params[':status'] = $status;
        }
        $stmt = $this->pdo->prepare(
            "SELECT q.`id`, q.`requirement_id`, r.`brand_id`, q.`creator_id`, q.`proposal_title`, q.`proposed_price`,
                    q.`currency`, q.`status`, q.`version_no`, q.`created_at`, q.`completed_at`,
                    r.`title` AS `requirement_title`,
                    COALESCE(pb.`display_name`, ub.`full_name`) AS `brand_name`,
                    COALESCE(pc.`display_name`, uc.`full_name`) AS `creator_name`
             FROM `quotations` q
             INNER JOIN `requirements` r ON r.`id` = q.`requirement_id`
             INNER JOIN `users` ub ON ub.`id` = r.`brand_id`
             LEFT JOIN `profiles` pb ON pb.`user_id` = ub.`id`
             INNER JOIN `users` uc ON uc.`id` = q.`creator_id`
             LEFT JOIN `profiles` pc ON pc.`user_id` = uc.`id`
             WHERE " . implode(' AND ', $where) . "
             ORDER BY q.`created_at` DESC
             LIMIT " . max(1, min(200, $limit))
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Metadata-only conversation oversight (never returns message bodies or participant mobile numbers).
     *
     * @return array{conversations: array<int, array<string, mixed>>, reports: array<int, array<string, mixed>>}
     */
    public function listConversationsMetadata(int $limit = 100): array
    {
        $convs = $this->pdo->query(
            "SELECT c.`id`, c.`requirement_id`, c.`brand_id`, c.`creator_id`, c.`quotation_id`, c.`status`,
                    c.`creator_started`, c.`last_message_at`, c.`created_at`,
                    r.`title` AS `requirement_title`,
                    COALESCE(pb.`display_name`, ub.`full_name`) AS `brand_name`,
                    COALESCE(pc.`display_name`, uc.`full_name`) AS `creator_name`,
                    (SELECT COUNT(*) FROM `messages` m WHERE m.`conversation_id` = c.`id`) AS `message_count`,
                    (SELECT COUNT(*) FROM `messages` m WHERE m.`conversation_id` = c.`id` AND m.`is_read` = 0) AS `unread_count`
             FROM `conversations` c
             INNER JOIN `requirements` r ON r.`id` = c.`requirement_id`
             INNER JOIN `users` ub ON ub.`id` = c.`brand_id`
             LEFT JOIN `profiles` pb ON pb.`user_id` = ub.`id`
             INNER JOIN `users` uc ON uc.`id` = c.`creator_id`
             LEFT JOIN `profiles` pc ON pc.`user_id` = uc.`id`
             ORDER BY COALESCE(c.`last_message_at`, c.`created_at`) DESC
             LIMIT " . max(1, min(200, $limit))
        )->fetchAll() ?: [];

        $reports = $this->pdo->query(
            "SELECT cr.`id`, cr.`conversation_id`, cr.`reporter_id`, cr.`reason`, cr.`details`, cr.`status`, cr.`admin_notes`, cr.`resolved_at`, cr.`created_at`,
                    u.`full_name` AS `reporter_name`
             FROM `conversation_reports` cr
             INNER JOIN `users` u ON u.`id` = cr.`reporter_id`
             ORDER BY FIELD(cr.`status`, 'open', 'under_review', 'resolved', 'dismissed'), cr.`created_at` DESC
             LIMIT 100"
        )->fetchAll() ?: [];

        return ['conversations' => $convs, 'reports' => $reports];
    }

    public function resolveConversationReport(int $adminId, int $reportId, string $status, string $notes, ?string $ip = null): void
    {
        if (!in_array($status, ['under_review', 'resolved', 'dismissed'], true)) {
            throw new RuntimeException('Invalid report status.');
        }
        $cleanNotes = Sanitizer::cleanText($notes, 500);
        if (mb_strlen($cleanNotes) < 3) {
            throw new RuntimeException('Moderation note is required.');
        }

        $stmt = $this->pdo->prepare("SELECT `id`, `status` FROM `conversation_reports` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $reportId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Conversation report not found.');
        }

        $this->pdo->prepare(
            "UPDATE `conversation_reports`
             SET `status` = :st, `admin_notes` = :notes, `resolved_by` = :aid, `resolved_at` = NOW()
             WHERE `id` = :id"
        )->execute([
            ':st' => $status,
            ':notes' => $cleanNotes,
            ':aid' => $adminId,
            ':id' => $reportId,
        ]);

        $this->logs->record($adminId, 'conversation_report.updated', 'conversation_report', $reportId, [
            'previous_status' => $row['status'],
            'new_status' => $status,
        ], $ip, 'conversations', $cleanNotes);
    }

    /**
     * @return array<string, mixed>
     */
    public function followersOverview(): array
    {
        $counts = (new FollowerModel($this->pdo))->adminSummary();
        $recent = $this->pdo->query(
            "SELECT f.`id`, f.`status`, f.`created_at`,
                    COALESCE(p1.`display_name`, u1.`full_name`) AS `follower_name`,
                    COALESCE(p2.`display_name`, u2.`full_name`) AS `following_name`
             FROM `followers` f
             INNER JOIN `users` u1 ON u1.`id` = f.`follower_id`
             LEFT JOIN `profiles` p1 ON p1.`user_id` = u1.`id`
             INNER JOIN `users` u2 ON u2.`id` = f.`following_id`
             LEFT JOIN `profiles` p2 ON p2.`user_id` = u2.`id`
             ORDER BY f.`created_at` DESC
             LIMIT 50"
        )->fetchAll() ?: [];

        return ['counts' => $counts, 'recent' => $recent];
    }

    /**
     * @return array<string, mixed>
     */
    public function notificationsOverview(): array
    {
        $summary = (new NotificationService($this->pdo))->adminOverview();
        $recent = $this->pdo->query(
            "SELECT n.`id`, n.`type`, n.`title`, n.`is_read`, n.`created_at`, u.`full_name` AS `recipient_name`
             FROM `notifications` n
             INNER JOIN `users` u ON u.`id` = n.`user_id`
             ORDER BY n.`created_at` DESC
             LIMIT 50"
        )->fetchAll() ?: [];

        return ['summary' => $summary, 'recent' => $recent];
    }
}
