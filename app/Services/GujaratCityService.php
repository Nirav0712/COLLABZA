<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Manages India-wide State & City Master Governance, Superadmin City Acquisition,
 * Support Partner Assignment, Live Distinct DB Member Counts, and the Public City Directory (No Map).
 */
final class GujaratCityService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    public function gujaratStateId(): ?int
    {
        $id = (int) $this->pdo->query(
            "SELECT `id` FROM `locations` WHERE `type` = 'state' AND `slug` = 'gujarat' LIMIT 1"
        )->fetchColumn();
        return $id > 0 ? $id : null;
    }

    /**
     * Public directory showing ONLY acquired active cities that have at least one qualifying registered user/creator/brand.
     * Uses COUNT(DISTINCT u.id) across privacy-compliant, active accounts and reveals zero private contact info.
     *
     * @return array<int, array<string, mixed>>
     */
    public function publicDirectory(?string $search = null, ?int $stateId = null): array
    {
        $where = [
            "c.`type` = 'city'",
            "c.`is_active` = 1",
            "c.`is_acquired` = 1",
        ];
        $params = [];

        if ($stateId !== null && $stateId > 0) {
            $where[] = "c.`parent_id` = :sid";
            $params[':sid'] = $stateId;
        }
        $q = trim((string) ($search ?? ''));
        if ($q !== '') {
            $where[] = "(c.`name` LIKE :q1 OR COALESCE(s.`name`, '') LIKE :q2)";
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->pdo->prepare(
            "SELECT c.`id`, c.`name`, c.`slug`, c.`code`, c.`acquired_at`, c.`acquisition_notes`,
                    COALESCE(s.`id`, 0) AS `state_id`,
                    COALESCE(s.`name`, 'India') AS `state_name`,
                    COALESCE(m.`total_members_count`, 0) AS `total_members_count`,
                    COALESCE(m.`creators_count`, 0) AS `creators_count`,
                    COALESCE(m.`influencers_count`, 0) AS `influencers_count`,
                    COALESCE(m.`models_count`, 0) AS `models_count`,
                    COALESCE(m.`food_bloggers_count`, 0) AS `food_bloggers_count`,
                    COALESCE(m.`other_creators_count`, 0) AS `other_creators_count`,
                    COALESCE(m.`brands_count`, 0) AS `brands_count`,
                    COALESCE(pc.`paid_creators_count`, 0) AS `paid_creators_count`,
                    CASE WHEN EXISTS (
                        SELECT 1
                        FROM `partner_territories` pt
                        INNER JOIN `partners` pt_p ON pt_p.`id` = pt.`partner_id` AND pt_p.`status` = 'active'
                        WHERE pt.`location_id` = c.`id` AND pt.`is_active` = 1
                    ) THEN 1 ELSE 0 END AS `has_support_partner`
             FROM `locations` c
             LEFT JOIN `locations` s ON s.`id` = c.`parent_id` AND s.`type` = 'state'
             INNER JOIN (
                 SELECT p.`city_id`,
                        COUNT(DISTINCT CASE
                            WHEN (u.`role` = 'brand' AND p.`moderation_status` <> 'hidden')
                              OR (u.`role` = 'creator' AND p.`moderation_status` = 'approved' AND p.`privacy_level` IN ('public', 'followers'))
                            THEN u.`id` END) AS `total_members_count`,
                        COUNT(DISTINCT CASE
                            WHEN u.`role` = 'creator' AND p.`moderation_status` = 'approved' AND p.`privacy_level` IN ('public', 'followers')
                            THEN u.`id` END) AS `creators_count`,
                        COUNT(DISTINCT CASE
                            WHEN u.`role` = 'creator' AND p.`moderation_status` = 'approved' AND p.`privacy_level` IN ('public', 'followers')
                             AND p.`account_type` IN ('influencer','content_creator','ugc_creator','travel_blogger','fashion_blogger','lifestyle_blogger','beauty_blogger','tech_blogger','fitness_creator')
                            THEN u.`id` END) AS `influencers_count`,
                        COUNT(DISTINCT CASE
                            WHEN u.`role` = 'creator' AND p.`moderation_status` = 'approved' AND p.`privacy_level` IN ('public', 'followers')
                             AND p.`account_type` IN ('model','actor_performer')
                            THEN u.`id` END) AS `models_count`,
                        COUNT(DISTINCT CASE
                            WHEN u.`role` = 'creator' AND p.`moderation_status` = 'approved' AND p.`privacy_level` IN ('public', 'followers')
                             AND p.`account_type` = 'food_blogger'
                            THEN u.`id` END) AS `food_bloggers_count`,
                        COUNT(DISTINCT CASE
                            WHEN u.`role` = 'creator' AND p.`moderation_status` = 'approved' AND p.`privacy_level` IN ('public', 'followers')
                             AND p.`account_type` NOT IN ('influencer','content_creator','ugc_creator','travel_blogger','fashion_blogger','lifestyle_blogger','beauty_blogger','tech_blogger','fitness_creator','model','actor_performer','food_blogger')
                            THEN u.`id` END) AS `other_creators_count`,
                        COUNT(DISTINCT CASE
                            WHEN u.`role` = 'brand' AND p.`moderation_status` <> 'hidden'
                            THEN u.`id` END) AS `brands_count`
                 FROM `profiles` p
                 INNER JOIN `users` u ON u.`id` = p.`user_id` AND u.`status` = 'active'
                 WHERE p.`city_id` IS NOT NULL
                 GROUP BY p.`city_id`
                 HAVING `total_members_count` > 0
             ) m ON m.`city_id` = c.`id`
             LEFT JOIN (
                 SELECT p.`city_id`, COUNT(DISTINCT u.`id`) AS `paid_creators_count`
                 FROM `profiles` p
                 INNER JOIN `users` u ON u.`id` = p.`user_id` AND u.`role` = 'creator' AND u.`status` = 'active'
                 INNER JOIN `memberships` mem ON mem.`user_id` = u.`id` AND mem.`status` = 'active'
                     AND (mem.`expiry_date` IS NULL OR mem.`expiry_date` >= CURDATE())
                 WHERE p.`moderation_status` = 'approved' AND p.`privacy_level` IN ('public', 'followers')
                 GROUP BY p.`city_id`
             ) pc ON pc.`city_id` = c.`id`
             WHERE {$whereSql}
             ORDER BY `total_members_count` DESC, `paid_creators_count` DESC, c.`name` ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Returns states that currently have qualifying acquired cities for the public /cities filter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function publicStatesWithCities(): array
    {
        return $this->pdo->query(
            "SELECT DISTINCT s.`id`, s.`name`
             FROM `locations` c
             INNER JOIN `locations` s ON s.`id` = c.`parent_id` AND s.`type` = 'state'
             INNER JOIN `profiles` p ON p.`city_id` = c.`id`
             INNER JOIN `users` u ON u.`id` = p.`user_id` AND u.`status` = 'active'
             WHERE c.`type` = 'city' AND c.`is_active` = 1 AND c.`is_acquired` = 1
             ORDER BY s.`name` ASC"
        )->fetchAll() ?: [];
    }

    /**
     * Superadmin City Acquisition Dashboard across all Indian States & Cities.
     *
     * @param array<string, mixed> $filters
     * @return array{summary: array<string, int>, cities: array<int, array<string, mixed>>, states: array<int, array<string, mixed>>, partners: array<int, array<string, mixed>>}
     */
    public function adminCityDashboard(array $filters = []): array
    {
        $partners = $this->pdo->query(
            "SELECT `id`, `partner_name`, `partner_code`, `status` FROM `partners` ORDER BY `partner_name` ASC"
        )->fetchAll() ?: [];

        $states = $this->pdo->query(
            "SELECT `id`, `name`, `slug` FROM `locations` WHERE `type` = 'state' AND `is_active` = 1 ORDER BY `name` ASC"
        )->fetchAll() ?: [];

        $hasTickets = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'support_tickets'"
        )->fetchColumn() > 0;

        $ticketJoin = $hasTickets
            ? "LEFT JOIN (
                   SELECT `city_id`,
                          COUNT(*) AS `tickets_total`,
                          SUM(CASE WHEN `status` NOT IN ('resolved', 'closed') THEN 1 ELSE 0 END) AS `tickets_open`
                   FROM `support_tickets`
                   WHERE `city_id` IS NOT NULL
                   GROUP BY `city_id`
               ) st ON st.`city_id` = c.`id`"
            : "";
        $ticketCols = $hasTickets
            ? "COALESCE(st.`tickets_total`, 0) AS `tickets_total`, COALESCE(st.`tickets_open`, 0) AS `tickets_open`"
            : "0 AS `tickets_total`, 0 AS `tickets_open`";

        $stmt = $this->pdo->query(
            "SELECT c.*,
                    COALESCE(s.`id`, 0) AS `state_id`,
                    COALESCE(s.`name`, 'India') AS `state_name`,
                    COALESCE(uc.`creators_count`, 0) AS `creators_count`,
                    COALESCE(pc.`paid_creators_count`, 0) AS `paid_creators_count`,
                    COALESCE(ub.`brands_count`, 0) AS `brands_count`,
                    (COALESCE(uc.`creators_count`, 0) + COALESCE(ub.`brands_count`, 0)) AS `total_members_count`,
                    {$ticketCols},
                    ap.`partner_id` AS `support_partner_id`,
                    ap.`partner_name` AS `support_partner_name`,
                    ap.`partner_status` AS `support_partner_status`
             FROM `locations` c
             LEFT JOIN `locations` s ON s.`id` = c.`parent_id` AND s.`type` = 'state'
             LEFT JOIN (
                 SELECT p.`city_id`, COUNT(DISTINCT u.`id`) AS `creators_count`
                 FROM `profiles` p
                 INNER JOIN `users` u ON u.`id` = p.`user_id` AND u.`role` = 'creator' AND u.`status` = 'active'
                 GROUP BY p.`city_id`
             ) uc ON uc.`city_id` = c.`id`
             LEFT JOIN (
                 SELECT p.`city_id`, COUNT(DISTINCT u.`id`) AS `paid_creators_count`
                 FROM `profiles` p
                 INNER JOIN `users` u ON u.`id` = p.`user_id` AND u.`role` = 'creator' AND u.`status` = 'active'
                 INNER JOIN `memberships` m ON m.`user_id` = u.`id` AND m.`status` = 'active'
                     AND (m.`expiry_date` IS NULL OR m.`expiry_date` >= CURDATE())
                 GROUP BY p.`city_id`
             ) pc ON pc.`city_id` = c.`id`
             LEFT JOIN (
                 SELECT p.`city_id`, COUNT(DISTINCT u.`id`) AS `brands_count`
                 FROM `profiles` p
                 INNER JOIN `users` u ON u.`id` = p.`user_id` AND u.`role` = 'brand' AND u.`status` = 'active'
                 GROUP BY p.`city_id`
             ) ub ON ub.`city_id` = c.`id`
             {$ticketJoin}
             LEFT JOIN (
                 SELECT pt.`location_id`,
                        SUBSTRING_INDEX(GROUP_CONCAT(p.`id` ORDER BY pt.`priority` ASC, pt.`id` ASC), ',', 1) AS `partner_id`,
                        SUBSTRING_INDEX(GROUP_CONCAT(p.`partner_name` ORDER BY pt.`priority` ASC, pt.`id` ASC SEPARATOR '||'), '||', 1) AS `partner_name`,
                        SUBSTRING_INDEX(GROUP_CONCAT(p.`status` ORDER BY pt.`priority` ASC, pt.`id` ASC), ',', 1) AS `partner_status`
                 FROM `partner_territories` pt
                 INNER JOIN `partners` p ON p.`id` = pt.`partner_id`
                 WHERE pt.`is_active` = 1 AND p.`status` = 'active'
                 GROUP BY pt.`location_id`
             ) ap ON ap.`location_id` = c.`id`
             WHERE c.`type` = 'city'
             ORDER BY c.`is_acquired` DESC, (COALESCE(uc.`creators_count`, 0) + COALESCE(ub.`brands_count`, 0)) DESC, s.`name` ASC, c.`name` ASC"
        );
        $all = $stmt->fetchAll() ?: [];

        $summary = [
            'total_cities' => count($all),
            'acquired_cities' => 0,
            'partner_cities' => 0,
            'creators' => 0,
            'paid_creators' => 0,
            'brands' => 0,
            'open_tickets' => 0,
        ];
        foreach ($all as $row) {
            if ((int) $row['is_acquired'] === 1 && (int) $row['is_active'] === 1) {
                $summary['acquired_cities']++;
            }
            if (!empty($row['support_partner_id'])) {
                $summary['partner_cities']++;
            }
            $summary['creators'] += (int) $row['creators_count'];
            $summary['paid_creators'] += (int) $row['paid_creators_count'];
            $summary['brands'] += (int) $row['brands_count'];
            $summary['open_tickets'] += (int) $row['tickets_open'];
        }

        $q = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');
        $stateFilter = (int) ($filters['state_id'] ?? 0);
        $acqFilter = (string) ($filters['status'] ?? '');
        $partnerFilter = (string) ($filters['partner'] ?? '');

        $filtered = [];
        foreach ($all as $row) {
            if ($stateFilter > 0 && (int) $row['state_id'] !== $stateFilter) {
                continue;
            }
            if ($q !== '' && !str_contains(mb_strtolower((string) $row['name'] . ' ' . (string) $row['state_name'] . ' ' . (string) ($row['code'] ?? ''), 'UTF-8'), $q)) {
                continue;
            }
            if ($acqFilter === 'acquired' && ((int) $row['is_acquired'] !== 1 || (int) $row['is_active'] !== 1)) {
                continue;
            }
            if ($acqFilter === 'unacquired' && ((int) $row['is_acquired'] === 1 && (int) $row['is_active'] === 1)) {
                continue;
            }
            if ($partnerFilter === 'assigned' && empty($row['support_partner_id'])) {
                continue;
            }
            if ($partnerFilter === 'unassigned' && !empty($row['support_partner_id'])) {
                continue;
            }
            $filtered[] = $row;
        }

        return [
            'summary' => $summary,
            'cities' => array_slice($filtered, 0, 150),
            'total_filtered' => count($filtered),
            'states' => $states,
            'partners' => $partners,
        ];
    }

    public function setAcquisition(int $actorId, int $cityId, bool $acquire, ?string $notes = null, ?string $ip = null): void
    {
        $stmt = $this->pdo->prepare("SELECT `id`, `name`, `is_active`, `is_acquired` FROM `locations` WHERE `id` = :id AND `type` = 'city' LIMIT 1");
        $stmt->execute([':id' => $cityId]);
        $city = $stmt->fetch();
        if (!$city) {
            throw new RuntimeException('City record not found.');
        }

        $cleanNote = $notes !== null ? Sanitizer::cleanText($notes, 255) : null;
        if ($acquire) {
            $sql = "UPDATE `locations`
                    SET `is_acquired` = 1, `is_active` = 1, `acquired_at` = COALESCE(`acquired_at`, NOW())"
                 . ($cleanNote !== null ? ", `acquisition_notes` = :note" : "")
                 . " WHERE `id` = :id";
            $params = [':id' => $cityId];
            if ($cleanNote !== null) {
                $params[':note'] = $cleanNote ?: null;
            }
            $this->pdo->prepare($sql)->execute($params);
        } else {
            $this->pdo->prepare("UPDATE `locations` SET `is_acquired` = 0 WHERE `id` = :id")
                ->execute([':id' => $cityId]);
        }

        $this->logs->record(
            $actorId,
            $acquire ? 'city.acquired' : 'city.deactivated',
            'location',
            $cityId,
            ['city_name' => $city['name'], 'is_acquired' => $acquire ? 1 : 0],
            $ip,
            'locations',
            $acquire ? ('Activated/Acquired city: ' . $city['name']) : ('Deactivated city acquisition (history preserved): ' . $city['name'])
        );
    }

    public function updateCityDetails(int $actorId, int $cityId, string $name, string $code, ?string $notes, ?string $ip = null): void
    {
        $stmt = $this->pdo->prepare("SELECT `id`, `parent_id`, `parent_key`, `name`, `slug` FROM `locations` WHERE `id` = :id AND `type` = 'city' LIMIT 1");
        $stmt->execute([':id' => $cityId]);
        $city = $stmt->fetch();
        if (!$city) {
            throw new RuntimeException('City not found.');
        }

        $cleanName = Sanitizer::cleanText($name, 120);
        if (mb_strlen($cleanName) < 2) {
            throw new RuntimeException('City name must be at least 2 characters.');
        }
        $slug = Sanitizer::slug($cleanName);
        if ($slug === '') {
            throw new RuntimeException('Valid city name is required.');
        }

        $dup = $this->pdo->prepare(
            "SELECT `id` FROM `locations` WHERE `parent_key` = :pk AND `type` = 'city' AND `slug` = :s AND `id` <> :id LIMIT 1"
        );
        $dup->execute([':pk' => (int) ($city['parent_key'] ?? $city['parent_id'] ?? 0), ':s' => $slug, ':id' => $cityId]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('Another city with this name already exists in the same state.');
        }

        $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $code) ?? '');
        $cleanNotes = $notes !== null ? Sanitizer::cleanText($notes, 255) : null;

        $this->pdo->prepare(
            "UPDATE `locations` SET `name` = :n, `slug` = :s, `code` = :c, `acquisition_notes` = :an WHERE `id` = :id"
        )->execute([
            ':n' => $cleanName,
            ':s' => $slug,
            ':c' => $cleanCode !== '' ? substr($cleanCode, 0, 20) : null,
            ':an' => ($cleanNotes !== null && $cleanNotes !== '') ? $cleanNotes : null,
            ':id' => $cityId,
        ]);

        $this->logs->record($actorId, 'city.updated', 'location', $cityId, [
            'name' => $cleanName,
            'code' => $cleanCode,
        ], $ip, 'locations', 'Updated city details');
    }

    public function assignSupportPartner(int $actorId, int $cityId, ?int $partnerId, string $reason = 'City support partner assignment updated', ?string $ip = null): void
    {
        $cStmt = $this->pdo->prepare("SELECT `id`, `name` FROM `locations` WHERE `id` = :id AND `type` = 'city' LIMIT 1");
        $cStmt->execute([':id' => $cityId]);
        $city = $cStmt->fetch();
        if (!$city) {
            throw new RuntimeException('City not found.');
        }

        $prevStmt = $this->pdo->prepare(
            "SELECT pt.`partner_id`
             FROM `partner_territories` pt
             WHERE pt.`location_id` = :cid AND pt.`is_active` = 1"
        );
        $prevStmt->execute([':cid' => $cityId]);
        $prevPartnerIds = $prevStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        $cleanReason = Sanitizer::cleanText($reason, 255) ?: 'Updated city support partner mapping';

        foreach ($prevPartnerIds as $prevId) {
            $prevId = (int) $prevId;
            if ($partnerId !== null && $prevId === $partnerId) {
                continue;
            }
            $this->pdo->prepare("UPDATE `partner_territories` SET `is_active` = 0 WHERE `partner_id` = :pid AND `location_id` = :cid")
                ->execute([':pid' => $prevId, ':cid' => $cityId]);
            $this->pdo->prepare(
                "INSERT INTO `territory_assignment_history` (`location_id`, `previous_partner_id`, `new_partner_id`, `action`, `reason`, `changed_by`)
                 VALUES (:cid, :prev, :next, :act, :rsn, :aid)"
            )->execute([
                ':cid' => $cityId,
                ':prev' => $prevId,
                ':next' => $partnerId,
                ':act' => $partnerId !== null ? 'transferred' : 'removed',
                ':rsn' => $cleanReason,
                ':aid' => $actorId,
            ]);
        }

        if ($partnerId !== null && $partnerId > 0) {
            $pChk = $this->pdo->prepare("SELECT `id`, `status`, `partner_name` FROM `partners` WHERE `id` = :pid LIMIT 1");
            $pChk->execute([':pid' => $partnerId]);
            $partner = $pChk->fetch();
            if (!$partner || (string) $partner['status'] !== 'active') {
                throw new RuntimeException('Selected partner must be active to receive territory assignments.');
            }
            (new PartnerService($this->pdo))->assignTerritories($actorId, $partnerId, [$cityId], 100, $cleanReason, $ip);
        } elseif ($prevPartnerIds !== []) {
            $this->logs->record($actorId, 'city.partner_unassigned', 'location', $cityId, ['city_name' => $city['name']], $ip, 'locations', $cleanReason);
        }
    }

    public function createCityInState(int $actorId, int $stateId, string $name, string $code = '', ?string $notes = null, ?string $ip = null): int
    {
        if ($stateId <= 0) {
            $stateId = (int) ($this->gujaratStateId() ?? 0);
        }
        if ($stateId <= 0) {
            throw new RuntimeException('Please select a valid Indian State or Union Territory.');
        }
        $cityId = (new AdminTaxonomyLocationService($this->pdo))->createLocation($actorId, 'city', $stateId, $name, $code, $ip);
        if ($notes !== null && trim($notes) !== '') {
            $this->pdo->prepare("UPDATE `locations` SET `acquisition_notes` = :n WHERE `id` = :id")
                ->execute([':n' => Sanitizer::cleanText($notes, 255), ':id' => $cityId]);
        }
        return $cityId;
    }

    public function createGujaratCity(int $actorId, string $name, string $code = '', ?string $notes = null, ?string $ip = null): int
    {
        return $this->createCityInState($actorId, (int) ($this->gujaratStateId() ?? 0), $name, $code, $notes, $ip);
    }
}
