<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\LocationModel;
use App\Models\QuotationModel;
use App\Models\RequirementModel;
use App\Models\TaxonomyModel;
use App\Services\CustomServiceRequestService;
use App\Services\LeadEligibilityService;
use App\Services\QuotationService;
use App\Services\RequirementService;
use Throwable;

/**
 * Brand Requirement Authoring, Lifecycle & Quotation Management.
 */
final class BrandRequirementController
{
    public function index(Request $request): void
    {
        $brandId = (int) Auth::id();
        $pdo = Bootstrap::db();
        $status = (string) $request->query('status', 'all');

        $html = View::render('brand/requirements', [
            'pageTitle' => 'My Requirements — COLLABZA',
            'currentPath' => '/brand/requirements',
            'statusFilter' => $status,
            'requirements' => (new RequirementModel($pdo))->forBrand($brandId, $status),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    public function createForm(Request $request): void
    {
        $pdo = Bootstrap::db();
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $tax = new TaxonomyModel($pdo);
        $loc = new LocationModel($pdo);

        $locBundle = $loc->hierarchyBundle();
        $html = View::render('brand/requirement_form', [
            'pageTitle' => 'Create Requirement — COLLABZA',
            'currentPath' => '/brand/requirements/create',
            'requirement' => null,
            'categories' => $tax->activeCategories(),
            'subcategories' => $tax->activeSubcategories(),
            'categoryTree' => $tax->activeTree(),
            'selectedCategoryIds' => [],
            'selectedSubcategoryIds' => [],
            'myCustomRequests' => (new CustomServiceRequestService($pdo))->listForUser((int) Auth::id()),
            'countries' => $locBundle['countries'],
            'states' => $locBundle['states'],
            'cities' => $locBundle['cities'],
            'localities' => $locBundle['localities'],
            'defaultCountryId' => $locBundle['default_country_id'],
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');
        Session::clearOldInput();
        Response::html($html);
    }

    public function store(Request $request): void
    {
        $brandId = (int) Auth::id();
        $pdo = Bootstrap::db();
        $input = $request->all();
        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $storageDir = (string) ($appCfg['paths']['storage'] ?? dirname(__DIR__, 2) . '/storage');
        $file = $_FILES['attachment'] ?? null;

        $res = (new RequirementService($pdo))->saveForBrand(
            $brandId,
            $input,
            is_array($file) ? $file : null,
            $storageDir,
            $secCfg['uploads'] ?? []
        );

        if (!$res['ok']) {
            Session::flashInput($input);
            Session::set('_form_errors', $res['errors'] ?? []);
            Session::flash('error', $res['errors']['general'] ?? 'Please review the highlighted fields.');
            Response::redirect('/brand/requirements/create');
        }

        Session::clearOldInput();
        $msg = (($input['submit_action'] ?? 'submit') === 'draft')
            ? 'Requirement saved as draft.'
            : 'Requirement submitted for admin moderation.';
        Session::flash('success', $msg);
        Response::redirect('/brand/requirements/' . (int) $res['requirement_id']);
    }

    /**
     * @param array<string, string> $params
     */
    public function editForm(Request $request, array $params): void
    {
        $brandId = (int) Auth::id();
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();

        $req = (new RequirementModel($pdo))->findForBrand($id, $brandId);
        if ($req === null) {
            Response::html(View::renderSafeError(403, 'Access Restricted', 'Requirement not found or not owned by your brand.'), 403);
            return;
        }
        if (!in_array((string) $req['status'], ['draft', 'rejected'], true)) {
            Session::flash('error', 'Only Draft or Rejected requirements can be edited.');
            Response::redirect('/brand/requirements/' . $id);
        }

        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');
        $tax = new TaxonomyModel($pdo);
        $loc = new LocationModel($pdo);

        $locBundle = $loc->hierarchyBundle();
        $html = View::render('brand/requirement_form', [
            'pageTitle' => 'Edit Requirement — COLLABZA',
            'currentPath' => '/brand/requirements',
            'requirement' => $req,
            'categories' => $tax->activeCategories(),
            'subcategories' => $tax->activeSubcategories(),
            'categoryTree' => $tax->activeTree(),
            'selectedCategoryIds' => $req['selected_category_ids'] ?? [],
            'selectedSubcategoryIds' => $req['selected_subcategory_ids'] ?? [],
            'myCustomRequests' => (new CustomServiceRequestService($pdo))->listForUser($brandId),
            'countries' => $locBundle['countries'],
            'states' => $locBundle['states'],
            'cities' => $locBundle['cities'],
            'localities' => $locBundle['localities'],
            'defaultCountryId' => $locBundle['default_country_id'],
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');
        Session::clearOldInput();
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): void
    {
        $brandId = (int) Auth::id();
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $input = $request->all();
        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $storageDir = (string) ($appCfg['paths']['storage'] ?? dirname(__DIR__, 2) . '/storage');
        $file = $_FILES['attachment'] ?? null;

        $res = (new RequirementService($pdo))->saveForBrand(
            $brandId,
            $input,
            is_array($file) ? $file : null,
            $storageDir,
            $secCfg['uploads'] ?? [],
            $id
        );

        if (!$res['ok']) {
            Session::flashInput($input);
            Session::set('_form_errors', $res['errors'] ?? []);
            Session::flash('error', $res['errors']['general'] ?? 'Please fix the highlighted errors.');
            Response::redirect('/brand/requirements/' . $id . '/edit');
        }

        Session::clearOldInput();
        Session::flash('success', 'Requirement updated.');
        Response::redirect('/brand/requirements/' . $id);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): void
    {
        $brandId = (int) Auth::id();
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $reqModel = new RequirementModel($pdo);
        $req = $reqModel->findForBrand($id, $brandId);

        if ($req === null) {
            Response::html(View::renderSafeError(403, 'Access Restricted', 'Requirement not found or not owned by your brand.'), 403);
            return;
        }

        $html = View::render('brand/requirement_detail', [
            'pageTitle' => e((string) $req['title']) . ' — COLLABZA',
            'currentPath' => '/brand/requirements',
            'requirement' => $req,
            'attachments' => $reqModel->attachments($id),
            'quotations' => (new QuotationModel($pdo))->forRequirementBrand($id, $brandId),
            'preview' => (new LeadEligibilityService($pdo))->previewEligibility($id),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function changeStatus(Request $request, array $params): void
    {
        $brandId = (int) Auth::id();
        $id = (int) ($params['id'] ?? 0);
        $action = (string) $request->input('action', '');
        $pdo = Bootstrap::db();

        try {
            (new RequirementService($pdo))->brandChangeStatus($id, $brandId, $action);
            Session::flash('success', 'Requirement status updated.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/brand/requirements/' . $id);
    }

    /**
     * @param array<string, string> $params
     */
    public function quotationAction(Request $request, array $params): void
    {
        $brandId = (int) Auth::id();
        $quotationId = (int) ($params['id'] ?? 0);
        $action = (string) ($params['action'] ?? '');
        $note = (string) $request->input('brand_note', '');
        $pdo = Bootstrap::db();

        $q = (new QuotationModel($pdo))->findById($quotationId);
        $reqId = $q !== null ? (int) $q['requirement_id'] : 0;

        try {
            (new QuotationService($pdo))->brandAction($quotationId, $brandId, $action, $note);
            Session::flash('success', 'Quotation marked as ' . ucfirst($action) . '.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($reqId > 0 ? '/brand/requirements/' . $reqId : '/brand/requirements');
    }
}
