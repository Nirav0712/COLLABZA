<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Manages user-submitted custom service requests and Superadmin/Admin approval into canonical subcategories.
 */
final class CustomServiceRequestService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    public function submitRequest(
        int $requesterId,
        string $requesterRole,
        int $parentCategoryId,
        string $requestedName,
        string $description = ''
    ): int {
        if ($requesterId <= 0 || !in_array($requesterRole, ['creator', 'brand'], true)) {
            throw new RuntimeException('Only active creators or brands may submit service requests.');
        }

        $cleanName = Sanitizer::cleanText($requestedName, 120);
        if (mb_strlen($cleanName, 'UTF-8') < 2) {
            throw new RuntimeException('Requested service name must be at least 2 characters.');
        }

        $cleanDesc = Sanitizer::cleanText($description, 500);
        foreach ([$cleanName, $cleanDesc] as $txt) {
            if ($txt !== '') {
                $priv = PrivacyFilterService::inspect($txt);
                if (!$priv['clean']) {
                    throw new RuntimeException((string) $priv['reason']);
                }
            }
        }

        $catChk = $this->pdo->prepare("SELECT `id`, `name` FROM `categories` WHERE `id` = :id AND `is_active` = 1 LIMIT 1");
        $catChk->execute([':id' => $parentCategoryId]);
        $parentCat = $catChk->fetch();
        if (!$parentCat) {
            throw new RuntimeException('Please select an active parent category.');
        }

        $slug = Sanitizer::slug($cleanName);
        if ($slug === '' || ($slug === 'item' && !preg_match('/^item$/i', $cleanName))) {
            throw new RuntimeException('Service name must contain valid letters or numbers.');
        }

        $existingSub = $this->pdo->prepare(
            "SELECT `id`, `name`, `is_active`
             FROM `subcategories`
             WHERE `category_id` = :cid AND (LOWER(`name`) = LOWER(:n) OR `slug` = :s)
             LIMIT 1"
        );
        $existingSub->execute([':cid' => $parentCategoryId, ':n' => $cleanName, ':s' => $slug]);
        if ($foundSub = $existingSub->fetch()) {
            if ((int) $foundSub['is_active'] === 1) {
                throw new RuntimeException('This service already exists under "' . $parentCat['name'] . '" as "' . $foundSub['name'] . '". You can select it directly.');
            }
            throw new RuntimeException('A matching service is currently inactive under "' . $parentCat['name'] . '".');
        }

        $dupPending = $this->pdo->prepare(
            "SELECT `id`
             FROM `custom_service_requests`
             WHERE `parent_category_id` = :cid AND `normalized_slug` = :s AND `status` = 'pending'
             LIMIT 1"
        );
        $dupPending->execute([':cid' => $parentCategoryId, ':s' => $slug]);
        if ($dupPending->fetchColumn()) {
            throw new RuntimeException('A pending request for this service under "' . $parentCat['name'] . '" is already awaiting review.');
        }

        $this->pdo->prepare(
            "INSERT INTO `custom_service_requests`
             (`requester_id`, `requester_role`, `parent_category_id`, `requested_name`, `normalized_slug`, `description`, `status`)
             VALUES (:uid, :role, :cid, :name, :slug, :desc, 'pending')"
        )->execute([
            ':uid' => $requesterId,
            ':role' => $requesterRole,
            ':cid' => $parentCategoryId,
            ':name' => $cleanName,
            ':slug' => $slug,
            ':desc' => $cleanDesc !== '' ? $cleanDesc : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(int $userId, int $limit = 20): array
    {
        if (!$this->tableExists()) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            "SELECT r.*, c.`name` AS `parent_category_name`, sc.`name` AS `approved_subcategory_name`
             FROM `custom_service_requests` r
             INNER JOIN `categories` c ON c.`id` = r.`parent_category_id`
             LEFT JOIN `subcategories` sc ON sc.`id` = r.`approved_subcategory_id`
             WHERE r.`requester_id` = :uid
             ORDER BY r.`created_at` DESC, r.`id` DESC
             LIMIT " . max(1, min(50, $limit))
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForAdmin(string $status = 'pending', string $search = '', int $limit = 100): array
    {
        if (!$this->tableExists()) {
            return [];
        }
        $where = [];
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where[] = "r.`status` = :st";
            $params[':st'] = $status;
        }
        $q = trim($search);
        if ($q !== '') {
            $where[] = "(r.`requested_name` LIKE :q1 OR c.`name` LIKE :q2 OR p.`display_name` LIKE :q3)";
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql = "SELECT r.*,
                       c.`name` AS `parent_category_name`,
                       COALESCE(p.`display_name`, u.`full_name`) AS `requester_name`,
                       p.`username` AS `requester_username`,
                       sc.`name` AS `approved_subcategory_name`,
                       rev.`full_name` AS `reviewer_name`
                FROM `custom_service_requests` r
                INNER JOIN `categories` c ON c.`id` = r.`parent_category_id`
                INNER JOIN `users` u ON u.`id` = r.`requester_id`
                LEFT JOIN `profiles` p ON p.`user_id` = r.`requester_id`
                LEFT JOIN `subcategories` sc ON sc.`id` = r.`approved_subcategory_id`
                LEFT JOIN `users` rev ON rev.`id` = r.`reviewed_by`";
        if ($where !== []) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY FIELD(r.`status`, 'pending', 'approved', 'rejected'), r.`created_at` DESC LIMIT " . max(1, min(200, $limit));

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function pendingCount(): int
    {
        if (!$this->tableExists()) {
            return 0;
        }
        return (int) $this->pdo->query("SELECT COUNT(*) FROM `custom_service_requests` WHERE `status` = 'pending'")->fetchColumn();
    }

    private function tableExists(): bool
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `information_schema`.`TABLES`
             WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'custom_service_requests'"
        )->fetchColumn() > 0;
    }

    public function approve(
        int $adminId,
        int $requestId,
        ?string $finalName = null,
        ?int $parentCategoryId = null,
        int $sortOrder = 0,
        string $notes = '',
        ?string $ip = null
    ): int {
        $stmt = $this->pdo->prepare("SELECT * FROM `custom_service_requests` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $requestId]);
        $req = $stmt->fetch();
        if (!$req) {
            throw new RuntimeException('Custom service request not found.');
        }
        if ((string) $req['status'] !== 'pending') {
            throw new RuntimeException('This request has already been reviewed.');
        }

        $targetCatId = $parentCategoryId !== null && $parentCategoryId > 0
            ? $parentCategoryId
            : (int) $req['parent_category_id'];
        $cleanName = Sanitizer::cleanText($finalName !== null && trim($finalName) !== '' ? $finalName : (string) $req['requested_name'], 120);
        if ($cleanName === '') {
            throw new RuntimeException('Subcategory name cannot be empty.');
        }
        $slug = Sanitizer::slug($cleanName);

        $catChk = $this->pdo->prepare("SELECT `id`, `name` FROM `categories` WHERE `id` = :id LIMIT 1");
        $catChk->execute([':id' => $targetCatId]);
        $catRow = $catChk->fetch();
        if (!$catRow) {
            throw new RuntimeException('Selected parent category does not exist.');
        }

        Database::setInstance($this->pdo);
        $subId = Database::transaction(function (PDO $db) use ($adminId, $requestId, $req, $targetCatId, $cleanName, $slug, $sortOrder, $notes): int {
            $dup = $db->prepare(
                "SELECT `id` FROM `subcategories`
                 WHERE `category_id` = :cid AND (LOWER(`name`) = LOWER(:n) OR `slug` = :s)
                 LIMIT 1"
            );
            $dup->execute([':cid' => $targetCatId, ':n' => $cleanName, ':s' => $slug]);
            $existingSubId = (int) $dup->fetchColumn();

            if ($existingSubId > 0) {
                $db->prepare("UPDATE `subcategories` SET `is_active` = 1 WHERE `id` = :id")->execute([':id' => $existingSubId]);
                $createdSubId = $existingSubId;
            } else {
                $db->prepare(
                    "INSERT INTO `subcategories` (`category_id`, `name`, `slug`, `sort_order`, `is_active`)
                     VALUES (:cid, :n, :s, :o, 1)"
                )->execute([
                    ':cid' => $targetCatId,
                    ':n' => $cleanName,
                    ':s' => $slug,
                    ':o' => $sortOrder,
                ]);
                $createdSubId = (int) $db->lastInsertId();
            }

            $db->prepare(
                "UPDATE `custom_service_requests`
                 SET `status` = 'approved',
                     `parent_category_id` = :cid,
                     `approved_subcategory_id` = :sid,
                     `reviewed_by` = :aid,
                     `reviewed_at` = NOW(),
                     `review_notes` = :notes
                 WHERE `id` = :id"
            )->execute([
                ':cid' => $targetCatId,
                ':sid' => $createdSubId,
                ':aid' => $adminId,
                ':notes' => Sanitizer::cleanText($notes, 500) ?: 'Approved and added to standard catalog',
                ':id' => $requestId,
            ]);

            return $createdSubId;
        });

        (new NotificationService($this->pdo))->send(
            (int) $req['requester_id'],
            'custom_service_approved',
            'Custom Service Approved',
            "Your requested service '{$cleanName}' was approved under {$catRow['name']} and is now selectable.",
            (string) $req['requester_role'] === 'brand' ? '/brand/requirements/create' : '/creator/profile',
            $requestId
        );

        $this->logs->record(
            $adminId,
            'custom_service.approved',
            'custom_service_request',
            $requestId,
            ['category_id' => $targetCatId, 'subcategory_id' => $subId, 'name' => $cleanName],
            $ip,
            'categories',
            'Approved custom service request into standard subcategory'
        );

        return $subId;
    }

    public function reject(int $adminId, int $requestId, string $reason, ?string $ip = null): void
    {
        $cleanReason = Sanitizer::cleanText($reason, 500);
        if (mb_strlen($cleanReason, 'UTF-8') < 4) {
            throw new RuntimeException('A clear rejection reason (at least 4 characters) is required.');
        }

        $stmt = $this->pdo->prepare("SELECT * FROM `custom_service_requests` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $requestId]);
        $req = $stmt->fetch();
        if (!$req) {
            throw new RuntimeException('Custom service request not found.');
        }
        if ((string) $req['status'] !== 'pending') {
            throw new RuntimeException('This request has already been reviewed.');
        }

        $this->pdo->prepare(
            "UPDATE `custom_service_requests`
             SET `status` = 'rejected',
                 `reviewed_by` = :aid,
                 `reviewed_at` = NOW(),
                 `review_notes` = :reason
             WHERE `id` = :id"
        )->execute([
            ':aid' => $adminId,
            ':reason' => $cleanReason,
            ':id' => $requestId,
        ]);

        (new NotificationService($this->pdo))->send(
            (int) $req['requester_id'],
            'custom_service_rejected',
            'Custom Service Request Declined',
            "Your service request '{$req['requested_name']}' was not added: {$cleanReason}",
            (string) $req['requester_role'] === 'brand' ? '/brand/requirements/create' : '/creator/profile',
            $requestId
        );

        $this->logs->record(
            $adminId,
            'custom_service.rejected',
            'custom_service_request',
            $requestId,
            ['requested_name' => $req['requested_name'], 'reason' => $cleanReason],
            $ip,
            'categories',
            'Rejected custom service request'
        );
    }
}
