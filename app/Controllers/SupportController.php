<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\SupportService;
use RuntimeException;

/**
 * User Support Desk & Public Help Hub Controller.
 */
final class SupportController
{
    public function publicLanding(Request $request): void
    {
        $user = Auth::user();
        if ($user !== null) {
            Response::redirect('/dashboard/support');
        }
        $svc = new SupportService(Bootstrap::db());
        Response::html(View::render('public/support_landing', [
            'pageTitle' => 'Help & Support Desk — COLLABZA',
            'metaDescription' => 'Get help with your COLLABZA account, KYC verification, memberships, payments, and campaign workflows.',
            'currentPath' => '/support',
            'categories' => $svc->categories(true),
        ]));
    }

    public function byReference(Request $request, array $params): void
    {
        $user = Auth::user();
        if ($user === null) {
            Session::flash('info', 'Please sign in to access your support ticket securely.');
            Response::redirect('/login');
        }
        $ref = trim((string) ($params['reference'] ?? ''));
        $svc = new SupportService(Bootstrap::db());
        $ticket = $svc->findByReferenceAndUser($ref, (int) $user['id']);
        if ($ticket === null) {
            Response::html(View::renderSafeError(404, 'Ticket Not Found', 'No matching support ticket was found for your account.'), 404);
            return;
        }
        Response::redirect('/dashboard/support/' . (int) $ticket['id']);
    }

    public function dashboardIndex(Request $request): void
    {
        $user = Auth::user();
        $svc = new SupportService(Bootstrap::db());
        Response::html(View::render('shared/support_tickets', [
            'pageTitle' => 'Support Tickets — COLLABZA',
            'currentPath' => '/dashboard/support',
            'user' => $user,
            'profile' => [],
            'categories' => $svc->categories(true),
            'priorities' => SupportService::PRIORITIES,
            'modules' => SupportService::RELATED_MODULES,
            'statuses' => SupportService::STATUSES,
            'tickets' => $svc->listForUser((int) $user['id']),
        ], 'layouts/dashboard'));
    }

    public function store(Request $request): void
    {
        $user = Auth::user();
        $svc = new SupportService(Bootstrap::db());
        try {
            $res = $svc->createTicket(
                $user,
                $request->all(),
                $_FILES['attachment'] ?? null,
                (string) Bootstrap::config('app')['paths']['storage']
            );
            Session::flash('success', 'Support ticket ' . $res['ticket_ref'] . ' created cleanly.');
            Response::redirect('/dashboard/support/' . $res['id']);
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/dashboard/support');
        }
    }

    public function detail(Request $request, array $params): void
    {
        $user = Auth::user();
        $ticketId = (int) ($params['id'] ?? 0);
        $svc = new SupportService(Bootstrap::db());
        $ticket = $svc->findById($ticketId);
        if (!$ticket || (int) $ticket['user_id'] !== (int) $user['id']) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You can only view your own support tickets.'), 403);
            return;
        }

        Response::html(View::render('shared/support_ticket_detail', [
            'pageTitle' => 'Ticket ' . $ticket['ticket_ref'] . ' — COLLABZA',
            'currentPath' => '/dashboard/support',
            'user' => $user,
            'profile' => [],
            'ticket' => $ticket,
            // Internal staff notes MUST NEVER be exposed to users
            'messages' => $svc->messagesForTicket($ticketId, false),
            'statuses' => SupportService::STATUSES,
        ], 'layouts/dashboard'));
    }

    public function reply(Request $request, array $params): void
    {
        $user = Auth::user();
        $ticketId = (int) ($params['id'] ?? 0);
        $svc = new SupportService(Bootstrap::db());
        try {
            $svc->addUserReply(
                $user,
                $ticketId,
                (string) $request->input('message', ''),
                $_FILES['attachment'] ?? null,
                (string) Bootstrap::config('app')['paths']['storage']
            );
            Session::flash('success', 'Reply added to your support ticket.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/dashboard/support/' . $ticketId);
    }

    public function reopen(Request $request, array $params): void
    {
        $user = Auth::user();
        $ticketId = (int) ($params['id'] ?? 0);
        try {
            (new SupportService(Bootstrap::db()))->reopenByUser(
                $user,
                $ticketId,
                (string) $request->input('reason', '')
            );
            Session::flash('success', 'Support ticket reopened with a fresh 24-hour SLA cycle.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/dashboard/support/' . $ticketId);
    }
}
