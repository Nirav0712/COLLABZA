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
use App\Models\LocationModel;
use App\Services\InquiryService;
use App\Services\SupportService;
use RuntimeException;

/**
 * Public Contact Us Hub (/contact):
 * - Section A: General Inquiry Form -> routed strictly to Superadmin.
 * - Section B: Existing User & Guest Support Ticket Form -> smart city partner routing + fallback to Superadmin.
 */
final class InquiryController
{
    public function show(Request $request): void
    {
        $pdo = Bootstrap::db();
        $authUser = Auth::user();
        $registeredCityName = '';
        $profileCityId = 0;

        if ($authUser !== null && !empty($authUser['id'])) {
            $stmt = $pdo->prepare(
                "SELECT p.`city_id`, l.`name` AS `city_name`
                 FROM `profiles` p
                 LEFT JOIN `locations` l ON l.`id` = p.`city_id`
                 WHERE p.`user_id` = :uid LIMIT 1"
            );
            $stmt->execute([':uid' => (int) $authUser['id']]);
            $pRow = $stmt->fetch() ?: [];
            $profileCityId = (int) ($pRow['city_id'] ?? 0);
            $registeredCityName = (string) ($pRow['city_name'] ?? '');
        }

        $supSvc = new SupportService($pdo);
        $cities = (new LocationModel($pdo))->activeCities();

        Response::html(View::render('public/contact', [
            'pageTitle' => 'Contact Us — General Inquiry & Support | COLLABZA',
            'metaDescription' => 'Contact COLLABZA for business inquiries and partnerships, or submit a city-routed account and technical support ticket.',
            'currentPath' => '/contact',
            'authUser' => $authUser,
            'registeredCityName' => $registeredCityName,
            'profileCityId' => $profileCityId,
            'inquiryTypes' => InquiryService::INQUIRY_TYPES,
            'userTypes' => InquiryService::USER_TYPES,
            'supportCategories' => $supSvc->categories(true),
            'supportPriorities' => SupportService::PRIORITIES,
            'supportModules' => SupportService::RELATED_MODULES,
            'supportGuestRoles' => SupportService::GUEST_ROLES,
            'cities' => $cities,
            'createdTicketNotice' => Session::getFlash('support_ticket_created'),
        ]));
        Session::clearOldInput();
    }

    /**
     * Section A: General Inquiry Submission -> Direct to Superadmin.
     */
    public function submit(Request $request): void
    {
        $pdo = Bootstrap::db();
        $limiter = new RateLimiter($pdo);
        $ipKey = 'inquiry:' . hash('sha256', (string) ($request->ip() ?? 'unknown'));
        if ($limiter->tooManyAttempts($ipKey, 6)) {
            Session::flash('error', 'Too many inquiry submissions in a short window. Please wait a few minutes and try again.');
            Response::redirect('/contact#general-inquiry');
        }

        $input = $request->all();
        Session::flashInput($input);

        try {
            $res = (new InquiryService($pdo))->submitPublic(
                $input,
                $request->ip(),
                $_FILES['attachment'] ?? null,
                (string) Bootstrap::config('app')['paths']['storage']
            );
            $limiter->hit($ipKey, 600);
            Session::clearOldInput();
            Session::flash('success', 'Thank you! Your general inquiry (' . $res['inquiry_ref'] . ') has been received directly by the COLLABZA Superadmin team.');
            Response::redirect('/contact#general-inquiry');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/contact#general-inquiry');
        }
    }

    /**
     * Section B: Support Ticket Submission (Logged-in Users or Verified Guests) -> Smart City Partner Routing.
     */
    public function submitSupport(Request $request): void
    {
        $pdo = Bootstrap::db();
        $limiter = new RateLimiter($pdo);
        $ipKey = 'contact_support:' . hash('sha256', (string) ($request->ip() ?? 'unknown'));
        if ($limiter->tooManyAttempts($ipKey, 8)) {
            Session::flash('error', 'Too many support ticket requests from your network. Please wait a few minutes and try again.');
            Response::redirect('/contact#support-ticket');
        }

        $authUser = Auth::user();
        $input = $request->all();
        Session::flashInput($input);

        try {
            $res = (new SupportService($pdo))->createTicket(
                $authUser,
                $input,
                $_FILES['attachment'] ?? null,
                (string) Bootstrap::config('app')['paths']['storage']
            );
            $limiter->hit($ipKey, 600);
            Session::clearOldInput();

            if ($authUser !== null) {
                Session::flash('success', 'Support ticket ' . $res['ticket_ref'] . ' created cleanly.');
                Response::redirect('/dashboard/support/' . $res['id']);
            }

            // Guest: store session verification automatically for immediate tracking AND show one-time Verification Code
            $verified = Session::get('guest_verified_tickets', []);
            if (!is_array($verified)) {
                $verified = [];
            }
            $verified[$res['id']] = $res['ticket_ref'];
            Session::set('guest_verified_tickets', $verified);

            Session::flash('support_ticket_created', [
                'ticket_ref' => $res['ticket_ref'],
                'guest_access_code' => $res['guest_access_code'],
            ]);
            Session::flash('success', 'Support ticket ' . $res['ticket_ref'] . ' submitted! Save your Verification Code below to check replies securely.');
            Response::redirect('/contact#support-ticket');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/contact#support-ticket');
        }
    }
}
