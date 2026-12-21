<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Multi-City Franchise & City Partner Governance Service.
 */
final class PartnerService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @return array<string, mixed>
     */
    public function globalDashboard(): array
    {
        $summary = [
            'total_partners' => (int) $this->pdo->query("SELECT COUNT(*) FROM `partners`")->fetchColumn(),
            'active_partners' => (int) $this->pdo->query("SELECT COUNT(*) FROM `partners` WHERE `status` = 'active'")->fetchColumn(),
            'suspended_partners' => (int) $this->pdo->query("SELECT COUNT(*) FROM `partners` WHERE `status` IN ('suspended', 'deactivated')")->fetchColumn(),
            'countries_covered' => (int) $this->pdo->query("SELECT COUNT(DISTINCT `location_id`) FROM `partner_territories` WHERE `scope_level` = 'country' AND `is_active` = 1")->fetchColumn(),
            'states_covered' => (int) $this->pdo->query("SELECT COUNT(DISTINCT `location_id`) FROM `partner_territories` WHERE `scope_level` = 'state' AND `is_active` = 1")->fetchColumn(),
            'cities_covered' => (int) $this->pdo->query("SELECT COUNT(DISTINCT `location_id`) FROM `partner_territories` WHERE `scope_level` = 'city' AND `is_active` = 1")->fetchColumn(),
        ];

        $partners = $this->pdo->query(
            "SELECT p.*,
                    u.`full_name` AS `admin_name`, u.`email` AS `admin_email`,
                    (SELECT COUNT(*) FROM `partner_territories` pt WHERE pt.`partner_id` = p.`id` AND pt.`is_active` = 1) AS `territory_count`,
                    (SELECT COUNT(*) FROM `partner_user_assignments` pua WHERE pua.`partner_id` = p.`id`) AS `assigned_users`,
                    (SELECT COUNT(*) FROM `memberships` m WHERE m.`partner_id` = p.`id` AND m.`status` = 'active') AS `active_memberships`,
                    (SELECT COALESCE(SUM(pay.`amount`), 0) FROM `payments` pay WHERE pay.`partner_id` = p.`id` AND pay.`status` = 'approved') AS `revenue_total`
             FROM `partners` p
             LEFT JOIN `users` u ON u.`id` = p.`partner_admin_user_id`
             ORDER BY p.`created_at` DESC"
        )->fetchAll() ?: [];

        return ['summary' => $summary, 'partners' => $partners];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createPartner(int $actorId, array $data, ?string $ip = null): int
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($data['partner_code'] ?? '')) ?? '');
        $name = Sanitizer::cleanText((string) ($data['partner_name'] ?? ''), 150);
        $biz = Sanitizer::cleanText((string) ($data['business_name'] ?? ''), 180);
        $person = Sanitizer::cleanText((string) ($data['contact_person'] ?? ''), 150);
        $email = Sanitizer::normalizeEmail((string) ($data['contact_email'] ?? ''));
        $mobile = Sanitizer::cleanText((string) ($data['contact_mobile'] ?? ''), 30);

        if ($code === '' || $name === '' || $biz === '' || $person === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Partner code, name, business name, contact person, and valid email are required.');
        }

        $dup = $this->pdo->prepare("SELECT `id` FROM `partners` WHERE `partner_code` = :c LIMIT 1");
        $dup->execute([':c' => $code]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('Partner code already exists.');
        }

        $adminUid = !empty($data['partner_admin_user_id']) ? (int) $data['partner_admin_user_id'] : null;
        if ($adminUid === null && !empty($data['admin_password'])) {
            $partnerRoleId = (int) $this->pdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'partner-admin' LIMIT 1")->fetchColumn();
            $adminEmail = Sanitizer::normalizeEmail((string) (!empty($data['admin_email']) ? $data['admin_email'] : $email));
            // Do not create duplicate user if email already exists; link existing admin instead
            $existingStmt = $this->pdo->prepare("SELECT `id`, `role` FROM `users` WHERE `email` = :em LIMIT 1");
            $existingStmt->execute([':em' => $adminEmail]);
            $existingUser = $existingStmt->fetch();
            if ($existingUser) {
                $adminUid = (int) $existingUser['id'];
            } else {
                $adminUid = (new AdminRbacService($this->pdo))->createAdminAccount(
                    $actorId,
                    'superadmin',
                    $person,
                    $adminEmail,
                    (string) $data['admin_password'],
                    'admin',
                    $partnerRoleId > 0 ? $partnerRoleId : null,
                    $ip
                );
            }
        }

        $this->pdo->prepare(
            "INSERT INTO `partners` (`partner_code`, `partner_name`, `business_name`, `contact_person`, `contact_email`, `contact_mobile`, `partner_admin_user_id`, `commission_rate`, `commission_type`, `start_date`, `expiry_date`, `status`, `notes`, `created_by`)
             VALUES (:code, :name, :biz, :person, :email, :mob, :auid, :crate, :ctype, :sdate, :edate, 'active', :notes, :cby)"
        )->execute([
            ':code' => $code,
            ':name' => $name,
            ':biz' => $biz,
            ':person' => $person,
            ':email' => $email,
            ':mob' => $mobile ?: null,
            ':auid' => $adminUid,
            ':crate' => (float) ($data['commission_rate'] ?? 0),
            ':ctype' => ($data['commission_type'] ?? 'percentage') === 'fixed' ? 'fixed' : 'percentage',
            ':sdate' => !empty($data['start_date']) ? (string) $data['start_date'] : date('Y-m-d'),
            ':edate' => !empty($data['expiry_date']) ? (string) $data['expiry_date'] : null,
            ':notes' => Sanitizer::cleanText((string) ($data['notes'] ?? ''), 1000) ?: null,
            ':cby' => $actorId,
        ]);
        $pid = (int) $this->pdo->lastInsertId();

        $this->logs->record($actorId, 'partner.created', 'partner', $pid, [
            'partner_code' => $code,
            'partner_name' => $name,
            'partner_admin_user_id' => $adminUid,
        ], $ip, 'franchise', 'Created city/franchise partner');

        return $pid;
    }

    public function updatePartnerStatus(int $actorId, int $partnerId, string $status, string $reason, ?string $ip = null): void
    {
        if (!in_array($status, ['active', 'suspended', 'deactivated'], true)) {
            throw new RuntimeException('Invalid partner status.');
        }
        $cleanReason = Sanitizer::cleanText($reason, 255);
        if (mb_strlen($cleanReason) < 3) {
            throw new RuntimeException('A status change reason is required.');
        }

        $stmt = $this->pdo->prepare("SELECT `id`, `status` FROM `partners` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $partnerId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Partner not found.');
        }

        $this->pdo->prepare("UPDATE `partners` SET `status` = :st WHERE `id` = :id")->execute([':st' => $status, ':id' => $partnerId]);
        $this->logs->record($actorId, 'partner.status_changed', 'partner', $partnerId, [
            'previous_status' => $row['status'],
            'new_status' => $status,
        ], $ip, 'franchise', $cleanReason);
    }

    /**
     * @param array<int, int> $locationIds
     */
    public function assignTerritories(int $actorId, int $partnerId, array $locationIds, int $priority = 100, string $reason = 'Assigned territory', ?string $ip = null): int
    {
        $pChk = $this->pdo->prepare("SELECT `id` FROM `partners` WHERE `id` = :id LIMIT 1");
        $pChk->execute([':id' => $partnerId]);
        if (!$pChk->fetchColumn()) {
            throw new RuntimeException('Partner not found.');
        }

        $count = 0;
        foreach ($locationIds as $lid) {
            $lid = (int) $lid;
            if ($lid <= 0) {
                continue;
            }
            $locStmt = $this->pdo->prepare("SELECT `id`, `type` FROM `locations` WHERE `id` = :id LIMIT 1");
            $locStmt->execute([':id' => $lid]);
            $loc = $locStmt->fetch();
            if (!$loc) {
                continue;
            }
            $scope = (string) $loc['type'];
            if (!in_array($scope, ['country', 'state', 'district', 'city', 'area', 'locality'], true)) {
                $scope = 'locality';
            }

            $this->pdo->prepare(
                "INSERT INTO `partner_territories` (`partner_id`, `location_id`, `scope_level`, `priority`, `is_active`, `assigned_by`)
                 VALUES (:pid, :lid, :sc, :pr, 1, :aid)
                 ON DUPLICATE KEY UPDATE `is_active` = 1, `priority` = VALUES(`priority`), `assigned_by` = VALUES(`assigned_by`)"
            )->execute([
                ':pid' => $partnerId,
                ':lid' => $lid,
                ':sc' => $scope,
                ':pr' => max(1, $priority),
                ':aid' => $actorId,
            ]);

            $this->pdo->prepare(
                "INSERT INTO `territory_assignment_history` (`location_id`, `previous_partner_id`, `new_partner_id`, `action`, `reason`, `changed_by`)
                 VALUES (:lid, NULL, :pid, 'assigned', :reason, :aid)"
            )->execute([':lid' => $lid, ':pid' => $partnerId, ':reason' => $reason, ':aid' => $actorId]);
            $count++;
        }

        if ($count > 0) {
            $this->logs->record($actorId, 'territory.assigned', 'partner', $partnerId, [
                'location_ids' => $locationIds,
                'count' => $count,
            ], $ip, 'franchise', $reason);
        }
        return $count;
    }

    public function transferTerritory(int $actorId, int $locationId, int $fromPartnerId, int $toPartnerId, string $reason, ?string $ip = null): void
    {
        $cleanReason = Sanitizer::cleanText($reason, 255);
        if (mb_strlen($cleanReason) < 3) {
            throw new RuntimeException('Transfer reason is required.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("UPDATE `partner_territories` SET `is_active` = 0 WHERE `partner_id` = :pid AND `location_id` = :lid")
                ->execute([':pid' => $fromPartnerId, ':lid' => $locationId]);

            $locType = (string) ($this->pdo->query("SELECT `type` FROM `locations` WHERE `id` = " . (int) $locationId)->fetchColumn() ?: 'city');
            if (!in_array($locType, ['country', 'state', 'district', 'city', 'area', 'locality'], true)) {
                $locType = 'locality';
            }

            $this->pdo->prepare(
                "INSERT INTO `partner_territories` (`partner_id`, `location_id`, `scope_level`, `priority`, `is_active`, `assigned_by`)
                 VALUES (:pid, :lid, :sc, 100, 1, :aid)
                 ON DUPLICATE KEY UPDATE `is_active` = 1, `assigned_by` = VALUES(`assigned_by`)"
            )->execute([':pid' => $toPartnerId, ':lid' => $locationId, ':sc' => $locType, ':aid' => $actorId]);

            $this->pdo->prepare(
                "INSERT INTO `territory_assignment_history` (`location_id`, `previous_partner_id`, `new_partner_id`, `action`, `reason`, `changed_by`)
                 VALUES (:lid, :prev, :next, 'transferred', :reason, :aid)"
            )->execute([
                ':lid' => $locationId,
                ':prev' => $fromPartnerId,
                ':next' => $toPartnerId,
                ':reason' => $cleanReason,
                ':aid' => $actorId,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $this->logs->record($actorId, 'territory.transferred', 'location', $locationId, [
            'from_partner_id' => $fromPartnerId,
            'to_partner_id' => $toPartnerId,
        ], $ip, 'franchise', $cleanReason);
    }

    /**
     * Creates subordinate Partner Staff — enforces staff permissions <= Partner Admin permissions and blocks superadmin creation.
     */
    public function createPartnerStaff(
        array $actor,
        int $partnerId,
        string $fullName,
        string $email,
        string $password,
        int $staffRoleId,
        ?string $ip = null
    ): int {
        $roleStmt = $this->pdo->prepare("SELECT `id`, `name`, `slug`, `permissions_json` FROM `admin_roles` WHERE `id` = :id LIMIT 1");
        $roleStmt->execute([':id' => $staffRoleId]);
        $targetRole = $roleStmt->fetch();
        if (!$targetRole || (string) $targetRole['slug'] === 'superadmin') {
            throw new RuntimeException('Invalid partner staff role.');
        }

        // Prevent privilege escalation: staff cannot receive permissions the Partner Admin lacks
        if (($actor['role'] ?? '') !== 'superadmin') {
            $actorPerms = is_array($actor['admin_permissions'] ?? null) ? $actor['admin_permissions'] : [];
            $staffPerms = json_decode((string) ($targetRole['permissions_json'] ?? '[]'), true) ?: [];
            if (!in_array('*', $actorPerms, true)) {
                foreach ($staffPerms as $sp) {
                    if (!in_array($sp, $actorPerms, true)) {
                        throw new RuntimeException("Cannot assign role granting '{$sp}' because you do not hold that permission.");
                    }
                }
            }
        }

        $uid = (new AdminRbacService($this->pdo))->createAdminAccount(
            (int) $actor['id'],
            (string) $actor['role'],
            $fullName,
            $email,
            $password,
            'admin',
            $staffRoleId,
            $ip
        );

        $this->pdo->prepare(
            "INSERT INTO `partner_staff` (`partner_id`, `user_id`, `staff_role_name`, `assigned_by`, `is_active`)
             VALUES (:pid, :uid, :rname, :aid, 1)"
        )->execute([
            ':pid' => $partnerId,
            ':uid' => $uid,
            ':rname' => (string) $targetRole['name'],
            ':aid' => (int) $actor['id'],
        ]);

        return $uid;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listTerritories(?int $partnerId = null): array
    {
        $where = $partnerId ? 'WHERE pt.`partner_id` = ' . (int) $partnerId : '';
        return $this->pdo->query(
            "SELECT pt.*, p.`partner_name`, p.`partner_code`, l.`name` AS `location_name`, l.`type` AS `location_type`
             FROM `partner_territories` pt
             INNER JOIN `partners` p ON p.`id` = pt.`partner_id`
             INNER JOIN `locations` l ON l.`id` = pt.`location_id`
             {$where}
             ORDER BY p.`partner_name` ASC, pt.`priority` ASC"
        )->fetchAll() ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStaff(?int $partnerId = null): array
    {
        $where = $partnerId ? 'WHERE ps.`partner_id` = ' . (int) $partnerId : '';
        return $this->pdo->query(
            "SELECT ps.*, p.`partner_name`, u.`full_name`, u.`email`, u.`status` AS `user_status`, ar.`name` AS `role_name`
             FROM `partner_staff` ps
             INNER JOIN `partners` p ON p.`id` = ps.`partner_id`
             INNER JOIN `users` u ON u.`id` = ps.`user_id`
             LEFT JOIN `admin_roles` ar ON ar.`id` = u.`admin_role_id`
             {$where}
             ORDER BY ps.`created_at` DESC"
        )->fetchAll() ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function partnerMemberships(?int $partnerId = null): array
    {
        $where = $partnerId ? 'WHERE m.`partner_id` = ' . (int) $partnerId : 'WHERE m.`partner_id` IS NOT NULL';
        return $this->pdo->query(
            "SELECT m.*, u.`full_name`, u.`email`, p.`partner_name`
             FROM `memberships` m
             INNER JOIN `users` u ON u.`id` = m.`user_id`
             LEFT JOIN `partners` p ON p.`id` = m.`partner_id`
             {$where}
             ORDER BY m.`created_at` DESC LIMIT 100"
        )->fetchAll() ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function partnerPayments(?int $partnerId = null): array
    {
        $where = $partnerId ? 'WHERE pay.`partner_id` = ' . (int) $partnerId : 'WHERE pay.`partner_id` IS NOT NULL';
        return $this->pdo->query(
            "SELECT pay.*, u.`full_name`, u.`email`, p.`partner_name`
             FROM `payments` pay
             INNER JOIN `users` u ON u.`id` = pay.`user_id`
             LEFT JOIN `partners` p ON p.`id` = pay.`partner_id`
             {$where}
             ORDER BY pay.`created_at` DESC LIMIT 100"
        )->fetchAll() ?: [];
    }
}
