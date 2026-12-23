<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\RequirementModel;
use App\Services\RecommendationService;

/**
 * Public SEO-friendly Brief Detail pages with privacy safety and Creator Recommendation action.
 */
final class PublicBriefController
{
    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $pdo = Bootstrap::db();
        $brief = (new RequirementModel($pdo))->findPublicBySlug($slug);
        if (!$brief) {
            Response::html(View::renderSafeError(
                404,
                'Brand Brief Not Found',
                'This brief is either unavailable, closed, or no longer open for applications.'
            ), 404);
            return;
        }

        $baseUrl = rtrim((string) (Bootstrap::config('app')['url'] ?? 'http://127.0.0.1:8080'), '/');
        $briefPath = '/briefs/' . rawurlencode((string) $brief['slug']);
        $canonicalUrl = $baseUrl . $briefPath;

        $budget = 'Negotiable';
        if ($brief['budget_min'] !== null && $brief['budget_max'] !== null) {
            $budget = ($brief['currency'] ?: 'INR') . ' ' . number_format((float) $brief['budget_min']) . ' – ' . number_format((float) $brief['budget_max']);
        } elseif ($brief['budget_min'] !== null) {
            $budget = ($brief['currency'] ?: 'INR') . ' ' . number_format((float) $brief['budget_min']) . '+';
        } elseif ($brief['budget_max'] !== null) {
            $budget = 'Up to ' . ($brief['currency'] ?: 'INR') . ' ' . number_format((float) $brief['budget_max']);
        }

        $descPlain = trim(strip_tags((string) ($brief['description'] ?? '')));
        $metaDesc = mb_strlen($descPlain) > 155 ? mb_substr($descPlain, 0, 152) . '...' : $descPlain;
        if ($metaDesc === '') {
            $metaDesc = 'Collaborate on ' . (string) $brief['title'] . ' — verified brand opportunity on COLLABZA.';
        }

        $currentUser = Auth::user();
        $eligibleCreators = [];
        if ($currentUser !== null) {
            $eligibleCreators = (new RecommendationService($pdo))->searchEligibleCreators('', (int) $currentUser['id'], 60);
        }

        Response::html(View::render('public/brief_detail', [
            'pageTitle' => (string) $brief['title'] . ' — Brand Brief | COLLABZA',
            'metaDescription' => $metaDesc,
            'canonicalUrl' => $canonicalUrl,
            'ogType' => 'article',
            'ogTitle' => (string) $brief['title'] . ' — COLLABZA Brief',
            'currentPath' => '/requirements',
            'brief' => $brief,
            'budget' => $budget,
            'briefPath' => $briefPath,
            'currentUser' => $currentUser,
            'eligibleCreators' => $eligibleCreators,
        ]));
    }
}
