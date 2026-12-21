<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use PDO;

/**
 * Requirement queries for eligibility matching, admin preview, and privacy-safe display.
 */
final class RequirementModel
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
            "SELECT r.*, c.`name` AS `category_name`, sc.`name` AS `subcategory_name`,
                    lc.`name` AS `country_name`, ls.`name` AS `state_name`,
                    lci.`name` AS `city_name`, llo.`name` AS `locality_name`,
                    bp.`display_name` AS `brand_name`, bp.`username` AS `brand_username`
             FROM `requirements` r
             JOIN `categories` c ON r.`category_id` = c.`id`
             LEFT JOIN `subcategories` sc ON r.`subcategory_id` = sc.`id`
             LEFT JOIN `locations` lc ON r.`country_id` = lc.`id`
             LEFT JOIN `locations` ls ON r.`state_id` = ls.`id`
             LEFT JOIN `locations` lci ON r.`city_id` = lci.`id`
             LEFT JOIN `locations` llo ON r.`locality_id` = llo.`id`
             LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             WHERE r.`id` = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentForAdmin(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, c.`name` AS `category_name`, lci.`name` AS `city_name`, llo.`name` AS `locality_name`,
                    bp.`display_name` AS `brand_name`,
                    (SELECT COUNT(*) FROM `lead_distributions` ld WHERE ld.`requirement_id` = r.`id`) AS `distributed_count`
             FROM `requirements` r
             JOIN `categories` c ON r.`category_id` = c.`id`
             LEFT JOIN `locations` lci ON r.`city_id` = lci.`id`
             LEFT JOIN `locations` llo ON r.`locality_id` = llo.`id`
             LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             ORDER BY r.`created_at` DESC, r.`id` DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Helper to create a requirement cleanly (primarily for testing / admin seeding).
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $title = mb_substr(Sanitizer::cleanString((string) $data['title']), 0, 200);
        $slug = Sanitizer::slugify($title) . '-' . substr(bin2hex(random_bytes(4)), 0, 8);

        $stmt = $this->pdo->prepare(
            "INSERT INTO `requirements`
             (`brand_id`, `title`, `slug`, `category_id`, `subcategory_id`, `required_professional_type`,
              `country_id`, `state_id`, `city_id`, `locality_id`, `creators_needed`, `budget_min`, `budget_max`,
              `currency`, `description`, `deliverables`, `deadline`, `expires_at`, `status`, `distribution_status`,
              `manual_distribution_allowed`, `published_at`)
             VALUES
             (:bid, :title, :slug, :cat, :subcat, :ptype, :country, :state, :city, :locality, :needed,
              :bmin, :bmax, :curr, :desc, :deliv, :deadline, :expires, :status, :dstatus, :manual, :pub)"
        );
        $stmt->execute([
            ':bid' => (int) $data['brand_id'],
            ':title' => $title,
            ':slug' => $slug,
            ':cat' => (int) $data['category_id'],
            ':subcat' => !empty($data['subcategory_id']) ? (int) $data['subcategory_id'] : null,
            ':ptype' => (string) ($data['required_professional_type'] ?? 'any'),
            ':country' => !empty($data['country_id']) ? (int) $data['country_id'] : null,
            ':state' => !empty($data['state_id']) ? (int) $data['state_id'] : null,
            ':city' => !empty($data['city_id']) ? (int) $data['city_id'] : null,
            ':locality' => !empty($data['locality_id']) ? (int) $data['locality_id'] : null,
            ':needed' => max(1, (int) ($data['creators_needed'] ?? 1)),
            ':bmin' => isset($data['budget_min']) && $data['budget_min'] !== '' ? (float) $data['budget_min'] : null,
            ':bmax' => isset($data['budget_max']) && $data['budget_max'] !== '' ? (float) $data['budget_max'] : null,
            ':curr' => (string) ($data['currency'] ?? 'INR'),
            ':desc' => mb_substr(Sanitizer::cleanString((string) ($data['description'] ?? '')), 0, 4000),
            ':deliv' => !empty($data['deliverables']) ? mb_substr(Sanitizer::cleanString((string) $data['deliverables']), 0, 2000) : null,
            ':deadline' => !empty($data['deadline']) ? (string) $data['deadline'] : null,
            ':expires' => !empty($data['expires_at']) ? (string) $data['expires_at'] : null,
            ':status' => (string) ($data['status'] ?? 'open'),
            ':dstatus' => (string) ($data['distribution_status'] ?? 'pending'),
            ':manual' => isset($data['manual_distribution_allowed']) ? ((int) $data['manual_distribution_allowed'] ? 1 : 0) : 1,
            ':pub' => !empty($data['published_at']) ? (string) $data['published_at'] : date('Y-m-d H:i:s'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forBrand(int $brandId, string $status = 'all', int $limit = 60): array
    {
        $where = ["r.`brand_id` = :bid"];
        $params = [':bid' => $brandId];
        if ($status !== 'all' && $status !== '') {
            $where[] = "r.`status` = :st";
            $params[':st'] = $status;
        }

        $sql = "SELECT r.*, c.`name` AS `category_name`, lci.`name` AS `city_name`, llo.`name` AS `locality_name`,
                       (SELECT COUNT(*) FROM `lead_distributions` ld WHERE ld.`requirement_id` = r.`id`) AS `distributed_count`,
                       (SELECT COUNT(*) FROM `quotations` q WHERE q.`requirement_id` = r.`id` AND q.`status` != 'withdrawn') AS `quotation_count`,
                       (SELECT COUNT(*) FROM `conversations` cv WHERE cv.`requirement_id` = r.`id`) AS `conversation_count`
                FROM `requirements` r
                JOIN `categories` c ON r.`category_id` = c.`id`
                LEFT JOIN `locations` lci ON r.`city_id` = lci.`id`
                LEFT JOIN `locations` llo ON r.`locality_id` = llo.`id`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY r.`created_at` DESC, r.`id` DESC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForBrand(int $id, int $brandId): ?array
    {
        $row = $this->findById($id);
        if ($row === null || (int) $row['brand_id'] !== $brandId) {
            return null;
        }
        return $row;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function adminFilter(array $filters = [], int $limit = 80): array
    {
        $where = ["1=1"];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = "r.`status` = :st";
            $params[':st'] = (string) $filters['status'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = "r.`category_id` = :cid";
            $params[':cid'] = (int) $filters['category_id'];
        }
        if (!empty($filters['city_id'])) {
            $where[] = "r.`city_id` = :city";
            $params[':city'] = (int) $filters['city_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(r.`title` LIKE :q1 OR bp.`display_name` LIKE :q2 OR u.`email` LIKE :q3)";
            $q = '%' . trim((string) $filters['search']) . '%';
            $params[':q1'] = $q;
            $params[':q2'] = $q;
            $params[':q3'] = $q;
        }

        $sql = "SELECT r.*, c.`name` AS `category_name`, lci.`name` AS `city_name`, llo.`name` AS `locality_name`,
                       bp.`display_name` AS `brand_name`, u.`email` AS `brand_email`,
                       (SELECT COUNT(*) FROM `lead_distributions` ld WHERE ld.`requirement_id` = r.`id`) AS `distributed_count`,
                       (SELECT COUNT(*) FROM `quotations` q WHERE q.`requirement_id` = r.`id`) AS `quotation_count`
                FROM `requirements` r
                JOIN `users` u ON r.`brand_id` = u.`id`
                LEFT JOIN `profiles` bp ON bp.`user_id` = u.`id`
                JOIN `categories` c ON r.`category_id` = c.`id`
                LEFT JOIN `locations` lci ON r.`city_id` = lci.`id`
                LEFT JOIN `locations` llo ON r.`locality_id` = llo.`id`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(r.`status`, 'pending_review', 'open', 'in_progress', 'paused', 'draft', 'rejected', 'closed', 'expired', 'cancelled'), r.`created_at` DESC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function attachments(int $requirementId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `requirement_attachments` WHERE `requirement_id` = :rid ORDER BY `id` ASC"
        );
        $stmt->execute([':rid' => $requirementId]);
        return $stmt->fetchAll();
    }

    public function findAttachment(int $attachmentId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `requirement_attachments` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $attachmentId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function moderationLogs(int $requirementId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT rml.*, u.`full_name` AS `admin_name`
             FROM `requirement_moderation_logs` rml
             JOIN `users` u ON rml.`admin_id` = u.`id`
             WHERE rml.`requirement_id` = :rid
             ORDER BY rml.`created_at` DESC, rml.`id` DESC"
        );
        $stmt->execute([':rid' => $requirementId]);
        return $stmt->fetchAll();
    }

    /**
     * Real Phase 07 collaboration analytics.
     *
     * @return array<string, mixed>
     */
    public function collaborationAnalytics(): array
    {
        $reqTotal = (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements`")->fetchColumn();
        $reqPending = (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements` WHERE `status` = 'pending_review'")->fetchColumn();
        $reqActive = (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements` WHERE `status` IN ('open', 'in_progress')")->fetchColumn();
        $reqClosed = (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements` WHERE `status` IN ('closed', 'expired', 'cancelled')")->fetchColumn();

        $qTotal = (int) $this->pdo->query("SELECT COUNT(*) FROM `quotations`")->fetchColumn();
        $qShort = (int) $this->pdo->query("SELECT COUNT(*) FROM `quotations` WHERE `status` = 'shortlisted'")->fetchColumn();
        $qAcc = (int) $this->pdo->query("SELECT COUNT(*) FROM `quotations` WHERE `status` = 'accepted'")->fetchColumn();
        $qRej = (int) $this->pdo->query("SELECT COUNT(*) FROM `quotations` WHERE `status` = 'rejected'")->fetchColumn();

        $cTotal = (int) $this->pdo->query("SELECT COUNT(*) FROM `conversations`")->fetchColumn();
        $cActive = (int) $this->pdo->query("SELECT COUNT(*) FROM `conversations` WHERE `status` = 'active' AND `creator_started` = 1")->fetchColumn();
        $mUnread = (int) $this->pdo->query("SELECT COUNT(*) FROM `messages` WHERE `is_read` = 0")->fetchColumn();

        $convRate = $qTotal > 0 ? round(($qAcc / $qTotal) * 100, 1) : 0.0;

        return [
            'req_total' => $reqTotal,
            'req_pending' => $reqPending,
            'req_active' => $reqActive,
            'req_closed' => $reqClosed,
            'quote_total' => $qTotal,
            'quote_shortlisted' => $qShort,
            'quote_accepted' => $qAcc,
            'quote_rejected' => $qRej,
            'conv_total' => $cTotal,
            'conv_active' => $cActive,
            'messages_unread' => $mUnread,
            'conversion_rate' => $convRate,
        ];
    }
}
