<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\TaxonomyModel;
use App\Services\AdminLogService;
use App\Services\AdminReportExportService;
use App\Services\AdminSettingsService;
use App\Services\AdminTaxonomyLocationService;
use App\Services\CustomServiceRequestService;
use App\Services\PortfolioConfigService;
use RuntimeException;

/**
 * Handles Categories, Locations, CSV Reports, Audit Logs, and Platform Settings.
 */
final class AdminSystemController
{
    public function categories(Request $request): void
    {
        $pdo = Bootstrap::db();
        $svc = new AdminTaxonomyLocationService($pdo);
        $filters = [
            'q' => (string) $request->query('q', ''),
            'status' => (string) $request->query('status', ''),
            'category_id' => (int) $request->query('category_id', 0),
        ];
        $all = $svc->listTaxonomy();
        $filtered = ($filters['q'] !== '' || $filters['status'] !== '' || $filters['category_id'] > 0)
            ? $svc->listTaxonomy($filters)
            : $all;

        $focusTab = str_starts_with($request->path(), '/admin/subcategories') ? 'subcategories' : (string) $request->query('tab', 'all');

        Response::html(View::render('admin/categories', [
            'pageTitle' => ($focusTab === 'subcategories' ? 'Subcategories' : 'Categories & Subcategories') . ' — Admin — COLLABZA',
            'currentPath' => $focusTab === 'subcategories' ? '/admin/subcategories' : '/admin/categories',
            'user' => Auth::user(),
            'profile' => [],
            'allCategories' => $all['categories'],
            'categories' => $filtered['categories'],
            'subcategories' => $filtered['subcategories'],
            'filters' => $filters,
            'focusTab' => $focusTab,
        ], 'layouts/dashboard'));
    }

    public function customServices(Request $request): void
    {
        $pdo = Bootstrap::db();
        $status = (string) $request->query('status', 'pending');
        $search = (string) $request->query('search', '');
        $svc = new CustomServiceRequestService($pdo);
        Response::html(View::render('admin/custom_services', [
            'pageTitle' => 'Custom Service Requests — Admin — COLLABZA',
            'currentPath' => '/admin/custom-services',
            'user' => Auth::user(),
            'profile' => [],
            'status' => $status,
            'search' => $search,
            'pendingCount' => $svc->pendingCount(),
            'requests' => $svc->listForAdmin($status, $search),
            'categories' => (new TaxonomyModel($pdo))->activeCategories(),
        ], 'layouts/dashboard'));
    }

