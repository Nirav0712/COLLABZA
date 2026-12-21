<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use PDO;

/**
 * Owner-scoped social media and external links management (social_links table).
 */
final class SocialLinkModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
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
        return $stmt->fetchAll();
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
        return $row ?: null;
    }

    public function countActiveByOwner(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `social_links` WHERE `user_id` = :uid AND `is_active` = 1"
        );
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(int $ownerUserId, string $platform, ?string $title, string $url): int
    {
        $nextOrder = (int) $this->pdo->query(
            "SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `social_links` WHERE `user_id` = " . (int) $ownerUserId
        )->fetchColumn();

        $stmt = $this->pdo->prepare(
            "INSERT INTO `social_links` (`user_id`, `platform`, `title`, `url`, `sort_order`, `is_active`)
             VALUES (:uid, :platform, :title, :url, :sort_order, 1)"
        );
        $stmt->execute([
            ':uid' => $ownerUserId,
            ':platform' => $platform,
            ':title' => $title !== null && trim($title) !== '' ? Sanitizer::cleanString($title) : null,
            ':url' => $url,
            ':sort_order' => $nextOrder,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateOwned(int $linkId, int $ownerUserId, string $platform, ?string $title, string $url, bool $isActive): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `social_links`
             SET `platform` = :platform,
                 `title` = :title,
                 `url` = :url,
                 `is_active` = :is_active,
                 `updated_at` = NOW()
             WHERE `id` = :id AND `user_id` = :uid"
        );
        $stmt->execute([
            ':platform' => $platform,
            ':title' => $title !== null && trim($title) !== '' ? Sanitizer::cleanString($title) : null,
            ':url' => $url,
            ':is_active' => $isActive ? 1 : 0,
            ':id' => $linkId,
            ':uid' => $ownerUserId,
        ]);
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
}
