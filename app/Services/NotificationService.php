<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Internal in-app notification service with idempotent deduplication support.
 */
final class NotificationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function send(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $linkUrl = null,
        int $dedupMinutes = 0
    ): void {
        if ($dedupMinutes > 0) {
            $check = $this->pdo->prepare(
                "SELECT `id` FROM `notifications`
                 WHERE `user_id` = :uid AND `type` = :type AND `title` = :title
                   AND `created_at` >= DATE_SUB(NOW(), INTERVAL :mins MINUTE)
                 LIMIT 1"
            );
            $check->bindValue(':uid', $userId, PDO::PARAM_INT);
            $check->bindValue(':type', $type);
            $check->bindValue(':title', $title);
            $check->bindValue(':mins', $dedupMinutes, PDO::PARAM_INT);
            $check->execute();
            if ($check->fetchColumn()) {
                return;
            }
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO `notifications` (`user_id`, `type`, `title`, `message`, `link_url`)
             VALUES (:uid, :type, :title, :message, :link_url)"
        );
        $stmt->execute([
            ':uid' => $userId,
            ':type' => $type,
            ':title' => $title,
            ':message' => $message,
            ':link_url' => $linkUrl,
        ]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `notifications` WHERE `user_id` = :uid AND `is_read` = 0");
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentForUser(int $userId, int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `notifications` WHERE `user_id` = :uid ORDER BY `created_at` DESC, `id` DESC LIMIT :lim"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, unread: int, page: int, pages: int}
     */
    public function listForUser(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(50, $perPage));
        $where = "`user_id` = :uid" . ($filter === 'unread' ? " AND `is_read` = 0" : "");

        $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `notifications` WHERE {$where}");
        $cntStmt->execute([':uid' => $userId]);
        $total = (int) $cntStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            "SELECT * FROM `notifications` WHERE {$where} ORDER BY `created_at` DESC, `id` DESC LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'unread' => $this->unreadCount($userId),
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `notifications` SET `is_read` = 1, `read_at` = COALESCE(`read_at`, NOW())
             WHERE `id` = :id AND `user_id` = :uid"
        );
        $stmt->execute([':id' => $notificationId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllRead(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `notifications` SET `is_read` = 1, `read_at` = COALESCE(`read_at`, NOW())
             WHERE `user_id` = :uid AND `is_read` = 0"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->rowCount();
    }

    public function deleteForUser(int $notificationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM `notifications` WHERE `id` = :id AND `user_id` = :uid");
        $stmt->execute([':id' => $notificationId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function adminOverview(): array
    {
        $total = (int) $this->pdo->query("SELECT COUNT(*) FROM `notifications`")->fetchColumn();
        $unread = (int) $this->pdo->query("SELECT COUNT(*) FROM `notifications` WHERE `is_read` = 0")->fetchColumn();
        $byType = $this->pdo->query(
            "SELECT `type`, COUNT(*) AS `cnt` FROM `notifications` GROUP BY `type` ORDER BY `cnt` DESC LIMIT 10"
        )->fetchAll();

        return ['total' => $total, 'unread' => $unread, 'by_type' => $byType];
    }
}
