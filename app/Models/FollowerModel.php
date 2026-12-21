<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Follower relationships, pending requests, counts, and paginated lists.
 */
final class FollowerModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getRelationship(int $followerId, int $followingId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `followers` WHERE `follower_id` = :fid AND `following_id` = :tid LIMIT 1"
        );
        $stmt->execute([':fid' => $followerId, ':tid' => $followingId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array{followers: int, following: int, pending_requests: int}
     */
    public function countsForUser(int $userId): array
    {
        $fStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `followers` WHERE `following_id` = :u AND `status` = 'accepted'");
        $fStmt->execute([':u' => $userId]);
        $followers = (int) $fStmt->fetchColumn();

        $gStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `followers` WHERE `follower_id` = :u AND `status` = 'accepted'");
        $gStmt->execute([':u' => $userId]);
        $following = (int) $gStmt->fetchColumn();

        $pStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `followers` WHERE `following_id` = :u AND `status` = 'pending'");
        $pStmt->execute([':u' => $userId]);
        $pending = (int) $pStmt->fetchColumn();

        return ['followers' => $followers, 'following' => $following, 'pending_requests' => $pending];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function listFollowers(int $userId, int $page = 1, int $perPage = 20): array
    {
        return $this->paginatedList($userId, 'followers', $page, $perPage);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function listFollowing(int $userId, int $page = 1, int $perPage = 20): array
    {
        return $this->paginatedList($userId, 'following', $page, $perPage);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPendingRequests(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT f.`id` AS `follow_id`, f.`created_at` AS `requested_at`,
                    u.`id` AS `user_id`, u.`role`, p.`display_name`, p.`username`, p.`avatar_path`, p.`is_verified`
             FROM `followers` f
             JOIN `users` u ON f.`follower_id` = u.`id`
             JOIN `profiles` p ON p.`user_id` = u.`id`
             WHERE f.`following_id` = :uid AND f.`status` = 'pending' AND u.`status` = 'active'
             ORDER BY f.`created_at` DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, int>
     */
    public function adminSummary(): array
    {
        return [
            'accepted' => (int) $this->pdo->query("SELECT COUNT(*) FROM `followers` WHERE `status` = 'accepted'")->fetchColumn(),
            'pending' => (int) $this->pdo->query("SELECT COUNT(*) FROM `followers` WHERE `status` = 'pending'")->fetchColumn(),
            'rejected' => (int) $this->pdo->query("SELECT COUNT(*) FROM `followers` WHERE `status` = 'rejected'")->fetchColumn(),
            'total_requests' => (int) $this->pdo->query("SELECT COUNT(*) FROM `followers`")->fetchColumn(),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    private function paginatedList(int $userId, string $mode, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(50, $perPage));
        $col = $mode === 'followers' ? 'following_id' : 'follower_id';
        $joinCol = $mode === 'followers' ? 'follower_id' : 'following_id';

        $cntStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `followers` f JOIN `users` u ON f.`{$joinCol}` = u.`id`
             WHERE f.`{$col}` = :uid AND f.`status` = 'accepted' AND u.`status` = 'active'"
        );
        $cntStmt->execute([':uid' => $userId]);
        $total = (int) $cntStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            "SELECT f.`id` AS `follow_id`, f.`created_at` AS `followed_at`,
                    u.`id` AS `user_id`, u.`role`, p.`display_name`, p.`username`, p.`avatar_path`, p.`is_verified`, p.`account_type`
             FROM `followers` f
             JOIN `users` u ON f.`{$joinCol}` = u.`id`
             JOIN `profiles` p ON p.`user_id` = u.`id`
             WHERE f.`{$col}` = :uid AND f.`status` = 'accepted' AND u.`status` = 'active'
             ORDER BY f.`updated_at` DESC
             LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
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
}
