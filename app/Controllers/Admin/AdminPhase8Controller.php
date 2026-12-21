<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\FollowerModel;
use App\Models\ReviewModel;
use App\Services\NotificationService;
use App\Services\ProfileAnalyticsService;
use App\Services\ReviewService;
use Throwable;

/**
 * Admin Review Moderation & Platform Engagement Analytics (RBAC Protected).
 */
final class AdminPhase8Controller
{
    public function reviews(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'status' => $request->query('status', ''),
            'rating' => $request->query('rating', ''),
            'search' => $request->query('search', ''),
        ];
        $revModel = new ReviewModel($pdo);

        $html = View::render('admin/reviews', [
            'pageTitle' => 'Review Moderation — Admin | COLLABZA',
            'currentPath' => '/admin/reviews',
            'filters' => $filters,
            'reviews' => $revModel->adminList($filters, 80),
            'summary' => $revModel->adminSummary(),
            'logs' => $revModel->recentModerationLogs(30),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function moderateReview(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $action = (string) $request->input('action', '');
        $reason = (string) $request->input('reason', '');

        try {
            (new ReviewService(Bootstrap::db()))->moderate($id, (int) Auth::id(), $action, $reason, $request->ip());
            Session::flash('success', 'Review moderation applied and public average rating updated.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/reviews');
    }

    public function engagement(Request $request): void
    {
        $pdo = Bootstrap::db();
        $html = View::render('admin/engagement', [
            'pageTitle' => 'Engagement & Analytics Overview — Admin | COLLABZA',
            'currentPath' => '/admin/engagement',
            'followers' => (new FollowerModel($pdo))->adminSummary(),
            'reviews' => (new ReviewModel($pdo))->adminSummary(),
            'notifications' => (new NotificationService($pdo))->adminOverview(),
            'views' => (new ProfileAnalyticsService($pdo))->adminOverview(),
        ], 'layouts/dashboard');
        Response::html($html);
    }
}
