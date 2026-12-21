<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use PDO;

/**
 * Configurable creator ranking tiers (Admin-managed position ranges & slab mapping).
 */
final class RankingTierModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM `ranking_tiers` ORDER BY `priority_order` ASC, `position_min` ASC, `id` ASC"
        );
        return array_map([$this, 'hydrate'], $stmt->fetchAll());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function active(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM `ranking_tiers` WHERE `is_active` = 1 ORDER BY `priority_order` ASC, `position_min` ASC, `id` ASC"
        );
        return array_map([$this, 'hydrate'], $stmt->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `ranking_tiers` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function matchSlab(string $slab): ?array
    {
        $tiers = $this->active();
        foreach ($tiers as $tier) {
            if (in_array($slab, $tier['eligible_slabs'], true)) {
                return $tier;
            }
        }
        foreach ($tiers as $tier) {
            if (in_array('general', $tier['eligible_slabs'], true) || $tier['slug'] === 'general') {
                return $tier;
            }
        }
        return $tiers[0] ?? null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $slug = Sanitizer::slugify((string) ($data['slug'] ?? $data['name'] ?? 'tier'));
        $base = $slug;
        $i = 1;
        while ($this->slugExists($slug)) {
            $slug = $base . '-' . (++$i);
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO `ranking_tiers`
             (`slug`, `name`, `position_min`, `position_max`, `priority_order`, `eligible_slabs_json`, `description`, `is_active`)
             VALUES
             (:slug, :name, :min_p, :max_p, :prio, :slabs, :desc, :active)"
        );
        $stmt->execute([
            ':slug' => $slug,
            ':name' => mb_substr(Sanitizer::cleanString((string) $data['name']), 0, 100),
            ':min_p' => max(1, (int) $data['position_min']),
            ':max_p' => ($data['position_max'] ?? '') !== '' && $data['position_max'] !== null ? max(1, (int) $data['position_max']) : null,
            ':prio' => max(1, (int) ($data['priority_order'] ?? 1)),
            ':slabs' => json_encode(array_values((array) ($data['eligible_slabs'] ?? []))),
            ':desc' => mb_substr(Sanitizer::cleanString((string) ($data['description'] ?? '')), 0, 255),
            ':active' => !empty($data['is_active']) ? 1 : 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `ranking_tiers`
             SET `name` = :name,
                 `position_min` = :min_p,
                 `position_max` = :max_p,
                 `priority_order` = :prio,
                 `eligible_slabs_json` = :slabs,
                 `description` = :desc,
                 `is_active` = :active
             WHERE `id` = :id"
        );
        $stmt->execute([
            ':id' => $id,
            ':name' => mb_substr(Sanitizer::cleanString((string) $data['name']), 0, 100),
            ':min_p' => max(1, (int) $data['position_min']),
            ':max_p' => ($data['position_max'] ?? '') !== '' && $data['position_max'] !== null ? max(1, (int) $data['position_max']) : null,
            ':prio' => max(1, (int) ($data['priority_order'] ?? 1)),
            ':slabs' => json_encode(array_values((array) ($data['eligible_slabs'] ?? []))),
            ':desc' => mb_substr(Sanitizer::cleanString((string) ($data['description'] ?? '')), 0, 255),
            ':active' => !empty($data['is_active']) ? 1 : 0,
        ]);
    }

    public function toggleActive(int $id): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `ranking_tiers` SET `is_active` = CASE WHEN `is_active` = 1 THEN 0 ELSE 1 END WHERE `id` = :id"
        );
        $stmt->execute([':id' => $id]);
    }

    private function slugExists(string $slug): bool
    {
        $stmt = $this->pdo->prepare("SELECT `id` FROM `ranking_tiers` WHERE `slug` = :slug LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $decoded = json_decode((string) ($row['eligible_slabs_json'] ?? '[]'), true);
        $row['eligible_slabs'] = is_array($decoded) ? $decoded : [];
        return $row;
    }
}
