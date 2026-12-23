<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\SupportService;
use App\Services\TerritoryScopeService;
use RuntimeException;

/**
 * Territory-Scoped Partner & Global Superadmin Support Desk Management Controller.
 */
final class AdminSupportController
{
    public function index(Request $request): void
    {
        $actor = Auth::user();
        $pdo = Bootstrap::db();
        $svc = new SupportService($pdo);
        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);

        $filters = [
            'ref' => trim((string) $request->query('ref', '')),
            'city_id' => $request->query('city_id') ? (int) $request->query('city_id') : null,
            'partner_id' => $request->query('partner_id') ? (int) $request->query('partner_id') : null,
            'user_q' => trim((string) $request->query('user_q', '')),
            'priority' => trim((string) $request->query('priority', '')),
            'status' => trim((string) $request->query('status', '')),
            'escalated_only' => (string) $request->query('escalated_only', ''),
            'date_from' => trim((string) $request->query('date_from', '')),
        ];

        $dashboard = $svc->adminDashboard($actor, $filters);
        $cityBreakdown = $svc->cityBreakdown($actor);
        $cities = $pdo->query("SELECT `id`, `name` FROM `locations` WHERE `type` = 'city' AND `is_active` = 1 ORDER BY `name` ASC")->fetchAll() ?: [];
        $partners = $scope['is_global']
            ? ($pdo->query("SELECT `id`, `partner_name` FROM `partners` ORDER BY `partner_name` ASC")->fetchAll() ?: [])
            : [];

        Response::html(View::render('admin/support_list', [
            'pageTitle' => 'Support Tickets — Admin — COLLABZA',
            'currentPath' => '/admin/support',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'filters' => $filters,
            'metrics' => $dashboard['metrics'],
            'tickets' => $dashboard['items'],
            'cityBreakdown' => $cityBreakdown,
            'cities' => $cities,
            'partners' => $partners,
            'statuses' => SupportService::STATUSES,
            'priorities' => SupportService::PRIORITIES,
        ], 'layouts/dashboard'));
    }

    public function detail(Request $request, array $params): void
    {
        $actor = Auth::user();
        $pdo = Bootstrap::db();
        $ticketId = (int) ($params['id'] ?? 0);
        $svc = new SupportService($pdo);
        $ticket = $svc->findById($ticketId);

        if (!$ticket || !$svc->canAccessTicket($actor, $ticket)) {
            Response::html(View::renderSafeError(403, 'Territory Restricted', 'You do not have access to this support ticket.'), 403);
            return;
        }

        $scope = (new TerritoryScopeService($pdo))->contextForUser($actor);
        $partners = $scope['is_global']
            ? ($pdo->query("SELECT `id`, `partner_name`, `status` FROM `partners` WHERE `status` = 'active' ORDER BY `partner_name` ASC")->fetchAll() ?: [])
            : [];
        $admins = $pdo->query("SELECT `id`, `full_name`, `role` FROM `users` WHERE `role` IN ('superadmin','admin') AND `status` = 'active' ORDER BY `full_name` ASC")->fetchAll() ?: [];

        Response::html(View::render('admin/support_detail', [
            'pageTitle' => 'Ticket ' . $ticket['ticket_ref'] . ' — Admin Support',
            'currentPath' => '/admin/support',
            'user' => $actor,
            'profile' => [],
            'scope' => $scope,
            'ticket' => $ticket,
            'messages' => $svc->messagesForTicket($ticketId, true),
            'assignments' => $svc->assignmentHistory($ticketId),
            'escalations' => $svc->escalationHistory($ticketId),
            'partners' => $partners,
            'admins' => $admins,
            'statuses' => SupportService::STATUSES,
            'priorities' => SupportService::PRIORITIES,
        ], 'layouts/dashboard'));
    }

    public function update(Request $request, array $params): void
    {
        $actor = Auth::user();
        $ticketId = (int) ($params['id'] ?? 0);
        try {
            (new SupportService(Bootstrap::db()))->staffAction(
                $actor,
                $ticketId,
                $request->all(),
                $_FILES['attachment'] ?? null,
                (string) Bootstrap::config('app')['paths']['storage'],
                $request->ip()
            );
            Session::flash('success', 'Ticket updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/support/' . $ticketId);
    }

    public function reassign(Request $request, array $params): void
    {
        $actor = Auth::user();
        $ticketId = (int) ($params['id'] ?? 0);
        $toQueue = (string) $request->input('to_queue', 'superadmin');
        $partnerId = $request->input('partner_id') ? (int) $request->input('partner_id') : null;
        $staffId = $request->input('staff_user_id') ? (int) $request->input('staff_user_id') : null;
        $reason = (string) $request->input('reason', '');

        try {
            (new SupportService(Bootstrap::db()))->reassignTicket($actor, $ticketId, $toQueue, $partnerId, $staffId, $reason, $request->ip());
            Session::flash('success', 'Ticket assignment updated and logged.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/support/' . $ticketId);
    }

    public function categories(Request $request): void
    {
        $svc = new SupportService(Bootstrap::db());
        Response::html(View::render('admin/support_categories', [
            'pageTitle' => 'Support Ticket Categories — Admin — COLLABZA',
            'currentPath' => '/admin/support/categories',
            'user' => Auth::user(),
            'profile' => [],
            'categories' => $svc->categories(false),
            'priorities' => SupportService::PRIORITIES,
        ], 'layouts/dashboard'));
    }

    public function saveCategory(Request $request): void
    {
        $actor = Auth::user();
        $id = $request->input('id') ? (int) $request->input('id') : null;
        try {
            (new SupportService(Bootstrap::db()))->saveCategory(
                (int) $actor['id'],
                $id,
                (string) $request->input('name', ''),
                (string) $request->input('description', ''),
                (string) $request->input('default_priority', 'medium'),
                (int) $request->input('sort_order', 0),
                ((string) $request->input('is_active', '1')) === '1' ? 1 : 0,
                $request->ip()
            );
            Session::flash('success', $id ? 'Ticket category updated.' : 'Ticket category created.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/support/categories');
    }
}
