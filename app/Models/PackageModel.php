<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Sanitizer;
use PDO;

/**
 * Database-driven membership package management.
 */
final class PackageModel
{
    /** @var array<string, string> */
    public const RANK_SLABS = [
        'pos_1_5' => 'Positions 1–5',
        'pos_6_10' => 'Positions 6–10',
        'pos_11_15' => 'Positions 11–15',
        'pos_16_20' => 'Positions 16–20',
        'general' => 'General Listing',
    ];

    /** @var array<string, string> */
    public const ACCESS_STATUSES = [
        'open' => 'Open for Purchase',
        'invite_only' => 'Invite / Admin Only',
        'closed' => 'Closed',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allForAdmin(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM `membership_packages` ORDER BY `sort_order` ASC, `id` ASC"
        );
        return array_map([$this, 'hydrateFeatures'], $stmt->fetchAll());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function availableForCreators(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM `membership_packages`
             WHERE `is_active` = 1 AND `is_visible` = 1
             ORDER BY `sort_order` ASC, `id` ASC"
        );
        return array_map([$this, 'hydrateFeatures'], $stmt->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `membership_packages` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrateFeatures($row) : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $slug = $this->uniqueSlug((string) $data['name']);
        $featuresJson = json_encode($this->parseFeatures((string) ($data['features_text'] ?? '')), JSON_UNESCAPED_UNICODE);

        $stmt = $this->pdo->prepare(
            "INSERT INTO `membership_packages`
             (`name`, `slug`, `rank_slab`, `price`, `currency`, `duration_days`, `description`,
              `features_json`, `is_active`, `is_visible`, `access_status`, `sort_order`)
             VALUES
             (:name, :slug, :rank_slab, :price, :currency, :duration_days, :description,
              :features_json, :is_active, :is_visible, :access_status, :sort_order)"
        );
        $stmt->execute([
            ':name' => Sanitizer::cleanString((string) $data['name']),
            ':slug' => $slug,
            ':rank_slab' => $data['rank_slab'] ?? 'general',
            ':price' => number_format((float) $data['price'], 2, '.', ''),
            ':currency' => strtoupper(substr((string) ($data['currency'] ?? 'INR'), 0, 3)),
            ':duration_days' => max(1, (int) $data['duration_days']),
            ':description' => !empty($data['description']) ? Sanitizer::cleanString((string) $data['description']) : null,
            ':features_json' => $featuresJson,
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
            ':is_visible' => !empty($data['is_visible']) ? 1 : 0,
            ':access_status' => $data['access_status'] ?? 'open',
            ':sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Updates package configuration without altering any historical payment/membership snapshots.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $featuresJson = json_encode($this->parseFeatures((string) ($data['features_text'] ?? '')), JSON_UNESCAPED_UNICODE);

        $stmt = $this->pdo->prepare(
            "UPDATE `membership_packages`
             SET `name` = :name,
                 `rank_slab` = :rank_slab,
                 `price` = :price,
                 `duration_days` = :duration_days,
                 `description` = :description,
                 `features_json` = :features_json,
                 `is_active` = :is_active,
                 `is_visible` = :is_visible,
                 `access_status` = :access_status,
                 `sort_order` = :sort_order,
                 `updated_at` = NOW()
             WHERE `id` = :id"
        );
        $stmt->execute([
            ':name' => Sanitizer::cleanString((string) $data['name']),
            ':rank_slab' => $data['rank_slab'] ?? 'general',
            ':price' => number_format((float) $data['price'], 2, '.', ''),
            ':duration_days' => max(1, (int) $data['duration_days']),
            ':description' => !empty($data['description']) ? Sanitizer::cleanString((string) $data['description']) : null,
            ':features_json' => $featuresJson,
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
            ':is_visible' => !empty($data['is_visible']) ? 1 : 0,
            ':access_status' => $data['access_status'] ?? 'open',
            ':sort_order' => (int) ($data['sort_order'] ?? 0),
            ':id' => $id,
        ]);
    }

    public function toggleActive(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `membership_packages` SET `is_active` = IF(`is_active` = 1, 0, 1), `updated_at` = NOW() WHERE `id` = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateFeatures(array $row): array
    {
        $features = [];
        if (is_string($row['features_json'] ?? null) && $row['features_json'] !== '') {
            $decoded = json_decode($row['features_json'], true);
            if (is_array($decoded)) {
                $features = $decoded;
            }
        }
        $row['features'] = $features;
        return $row;
    }

    /**
     * @return array<int, string>
     */
    private function parseFeatures(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $trimmed = Sanitizer::cleanString($line);
            if ($trimmed !== '') {
                $clean[] = $trimmed;
            }
        }
        return $clean;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Sanitizer::slugify($name);
        $stmt = $this->pdo->prepare("SELECT `id` FROM `membership_packages` WHERE `slug` = :slug LIMIT 1");
        $stmt->execute([':slug' => $base]);
        if (!$stmt->fetchColumn()) {
            return $base;
        }
        return $base . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
}
