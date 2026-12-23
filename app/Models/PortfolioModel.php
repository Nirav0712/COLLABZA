<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use PDO;

/**
 * Owner-scoped portfolio item management (portfolio_items table).
 */
final class PortfolioModel
{
    /** @var array<string, string> */
    public const WORK_CATEGORIES = [
        'photography' => 'Photography',
        'graphic_design' => 'Graphic Design',
        'video_production' => 'Video Production',
        'social_media_campaigns' => 'Social Media Campaigns',
        'influencer_collaborations' => 'Influencer Collaborations',
        'branding' => 'Branding',
        'other' => 'Other Creative Work',
    ];

    private PDO $pdo;
    /** @var array<string, bool> */
    private array $columnCache = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (array_key_exists($key, $this->columnCache)) {
            return $this->columnCache[$key];
        }
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
             WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t AND `COLUMN_NAME` = :c"
        );
        $stmt->execute([':t' => $table, ':c' => $column]);
        return $this->columnCache[$key] = ((int) $stmt->fetchColumn()) > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByOwner(int $userId, int $limit = 60): array
    {
        $hasSub = $this->hasColumn('portfolio_items', 'subcategory_id');
        $subSelect = $hasSub ? ", sc.`name` AS `subcategory_name`" : ", NULL AS `subcategory_name`";
        $subJoin = $hasSub ? " LEFT JOIN `subcategories` sc ON pi.`subcategory_id` = sc.`id`" : "";
        $stmt = $this->pdo->prepare(
            "SELECT pi.*, c.`name` AS `category_name`{$subSelect}
             FROM `portfolio_items` pi
             LEFT JOIN `categories` c ON pi.`category_id` = c.`id`{$subJoin}
             WHERE pi.`user_id` = :uid
             ORDER BY pi.`is_featured` DESC, pi.`sort_order` ASC, pi.`created_at` DESC
             LIMIT " . max(1, min(100, $limit))
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPublishedForPublic(int $userId, int $limit = 24): array
    {
        $hasSub = $this->hasColumn('portfolio_items', 'subcategory_id');
        $subSelect = $hasSub ? ", sc.`name` AS `subcategory_name`" : ", NULL AS `subcategory_name`";
        $subJoin = $hasSub ? " LEFT JOIN `subcategories` sc ON pi.`subcategory_id` = sc.`id`" : "";
        $stmt = $this->pdo->prepare(
            "SELECT pi.*, c.`name` AS `category_name`{$subSelect}
             FROM `portfolio_items` pi
             LEFT JOIN `categories` c ON pi.`category_id` = c.`id`{$subJoin}
             WHERE pi.`user_id` = :uid AND pi.`is_published` = 1
             ORDER BY pi.`is_featured` DESC, pi.`sort_order` ASC, pi.`created_at` DESC
             LIMIT " . max(1, min(60, $limit))
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOwned(int $itemId, int $ownerUserId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `portfolio_items` WHERE `id` = :id AND `user_id` = :uid LIMIT 1"
        );
        $stmt->execute([':id' => $itemId, ':uid' => $ownerUserId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countPublishedByOwner(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `portfolio_items` WHERE `user_id` = :uid AND `is_published` = 1"
        );
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(int $ownerUserId, array $data): int
    {
        $nextOrder = (int) $this->pdo->query(
            "SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `portfolio_items` WHERE `user_id` = " . (int) $ownerUserId
        )->fetchColumn();

        $hasSub = $this->hasColumn('portfolio_items', 'subcategory_id');
        $hasMeta = $this->hasColumn('portfolio_items', 'metadata_json');

        $cols = [
            '`user_id`', '`title`', '`description`', '`category_id`', '`work_category`',
            '`media_type`', '`image_path`', '`video_url`', '`project_url`', '`sort_order`',
            '`is_featured`', '`is_published`',
        ];
        $vals = [
            ':user_id', ':title', ':description', ':category_id', ':work_category',
            ':media_type', ':image_path', ':video_url', ':project_url', ':sort_order',
            ':is_featured', ':is_published',
        ];
        $params = [
            ':user_id' => $ownerUserId,
            ':title' => Sanitizer::cleanString((string) $data['title']),
            ':description' => !empty($data['description']) ? Sanitizer::cleanString((string) $data['description']) : null,
            ':category_id' => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            ':work_category' => $data['work_category'] ?? 'other',
            ':media_type' => $data['media_type'] ?? 'image',
            ':image_path' => $data['image_path'] ?? null,
            ':video_url' => $data['video_url'] ?? null,
            ':project_url' => $data['project_url'] ?? null,
            ':sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : $nextOrder,
            ':is_featured' => !empty($data['is_featured']) ? 1 : 0,
            ':is_published' => isset($data['is_published']) ? ((int) $data['is_published'] ? 1 : 0) : 1,
        ];
        if ($hasSub) {
            $cols[] = '`subcategory_id`';
            $vals[] = ':subcategory_id';
            $params[':subcategory_id'] = !empty($data['subcategory_id']) ? (int) $data['subcategory_id'] : null;
        }
        if ($hasMeta) {
            $metaJson = null;
            if (!empty($data['metadata']) && is_array($data['metadata'])) {
                $metaJson = json_encode($data['metadata'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            } elseif (!empty($data['metadata_json'])) {
                $metaJson = (string) $data['metadata_json'];
            }
            $cols[] = '`metadata_json`';
            $vals[] = ':metadata_json';
            $params[':metadata_json'] = $metaJson;
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO `portfolio_items` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")"
        );
        $stmt->execute($params);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $data
     */
    public function updateOwned(int $itemId, int $ownerUserId, array $existing, array $data): bool
    {
        $hasSub = $this->hasColumn('portfolio_items', 'subcategory_id');
        $hasMeta = $this->hasColumn('portfolio_items', 'metadata_json');

        $sets = [
            '`title` = :title',
            '`description` = :description',
            '`category_id` = :category_id',
            '`work_category` = :work_category',
            '`media_type` = :media_type',
            '`image_path` = :image_path',
            '`video_url` = :video_url',
            '`project_url` = :project_url',
            '`sort_order` = :sort_order',
            '`is_featured` = :is_featured',
            '`is_published` = :is_published',
            '`updated_at` = NOW()',
        ];
        $params = [
            ':title' => Sanitizer::cleanString((string) $data['title']),
            ':description' => array_key_exists('description', $data)
                ? ($data['description'] !== null && trim((string) $data['description']) !== '' ? Sanitizer::cleanString((string) $data['description']) : null)
                : ($existing['description'] ?? null),
            ':category_id' => array_key_exists('category_id', $data)
                ? (!empty($data['category_id']) ? (int) $data['category_id'] : null)
                : ($existing['category_id'] ?? null),
            ':work_category' => $data['work_category'] ?? ($existing['work_category'] ?? 'other'),
            ':media_type' => $data['media_type'] ?? ($existing['media_type'] ?? 'image'),
            ':image_path' => !empty($data['image_path']) ? (string) $data['image_path'] : ($existing['image_path'] ?? null),
            ':video_url' => array_key_exists('video_url', $data) ? $data['video_url'] : ($existing['video_url'] ?? null),
            ':project_url' => array_key_exists('project_url', $data) ? $data['project_url'] : ($existing['project_url'] ?? null),
            ':sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : (int) ($existing['sort_order'] ?? 0),
            ':is_featured' => !empty($data['is_featured']) ? 1 : 0,
            ':is_published' => !empty($data['is_published']) ? 1 : 0,
            ':id' => $itemId,
            ':uid' => $ownerUserId,
        ];
        if ($hasSub) {
            $sets[] = '`subcategory_id` = :subcategory_id';
            $params[':subcategory_id'] = array_key_exists('subcategory_id', $data)
                ? (!empty($data['subcategory_id']) ? (int) $data['subcategory_id'] : null)
                : ($existing['subcategory_id'] ?? null);
        }
        if ($hasMeta) {
            $metaJson = $existing['metadata_json'] ?? null;
            if (array_key_exists('metadata', $data)) {
                $metaJson = is_array($data['metadata']) && $data['metadata'] !== []
                    ? json_encode($data['metadata'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                    : null;
            }
            $sets[] = '`metadata_json` = :metadata_json';
            $params[':metadata_json'] = $metaJson;
        }

        $stmt = $this->pdo->prepare(
            "UPDATE `portfolio_items` SET " . implode(', ', $sets) . " WHERE `id` = :id AND `user_id` = :uid"
        );
        $stmt->execute($params);
        return $stmt->rowCount() >= 0;
    }

    public function deleteOwned(int $itemId, int $ownerUserId): bool
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM `portfolio_items` WHERE `id` = :id AND `user_id` = :uid"
        );
        $stmt->execute([':id' => $itemId, ':uid' => $ownerUserId]);
        return $stmt->rowCount() > 0;
    }

    public function moveOrder(int $itemId, int $ownerUserId, string $direction): bool
    {
        $items = $this->listByOwner($ownerUserId, 100);
        $ids = array_map(static fn (array $row): int => (int) $row['id'], $items);
        $idx = array_search($itemId, $ids, true);
        if ($idx === false) {
            return false;
        }

        $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
        if (!isset($ids[$swapIdx])) {
            return false;
        }

        $tmp = $ids[$idx];
        $ids[$idx] = $ids[$swapIdx];
        $ids[$swapIdx] = $tmp;

        $upd = $this->pdo->prepare("UPDATE `portfolio_items` SET `sort_order` = :ord WHERE `id` = :id AND `user_id` = :uid");
        foreach ($ids as $pos => $id) {
            $upd->execute([':ord' => $pos + 1, ':id' => $id, ':uid' => $ownerUserId]);
        }
        return true;
    }
}
