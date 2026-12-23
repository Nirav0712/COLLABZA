<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\RateLimiter;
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
        $ref = strtoupper(trim((string) ($params['reference'] ?? '')));
        $user = Auth::user();
        $pdo = Bootstrap::db();
        $svc = new SupportService($pdo);

        if ($user !== null) {
            $ticket = $svc->findByReferenceAndUser($ref, (int) $user['id']);
            if ($ticket === null) {
                Response::html(View::renderSafeError(404, 'Ticket Not Found', 'No matching support ticket was found for your account.'), 404);
                return;
            }
            Response::redirect('/dashboard/support/' . (int) $ticket['id']);
        }

        // Guest verification check (session verified set from POST or initial guest submit)
        $verified = Session::get('guest_verified_tickets', []);
        $verifiedId = null;
        if (is_array($verified)) {
            $found = array_search($ref, $verified, true);
            if ($found !== false) {
                $verifiedId = (int) $found;
            }
        }

        $ticket = null;
        $messages = [];
        if ($verifiedId !== null && $verifiedId > 0) {
            $candidate = $svc->findById($verifiedId);
            if ($candidate && $candidate['user_id'] === null && strtoupper((string) $candidate['ticket_ref']) === $ref) {
                $ticket = $candidate;
                // Internal staff notes MUST NEVER be exposed to users/guests
                $messages = $svc->messagesForTicket((int) $ticket['id'], false);
            }
        }

        Response::html(View::render('public/support_ticket_guest', [
            'pageTitle' => 'Track Support Ticket ' . $ref . ' — COLLABZA',
            'currentPath' => '/support',
            'ticketRef' => $ref,
            'ticket' => $ticket,
            'messages' => $messages,
            'statuses' => SupportService::STATUSES,
        ]));
    }

    public function verifyGuestTicket(Request $request, array $params): void
    {
        $ref = strtoupper(trim((string) ($params['reference'] ?? $request->input('ticket_ref', ''))));
        if ($ref === '') {
            Session::flash('error', 'Ticket reference is required.');
            Response::redirect('/support');
        }

        $pdo = Bootstrap::db();
        $limiter = new RateLimiter($pdo);
        $ipKey = 'guest_ticket_verify:' . hash('sha256', (string) ($request->ip() ?? 'unknown'));
        if ($limiter->tooManyAttempts($ipKey, 10)) {
            Session::flash('error', 'Too many verification attempts. Please wait a few minutes and try again.');
            Response::redirect('/support/ticket/' . rawurlencode($ref));
        }

        $email = (string) $request->input('email', '');
        $code = (string) $request->input('access_code', '');
        $ticket = (new SupportService($pdo))->verifyGuestAccess($ref, $email, $code);

        if ($ticket === null) {
            $limiter->hit($ipKey, 900);
            Session::flash('error', 'Invalid email or verification code for ticket ' . $ref . '.');
            Response::redirect('/support/ticket/' . rawurlencode($ref));
        }

        $verified = Session::get('guest_verified_tickets', []);
        if (!is_array($verified)) {
            $verified = [];
        }
        $verified[(int) $ticket['id']] = (string) $ticket['ticket_ref'];
        Session::set('guest_verified_tickets', $verified);

        Session::flash('success', 'Identity verified for ticket ' . $ticket['ticket_ref'] . '.');
        Response::redirect('/support/ticket/' . rawurlencode((string) $ticket['ticket_ref']));
    }

    public function guestReply(Request $request, array $params): void
    {
        $ref = strtoupper(trim((string) ($params['reference'] ?? '')));
        $verified = Session::get('guest_verified_tickets', []);
        $verifiedId = is_array($verified) ? array_search($ref, $verified, true) : false;

        if ($verifiedId === false || (int) $verifiedId <= 0) {
            Session::flash('error', 'Please verify your email and ticket code first.');
            Response::redirect('/support/ticket/' . rawurlencode($ref));
        }

        try {
            (new SupportService(Bootstrap::db()))->addGuestReply(
                (int) $verifiedId,
                (string) $request->input('message', ''),
                $_FILES['attachment'] ?? null,
                (string) Bootstrap::config('app')['paths']['storage']
            );
            Session::flash('success', 'Reply added to your support ticket.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/support/ticket/' . rawurlencode($ref));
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
