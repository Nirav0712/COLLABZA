<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AdminRbacService;
use App\Services\AdminUserService;
use App\Services\TerritoryScopeService;
use RuntimeException;

/**
 * Handles Admin User, Brand, Creator, Admin Account & Role/Permission Governance.
 */
final class AdminPeopleController
{
    public function users(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'search' => (string) $request->query('search', ''),
            'role' => (string) $request->query('role', ''),
            'status' => (string) $request->query('status', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $actor = Auth::user();
        $result = (new AdminUserService($pdo))->listUsers($filters, $page, 25, $actor);

        Response::html(View::render('admin/users', [
            'pageTitle' => 'All Users — Admin — COLLABZA',
            'currentPath' => '/admin/users',
            'user' => Auth::user(),
            'profile' => [],
            'filters' => $filters,
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
        ], 'layouts/dashboard'));
    }

    public function brands(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'search' => (string) $request->query('search', ''),
            'role' => 'brand',
            'status' => (string) $request->query('status', ''),
        ];
        $result = (new AdminUserService($pdo))->listUsers($filters, 1, 50, Auth::user());

        Response::html(View::render('admin/brands', [
            'pageTitle' => 'Brands Management — Admin — COLLABZA',
            'currentPath' => '/admin/brands',
            'user' => Auth::user(),
            'profile' => [],
            'filters' => $filters,
            'items' => $result['items'],
            'total' => $result['total'],
        ], 'layouts/dashboard'));
    }

    public function creators(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'search' => (string) $request->query('search', ''),
            'role' => 'creator',
            'status' => (string) $request->query('status', ''),
        ];
        $result = (new AdminUserService($pdo))->listUsers($filters, 1, 50, Auth::user());

        Response::html(View::render('admin/creators', [
            'pageTitle' => 'Creators Management — Admin — COLLABZA',
            'currentPath' => '/admin/creators',
            'user' => Auth::user(),
            'profile' => [],
            'filters' => $filters,
            'items' => $result['items'],
            'total' => $result['total'],
        ], 'layouts/dashboard'));
    }

    public function userDetail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        if (!(new TerritoryScopeService($pdo))->canAccessUser($actor, $id)) {
            Response::html(View::renderSafeError(403, 'Territory Restricted', 'This user is outside your assigned geographical territory.'), 403);
            return;
        }
        $detail = (new AdminUserService($pdo))->userDetail($id, $actor);
        if (!$detail) {
            Response::html(View::renderSafeError(404, 'User Not Found', 'The requested user record could not be found.'), 404);
            return;
        }

        Response::html(View::render('admin/user_detail', [
            'pageTitle' => 'User Detail — Admin — COLLABZA',
            'currentPath' => '/admin/users',
            'user' => Auth::user(),
            'profile' => [],
            'target' => $detail,
        ], 'layouts/dashboard'));
    }

    public function updateUserStatus(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $actor = Auth::user();
        $pdo = Bootstrap::db();
        if (!(new TerritoryScopeService($pdo))->canAccessUser($actor, $id)) {
            Response::html(View::renderSafeError(403, 'Territory Restricted', 'You cannot modify users outside your assigned territory.'), 403);
            return;
        }
        $status = (string) $request->input('status', '');
        $reason = (string) $request->input('reason', '');

        try {
            (new AdminUserService(Bootstrap::db()))->updateStatus(
                (int) $actor['id'],
                (string) $actor['role'],
                $id,
                $status,
                $reason,
                $request->ip()
            );
            Session::flash('success', 'User account status updated and logged.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/users/' . $id);
    }

    public function admins(Request $request): void
    {
        $rbac = new AdminRbacService(Bootstrap::db());
        Response::html(View::render('admin/admins', [
            'pageTitle' => 'Admin Accounts — COLLABZA',
            'currentPath' => '/admin/admins',
            'user' => Auth::user(),
            'profile' => [],
            'admins' => $rbac->listAdmins(),
            'roles' => $rbac->allRoles(),
        ], 'layouts/dashboard'));
    }

    public function storeAdmin(Request $request): void
    {
        $actor = Auth::user();
        try {
            (new AdminRbacService(Bootstrap::db()))->createAdminAccount(
                (int) $actor['id'],
                (string) $actor['role'],
                (string) $request->input('full_name', ''),
                (string) $request->input('email', ''),
                (string) $request->input('password', ''),
                (string) $request->input('account_role', 'admin'),
                $request->input('admin_role_id') ? (int) $request->input('admin_role_id') : null,
                $request->ip()
            );
            Session::flash('success', 'Admin account created.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/admins');
    }

    public function updateAdmin(Request $request, array $params): void
    {
        $actor = Auth::user();
        $id = (int) ($params['id'] ?? 0);
        try {
            (new AdminRbacService(Bootstrap::db()))->updateAdminAssignment(
                (int) $actor['id'],
                (string) $actor['role'],
                $id,
                (int) $request->input('admin_role_id', 0),
                (string) $request->input('status', 'active'),
                (string) $request->input('reason', 'Updated admin assignment'),
                $request->ip()
            );
            Session::flash('success', 'Admin assignment updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/admins');
    }

    public function roles(Request $request): void
    {
        $rbac = new AdminRbacService(Bootstrap::db());
        Response::html(View::render('admin/roles', [
            'pageTitle' => 'Roles & Permissions — COLLABZA',
            'currentPath' => '/admin/roles',
            'user' => Auth::user(),
            'profile' => [],
            'roles' => $rbac->allRoles(),
            'catalog' => AdminRbacService::permissionCatalog(),
        ], 'layouts/dashboard'));
    }

    public function storeRole(Request $request): void
    {
        $actor = Auth::user();
        $perms = $request->input('permissions', []);
        try {
            (new AdminRbacService(Bootstrap::db()))->createRole(
                (int) $actor['id'],
                (string) $request->input('name', ''),
                (string) $request->input('description', ''),
                is_array($perms) ? $perms : [],
                $request->ip()
            );
            Session::flash('success', 'Custom admin role created.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/roles');
    }

    public function updateRole(Request $request, array $params): void
    {
        $actor = Auth::user();
        $id = (int) ($params['id'] ?? 0);
        $perms = $request->input('permissions', []);
        try {
            (new AdminRbacService(Bootstrap::db()))->updateRolePermissions(
                (int) $actor['id'],
                $id,
                (string) $request->input('name', ''),
                (string) $request->input('description', ''),
                is_array($perms) ? $perms : [],
                $request->ip()
            );
            Session::flash('success', 'Role permissions updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/roles');
    }
}
