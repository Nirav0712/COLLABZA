<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AdminLogService;
use App\Services\AdminRbacService;
use App\Services\AdminReportExportService;
use App\Services\AdminTaxonomyLocationService;
use App\Services\PartnerService;
use App\Services\TerritoryAssignmentService;
use App\Services\TerritoryScopeService;
use RuntimeException;

/**
 * Multi-City Franchise & Partner Governance Controller (Superadmin + Territory-Scoped Partner Admin).
 */
final class AdminFranchiseController
{
    public function partners(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $data = (new PartnerService($pdo))->globalDashboard();

        if (!$scope['is_global'] && $scope['partner_id'] !== null) {
            $data['partners'] = array_values(array_filter(
                $data['partners'],
                static fn (array $p): bool => (int) $p['id'] === (int) $scope['partner_id']
            ));
        }

        Response::html(View::render('admin/partners', [
            'pageTitle' => 'Franchise & City Partners — Admin — COLLABZA',
            'currentPath' => '/admin/partners',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'summary' => $data['summary'],
            'partners' => $data['partners'],
        ], 'layouts/dashboard'));
    }

    public function createForm(Request $request): void
    {
        $pdo = Bootstrap::db();
        $locs = (new AdminTaxonomyLocationService($pdo))->listLocations('', '');
        Response::html(View::render('admin/partner_form', [
            'pageTitle' => 'Add City Partner — Admin — COLLABZA',
            'currentPath' => '/admin/partners/create',
            'user' => Auth::user(),
            'profile' => [],
            'locations' => $locs,
        ], 'layouts/dashboard'));
    }

    public function storePartner(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        try {
            $svc = new PartnerService($pdo);
            $pid = $svc->createPartner((int) $actor['id'], $request->all(), $request->ip());
            $locIds = $request->input('territory_ids', []);
            if (is_array($locIds) && $locIds !== []) {
                $svc->assignTerritories((int) $actor['id'], $pid, array_map('intval', $locIds), 100, 'Initial partner territory assignment', $request->ip());
            }
            Session::flash('success', 'Franchise/City Partner created successfully.');
            Response::redirect('/admin/partners');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/partners/create');
        }
    }

