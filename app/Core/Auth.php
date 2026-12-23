<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\UserModel;

/**
 * Session-backed authentication and role/permission helper.
 */
final class Auth
{
    private const KEY_USER_ID = '_auth_user_id';
    private const KEY_USER_ROLE = '_auth_user_role';

    /** @var array<string, mixed>|null */
    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    public static function resetCache(): void
    {
        self::$cachedUser = null;
        self::$loaded = false;
    }

    public static function id(): ?int
    {
        $id = Session::get(self::KEY_USER_ID);
        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }

        self::$loaded = true;
        $userId = self::id();
        if ($userId === null) {
            return null;
        }

        $pdo = Bootstrap::db();
        $user = (new UserModel($pdo))->findActiveWithRoleAndProfile($userId);
        if ($user === null) {
            // Account no longer exists or is no longer active
            self::clearAuthKeys();
            return null;
        }

        self::$cachedUser = $user;
        return self::$cachedUser;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user !== null ? (string) $user['role'] : null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $role = self::role();
        return $role !== null && in_array($role, $roles, true);
    }

    public static function hasPermission(string $permission): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }

        $role = (string) $user['role'];
        if ($role === 'superadmin') {
            return true;
        }
        if ($role !== 'admin') {
            return false;
        }

        $permissions = $user['admin_permissions'] ?? [];
        if (!is_array($permissions)) {
            return false;
        }

        if (in_array('*', $permissions, true) || in_array($permission, $permissions, true)) {
            return true;
        }

        // Backward-compatible coarse <-> granular permission implications
        $implications = [
            'dashboard.analytics' => ['dashboard.view', 'analytics.view'],
            'users.view' => ['users.manage'],
            'users.create' => ['users.manage'],
            'users.edit' => ['users.manage'],
            'users.suspend' => ['users.manage'],
            'users.activate' => ['users.manage'],
            'users.delete' => ['users.manage'],
            'brands.view' => ['brands.manage'],
            'creators.view' => ['creators.manage'],
            'memberships.view' => ['memberships.manage'],
            'memberships.packages.manage' => ['memberships.manage'],
            'payments.view' => ['payments.manage'],
            'payments.review' => ['payments.manage'],
            'payments.approve' => ['payments.manage'],
            'payments.reject' => ['payments.manage'],
            'payments.manage' => ['payments.review', 'payments.approve', 'payments.reject'],
            'kyc.view' => ['verifications.manage'],
            'kyc.review' => ['verifications.manage'],
            'kyc.approve' => ['verifications.manage'],
            'kyc.reject' => ['verifications.manage'],
            'verifications.manage' => ['kyc.review', 'kyc.approve', 'kyc.reject'],
            'rankings.view' => ['rankings.manage'],
            'distribution.view' => ['leads.manage', 'distribution.manage'],
            'distribution.manage' => ['leads.manage'],
            'distribution.retry' => ['leads.manage', 'distribution.manage'],
            'leads.manage' => ['distribution.manage', 'distribution.retry'],
            'requirements.view' => ['requirements.manage'],
            'quotations.view' => ['quotations.manage'],
            'reviews.view' => ['reviews.manage'],
            'categories.view' => ['categories.manage'],
            'locations.view' => ['locations.manage'],
            'reports.view' => ['reports.manage'],
            'reports.export' => ['reports.manage'],
            'analytics.export' => ['analytics.view'],
            'settings.view' => ['settings.manage'],
            'support.view' => ['support.manage', 'support.reply'],
            'support.reply' => ['support.manage'],
            'support.categories.manage' => ['support.manage'],
            'inquiries.view' => ['inquiries.manage'],
            'cms.view' => ['cms.manage', 'cms.publish'],
            'cms.manage' => ['cms.publish'],
            'blogs.view' => ['blogs.manage', 'blogs.publish'],
            'blogs.manage' => ['blogs.publish'],
        ];

        foreach ($implications[$permission] ?? [] as $alias) {
            if (in_array($alias, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set(self::KEY_USER_ID, (int) $user['id']);
        Session::set(self::KEY_USER_ROLE, (string) $user['role']);
        self::resetCache();
    }

    public static function logout(): void
    {
        self::clearAuthKeys();
        Session::destroy();
        $secConfig = Bootstrap::config('security');
        Session::start($secConfig['session'] ?? []);
    }

    public static function dashboardPath(?string $role = null): string
    {
        $r = $role ?? self::role();
        switch ($r) {
            case 'brand':
                return '/brand/dashboard';
            case 'creator':
                return '/creator/dashboard';
            case 'admin':
            case 'superadmin':
                return '/admin/dashboard';
            default:
                return '/login';
        }
    }

    private static function clearAuthKeys(): void
    {
        Session::forget(self::KEY_USER_ID);
        Session::forget(self::KEY_USER_ROLE);
        self::$cachedUser = null;
        self::$loaded = true;
    }
}
