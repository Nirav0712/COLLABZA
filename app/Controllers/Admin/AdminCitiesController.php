<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\GujaratCityService;
use RuntimeException;

/**
 * Superadmin City Acquisition, Partner Assignment & India-Wide Master City Controller (/admin/cities).
 */
final class AdminCitiesController
{
    public function index(Request $request): void
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'state_id' => $request->query('state_id') ? (int) $request->query('state_id') : 0,
            'status' => trim((string) $request->query('status', '')),
            'partner' => trim((string) $request->query('partner', '')),
        ];

        $data = (new GujaratCityService(Bootstrap::db()))->adminCityDashboard($filters);

        Response::html(View::render('admin/cities', [
            'pageTitle' => 'City Acquisition & Directory — Admin — COLLABZA',
            'currentPath' => '/admin/cities',
            'user' => Auth::user(),
            'profile' => [],
            'filters' => $filters,
            'summary' => $data['summary'],
            'totalFiltered' => $data['total_filtered'] ?? count($data['cities']),
            'cities' => $data['cities'],
            'states' => $data['states'],
            'partners' => $data['partners'],
        ], 'layouts/dashboard'));
    }

    public function create(Request $request): void
    {
        try {
            (new GujaratCityService(Bootstrap::db()))->createCityInState(
                (int) Auth::id(),
                (int) $request->input('state_id', 0),
                (string) $request->input('name', ''),
                (string) $request->input('code', ''),
                (string) $request->input('acquisition_notes', ''),
                $request->ip()
            );
            Session::flash('success', 'City added to master directory (set to Not Acquired by default).');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/cities');
    }

    public function toggleAcquisition(Request $request, array $params): void
    {
        $cityId = (int) ($params['id'] ?? 0);
        $acquire = ((string) $request->input('acquire', '1')) === '1';
        $notes = $request->has('acquisition_notes') ? (string) $request->input('acquisition_notes', '') : null;

        try {
            (new GujaratCityService(Bootstrap::db()))->setAcquisition(
                (int) Auth::id(),
                $cityId,
                $acquire,
                $notes,
                $request->ip()
            );
            Session::flash(
                'success',
                $acquire
                    ? 'City marked as Acquired and Active.'
                    : 'City deactivated from the public directory (all historical users, memberships & tickets preserved).'
            );
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/cities');
    }

    public function update(Request $request, array $params): void
    {
        $cityId = (int) ($params['id'] ?? 0);
        try {
            (new GujaratCityService(Bootstrap::db()))->updateCityDetails(
                (int) Auth::id(),
                $cityId,
                (string) $request->input('name', ''),
                (string) $request->input('code', ''),
                (string) $request->input('acquisition_notes', ''),
                $request->ip()
            );
            Session::flash('success', 'City details updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/cities');
    }

    public function assignPartner(Request $request, array $params): void
    {
        $cityId = (int) ($params['id'] ?? 0);
        $partnerId = $request->input('partner_id') ? (int) $request->input('partner_id') : null;
        $reason = trim((string) $request->input('reason', 'Updated city support partner assignment'));

        try {
            (new GujaratCityService(Bootstrap::db()))->assignSupportPartner(
                (int) Auth::id(),
                $cityId,
                $partnerId,
                $reason,
                $request->ip()
            );
            Session::flash('success', $partnerId ? 'Support partner assigned to city.' : 'Support partner unassigned for this city.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/cities');
    }
}
