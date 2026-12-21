<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\NotificationService;
use App\Services\ProfileAnalyticsService;

/**
 * Recipient-scoped Notifications Inbox & Owner-only Profile Analytics.
 */
final class NotificationController
{
    public function index(Request $request): void
    {
        $uid = (int) Auth::id();
        $filter = (string) $request->query('filter', 'all');
        if (!in_array($filter, ['all', 'unread'], true)) {
            $filter = 'all';
        }
        $page = max(1, (int) $request->query('page', 1));
        $data = (new NotificationService(Bootstrap::db()))->listForUser($uid, $filter, $page, 20);

        $html = View::render('shared/notifications', [
            'pageTitle' => 'Notifications Inbox — COLLABZA',
            'currentPath' => '/notifications',
            'filter' => $filter,
            'inboxData' => $data,
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function markRead(Request $request, array $params): void
    {
        $uid = (int) Auth::id();
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();

        $service = new NotificationService($pdo);
        $ok = $service->markRead($id, $uid);
        if (!$ok) {
            Session::flash('error', 'Notification not found.');
            Response::redirect('/notifications');
        }

        $target = (string) $request->input('redirect_to', '');
        if ($target !== '' && str_starts_with($target, '/') && !str_starts_with($target, '//')) {
            Response::redirect($target);
        }

        Session::flash('success', 'Notification marked as read.');
        Response::redirect('/notifications');
    }

    public function markAllRead(Request $request): void
    {
        $uid = (int) Auth::id();
        (new NotificationService(Bootstrap::db()))->markAllRead($uid);
        Session::flash('success', 'All notifications marked as read.');
        Response::redirect('/notifications');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $uid = (int) Auth::id();
        $id = (int) ($params['id'] ?? 0);
        $ok = (new NotificationService(Bootstrap::db()))->deleteForUser($id, $uid);
        Session::flash($ok ? 'success' : 'error', $ok ? 'Notification deleted.' : 'Notification not found.');
        Response::redirect('/notifications');
    }

    public function analytics(Request $request): void
    {
        $uid = (int) Auth::id();
        $stats = (new ProfileAnalyticsService(Bootstrap::db()))->dashboardStats($uid);

        $html = View::render('shared/analytics', [
            'pageTitle' => 'Profile & Engagement Analytics — COLLABZA',
            'currentPath' => '/analytics',
            'stats' => $stats,
            'role' => (string) Auth::role(),
        ], 'layouts/dashboard');
        Response::html($html);
    }
}
