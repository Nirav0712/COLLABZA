<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Resolves and enforces server-side Territory Scope (GLOBAL vs Partner-assigned territories).
 */
final class TerritoryScopeService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{is_global: bool, partner_id: ?int, partner_status: ?string, partner_name: ?string, is_partner_admin: bool, location_ids: array<int, int>}
     */
    public function contextForUser(array $user): array
    {
        if (($user['role'] ?? '') === 'superadmin') {
            return [
                'is_global' => true,
                'partner_id' => null,
                'partner_status' => 'active',
                'partner_name' => null,
                'is_partner_admin' => false,
                'location_ids' => [],
            ];
        }

        $uid = (int) ($user['id'] ?? 0);
        // 1. Check if user is a primary Partner Admin
        $pStmt = $this->pdo->prepare("SELECT `id`, `partner_name`, `status` FROM `partners` WHERE `partner_admin_user_id` = :uid LIMIT 1");
        $pStmt->execute([':uid' => $uid]);
        $partner = $pStmt->fetch();
        $isPartnerAdmin = true;

        // 2. Otherwise check if user is Partner Staff
        if (!$partner) {
            $isPartnerAdmin = false;
            $sStmt = $this->pdo->prepare(
                "SELECT p.`id`, p.`partner_name`, p.`status`
                 FROM `partner_staff` ps
                 INNER JOIN `partners` p ON p.`id` = ps.`partner_id`
                 WHERE ps.`user_id` = :uid AND ps.`is_active` = 1
                 LIMIT 1"
            );
            $sStmt->execute([':uid' => $uid]);
            $partner = $sStmt->fetch();
        }

        if (!$partner) {
            // Regular global/operations admin not bound to a specific franchise partner
            return [
                'is_global' => true,
                'partner_id' => null,
                'partner_status' => 'active',
                'partner_name' => null,
                'is_partner_admin' => false,
                'location_ids' => [],
            ];
        }

        $pid = (int) $partner['id'];
        $tStmt = $this->pdo->prepare(
            "SELECT `location_id` FROM `partner_territories` WHERE `partner_id` = :pid AND `is_active` = 1"
        );
        $tStmt->execute([':pid' => $pid]);
        $locIds = array_map('intval', $tStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

        return [
            'is_global' => false,
            'partner_id' => $pid,
            'partner_status' => (string) $partner['status'],
            'partner_name' => (string) $partner['partner_name'],
            'is_partner_admin' => $isPartnerAdmin,
            'location_ids' => $this->expandDescendantLocationIds($locIds),
        ];
    }

    public function canAccessUser(array $actor, int $targetUserId): bool
    {
        $ctx = $this->contextForUser($actor);
        if ($ctx['is_global']) {
            return true;
        }
        if ($ctx['partner_status'] !== 'active' || $ctx['partner_id'] === null) {
            return false;
        }

        // Check explicit partner_user_assignments first
        $stmt = $this->pdo->prepare("SELECT `partner_id` FROM `partner_user_assignments` WHERE `user_id` = :uid LIMIT 1");
        $stmt->execute([':uid' => $targetUserId]);
        $assignedPid = $stmt->fetchColumn();
        if ($assignedPid !== false && $assignedPid !== null) {
            return (int) $assignedPid === (int) $ctx['partner_id'];
        }

        // Fallback: check target user's normalized profile location against expanded territory IDs
        if ($ctx['location_ids'] === []) {
            return false;
        }
        $pStmt = $this->pdo->prepare("SELECT `country_id`, `state_id`, `city_id`, `locality_id` FROM `profiles` WHERE `user_id` = :uid LIMIT 1");
        $pStmt->execute([':uid' => $targetUserId]);
        $prof = $pStmt->fetch();
        if (!$prof) {
            return false;
        }

        foreach (['locality_id', 'city_id', 'state_id', 'country_id'] as $col) {
            if (!empty($prof[$col]) && in_array((int) $prof[$col], $ctx['location_ids'], true)) {
                return true;
            }
        }
        return false;
    }

    public function canAccessLocation(array $actor, int $locationId): bool
    {
        $ctx = $this->contextForUser($actor);
        if ($ctx['is_global']) {
            return true;
        }
        if ($ctx['partner_status'] !== 'active') {
            return false;
        }
        return in_array($locationId, $ctx['location_ids'], true);
    }

    /**
     * Expands assigned country/state/city IDs down to all child locations inside those territories.
     *
     * @param array<int, int> $seedIds
     * @return array<int, int>
     */
    private function expandDescendantLocationIds(array $seedIds): array
    {
        if ($seedIds === []) {
            return [];
        }
        $all = array_flip($seedIds);
        $frontier = $seedIds;
        for ($depth = 0; $depth < 6 && $frontier !== []; $depth++) {
            $placeholders = implode(',', array_fill(0, count($frontier), '?'));
            $stmt = $this->pdo->prepare("SELECT `id` FROM `locations` WHERE `parent_id` IN ({$placeholders})");
            $stmt->execute($frontier);
            $children = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $next = [];
            foreach ($children as $cid) {
                if (!isset($all[$cid])) {
                    $all[$cid] = true;
                    $next[] = $cid;
                }
            }
            $frontier = $next;
        }
        return array_keys($all);
    }
}
