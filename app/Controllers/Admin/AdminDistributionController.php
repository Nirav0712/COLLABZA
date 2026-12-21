<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\DistributionSettingsModel;
use App\Models\LeadDistributionModel;
use App\Models\RankingModel;
use App\Models\RequirementModel;
use App\Services\AdminLogService;
use App\Services\LeadDistributionService;
use App\Services\LeadEligibilityService;

/**
 * Admin Staged Lead Distribution Settings, Eligibility Preview & Analytics.
 */
final class AdminDistributionController
{
    public function settings(Request $request): void
    {
        $pdo = Bootstrap::db();
        $previewReqId = (int) $request->query('preview_req_id', 0);
        $preview = null;
        if ($previewReqId > 0) {
            $preview = (new LeadEligibilityService($pdo))->previewEligibility($previewReqId);
        }

        $html = View::render('admin/distribution_settings', [
            'pageTitle' => 'Lead Distribution Settings — Admin | COLLABZA',
            'currentPath' => '/admin/distribution-settings',
            'settings' => (new DistributionSettingsModel($pdo))->getAll(),
            'requirements' => (new RequirementModel($pdo))->recentForAdmin(40),
            'preview' => $preview,
            'previewReqId' => $previewReqId,
        ], 'layouts/dashboard');
        Response::html($html);
    }

    public function saveSettings(Request $request): void
    {
        $pdo = Bootstrap::db();
        (new DistributionSettingsModel($pdo))->save($request->all(), (int) Auth::id());
        (new AdminLogService($pdo))->record((int) Auth::id(), 'lead_distribution.settings_updated', 'platform_settings', null, [], $request->ip());
        Session::flash('success', 'Staged lead distribution rules and timings updated.');
        Response::redirect('/admin/distribution-settings');
    }

    public function triggerManual(Request $request): void
    {
        $pdo = Bootstrap::db();
        $reqId = (int) $request->input('requirement_id', 0);
        $stage = (string) $request->input('stage', 'stage_1_top5');
        $settings = (new DistributionSettingsModel($pdo))->getAll();

        if (($settings['lead_allow_manual_distribution'] ?? '1') !== '1') {
            Session::flash('error', 'Manual distribution is currently disabled in settings.');
            Response::redirect('/admin/distribution-settings');
        }

        $res = (new LeadDistributionService($pdo))->distributeStage($reqId, $stage, (int) Auth::id(), true, $settings);
        if ($res['executed']) {
            Session::flash('success', "Stage {$stage} executed: {$res['delivered']} creator(s) notified.");
        } else {
            Session::flash('error', 'Stage skipped: ' . $res['reason']);
        }
        Response::redirect('/admin/distribution-settings?preview_req_id=' . $reqId);
    }

    public function analytics(Request $request): void
    {
        $pdo = Bootstrap::db();
        $rankingModel = new RankingModel($pdo);
        $distModel = new LeadDistributionModel($pdo);

        $html = View::render('admin/lead_analytics', [
            'pageTitle' => 'Lead & Ranking Analytics — Admin | COLLABZA',
            'currentPath' => '/admin/lead-analytics',
            'analytics' => $distModel->analyticsSummary(),
            'tierDistribution' => $rankingModel->tierDistribution(),
            'geoCoverage' => $rankingModel->geographicCoverage(),
        ], 'layouts/dashboard');
        Response::html($html);
    }
}
