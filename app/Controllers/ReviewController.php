<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\ReviewModel;
use App\Services\QuotationService;
use App\Services\ReviewService;
use Throwable;

/**
 * Explicit Collaboration Completion & Mutual Reviews Controller.
 */
final class ReviewController
{
    public function index(Request $request): void
    {
        $uid = (int) Auth::id();
        $pdo = Bootstrap::db();
        $revModel = new ReviewModel($pdo);

        $html = View::render('shared/reviews', [
            'pageTitle' => 'Collaboration Reviews — COLLABZA',
            'currentPath' => '/reviews',
            'userId' => $uid,
            'collaborations' => $revModel->eligibleCollaborationsForUser($uid),
            'received' => $revModel->publicForUser($uid, 1, 15),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function completeCollaboration(Request $request, array $params): void
    {
        $brandId = (int) Auth::id();
        $quotationId = (int) ($params['quotationId'] ?? 0);
        $pdo = Bootstrap::db();

        try {
            (new QuotationService($pdo))->markCompleted($quotationId, $brandId);
            Session::flash('success', 'Collaboration marked completed! Both parties can now submit mutual reviews.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $path = (string) parse_url($ref, PHP_URL_PATH);
        Response::redirect($path !== '' && str_starts_with($path, '/') ? $path : '/reviews');
    }

    /**
     * @param array<string, string> $params
     */
    public function submit(Request $request, array $params): void
    {
        $reviewerId = (int) Auth::id();
        $quotationId = (int) ($params['quotationId'] ?? 0);
        $pdo = Bootstrap::db();

        try {
            (new ReviewService($pdo))->submitReview($reviewerId, $quotationId, $request->all());
            Session::flash('success', 'Thank you! Your review has been published.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/reviews');
    }
}
