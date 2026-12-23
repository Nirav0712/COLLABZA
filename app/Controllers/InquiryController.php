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
use App\Services\CmsService;
use App\Services\InquiryService;
use App\Services\SupportService;
use RuntimeException;

/**
 * Public Contact Us Hub (/contact):
 * Single container with clean segmented switcher between General Inquiry and Support Ticket.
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
                "SELECT p.`city_id`, COALESCE(CONCAT(l.`name`, COALESCE(CONCAT(', ', st.`name`), '')), '') AS `city_label`
                 FROM `profiles` p
                 LEFT JOIN `locations` l ON l.`id` = p.`city_id`
                 LEFT JOIN `locations` st ON st.`id` = l.`parent_id`
                 WHERE p.`user_id` = :uid LIMIT 1"
            );
            $stmt->execute([':uid' => (int) $authUser['id']]);
            $pRow = $stmt->fetch() ?: [];
            $profileCityId = (int) ($pRow['city_id'] ?? 0);
            $registeredCityName = trim((string) ($pRow['city_label'] ?? ''));
        }

        $supSvc = new SupportService($pdo);
        $locBundle = (new LocationModel($pdo))->hierarchyBundle();
        $cms = (new CmsService($pdo))->pageData('contact', $request->query('cms_preview') === '1' && Auth::hasPermission('cms.view'));
        $tabParam = strtolower(trim((string) $request->query('tab', '')));

        Response::html(View::render('public/contact', [
            'pageTitle' => 'Contact Us — COLLABZA',
            'metaDescription' => 'Contact the COLLABZA team for business inquiries, partnerships, or account and technical support.',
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
            'countries' => $locBundle['countries'],
            'states' => $locBundle['states'],
            'cities' => $locBundle['cities'],
            'defaultCountryId' => $locBundle['default_country_id'],
            'createdTicketNotice' => Session::getFlash('support_ticket_created'),
            'initialTab' => $tabParam === 'support' ? 'support' : 'inquiry',
            'cms' => $cms,
        ]));
        Session::clearOldInput();
    }

    /**
     * General Inquiry Submission -> Superadmin Inbox.
     */
    public function submit(Request $request): void
    {
        $pdo = Bootstrap::db();
        $limiter = new RateLimiter($pdo);
        $ipKey = 'inquiry:' . hash('sha256', (string) ($request->ip() ?? 'unknown'));
        if ($limiter->tooManyAttempts($ipKey, 6)) {
            Session::flash('error', 'Too many submissions in a short window. Please wait a few minutes and try again.');
            Response::redirect('/contact?tab=inquiry');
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
            Session::flash('success', 'Thank you! Your inquiry (' . $res['inquiry_ref'] . ') has been received and our team will respond shortly.');
            Response::redirect('/contact?tab=inquiry');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/contact?tab=inquiry');
        }
    }

    /**
     * Support Ticket Submission -> City-routed Support Desk.
     */
    public function submitSupport(Request $request): void
    {
        $pdo = Bootstrap::db();
        $limiter = new RateLimiter($pdo);
        $ipKey = 'contact_support:' . hash('sha256', (string) ($request->ip() ?? 'unknown'));
        if ($limiter->tooManyAttempts($ipKey, 8)) {
            Session::flash('error', 'Too many support ticket requests from your network. Please wait a few minutes and try again.');
            Response::redirect('/contact?tab=support');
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
                Session::flash('success', 'Support ticket ' . $res['ticket_ref'] . ' has been created.');
                Response::redirect('/dashboard/support/' . $res['id']);
            }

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
            Session::flash('success', 'Support ticket ' . $res['ticket_ref'] . ' submitted! Save your verification code below to check status and replies.');
            Response::redirect('/contact?tab=support');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/contact?tab=support');
        }
    }
}
