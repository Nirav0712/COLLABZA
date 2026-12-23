<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\CreatorStatusModel;
use App\Models\LeadDistributionModel;
use App\Models\MembershipModel;
use App\Models\PackageModel;
use App\Models\PaymentModel;
use App\Models\PortfolioModel;
use App\Models\PrivacySettingsModel;
use App\Models\ProfileModel;
use App\Models\RankingModel;
use App\Models\RequirementModel;
use App\Models\SocialLinkModel;
use App\Models\VerificationModel;
use App\Services\AdminDashboardService;
use App\Services\MembershipService;
use App\Services\RecommendationService;

/**
 * Authenticated role-specific dashboards for Brands, Creators, and Admins.
 */
final class DashboardController
{
    public function index(Request $request): void
    {
        Response::redirect(Auth::dashboardPath());
    }

    public function brand(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $pdo = Bootstrap::db();

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $portfolioCount = (new PortfolioModel($pdo))->countPublishedByOwner($userId);
        $socialCount = (new SocialLinkModel($pdo))->countActiveByOwner($userId);
        $privacy = (new PrivacySettingsModel($pdo))->getOrDefault($userId, (string) ($profile['privacy_level'] ?? 'public'));
        $completion = ProfileModel::calculateCompletion($profile, 'brand', $portfolioCount, $socialCount);

        $html = View::render('brand/dashboard', [
            'pageTitle' => 'Brand Dashboard — COLLABZA',
            'currentPath' => '/brand/dashboard',
            'user' => $user,
            'profile' => $profile,
            'completion' => $completion,
            'portfolioCount' => $portfolioCount,
            'socialCount' => $socialCount,
            'privacy' => $privacy,
            'brandRequirements' => (new RequirementModel($pdo))->forBrand($userId, 'all', 10),
        ], 'layouts/dashboard');

        Response::html($html);
    }

    public function creator(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $pdo = Bootstrap::db();

        (new MembershipService($pdo))->expireDueMemberships();

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $statusSummary = (new CreatorStatusModel($pdo))->getSummary($userId);
        $privacy = (new PrivacySettingsModel($pdo))->getOrDefault($userId, (string) ($profile['privacy_level'] ?? 'public'));
        $payments = (new PaymentModel($pdo))->listByUser($userId);
        $activeMem = (new MembershipModel($pdo))->getActiveByUser($userId);
        $remainingDays = $activeMem !== null ? MembershipModel::remainingDays((string) $activeMem['expiry_date']) : 0;
        $completion = ProfileModel::calculateCompletion(
            $profile,
            'creator',
            (int) $statusSummary['portfolio_count'],
            (int) ($statusSummary['social_count'] ?? 0)
        );

        $html = View::render('creator/dashboard', [
            'pageTitle' => 'Creator Dashboard — COLLABZA',
            'currentPath' => '/creator/dashboard',
            'user' => $user,
            'profile' => $profile,
            'completion' => $completion,
            'membership' => $activeMem ?? $statusSummary['membership'],
            'activeMembership' => $activeMem,
            'remainingDays' => $remainingDays,
            'payments' => $payments,
            'verification' => $statusSummary['verification'],
            'portfolioCount' => (int) $statusSummary['portfolio_count'],
            'socialCount' => (int) ($statusSummary['social_count'] ?? 0),
            'privacy' => $privacy,
            'creatorRankings' => (new RankingModel($pdo))->forCreator($userId),
            'leadCount' => count((new LeadDistributionModel($pdo))->forCreator($userId, 'all')),
            'recommendationCount' => (new RecommendationService($pdo))->countPendingForCreator($userId),
            'recentRecommendations' => (new RecommendationService($pdo))->forCreator($userId, 3),
        ], 'layouts/dashboard');

        Response::html($html);
    }

    public function admin(Request $request): void
    {
        $user = Auth::user();
        $pdo = Bootstrap::db();
        (new MembershipService($pdo))->expireDueMemberships();

        $range = (string) $request->query('range', '30d');
        $from = $request->query('from');
        $to = $request->query('to');
        $dash = (new AdminDashboardService($pdo))->overview($range, is_string($from) ? $from : null, is_string($to) ? $to : null);

        $html = View::render('admin/dashboard', [
            'pageTitle' => 'Admin Console — COLLABZA',
            'currentPath' => '/admin/dashboard',
            'user' => $user,
            'profile' => [],
            'dash' => $dash,
            'pendingPayments' => (int) ($dash['kpis']['pending_payments'] ?? 0),
            'pendingKyc' => (int) ($dash['kpis']['pending_kyc'] ?? 0),
            'memSummary' => [
                'active' => (int) ($dash['kpis']['active_memberships'] ?? 0),
                'expired' => (int) ($dash['kpis']['expired_memberships'] ?? 0),
            ],
            'packageCount' => count((new PackageModel($pdo))->allForAdmin()),
        ], 'layouts/dashboard');

        Response::html($html);
    }
}
