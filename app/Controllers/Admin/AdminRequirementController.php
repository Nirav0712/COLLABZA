<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\LocationModel;
use App\Models\RequirementModel;
use App\Models\TaxonomyModel;
use App\Services\LeadEligibilityService;
use App\Services\RequirementService;
use Throwable;

/**
 * Admin Requirement Moderation & Collaboration Analytics (No private contact leakage).
 */
final class AdminRequirementController
{
    public function index(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'status' => $request->query('status', ''),
            'category_id' => $request->query('category_id', ''),
            'city_id' => $request->query('city_id', ''),
            'search' => $request->query('search', ''),
        ];

        $html = View::render('admin/requirements', [
            'pageTitle' => 'Requirements Moderation — Admin | COLLABZA',
            'currentPath' => '/admin/requirements',
            'filters' => $filters,
            'requirements' => (new RequirementModel($pdo))->adminFilter($filters, 80),
            'categories' => (new TaxonomyModel($pdo))->activeCategories(),
            'cities' => (new LocationModel($pdo))->activeCities(),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function detail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $reqModel = new RequirementModel($pdo);
        $req = $reqModel->findById($id);
        if ($req === null) {
            Response::html(View::renderSafeError(404, 'Not Found', 'Requirement not found.'), 404);
            return;
        }

        $qCntStmt = $pdo->prepare("SELECT COUNT(*) FROM `quotations` WHERE `requirement_id` = :rid");
        $qCntStmt->execute([':rid' => $id]);

        $html = View::render('admin/requirement_detail', [
            'pageTitle' => 'Moderate Requirement #' . $id . ' — Admin | COLLABZA',
            'currentPath' => '/admin/requirements',
            'requirement' => $req,
            'attachments' => $reqModel->attachments($id),
            'moderationLogs' => $reqModel->moderationLogs($id),
            'preview' => (new LeadEligibilityService($pdo))->previewEligibility($id),
            'quotationCount' => (int) $qCntStmt->fetchColumn(),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function moderate(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $decision = (string) $request->input('decision', '');
        $reason = (string) $request->input('reason', '');
        $pdo = Bootstrap::db();

        try {
            $res = (new RequirementService($pdo))->adminModerate($id, (int) Auth::id(), $decision, $reason, $request->ip());
            Session::flash('success', $res['message']);
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/requirements/' . $id);
    }

    public function analytics(Request $request): void
    {
        $pdo = Bootstrap::db();
        $html = View::render('admin/collaboration_analytics', [
            'pageTitle' => 'Collaboration Analytics — Admin | COLLABZA',
            'currentPath' => '/admin/collaboration-analytics',
            'metrics' => (new RequirementModel($pdo))->collaborationAnalytics(),
        ], 'layouts/dashboard');
        Response::html($html);
    }
}