    public function approveCustomService(Request $request, array $params): void
    {
        try {
            (new CustomServiceRequestService(Bootstrap::db()))->approve(
                (int) Auth::id(),
                (int) ($params['id'] ?? 0),
                (string) $request->input('final_name', ''),
                (int) $request->input('parent_category_id', 0),
                (int) $request->input('sort_order', 0),
                (string) $request->input('notes', ''),
                $request->ip()
            );
            Session::flash('success', 'Custom service request approved and added as an active subcategory.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to approve custom service request.'));
        }
        Response::redirect('/admin/custom-services');
    }

    public function rejectCustomService(Request $request, array $params): void
    {
        try {
            (new CustomServiceRequestService(Bootstrap::db()))->reject(
                (int) Auth::id(),
                (int) ($params['id'] ?? 0),
                (string) $request->input('reason', ''),
                $request->ip()
            );
            Session::flash('success', 'Custom service request rejected.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to reject custom service request.'));
        }
        Response::redirect('/admin/custom-services');
    }

    public function portfolioConfigs(Request $request): void
    {
        $configs = (new PortfolioConfigService(Bootstrap::db()))->listAllForAdmin();
        Response::html(View::render('admin/portfolio_configs', [
            'pageTitle' => 'Portfolio Configuration — Admin — COLLABZA',
            'currentPath' => '/admin/portfolio-config',
            'user' => Auth::user(),
            'profile' => [],
            'configs' => $configs,
        ], 'layouts/dashboard'));
    }

    public function savePortfolioConfig(Request $request, array $params): void
    {
        try {
            (new PortfolioConfigService(Bootstrap::db()))->saveConfig(
                (int) Auth::id(),
                (int) ($params['id'] ?? 0),
                $request->all(),
                $request->ip()
            );
            Session::flash('success', 'Portfolio schema saved successfully.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to save portfolio configuration.'));
        }
        Response::redirect('/admin/portfolio-config');
    }

    public function storeCategory(Request $request): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->createCategory(
                (int) Auth::id(),
                (string) $request->input('name', ''),
                (string) $request->input('description', ''),
                (int) $request->input('sort_order', 0),
                $request->ip(),
                (string) $request->input('slug', ''),
                (int) $request->input('is_active', 1) === 1 ? 1 : 0
            );
            Session::clearOldInput();
            Session::flash('success', 'Category added successfully.');
        } catch (\Throwable $e) {
            Session::flashInput($request->all());
            Session::flash('error', $this->safeCategoryError($e, 'Unable to save category. Please check inputs.'));
        }
        Response::redirect('/admin/categories');
    }

    public function updateCategory(Request $request, array $params): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->updateCategory(
                (int) Auth::id(),
                (int) ($params['id'] ?? 0),
                (string) $request->input('name', ''),
                (string) $request->input('slug', ''),
                (string) $request->input('description', ''),
                (int) $request->input('sort_order', 0),
                (int) $request->input('is_active', 1) === 1 ? 1 : 0,
                $request->ip()
            );
            Session::flash('success', 'Category updated successfully.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to update category.'));
        }
        Response::redirect('/admin/categories');
    }

    public function toggleCategory(Request $request, array $params): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->toggleCategory((int) Auth::id(), (int) ($params['id'] ?? 0), $request->ip());
            Session::flash('success', 'Category status updated.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to update category status.'));
        }
        Response::redirect('/admin/categories');
    }

    public function deleteCategory(Request $request, array $params): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->deleteCategory((int) Auth::id(), (int) ($params['id'] ?? 0), $request->ip());
            Session::flash('success', 'Unused category permanently deleted.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to delete category. Please deactivate it instead or contact support if a database trigger error persists.'));
        }
        Response::redirect('/admin/categories');
    }

    public function storeSubcategory(Request $request): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->createSubcategory(
                (int) Auth::id(),
                (int) $request->input('category_id', 0),
                (string) $request->input('name', ''),
                (int) $request->input('sort_order', 0),
                $request->ip(),
                (string) $request->input('slug', ''),
                (int) $request->input('is_active', 1) === 1 ? 1 : 0
            );
            Session::clearOldInput();
            Session::flash('success', 'Subcategory added successfully.');
        } catch (\Throwable $e) {
            Session::flashInput($request->all());
            Session::flash('error', $this->safeCategoryError($e, 'Unable to save subcategory.'));
        }
        Response::redirect('/admin/categories');
    }

    public function updateSubcategory(Request $request, array $params): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->updateSubcategory(
                (int) Auth::id(),
                (int) ($params['id'] ?? 0),
                (int) $request->input('category_id', 0),
                (string) $request->input('name', ''),
                (string) $request->input('slug', ''),
                (int) $request->input('sort_order', 0),
                (int) $request->input('is_active', 1) === 1 ? 1 : 0,
                $request->ip()
            );
            Session::flash('success', 'Subcategory updated successfully.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to update subcategory.'));
        }
        Response::redirect('/admin/categories');
    }

    public function toggleSubcategory(Request $request, array $params): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->toggleSubcategory((int) Auth::id(), (int) ($params['id'] ?? 0), $request->ip());
            Session::flash('success', 'Subcategory status updated.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to update subcategory status.'));
        }
        Response::redirect('/admin/categories');
    }

    public function deleteSubcategory(Request $request, array $params): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->deleteSubcategory((int) Auth::id(), (int) ($params['id'] ?? 0), $request->ip());
            Session::flash('success', 'Unused subcategory permanently deleted.');
        } catch (\Throwable $e) {
            Session::flash('error', $this->safeCategoryError($e, 'Unable to delete subcategory.'));
        }
        Response::redirect('/admin/categories');
    }

    private function safeCategoryError(\Throwable $e, string $fallback): string
    {
        if ($e instanceof RuntimeException && !($e instanceof \PDOException)) {
            return $e->getMessage();
        }
        error_log('[COLLABZA Category Error] ' . $e->getMessage());
        return $fallback;
    }

    public function locations(Request $request): void
    {
        $search = (string) $request->query('search', '');
        $type = (string) $request->query('type', '');
        $svc = new AdminTaxonomyLocationService(Bootstrap::db());
        Response::html(View::render('admin/locations', [
            'pageTitle' => 'Locations Management — Admin — COLLABZA',
            'currentPath' => '/admin/locations',
            'user' => Auth::user(),
            'profile' => [],
            'search' => $search,
            'type' => $type,
            'locations' => $svc->listLocations($search, $type),
            'parents' => $svc->listLocations('', ''),
        ], 'layouts/dashboard'));
    }

    public function storeLocation(Request $request): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->createLocation(
                (int) Auth::id(),
                (string) $request->input('type', ''),
                $request->input('parent_id') ? (int) $request->input('parent_id') : null,
                (string) $request->input('name', ''),
                (string) $request->input('code', ''),
                $request->ip()
            );
            Session::flash('success', 'Location added.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/locations');
    }

    public function toggleLocation(Request $request, array $params): void
    {
        try {
            (new AdminTaxonomyLocationService(Bootstrap::db()))->toggleLocation((int) Auth::id(), (int) ($params['id'] ?? 0), $request->ip());
            Session::flash('success', 'Location status updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/locations');
    }

    public function reports(Request $request): void
    {
        $counts = (new AdminReportExportService(Bootstrap::db()))->summaryCounts();
        Response::html(View::render('admin/reports', [
            'pageTitle' => 'Platform Reports & Exports — Admin — COLLABZA',
            'currentPath' => '/admin/reports',
            'user' => Auth::user(),
            'profile' => [],
            'modules' => AdminReportExportService::MODULES,
            'counts' => $counts,
        ], 'layouts/dashboard'));
    }

    public function exportCsv(Request $request): void
    {
        $module = (string) $request->query('module', '');
        try {
            $data = (new AdminReportExportService(Bootstrap::db()))->buildDataset($module, (int) Auth::id(), $request->ip());
            $csv = AdminReportExportService::renderCsvString($data['headers'], $data['rows']);

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $data['filename'] . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('X-Content-Type-Options: nosniff');
            echo $csv;
            exit;
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/reports');
        }
    }

    public function auditLogs(Request $request): void
    {
        $filters = [
            'module' => (string) $request->query('module', ''),
            'action' => (string) $request->query('action', ''),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $svc = new AdminLogService(Bootstrap::db());
        $logs = $svc->listLogs($filters, $page, 30);

        Response::html(View::render('admin/audit_logs', [
            'pageTitle' => 'Audit Logs — Admin — COLLABZA',
            'currentPath' => '/admin/audit-logs',
            'user' => Auth::user(),
            'profile' => [],
            'filters' => $filters,
            'modules' => $svc->distinctModules(),
            'logs' => $logs['items'],
            'total' => $logs['total'],
            'page' => $page,
        ], 'layouts/dashboard'));
    }

    public function settings(Request $request): void
    {
        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $maps = (array) ($appCfg['google_maps'] ?? []);
        $mapsConfigured = !empty($maps['browser_key']) || !empty($maps['api_key']) || !empty($maps['places_key']) || !empty($maps['geocoding_key']);
        $mailConfigured = !empty($_ENV['MAIL_HOST'] ?? $_ENV['MAIL_FROM_ADDRESS'] ?? getenv('MAIL_FROM_ADDRESS') ?: '');
        $storagePath = (string) ($appCfg['paths']['storage'] ?? '');
        $uploadsPath = (string) ($appCfg['paths']['uploads'] ?? '');

        $grouped = (new AdminSettingsService(Bootstrap::db()))->groupedSettings();
        Response::html(View::render('admin/settings', [
            'pageTitle' => 'Platform Settings — Admin — COLLABZA',
            'currentPath' => '/admin/settings',
            'user' => Auth::user(),
            'profile' => [],
            'grouped' => $grouped,
            'envStatus' => [
                'mail_configured' => $mailConfigured,
                'mail_from' => (string) ($_ENV['MAIL_FROM_ADDRESS'] ?? getenv('MAIL_FROM_ADDRESS') ?: 'Configured via .env'),
                'maps_configured' => $mapsConfigured,
                'storage_writable' => $storagePath !== '' && is_writable($storagePath),
                'uploads_writable' => $uploadsPath !== '' && is_writable($uploadsPath),
                'max_image_mb' => round(((int) ($secCfg['uploads']['max_image_bytes'] ?? (5 * 1024 * 1024))) / 1048576, 1),
                'max_kyc_mb' => round(((int) ($secCfg['uploads']['max_kyc_bytes'] ?? (8 * 1024 * 1024))) / 1048576, 1),
            ],
        ], 'layouts/dashboard'));
    }

    public function saveSettings(Request $request): void
    {
        (new AdminSettingsService(Bootstrap::db()))->saveSettings((int) Auth::id(), $request->all(), $request->ip());
        Session::flash('success', 'Platform settings saved and logged.');
        Response::redirect('/admin/settings');
    }
}
