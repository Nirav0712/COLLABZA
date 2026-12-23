<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Bootstrap;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\InquiryService;
use RuntimeException;

/**
 * Public Contact & Partnership Inquiry Controller (/contact).
 * Routes submissions strictly to Superadmin without exposing contact details publicly.
 */
final class InquiryController
{
    public function show(Request $request): void
    {
        Response::html(View::render('public/contact', [
            'pageTitle' => 'Submit an Inquiry — COLLABZA',
            'metaDescription' => 'Contact the COLLABZA platform team for general questions, brand/creator partnerships, collaborations, membership inquiries, or press.',
            'currentPath' => '/contact',
            'inquiryTypes' => InquiryService::INQUIRY_TYPES,
        ]));
        Session::clearOldInput();
    }

    public function submit(Request $request): void
    {
        $pdo = Bootstrap::db();
        $limiter = new RateLimiter($pdo);
        $ipKey = 'inquiry:' . hash('sha256', (string) ($request->ip() ?? 'unknown'));
        if ($limiter->tooManyAttempts($ipKey, 6)) {
            Session::flash('error', 'Too many inquiry submissions in a short window. Please wait a few minutes and try again.');
            Response::redirect('/contact');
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
            Session::flash('success', 'Thank you! Your inquiry (' . $res['inquiry_ref'] . ') has been received by our Superadmin team.');
            Response::redirect('/contact');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/contact');
        }
    }
}
