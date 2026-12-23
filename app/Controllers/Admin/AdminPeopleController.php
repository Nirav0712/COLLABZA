<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Sanitizer;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\SocialLinkModel;
use App\Services\AdminLogService;
use App\Services\AdminRbacService;
use App\Services\AdminUserService;
use App\Services\LinkValidatorService;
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
            'platforms' => LinkValidatorService::PLATFORMS,
            'customIcons' => LinkValidatorService::CUSTOM_ICONS,
        ], 'layouts/dashboard'));
    }

    public function storeUserLink(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $actor = Auth::user();
        $pdo = Bootstrap::db();
        if (!(new TerritoryScopeService($pdo))->canAccessUser($actor, $id)) {
            Response::html(View::renderSafeError(403, 'Territory Restricted', 'You cannot modify users outside your assigned territory.'), 403);
            return;
        }
        $detail = (new AdminUserService($pdo))->userDetail($id, $actor);
        if (!$detail) {
            Response::html(View::renderSafeError(404, 'User Not Found', 'The requested user record could not be found.'), 404);
            return;
        }

        $input = $request->all();
        $platform = LinkValidatorService::normalizePlatformKey((string) ($input['platform'] ?? ''), true) ?? '';
        $title = trim((string) ($input['title'] ?? ''));
        $rawUrl = trim((string) ($input['url'] ?? ''));
        $sortRaw = $input['sort_order'] ?? null;
        $sortOrder = ($sortRaw !== null && $sortRaw !== '') ? max(0, (int) $sortRaw) : null;
        $isActive = ($input['is_active'] ?? '1') === '1';
        $customIcon = LinkValidatorService::normalizeCustomIcon(isset($input['custom_icon']) ? (string) $input['custom_icon'] : null);

        $validator = new Validator();
        $validator->validate(array_merge($input, ['platform' => $platform]), [
            'platform' => 'required|in:' . implode(',', array_keys(LinkValidatorService::PLATFORMS)),
            'title' => 'max:120',
            'url' => 'required|max:500',
        ]);
        $urlCheck = LinkValidatorService::validateSocialUrl($platform, $rawUrl);
        if (!$urlCheck['ok']) {
            $validator->addError('url', (string) ($urlCheck['error'] ?? 'Invalid URL.'));
        }
        if ($validator->errors() !== []) {
            $firstErr = 'Please enter a valid platform and URL.';
            foreach ($validator->errors() as $msgs) {
                if (is_array($msgs) && !empty($msgs[0])) {
                    $firstErr = (string) $msgs[0];
                    break;
                }
            }
            Session::flash('error', $firstErr);
            Response::redirect('/admin/users/' . $id);
        }

        $canonical = (string) ($urlCheck['platform'] ?? $platform);
        $linkId = (new SocialLinkModel($pdo))->create(
            $id,
            $canonical,
            $title !== '' ? Sanitizer::cleanText($title, 120) : null,
            (string) $urlCheck['url'],
            $sortOrder,
            $isActive,
            $customIcon
        );
        (new AdminLogService($pdo))->record((int) $actor['id'], 'user.social_link_added', 'social_link', $linkId, [
            'target_user_id' => $id,
            'platform' => $canonical,
            'is_active' => $isActive,
        ], $request->ip(), 'users', 'Admin added user social link');

        Session::flash('success', 'Social link added to user profile.');
        Response::redirect('/admin/users/' . $id);
    }

    public function updateUserLink(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $linkId = (int) ($params['linkId'] ?? 0);
        $actor = Auth::user();
        $pdo = Bootstrap::db();
        if (!(new TerritoryScopeService($pdo))->canAccessUser($actor, $id)) {
            Response::html(View::renderSafeError(403, 'Territory Restricted', 'You cannot modify users outside your assigned territory.'), 403);
            return;
        }
        $model = new SocialLinkModel($pdo);
        $existing = $model->findOwned($linkId, $id);
        if ($existing === null) {
            Session::flash('error', 'Social link record not found for this user.');
            Response::redirect('/admin/users/' . $id);
        }

        $input = $request->all();
        $platform = LinkValidatorService::normalizePlatformKey((string) ($input['platform'] ?? ''), true) ?? '';
        $title = trim((string) ($input['title'] ?? ''));
        $rawUrl = trim((string) ($input['url'] ?? ''));
        $sortRaw = $input['sort_order'] ?? null;
        $sortOrder = ($sortRaw !== null && $sortRaw !== '') ? max(0, (int) $sortRaw) : null;
        $isActive = ($input['is_active'] ?? '1') === '1';
        $customIcon = LinkValidatorService::normalizeCustomIcon(isset($input['custom_icon']) ? (string) $input['custom_icon'] : null);

        $urlCheck = LinkValidatorService::validateSocialUrl($platform, $rawUrl);
        if (!$urlCheck['ok']) {
            Session::flash('error', (string) ($urlCheck['error'] ?? 'Invalid URL.'));
            Response::redirect('/admin/users/' . $id);
        }

        $canonical = (string) ($urlCheck['platform'] ?? $platform);
        $model->updateOwned(
            $linkId,
            $id,
            $canonical,
            $title !== '' ? Sanitizer::cleanText($title, 120) : null,
            (string) $urlCheck['url'],
            $isActive,
            $sortOrder,
            $customIcon
        );
        (new AdminLogService($pdo))->record((int) $actor['id'], 'user.social_link_updated', 'social_link', $linkId, [
            'target_user_id' => $id,
            'platform' => $canonical,
            'is_active' => $isActive,
        ], $request->ip(), 'users', 'Admin updated user social link');

        Session::flash('success', 'User social link updated.');
        Response::redirect('/admin/users/' . $id);
    }

    public function deleteUserLink(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $linkId = (int) ($params['linkId'] ?? 0);
        $actor = Auth::user();
        $pdo = Bootstrap::db();
        if (!(new TerritoryScopeService($pdo))->canAccessUser($actor, $id)) {
            Response::html(View::renderSafeError(403, 'Territory Restricted', 'You cannot modify users outside your assigned territory.'), 403);
            return;
        }
        $model = new SocialLinkModel($pdo);
        $existing = $model->findOwned($linkId, $id);
        if ($existing === null) {
            Session::flash('error', 'Social link record not found for this user.');
            Response::redirect('/admin/users/' . $id);
        }

        $model->deleteOwned($linkId, $id);
        (new AdminLogService($pdo))->record((int) $actor['id'], 'user.social_link_deleted', 'social_link', $linkId, [
            'target_user_id' => $id,
            'platform' => $existing['platform'] ?? 'custom',
        ], $request->ip(), 'users', 'Admin deleted user social link');

        Session::flash('success', 'User social link removed.');
        Response::redirect('/admin/users/' . $id);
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
