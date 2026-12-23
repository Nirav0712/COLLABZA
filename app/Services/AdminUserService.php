<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use App\Models\SocialLinkModel;
use PDO;
use RuntimeException;

/**
 * Privacy-safe User, Brand & Creator directory governance and status transitions.
 */
final class AdminUserService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed>|null $actor
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function listUsers(array $filters = [], int $page = 1, int $perPage = 25, ?array $actor = null): array
    {
        $where = ['1=1'];
        $params = [];

        if ($actor !== null) {
            $ctx = (new TerritoryScopeService($this->pdo))->contextForUser($actor);
            if (!$ctx['is_global']) {
                if ($ctx['partner_status'] !== 'active' || $ctx['partner_id'] === null) {
                    return ['items' => [], 'total' => 0];
                }
                $where[] = "(u.`role` IN ('brand','creator') AND EXISTS (SELECT 1 FROM `partner_user_assignments` pua WHERE pua.`user_id` = u.`id` AND pua.`partner_id` = :scope_pid))";
                $params[':scope_pid'] = (int) $ctx['partner_id'];
            }
        }

        if (!empty($filters['role'])) {
            $where[] = 'u.`role` = :role';
            $params[':role'] = (string) $filters['role'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.`status` = :status';
            $params[':status'] = (string) $filters['status'];
        }
        if (!empty($filters['search'])) {
            $q = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(u.`full_name` LIKE :q1 OR u.`email` LIKE :q2 OR p.`display_name` LIKE :q3 OR p.`mobile_number` LIKE :q4)';
            $params[':q1'] = $q;
            $params[':q2'] = $q;
            $params[':q3'] = $q;
            $params[':q4'] = $q;
        }
        if (!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters['date_from'])) {
            $where[] = 'u.`created_at` >= :dfrom';
            $params[':dfrom'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters['date_to'])) {
            $where[] = 'u.`created_at` <= :dto';
            $params[':dto'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);
        $cnt = $this->pdo->prepare("SELECT COUNT(*) FROM `users` u LEFT JOIN `profiles` p ON p.`user_id` = u.`id` WHERE {$whereSql}");
        $cnt->execute($params);
        $total = (int) $cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare(
            "SELECT u.`id`, u.`uuid`, u.`full_name`, u.`email`, u.`role`, u.`status`, u.`created_at`, u.`last_login_at`,
                    p.`display_name`, p.`username`, p.`is_verified`, p.`avg_rating`, p.`total_reviews`,
                    c.`name` AS `category_name`, loc_c.`name` AS `city_name`,
                    (SELECT m.`status` FROM `memberships` m WHERE m.`user_id` = u.`id` ORDER BY m.`id` DESC LIMIT 1) AS `membership_status`,
                    (SELECT v.`status` FROM `verifications` v WHERE v.`user_id` = u.`id` ORDER BY v.`id` DESC LIMIT 1) AS `kyc_status`,
                    CASE WHEN p.`mobile_number` IS NULL OR p.`mobile_number` = '' THEN NULL
                         ELSE CONCAT('******', RIGHT(p.`mobile_number`, 4)) END AS `masked_mobile`
             FROM `users` u
             LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
             LEFT JOIN `categories` c ON c.`id` = p.`category_id`
             LEFT JOIN `locations` loc_c ON loc_c.`id` = p.`city_id`
             WHERE {$whereSql}
             ORDER BY u.`created_at` DESC, u.`id` DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll() ?: [], 'total' => $total];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function userDetail(int $userId, ?array $actor = null): ?array
    {
        if ($actor !== null && !(new TerritoryScopeService($this->pdo))->canAccessUser($actor, $userId)) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT u.`id`, u.`uuid`, u.`full_name`, u.`email`, u.`role`, u.`admin_role_id`, u.`status`, u.`email_verified_at`, u.`last_login_at`, u.`created_at`,
                    p.`display_name`, p.`username`, p.`account_type`, p.`bio`, p.`is_verified`, p.`avg_rating`, p.`total_reviews`,
                    c.`name` AS `category_name`, loc_c.`name` AS `city_name`,
                    CASE WHEN p.`mobile_number` IS NULL OR p.`mobile_number` = '' THEN NULL
                         ELSE CONCAT('******', RIGHT(p.`mobile_number`, 4)) END AS `masked_mobile`
             FROM `users` u
             LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
             LEFT JOIN `categories` c ON c.`id` = p.`category_id`
             LEFT JOIN `locations` loc_c ON loc_c.`id` = p.`city_id`
             WHERE u.`id` = :id LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $memberships = $this->pdo->prepare("SELECT * FROM `memberships` WHERE `user_id` = :uid ORDER BY `id` DESC LIMIT 10");
        $memberships->execute([':uid' => $userId]);
        $kyc = $this->pdo->prepare("SELECT `id`, `document_type`, `status`, `rejection_reason`, `submitted_at`, `reviewed_at` FROM `verifications` WHERE `user_id` = :uid ORDER BY `id` DESC LIMIT 5");
        $kyc->execute([':uid' => $userId]);

        $user['memberships'] = $memberships->fetchAll() ?: [];
        $user['kyc_records'] = $kyc->fetchAll() ?: [];
        $user['social_links'] = (new SocialLinkModel($this->pdo))->listByOwner($userId);
        return $user;
    }

    public function updateStatus(int $actorId, string $actorRole, int $targetUserId, string $newStatus, string $reason, ?string $ip = null): void
    {
        if (!in_array($newStatus, ['active', 'suspended', 'pending', 'deactivated'], true)) {
            throw new RuntimeException('Invalid target account status.');
        }
        $cleanReason = Sanitizer::cleanText($reason, 255);
        if (mb_strlen($cleanReason) < 3) {
            throw new RuntimeException('A reason (at least 3 characters) is required for status changes.');
        }

        $stmt = $this->pdo->prepare("SELECT `id`, `role`, `status` FROM `users` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $targetUserId]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new RuntimeException('User account not found.');
        }

        if ((string) $target['role'] === 'superadmin') {
            if ($actorRole !== 'superadmin') {
                throw new RuntimeException('Only a Superadmin can change a Superadmin status.');
            }
            if ($newStatus !== 'active') {
                (new AdminRbacService($this->pdo))->ensureNotLastActiveSuperadmin($targetUserId);
            }
        }

        $this->pdo->prepare("UPDATE `users` SET `status` = :st WHERE `id` = :id")
            ->execute([':st' => $newStatus, ':id' => $targetUserId]);

        $this->logs->record($actorId, 'user.status_changed', 'user', $targetUserId, [
            'previous_status' => $target['status'],
            'new_status' => $newStatus,
            'target_role' => $target['role'],
        ], $ip, 'users', $cleanReason);
    }
}
