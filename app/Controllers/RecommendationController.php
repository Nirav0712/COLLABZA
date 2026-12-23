<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\RequirementModel;
use App\Services\RecommendationService;
use Throwable;

/**
 * Handles Creator Recommendations from public briefs, creator inbox, and admin oversight.
 */
final class RecommendationController
{
    /**
     * @param array<string, string> $params
     */
    public function submit(Request $request, array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $redirectTarget = $slug !== '' ? ('/briefs/' . rawurlencode($slug)) : '/requirements';
        $pdo = Bootstrap::db();

        $brief = (new RequirementModel($pdo))->findPublicBySlug($slug);
        if (!$brief) {
            Session::flash('error', 'This brand brief is not open for recommendations.');
            Response::redirect('/requirements');
        }

        $creatorUserId = (int) $request->input('creator_user_id', 0);
        $message = (string) $request->input('message', '');

        try {
            (new RecommendationService($pdo))->recommendCreator(
                (int) $brief['id'],
                (int) Auth::id(),
                $creatorUserId,
                $message,
                $request->ip()
            );
            Session::flash('success', 'Creator recommended! They have been notified about this collaboration opportunity.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($redirectTarget);
    }

    public function creatorInbox(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();
        $recommendations = (new RecommendationService($pdo))->forCreator($userId);

        Response::html(View::render('creator/recommendations', [
            'pageTitle' => 'Collaboration Recommendations — COLLABZA',
            'currentPath' => '/creator/recommendations',
            'recommendations' => $recommendations,
        ], 'layouts/dashboard'));
    }

    /**
     * @param array<string, string> $params
     */
    public function markCreatorStatus(Request $request, array $params): void
    {
        $recId = (int) ($params['id'] ?? 0);
        $status = trim((string) $request->input('status', 'viewed'));
        if ($recId > 0) {
            (new RecommendationService(Bootstrap::db()))->updateCreatorStatus($recId, (int) Auth::id(), $status);
            Session::flash('success', $status === 'dismissed' ? 'Recommendation archived.' : 'Marked as reviewed.');
        }
        Response::redirect('/creator/recommendations');
    }

    public function adminIndex(Request $request): void
    {
        $status = trim((string) $request->query('status', ''));
        $pdo = Bootstrap::db();
        $recommendations = (new RecommendationService($pdo))->listForAdmin($status, 120);

        Response::html(View::render('admin/recommendations', [
            'pageTitle' => 'Creator Recommendations Oversight — COLLABZA Admin',
            'currentPath' => '/admin/recommendations',
            'statusFilter' => $status,
            'recommendations' => $recommendations,
        ], 'layouts/dashboard'));
    }

    /**
     * @param array<string, string> $params
     */
    public function adminModerate(Request $request, array $params): void
    {
        $recId = (int) ($params['id'] ?? 0);
        $status = trim((string) $request->input('status', 'flagged'));
        $note = (string) $request->input('moderation_note', '');
        try {
            (new RecommendationService(Bootstrap::db()))->moderate((int) Auth::id(), $recId, $status, $note, $request->ip());
            Session::flash('success', 'Recommendation moderation status updated.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/recommendations');
    }
}
