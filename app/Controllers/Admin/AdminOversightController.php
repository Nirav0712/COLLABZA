<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AdminOversightService;
use RuntimeException;

/**
 * Handles privacy-respecting oversight for Quotations, Conversations (metadata + reports), Followers & Notifications.
 */
final class AdminOversightController
{
    public function quotations(Request $request): void
    {
        $status = (string) $request->query('status', '');
        $rows = (new AdminOversightService(Bootstrap::db()))->listQuotations($status);

        Response::html(View::render('admin/quotations', [
            'pageTitle' => 'Quotations Oversight — Admin — COLLABZA',
            'currentPath' => '/admin/quotations',
            'user' => Auth::user(),
            'profile' => [],
            'statusFilter' => $status,
            'quotations' => $rows,
        ], 'layouts/dashboard'));
    }

    public function conversations(Request $request): void
    {
        $data = (new AdminOversightService(Bootstrap::db()))->listConversationsMetadata();

        Response::html(View::render('admin/conversations', [
            'pageTitle' => 'Conversations Metadata & Reports — Admin — COLLABZA',
            'currentPath' => '/admin/conversations',
            'user' => Auth::user(),
            'profile' => [],
            'conversations' => $data['conversations'],
            'reports' => $data['reports'],
        ], 'layouts/dashboard'));
    }

    public function resolveReport(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            (new AdminOversightService(Bootstrap::db()))->resolveConversationReport(
                (int) Auth::id(),
                $id,
                (string) $request->input('status', 'resolved'),
                (string) $request->input('admin_notes', ''),
                $request->ip()
            );
            Session::flash('success', 'Conversation report updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/conversations');
    }

    public function followers(Request $request): void
    {
        $data = (new AdminOversightService(Bootstrap::db()))->followersOverview();

        Response::html(View::render('admin/followers', [
            'pageTitle' => 'Followers Overview — Admin — COLLABZA',
            'currentPath' => '/admin/followers',
            'user' => Auth::user(),
            'profile' => [],
            'counts' => $data['counts'],
            'recent' => $data['recent'],
        ], 'layouts/dashboard'));
    }

    public function notifications(Request $request): void
    {
        $data = (new AdminOversightService(Bootstrap::db()))->notificationsOverview();

        Response::html(View::render('admin/notifications', [
            'pageTitle' => 'Notifications Overview — Admin — COLLABZA',
            'currentPath' => '/admin/notifications',
            'user' => Auth::user(),
            'profile' => [],
            'summary' => $data['summary'],
            'recent' => $data['recent'],
        ], 'layouts/dashboard'));
    }
}
