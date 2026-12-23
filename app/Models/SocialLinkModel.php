<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use App\Services\LinkValidatorService;
use PDO;

/**
 * Owner-scoped & Admin-manageable social media and external links (social_links table).
 */
final class SocialLinkModel
{
    private PDO $pdo;
    private ?bool $hasCustomIconCol = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function hasCustomIconColumn(): bool
    {
        if ($this->hasCustomIconCol !== null) {
            return $this->hasCustomIconCol;
        }
        $stmt = $this->pdo->query(
            "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
             WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'social_links' AND `COLUMN_NAME` = 'custom_icon'"
        );
        return $this->hasCustomIconCol = ((int) $stmt->fetchColumn()) > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByOwner(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `social_links`
             WHERE `user_id` = :uid
             ORDER BY `sort_order` ASC, `id` ASC"
        );
        $stmt->execute([':uid' => $userId]);
        $rows = $stmt->fetchAll() ?: [];
        return array_map([$this, 'hydrateLink'], $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActiveForPublic(int $userId, bool $includeWhatsApp): array
    {
        $links = $this->listByOwner($userId);
        return array_values(array_filter($links, static function (array $link) use ($includeWhatsApp): bool {
            if ((int) ($link['is_active'] ?? 1) !== 1) {
                return false;
            }
            if (($link['safe_url'] ?? null) === null) {
                return false;
            }
            if ((string) $link['platform'] === 'whatsapp' && !$includeWhatsApp) {
                return false;
            }
            return true;
        }));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOwned(int $linkId, int $ownerUserId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `social_links` WHERE `id` = :id AND `user_id` = :uid LIMIT 1"
        );
        $stmt->execute([':id' => $linkId, ':uid' => $ownerUserId]);
        $row = $stmt->fetch();
        return $row ? $this->hydrateLink($row) : null;
    }

    public function countActiveByOwner(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `social_links` WHERE `user_id` = :uid AND `is_active` = 1"
        );
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(
        int $ownerUserId,
        string $platform,
        ?string $title,
        string $url,
        ?int $sortOrder = null,
        bool $isActive = true,
        ?string $customIcon = null
    ): int {
        $canonical = LinkValidatorService::normalizePlatformKey($platform) ?? 'custom';
        $icon = $canonical === 'custom' ? LinkValidatorService::normalizeCustomIcon($customIcon) : null;

        if ($sortOrder === null) {
            $nextOrder = (int) $this->pdo->query(
                "SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `social_links` WHERE `user_id` = " . (int) $ownerUserId
            )->fetchColumn();
        } else {
            $nextOrder = max(0, $sortOrder);
        }

        $hasCustomIcon = $this->hasCustomIconColumn();
        if ($hasCustomIcon) {
            $stmt = $this->pdo->prepare(
                "INSERT INTO `social_links` (`user_id`, `platform`, `custom_icon`, `title`, `url`, `sort_order`, `is_active`)
                 VALUES (:uid, :platform, :custom_icon, :title, :url, :sort_order, :is_active)"
            );
            $stmt->execute([
                ':uid' => $ownerUserId,
                ':platform' => $canonical,
                ':custom_icon' => $icon,
                ':title' => $title !== null && trim($title) !== '' ? Sanitizer::cleanString($title) : null,
                ':url' => $url,
                ':sort_order' => $nextOrder,
                ':is_active' => $isActive ? 1 : 0,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                "INSERT INTO `social_links` (`user_id`, `platform`, `title`, `url`, `sort_order`, `is_active`)
                 VALUES (:uid, :platform, :title, :url, :sort_order, :is_active)"
            );
            $stmt->execute([
                ':uid' => $ownerUserId,
                ':platform' => $canonical,
                ':title' => $title !== null && trim($title) !== '' ? Sanitizer::cleanString($title) : null,
                ':url' => $url,
                ':sort_order' => $nextOrder,
                ':is_active' => $isActive ? 1 : 0,
            ]);
        }
        return (int) $this->pdo->lastInsertId();
    }

    public function updateOwned(
        int $linkId,
        int $ownerUserId,
        string $platform,
        ?string $title,
        string $url,
        bool $isActive,
        ?int $sortOrder = null,
        ?string $customIcon = null
    ): bool {
        $canonical = LinkValidatorService::normalizePlatformKey($platform) ?? 'custom';
        $icon = $canonical === 'custom' ? LinkValidatorService::normalizeCustomIcon($customIcon) : null;

        $sql = "UPDATE `social_links`
                SET `platform` = :platform,";
        $params = [
            ':platform' => $canonical,
            ':title' => $title !== null && trim($title) !== '' ? Sanitizer::cleanString($title) : null,
            ':url' => $url,
            ':is_active' => $isActive ? 1 : 0,
            ':id' => $linkId,
            ':uid' => $ownerUserId,
        ];
        if ($this->hasCustomIconColumn()) {
            $sql .= " `custom_icon` = :custom_icon,";
            $params[':custom_icon'] = $icon;
        }
        $sql .= " `title` = :title,
                    `url` = :url,
                    `is_active` = :is_active,";
        if ($sortOrder !== null) {
            $sql .= " `sort_order` = :sort_order,";
            $params[':sort_order'] = max(0, $sortOrder);
        }
        $sql .= " `updated_at` = NOW()
                WHERE `id` = :id AND `user_id` = :uid";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() >= 0;
    }

    public function deleteOwned(int $linkId, int $ownerUserId): bool
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM `social_links` WHERE `id` = :id AND `user_id` = :uid"
        );
        $stmt->execute([':id' => $linkId, ':uid' => $ownerUserId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateLink(array $row): array
    {
        $rawPlatform = (string) ($row['platform'] ?? '');
        $canonical = LinkValidatorService::normalizePlatformKey($rawPlatform) ?? 'custom';
        $safeUrl = Sanitizer::safeUrl((string) ($row['url'] ?? ''));

        $row['raw_platform'] = $rawPlatform;
        $row['platform'] = $canonical;
        $row['custom_icon'] = LinkValidatorService::normalizeCustomIcon(
            isset($row['custom_icon']) ? (string) $row['custom_icon'] : null
        );
        $row['safe_url'] = $safeUrl;
        return $row;
    }
}
