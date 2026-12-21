<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\LeadDistributionModel;
use App\Models\QuotationModel;
use App\Models\RankingModel;
use App\Models\RequirementModel;
use App\Services\RankingCalculationService;

/**
 * Creator Rankings & Distributed Lead Inbox (privacy-safe, read-only Phase 06 scope).
 */
final class CreatorRankingController
{
    public function rankings(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();

        $eligibility = (new RankingCalculationService($pdo))->evaluateCreatorEligibility($userId);
        $rankingModel = new RankingModel($pdo);

        $html = View::render('creator/rankings', [
            'pageTitle' => 'My Rankings — COLLABZA',
            'currentPath' => '/creator/rankings',
            'eligibility' => $eligibility,
            'rankings' => $rankingModel->forCreator($userId),
            'history' => $rankingModel->historyForCreator($userId, 25),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    public function leads(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();

        $filter = (string) $request->query('filter', 'all');
        if (!in_array($filter, ['all', 'new', 'active', 'closed'], true)) {
            $filter = 'all';
        }

        $leads = (new LeadDistributionModel($pdo))->forCreator($userId, $filter);
        $eligibility = (new RankingCalculationService($pdo))->evaluateCreatorEligibility($userId);
        $html = View::render('creator/leads', [
            'pageTitle' => 'Lead Inbox — COLLABZA',
            'currentPath' => '/creator/leads',
            'filter' => $filter,
            'leads' => $leads,
            'eligibility' => $eligibility,
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function leadDetail(Request $request, array $params): void
    {
        $userId = (int) Auth::id();
        $reqId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();

        $lead = (new LeadDistributionModel($pdo))->findCreatorLeadDetail($userId, $reqId);
        if ($lead === null) {
            Response::html(View::renderSafeError(403, 'Lead Access Restricted', 'This requirement has not been distributed to your account.'), 403);
            return;
        }

        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');
        $qModel = new QuotationModel($pdo);
        $quotation = $qModel->findByRequirementAndCreator($reqId, $userId);
        $versions = $quotation !== null ? $qModel->versions((int) $quotation['id']) : [];

        $html = View::render('creator/lead_detail', [
            'pageTitle' => 'Lead Details — COLLABZA',
            'currentPath' => '/creator/leads',
            'lead' => $lead,
            'attachments' => (new RequirementModel($pdo))->attachments($reqId),
            'quotation' => $quotation,
            'versions' => $versions,
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');
        Session::clearOldInput();
        Response::html($html);
    }
}