    public function updateStatus(Request $request, array $params): void
    {
        $pid = (int) ($params['id'] ?? 0);
        try {
            (new PartnerService(Bootstrap::db()))->updatePartnerStatus(
                (int) Auth::id(),
                $pid,
                (string) $request->input('status', ''),
                (string) $request->input('reason', ''),
                $request->ip()
            );
            Session::flash('success', 'Partner status updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/partners');
    }

    public function territories(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $svc = new PartnerService($pdo);

        $partnerFilter = $scope['is_global'] ? ($request->query('partner_id') ? (int) $request->query('partner_id') : null) : $scope['partner_id'];
        $partners = $svc->globalDashboard()['partners'];
        $territories = $svc->listTerritories($partnerFilter);
        $locations = (new AdminTaxonomyLocationService($pdo))->listLocations('', '');

        Response::html(View::render('admin/partner_territories', [
            'pageTitle' => 'Territory Assignments — Admin — COLLABZA',
            'currentPath' => '/admin/territories',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'partners' => $partners,
            'territories' => $territories,
            'locations' => $locations,
        ], 'layouts/dashboard'));
    }

    public function assignTerritories(Request $request): void
    {
        $pid = (int) $request->input('partner_id', 0);
        $locIds = $request->input('location_ids', []);
        $priority = (int) $request->input('priority', 100);
        $reason = (string) $request->input('reason', 'Territory assigned by Superadmin');

        try {
            (new PartnerService(Bootstrap::db()))->assignTerritories(
                (int) Auth::id(),
                $pid,
                is_array($locIds) ? array_map('intval', $locIds) : [],
                $priority,
                $reason,
                $request->ip()
            );
            Session::flash('success', 'Territories assigned.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/territories');
    }

    public function transferTerritory(Request $request): void
    {
        try {
            (new PartnerService(Bootstrap::db()))->transferTerritory(
                (int) Auth::id(),
                (int) $request->input('location_id', 0),
                (int) $request->input('from_partner_id', 0),
                (int) $request->input('to_partner_id', 0),
                (string) $request->input('reason', ''),
                $request->ip()
            );
            Session::flash('success', 'Territory transferred and audited.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/territories');
    }

    public function reassignUserPartner(Request $request): void
    {
        try {
            (new TerritoryAssignmentService(Bootstrap::db()))->reassignUserPartner(
                (int) Auth::id(),
                (int) $request->input('user_id', 0),
                $request->input('partner_id') ? (int) $request->input('partner_id') : null,
                (string) $request->input('reason', ''),
                $request->ip()
            );
            Session::flash('success', 'User partner attribution updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/territories');
    }

    public function staff(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $svc = new PartnerService($pdo);

        $pid = $scope['is_global'] ? null : $scope['partner_id'];
        $roles = array_values(array_filter(
            (new AdminRbacService($pdo))->allRoles(),
            static fn (array $r): bool => str_starts_with((string) $r['slug'], 'partner-')
        ));

        Response::html(View::render('admin/partner_staff', [
            'pageTitle' => 'Partner Staff — Admin — COLLABZA',
            'currentPath' => '/admin/partner-staff',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'partners' => $svc->globalDashboard()['partners'],
            'staff' => $svc->listStaff($pid),
            'roles' => $roles,
        ], 'layouts/dashboard'));
    }

    public function storeStaff(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);

        $pid = $scope['is_global'] ? (int) $request->input('partner_id', 0) : (int) ($scope['partner_id'] ?? 0);
        if (!$scope['is_global'] && $pid !== (int) $scope['partner_id']) {
            Response::html(View::renderSafeError(403, 'Forbidden', 'Cannot create staff for another partner.'), 403);
            return;
        }

        try {
            (new PartnerService($pdo))->createPartnerStaff(
                $actor,
                $pid,
                (string) $request->input('full_name', ''),
                (string) $request->input('email', ''),
                (string) $request->input('password', ''),
                (int) $request->input('admin_role_id', 0),
                $request->ip()
            );
            Session::flash('success', 'Partner staff account created.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/partner-staff');
    }

    public function memberships(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $rows = (new PartnerService($pdo))->partnerMemberships($scope['is_global'] ? null : $scope['partner_id']);

        Response::html(View::render('admin/partner_memberships', [
            'pageTitle' => 'Partner Memberships — Admin — COLLABZA',
            'currentPath' => '/admin/partner-memberships',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'memberships' => $rows,
        ], 'layouts/dashboard'));
    }

    public function payments(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $rows = (new PartnerService($pdo))->partnerPayments($scope['is_global'] ? null : $scope['partner_id']);

        Response::html(View::render('admin/partner_payments', [
            'pageTitle' => 'Partner Payments — Admin — COLLABZA',
            'currentPath' => '/admin/partner-payments',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'payments' => $rows,
        ], 'layouts/dashboard'));
    }

    public function reports(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $dash = (new PartnerService($pdo))->globalDashboard();
        $partners = $dash['partners'];
        if (!$scope['is_global'] && $scope['partner_id'] !== null) {
            $partners = array_values(array_filter($partners, static fn ($p) => (int) $p['id'] === (int) $scope['partner_id']));
        }

        Response::html(View::render('admin/partner_reports', [
            'pageTitle' => 'Partner Reports — Admin — COLLABZA',
            'currentPath' => '/admin/partner-reports',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'partners' => $partners,
        ], 'layouts/dashboard'));
    }

    public function exportCsv(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $partners = (new PartnerService($pdo))->globalDashboard()['partners'];
        if (!$scope['is_global'] && $scope['partner_id'] !== null) {
            $partners = array_values(array_filter($partners, static fn ($p) => (int) $p['id'] === (int) $scope['partner_id']));
        }

        $headers = ['Partner Code', 'Partner Name', 'Status', 'Territories', 'Assigned Users', 'Active Memberships', 'Approved Revenue'];
        $rows = [];
        foreach ($partners as $p) {
            $rows[] = [
                $p['partner_code'],
                $p['partner_name'],
                $p['status'],
                $p['territory_count'],
                $p['assigned_users'],
                $p['active_memberships'],
                $p['revenue_total'],
            ];
        }

        (new AdminLogService($pdo))->record((int) $actor['id'], 'partner_report.exported', 'partner_report', $scope['partner_id'], ['count' => count($rows)], $request->ip(), 'franchise', 'Exported partner CSV');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="collabza_partner_report_' . date('Ymd_His') . '.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        echo AdminReportExportService::renderCsvString($headers, $rows);
        exit;
    }

    public function logs(Request $request): void
    {
        $pdo = Bootstrap::db();
        $actor = Auth::user();
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $filters = ['module' => 'franchise'];
        if (!$scope['is_global']) {
            $filters['admin_id'] = (int) $actor['id'];
        }
        $logs = (new AdminLogService($pdo))->listLogs($filters, 1, 50);

        Response::html(View::render('admin/partner_logs', [
            'pageTitle' => 'Partner Activity Logs — Admin — COLLABZA',
            'currentPath' => '/admin/partner-logs',
            'user' => $actor,
            'profile' => [],
            'logs' => $logs['items'],
        ], 'layouts/dashboard'));
    }
}
