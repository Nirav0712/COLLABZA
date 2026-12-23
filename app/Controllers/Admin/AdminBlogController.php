<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\BlogService;
use RuntimeException;

/**
 * Superadmin / Authorized Blog Management Controller (/admin/blogs).
 */
final class AdminBlogController
{
    public function index(Request $request): void
    {
        $svc = new BlogService(Bootstrap::db());
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
        ];
        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? $svc->findById($editId) : null;

        Response::html(View::render('admin/blogs', [
            'pageTitle' => 'Blog Management — Admin — COLLABZA',
            'currentPath' => '/admin/blogs',
            'user' => Auth::user(),
            'profile' => [],
            'filters' => $filters,
            'posts' => $svc->adminList($filters),
            'categories' => $svc->categories(false),
            'editing' => $editing,
        ], 'layouts/dashboard'));
    }

    public function save(Request $request): void
    {
        $actor = Auth::user();
        $id = $request->input('id') ? (int) $request->input('id') : null;
        $status = (string) $request->input('status', 'draft');
        if (in_array($status, ['published', 'scheduled'], true) && !Auth::hasPermission('blogs.publish')) {
            Response::html(View::renderSafeError(403, 'Permission Denied', 'You do not have permission to publish blog posts.'), 403);
            return;
        }

        try {
            $postId = (new BlogService(Bootstrap::db()))->savePost(
                (int) $actor['id'],
                $id,
                $request->all(),
                $_FILES['featured_image'] ?? null,
                (string) Bootstrap::config('app')['paths']['uploads'],
                $request->ip()
            );
            Session::flash('success', $id ? 'Blog article updated.' : 'Blog article created.');
            Response::redirect('/admin/blogs?edit=' . $postId);
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/blogs' . ($id ? '?edit=' . $id : ''));
        }
    }

    public function status(Request $request, array $params): void
    {
        $actor = Auth::user();
        $id = (int) ($params['id'] ?? 0);
        $newStatus = (string) $request->input('status', 'draft');
        if ($newStatus === 'published' && !Auth::hasPermission('blogs.publish')) {
            Response::html(View::renderSafeError(403, 'Permission Denied', 'Publishing requires blogs.publish permission.'), 403);
            return;
        }
        try {
            (new BlogService(Bootstrap::db()))->setStatus((int) $actor['id'], $id, $newStatus, $request->ip());
            Session::flash('success', 'Blog status updated to ' . ucfirst($newStatus) . '.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/blogs');
    }

    public function delete(Request $request, array $params): void
    {
        $actor = Auth::user();
        $id = (int) ($params['id'] ?? 0);
        try {
            (new BlogService(Bootstrap::db()))->deletePost(
                (int) $actor['id'],
                $id,
                (string) Bootstrap::config('app')['paths']['uploads'],
                $request->ip()
            );
            Session::flash('success', 'Blog article deleted permanently.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/blogs');
    }
}
