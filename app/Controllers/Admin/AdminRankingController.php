<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\LocationModel;
use App\Models\PackageModel;
use App\Models\RankingModel;
use App\Models\RankingSettingsModel;
use App\Models\RankingTierModel;
use App\Models\TaxonomyModel;
use App\Services\AdminLogService;
use App\Services\RankingCalculationService;
use Throwable;

/**
 * Admin management of Ranking Tiers, Scoring Weights, Overrides, and Recalculations.
 */
final class AdminRankingController
{
    public function tiers(Request $request): void
    {
        $pdo = Bootstrap::db();
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('admin/ranking_tiers', [
            'pageTitle' => 'Ranking Tiers & Scoring — Admin | COLLABZA',
            'currentPath' => '/admin/ranking-tiers',
            'tiers' => (new RankingTierModel($pdo))->all(),
            'tierCounts' => (new RankingModel($pdo))->tierDistribution(),
            'settings' => (new RankingSettingsModel($pdo))->getAll(),
            'rankSlabs' => array_merge(PackageModel::RANK_SLABS, ['free' => 'Free Creators']),
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');
        Session::clearOldInput();
        Response::html($html);
    }

    public function storeTier(Request $request): void
    {
        $pdo = Bootstrap::db();
        $input = $request->all();

        $validator = new Validator();
        $validator->validate($input, [
            'name' => 'required|min:2|max:100',
            'position_min' => 'required|integer',
            'priority_order' => 'required|integer',
        ]);

        if ((int) ($input['position_min'] ?? 0) < 1) {
            $validator->addError('position_min', 'Minimum position must be at least 1.');
        }
        if (($input['position_max'] ?? '') !== '' && (int) $input['position_max'] < (int) ($input['position_min'] ?? 1)) {
            $validator->addError('position_max', 'Maximum position must be >= minimum position.');
        }

        if ($validator->errors() !== []) {
            Session::set('_form_errors', $validator->errors());
            Session::flashInput($input);
            Session::flash('error', 'Please fix the ranking tier form errors.');
            Response::redirect('/admin/ranking-tiers');
        }

        $slabs = array_values(array_filter((array) ($input['eligible_slabs'] ?? []), static fn ($s) => is_string($s) && $s !== ''));
        $id = (new RankingTierModel($pdo))->create([
            'name' => $input['name'],
            'position_min' => (int) $input['position_min'],
            'position_max' => $input['position_max'] ?? null,
            'priority_order' => (int) $input['priority_order'],
            'eligible_slabs' => $slabs,
            'description' => $input['description'] ?? '',
            'is_active' => ($input['is_active'] ?? '') === '1',
        ]);

        (new AdminLogService($pdo))->record((int) Auth::id(), 'ranking_tier.created', 'ranking_tier', $id, ['name' => $input['name']], $request->ip());
        Session::flash('success', 'Ranking tier created.');
        Response::redirect('/admin/ranking-tiers');
    }

    /**
     * @param array<string, string> $params
     */
    public function updateTier(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $tierModel = new RankingTierModel($pdo);
        if ($tierModel->findById($id) === null) {
            Session::flash('error', 'Ranking tier not found.');
            Response::redirect('/admin/ranking-tiers');
        }

        $input = $request->all();
        $slabs = array_values(array_filter((array) ($input['eligible_slabs'] ?? []), static fn ($s) => is_string($s) && $s !== ''));

        $tierModel->update($id, [
            'name' => (string) ($input['name'] ?? 'Tier'),
            'position_min' => max(1, (int) ($input['position_min'] ?? 1)),
            'position_max' => ($input['position_max'] ?? '') !== '' ? max(1, (int) $input['position_max']) : null,
            'priority_order' => max(1, (int) ($input['priority_order'] ?? 1)),
            'eligible_slabs' => $slabs,
            'description' => (string) ($input['description'] ?? ''),
            'is_active' => ($input['is_active'] ?? '') === '1',
        ]);

        (new AdminLogService($pdo))->record((int) Auth::id(), 'ranking_tier.updated', 'ranking_tier', $id, [], $request->ip());
        Session::flash('success', 'Ranking tier updated.');
        Response::redirect('/admin/ranking-tiers');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleTier(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        (new RankingTierModel($pdo))->toggleActive($id);
        (new AdminLogService($pdo))->record((int) Auth::id(), 'ranking_tier.toggled', 'ranking_tier', $id, [], $request->ip());
        Session::flash('success', 'Ranking tier status updated.');
        Response::redirect('/admin/ranking-tiers');
    }

    public function saveSettings(Request $request): void
    {
        $pdo = Bootstrap::db();
        $input = $request->all();
        (new RankingSettingsModel($pdo))->save($input, (int) Auth::id());
        (new AdminLogService($pdo))->record((int) Auth::id(), 'ranking.settings_updated', 'platform_settings', null, [], $request->ip());
        Session::flash('success', 'Ranking scoring weights and eligibility rules updated.');
        Response::redirect('/admin/ranking-tiers');
    }

    public function index(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'tier_id' => $request->query('tier_id', ''),
            'location_type' => $request->query('location_type', ''),
            'location_id' => $request->query('location_id', ''),
            'category_id' => $request->query('category_id', ''),
            'membership_status' => $request->query('membership_status', ''),
            'kyc_status' => $request->query('kyc_status', ''),
            'search' => $request->query('search', ''),
        ];

        $rankingModel = new RankingModel($pdo);
        $creatorsStmt = $pdo->query(
            "SELECT u.`id`, p.`display_name`, u.`email`
             FROM `users` u
             JOIN `profiles` p ON p.`user_id` = u.`id`
             WHERE u.`role` = 'creator'
             ORDER BY p.`display_name` ASC LIMIT 200"
        );
        $locsStmt = $pdo->query(
            "SELECT `id`, `name`, `type` FROM `locations` WHERE `is_active` = 1 ORDER BY FIELD(`type`,'country','state','city','locality'), `name` ASC"
        );

        $html = View::render('admin/rankings', [
            'pageTitle' => 'Creator Rankings & Overrides — Admin | COLLABZA',
            'currentPath' => '/admin/rankings',
            'filters' => $filters,
            'rankings' => $rankingModel->adminList($filters, 120),
            'history' => $rankingModel->adminHistory(30),
            'tiers' => (new RankingTierModel($pdo))->all(),
            'tierCounts' => $rankingModel->tierDistribution(),
            'categories' => (new TaxonomyModel($pdo))->activeCategories(),
            'locations' => $locsStmt->fetchAll(),
            'creators' => $creatorsStmt->fetchAll(),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    public function recalculate(Request $request): void
    {
        $pdo = Bootstrap::db();
        $scope = (string) $request->input('scope', 'all');
        $service = new RankingCalculationService($pdo);
        $adminId = (int) Auth::id();

        try {
            if ($scope === 'creator') {
                $uid = (int) $request->input('user_id', 0);
                if ($uid <= 0) {
                    throw new \RuntimeException('Select a creator to recalculate.');
                }
                $res = $service->recalculateForCreator($uid, $adminId);
            } elseif ($scope === 'category') {
                $cid = (int) $request->input('category_id', 0);
                $res = $service->recalculateByFilter($cid > 0 ? $cid : null, null, null, $adminId);
            } elseif ($scope === 'location') {
                $lid = (int) $request->input('location_id', 0);
                $ltype = (string) $request->input('location_type', '');
                $res = $service->recalculateByFilter(null, $lid > 0 ? $lid : null, $ltype !== '' ? $ltype : null, $adminId);
            } else {
                $res = $service->recalculateByFilter(null, null, null, $adminId);
            }

            (new AdminLogService($pdo))->record($adminId, 'ranking.recalculated', 'ranking_scope', null, [
                'scope' => $scope,
                'scopes_processed' => $res['scopes_processed'],
                'total_assigned' => $res['total_assigned'],
            ], $request->ip());

            Session::flash('success', "Rankings recalculated: {$res['scopes_processed']} scope(s), {$res['total_assigned']} active placement(s).");
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/rankings');
    }

    public function override(Request $request): void
    {
        $pdo = Bootstrap::db();
        $userId = (int) $request->input('user_id', 0);
        $locationId = (int) $request->input('location_id', 0);
        $locationType = (string) $request->input('location_type', 'city');
        $catRaw = $request->input('category_id', '');
        $categoryId = $catRaw !== '' && (int) $catRaw > 0 ? (int) $catRaw : null;
        $targetRank = (int) $request->input('target_rank', 0);
        $reason = (string) $request->input('reason', '');

        try {
            (new RankingCalculationService($pdo))->setManualOverride(
                $userId,
                $locationId,
                $locationType,
                $categoryId,
                $targetRank,
                $reason,
                (int) Auth::id()
            );
            Session::flash('success', "Manual rank override applied (#{$targetRank}).");
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/rankings');
    }

    /**
     * @param array<string, string> $params
     */
    public function resetOverride(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        try {
            (new RankingCalculationService($pdo))->resetManualOverride($id, (int) Auth::id());
            Session::flash('success', 'Manual rank override reset and scope recalculated.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/rankings');
    }
}
