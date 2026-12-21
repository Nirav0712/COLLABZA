<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Queries hierarchical Country -> State -> City -> Locality records from the database.
 */
final class LocationModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeCities(): array
    {
        $stmt = $this->pdo->query(
            "SELECT c.`id`, c.`name`, c.`slug`, s.`id` AS `state_id`, s.`name` AS `state_name`,
                    co.`id` AS `country_id`, co.`name` AS `country_name`
             FROM `locations` c
             LEFT JOIN `locations` s ON c.`parent_id` = s.`id`
             LEFT JOIN `locations` co ON s.`parent_id` = co.`id`
             WHERE c.`type` = 'city' AND c.`is_active` = 1
             ORDER BY c.`name` ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeLocalities(): array
    {
        $stmt = $this->pdo->query(
            "SELECT `id`, `parent_id` AS `city_id`, `name`, `slug`
             FROM `locations`
             WHERE `type` = 'locality' AND `is_active` = 1
             ORDER BY `name` ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Resolve full location hierarchy (country_id, state_id, city_id, locality_id) and validate city/locality pairing.
     *
     * @return array{country_id: ?int, state_id: ?int, city_id: int, locality_id: ?int}|null
     */
    public function resolveCityAndLocality(int $cityId, ?int $localityId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.`id` AS `city_id`, s.`id` AS `state_id`, co.`id` AS `country_id`
             FROM `locations` c
             LEFT JOIN `locations` s ON c.`parent_id` = s.`id`
             LEFT JOIN `locations` co ON s.`parent_id` = co.`id`
             WHERE c.`id` = :city_id AND c.`type` = 'city' AND c.`is_active` = 1
             LIMIT 1"
        );
        $stmt->execute([':city_id' => $cityId]);
        $city = $stmt->fetch();

        if (!$city) {
            return null;
        }

        if ($localityId !== null && $localityId > 0) {
            $locStmt = $this->pdo->prepare(
                "SELECT `id` FROM `locations`
                 WHERE `id` = :loc_id AND `parent_id` = :city_id AND `type` = 'locality' AND `is_active` = 1
                 LIMIT 1"
            );
            $locStmt->execute([
                ':loc_id' => $localityId,
                ':city_id' => $cityId,
            ]);
            if (!$locStmt->fetchColumn()) {
                return null;
            }
        } else {
            $localityId = null;
        }

        return [
            'country_id' => $city['country_id'] !== null ? (int) $city['country_id'] : null,
            'state_id' => $city['state_id'] !== null ? (int) $city['state_id'] : null,
            'city_id' => (int) $city['city_id'],
            'locality_id' => $localityId,
        ];
    }
}
