<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Manages Admin Roles, Granular Permissions, Admin Accounts & Last-Superadmin Protection.
 */
final class AdminRbacService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function permissionCatalog(): array
    {
        return [
            'Dashboard' => ['dashboard.view', 'dashboard.analytics'],
            'Users' => ['users.view', 'users.create', 'users.edit', 'users.suspend', 'users.activate', 'users.delete', 'users.manage'],
            'Brands & Creators' => ['brands.view', 'brands.manage', 'creators.view', 'creators.manage'],
            'Membership & Payments' => [
                'memberships.view', 'memberships.manage', 'memberships.packages.manage',
                'payments.view', 'payments.review', 'payments.approve', 'payments.reject', 'payments.manage',
            ],
            'KYC Verification' => ['kyc.view', 'kyc.review', 'kyc.approve', 'kyc.reject', 'verifications.manage'],
            'Rankings & Leads' => ['rankings.view', 'rankings.manage', 'distribution.view', 'distribution.manage', 'distribution.retry', 'leads.manage'],
            'Marketplace Oversight' => ['requirements.view', 'requirements.manage', 'quotations.view', 'quotations.manage', 'conversations.view_metadata', 'conversations.manage_reports'],
            'Community & Analytics' => ['followers.view', 'followers.manage', 'reviews.view', 'reviews.manage', 'notifications.view', 'notifications.manage', 'analytics.view', 'analytics.export'],
            'Platform & Reports' => ['categories.view', 'categories.manage', 'locations.view', 'locations.manage', 'reports.view', 'reports.export', 'reports.manage'],
            'Franchise & Territories' => ['partners.view', 'partners.manage', 'territories.manage', 'partner_staff.manage', 'partner_reports.view'],
            'Communication & Support' => ['support.view', 'support.reply', 'support.manage', 'support.categories.manage', 'inquiries.view', 'inquiries.manage'],
            'Website & Blogs' => ['cms.view', 'cms.manage', 'cms.publish', 'blogs.view', 'blogs.manage', 'blogs.publish', 'legal.manage'],
            'System & Governance' => ['admins.view', 'admins.manage', 'roles.view', 'roles.manage', 'permissions.manage', 'settings.view', 'settings.manage', 'audit_logs.view', 'audit_logs.export'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allPermissionKeys(): array
    {
        $all = [];
        foreach (self::permissionCatalog() as $group) {
            foreach ($group as $perm) {
                $all[] = $perm;
            }
        }
        return array_values(array_unique($all));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allRoles(): array
    {
        $rows = $this->pdo->query(
            "SELECT r.*, (SELECT COUNT(*) FROM `users` u WHERE u.`admin_role_id` = r.`id`) AS `assigned_users`
             FROM `admin_roles` r
             ORDER BY r.`id` ASC"
        )->fetchAll() ?: [];

        foreach ($rows as &$r) {
            $decoded = json_decode((string) ($r['permissions_json'] ?? '[]'), true);
            $r['permissions'] = is_array($decoded) ? $decoded : [];
        }
        return $rows;
    }

    /**
     * @param array<int, string> $permissions
     */
    public function createRole(int $actorId, string $name, string $description, array $permissions, ?string $ip = null): int
    {
        $cleanName = Sanitizer::cleanText($name, 100);
        if ($cleanName === '') {
            throw new RuntimeException('Role name is required.');
        }
        $slug = Sanitizer::slug($cleanName);
        if ($slug === '' || $slug === 'superadmin') {
            throw new RuntimeException('Invalid or reserved role slug.');
        }

        $exists = $this->pdo->prepare("SELECT `id` FROM `admin_roles` WHERE `slug` = :slug LIMIT 1");
        $exists->execute([':slug' => $slug]);
        if ($exists->fetchColumn()) {
            throw new RuntimeException('An admin role with this name already exists.');
        }

        $filteredPerms = $this->filterPermissions($permissions);
        $stmt = $this->pdo->prepare(
            "INSERT INTO `admin_roles` (`name`, `slug`, `permissions_json`, `description`)
             VALUES (:name, :slug, :perms, :desc)"
        );
        $stmt->execute([
            ':name' => $cleanName,
            ':slug' => $slug,
            ':perms' => json_encode($filteredPerms, JSON_UNESCAPED_SLASHES),
            ':desc' => Sanitizer::cleanText($description, 255),
        ]);
        $roleId = (int) $this->pdo->lastInsertId();

        $this->logs->record($actorId, 'admin_role.created', 'admin_role', $roleId, [
            'name' => $cleanName,
            'slug' => $slug,
            'permissions' => $filteredPerms,
        ], $ip, 'rbac', 'Created custom admin role');

        return $roleId;
    }

    /**
     * @param array<int, string> $permissions
     */
    public function updateRolePermissions(int $actorId, int $roleId, string $name, string $description, array $permissions, ?string $ip = null): void
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `admin_roles` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $roleId]);
        $role = $stmt->fetch();
        if (!$role) {
            throw new RuntimeException('Role not found.');
        }
        if ((string) $role['slug'] === 'superadmin') {
            throw new RuntimeException('Superadmin role permissions cannot be restricted.');
        }

        $cleanName = Sanitizer::cleanText($name, 100) ?: (string) $role['name'];
        $filteredPerms = $this->filterPermissions($permissions);

        $this->pdo->prepare(
            "UPDATE `admin_roles` SET `name` = :name, `description` = :desc, `permissions_json` = :perms WHERE `id` = :id"
        )->execute([
            ':name' => $cleanName,
            ':desc' => Sanitizer::cleanText($description, 255),
            ':perms' => json_encode($filteredPerms, JSON_UNESCAPED_SLASHES),
            ':id' => $roleId,
        ]);

        $this->logs->record($actorId, 'admin_role.updated', 'admin_role', $roleId, [
            'previous_permissions' => json_decode((string) $role['permissions_json'], true),
            'new_permissions' => $filteredPerms,
        ], $ip, 'rbac', 'Updated role permissions');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAdmins(): array
    {
        return $this->pdo->query(
            "SELECT u.`id`, u.`uuid`, u.`full_name`, u.`email`, u.`role`, u.`admin_role_id`, u.`status`, u.`last_login_at`, u.`created_at`,
                    ar.`name` AS `admin_role_name`, ar.`slug` AS `admin_role_slug`
             FROM `users` u
             LEFT JOIN `admin_roles` ar ON ar.`id` = u.`admin_role_id`
             WHERE u.`role` IN ('admin', 'superadmin')
             ORDER BY FIELD(u.`role`, 'superadmin', 'admin'), u.`created_at` DESC"
        )->fetchAll() ?: [];
    }

    public function createAdminAccount(
        int $actorId,
        string $actorRole,
        string $fullName,
        string $email,
        string $password,
        string $accountRole,
        ?int $adminRoleId,
        ?string $ip = null
    ): int {
        $cleanName = Sanitizer::cleanText($fullName, 150);
        $cleanEmail = Sanitizer::email($email);
        if ($cleanName === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Valid full name and email are required.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Password must be at least 8 characters.');
        }
        if (!in_array($accountRole, ['admin', 'superadmin'], true)) {
            throw new RuntimeException('Invalid admin account type.');
        }
        if ($accountRole === 'superadmin' && $actorRole !== 'superadmin') {
            throw new RuntimeException('Only a Superadmin can create another Superadmin account.');
        }

        $dup = $this->pdo->prepare("SELECT `id` FROM `users` WHERE `email` = :email LIMIT 1");
        $dup->execute([':email' => $cleanEmail]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('An account with this email already exists.');
        }

        if ($accountRole === 'admin') {
            if ($adminRoleId === null || $adminRoleId <= 0) {
                throw new RuntimeException('Please select an Admin Role.');
            }
            $rChk = $this->pdo->prepare("SELECT `id`, `slug` FROM `admin_roles` WHERE `id` = :id LIMIT 1");
            $rChk->execute([':id' => $adminRoleId]);
            $rRow = $rChk->fetch();
            if (!$rRow || (string) $rRow['slug'] === 'superadmin') {
                throw new RuntimeException('Invalid admin role selected.');
            }
        } else {
            $adminRoleId = (int) $this->pdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'superadmin' LIMIT 1")->fetchColumn() ?: null;
        }

        $uuid = Sanitizer::uuidV4();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO `users` (`uuid`, `full_name`, `email`, `password_hash`, `role`, `admin_role_id`, `status`, `email_verified_at`)
                 VALUES (:uuid, :name, :email, :hash, :role, :role_id, 'active', NOW())"
            )->execute([
                ':uuid' => $uuid,
                ':name' => $cleanName,
                ':email' => $cleanEmail,
                ':hash' => $hash,
                ':role' => $accountRole,
                ':role_id' => $adminRoleId,
            ]);
            $newId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO `profiles` (`user_id`, `display_name`, `username`, `account_type`)
                 VALUES (:uid, :dname, :uname, 'other')"
            )->execute([
                ':uid' => $newId,
                ':dname' => $cleanName,
                ':uname' => 'admin-' . $newId . '-' . substr(bin2hex(random_bytes(3)), 0, 6),
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $this->logs->record($actorId, 'admin_account.created', 'user', $newId, [
            'role' => $accountRole,
            'admin_role_id' => $adminRoleId,
        ], $ip, 'rbac', 'Created administrative account');

        return $newId;
    }

    public function updateAdminAssignment(int $actorId, string $actorRole, int $targetUserId, int $adminRoleId, string $status, string $reason, ?string $ip = null): void
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `users` WHERE `id` = :id AND `role` IN ('admin', 'superadmin') LIMIT 1");
        $stmt->execute([':id' => $targetUserId]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new RuntimeException('Admin account not found.');
        }

        if (!in_array($status, ['active', 'suspended', 'deactivated'], true)) {
            throw new RuntimeException('Invalid status.');
        }

        if ((string) $target['role'] === 'superadmin') {
            if ($actorRole !== 'superadmin') {
                throw new RuntimeException('Only a Superadmin can modify a Superadmin account.');
            }
            if ($status !== 'active') {
                $this->ensureNotLastActiveSuperadmin($targetUserId);
            }
        }

        $newRoleId = (string) $target['role'] === 'superadmin' ? $target['admin_role_id'] : $adminRoleId;
        if ((string) $target['role'] === 'admin') {
            $rChk = $this->pdo->prepare("SELECT `slug` FROM `admin_roles` WHERE `id` = :id LIMIT 1");
            $rChk->execute([':id' => $adminRoleId]);
            $slug = (string) $rChk->fetchColumn();
            if ($slug === '' || $slug === 'superadmin') {
                throw new RuntimeException('Invalid role assignment for standard admin.');
            }
        }

        $this->pdo->prepare(
            "UPDATE `users` SET `admin_role_id` = :rid, `status` = :st WHERE `id` = :id"
        )->execute([
            ':rid' => $newRoleId,
            ':st' => $status,
            ':id' => $targetUserId,
        ]);

        $this->logs->record($actorId, 'admin_account.updated', 'user', $targetUserId, [
            'previous_status' => $target['status'],
            'new_status' => $status,
            'previous_admin_role_id' => $target['admin_role_id'],
            'new_admin_role_id' => $newRoleId,
        ], $ip, 'rbac', $reason ?: 'Updated admin assignment');
    }

    public function ensureNotLastActiveSuperadmin(int $targetUserId): void
    {
        $activeCount = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `users` WHERE `role` = 'superadmin' AND `status` = 'active'"
        )->fetchColumn();

        $chk = $this->pdo->prepare("SELECT `role`, `status` FROM `users` WHERE `id` = :id LIMIT 1");
        $chk->execute([':id' => $targetUserId]);
        $row = $chk->fetch();
        if ($row && (string) $row['role'] === 'superadmin' && (string) $row['status'] === 'active' && $activeCount <= 1) {
            throw new RuntimeException('Cannot suspend, deactivate, or delete the last active Superadmin account.');
        }
    }

    /**
     * @param array<int, string> $permissions
     * @return array<int, string>
     */
    private function filterPermissions(array $permissions): array
    {
        $allowed = self::allPermissionKeys();
        $clean = [];
        foreach ($permissions as $p) {
            $p = trim((string) $p);
            if (in_array($p, $allowed, true)) {
                $clean[] = $p;
            }
        }
        return array_values(array_unique($clean));
    }
}
