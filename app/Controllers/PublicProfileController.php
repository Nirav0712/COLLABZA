<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\FollowerModel;
use App\Models\PortfolioModel;
use App\Models\PrivacySettingsModel;
use App\Models\ProfileModel;
use App\Models\ReviewModel;
use App\Models\SocialLinkModel;
use App\Services\ProfileAnalyticsService;
use App\Services\ProfilePrivacyService;

/**
 * Renders privacy-enforced SEO-friendly public Creator and Brand profiles.
 */
final class PublicProfileController
{
    /**
     * @param array<string, string> $params
     */
    public function showCreator(Request $request, array $params): void
    {
        $this->renderProfile($request, (string) ($params['slug'] ?? ''), 'creator');
    }

    /**
     * @param array<string, string> $params
     */
    public function showBrand(Request $request, array $params): void
    {
        $this->renderProfile($request, (string) ($params['slug'] ?? ''), 'brand');
    }

    private function renderProfile(Request $request, string $slug, string $expectedRole): void
    {
        $pdo = Bootstrap::db();
        $profileModel = new ProfileModel($pdo);
        $profile = $profileModel->findByUsernameSlug($slug);

        if ($profile === null) {
            Response::html(
                View::renderSafeError(404, 'Profile Not Found', 'This COLLABZA profile does not exist or is unavailable.'),
                404
            );
            return;
        }

        $actualRole = (string) ($profile['user_role'] ?? 'creator');
        if ($actualRole !== $expectedRole) {
            $targetPrefix = $actualRole === 'brand' ? '/brands/' : '/creators/';
            Response::redirect($targetPrefix . rawurlencode((string) $profile['username']));
        }

        $ownerId = (int) $profile['user_id'];
        $privacySettings = (new PrivacySettingsModel($pdo))->getOrDefault(
            $ownerId,
            (string) ($profile['privacy_level'] ?? 'public')
        );

        $viewer = Auth::user();
        $perm = (new ProfilePrivacyService($pdo))->evaluate($profile, $privacySettings, $viewer);
        $followModel = new FollowerModel($pdo);
        $followRel = ($viewer !== null && (int) $viewer['id'] !== $ownerId)
            ? $followModel->getRelationship((int) $viewer['id'], $ownerId)
            : null;
        $followStatus = $followRel !== null ? (string) $followRel['status'] : 'none';

        // Private or follower-gated profile enforcement (zero private info leaked in HTML or meta tags)
        if (!$perm['can_view_profile']) {
            $visibility = (string) ($privacySettings['profile_visibility'] ?? 'private');
            $html = View::render('public/profile_private', [
                'pageTitle' => 'Private Profile — COLLABZA',
                'metaDescription' => 'This COLLABZA profile has restricted visibility.',
                'currentPath' => $expectedRole === 'brand' ? '/brands' : '/creators',
                'visibility' => $visibility,
                'displayName' => (string) $profile['display_name'],
                'username' => (string) $profile['username'],
                'isLoggedIn' => $viewer !== null,
                'targetUserId' => $ownerId,
                'followStatus' => $followStatus,
            ]);
            Response::html($html, 403);
            return;
        }

        (new ProfileAnalyticsService($pdo))->recordView(
            $ownerId,
            $expectedRole,
            $viewer !== null ? (int) $viewer['id'] : null,
            $request->ip(),
            $request->userAgent(),
            (string) ($_SERVER['HTTP_REFERER'] ?? '')
        );

        $followCounts = $followModel->countsForUser($ownerId);
        $revPage = max(1, (int) $request->query('rpage', 1));
        $reviewsData = (new ReviewModel($pdo))->publicForUser($ownerId, $revPage, 6);

        $additionalCategories = $profileModel->getAdditionalCategories($ownerId);
        $serviceTree = $profileModel->getMultiServiceTree($ownerId, $profile);
        $portfolioConfigsMap = (new \App\Services\PortfolioConfigService($pdo))->activeConfigsMap();
        $portfolioItems = $perm['can_view_portfolio']
            ? (new PortfolioModel($pdo))->listPublishedForPublic($ownerId)
            : [];
        $socialLinks = $perm['can_view_social_links']
            ? (new SocialLinkModel($pdo))->listActiveForPublic($ownerId, $perm['can_view_whatsapp'])
            : [];

        // Strip sensitive contact fields before passing profile data to the view when unauthorized
        $safeProfile = $profile;
        if (!$perm['can_view_mobile']) {
            unset($safeProfile['mobile_number']);
        }
        if (!$perm['can_view_email']) {
            unset($safeProfile['account_email']);
        }
        if (!$perm['can_view_whatsapp']) {
            unset($safeProfile['whatsapp_url']);
        }
        if (!$perm['can_view_about']) {
            unset($safeProfile['bio'], $safeProfile['skills'], $safeProfile['services_offered'], $safeProfile['languages'], $safeProfile['experience']);
        }

        $cityLoc = trim((!empty($safeProfile['locality_name']) ? $safeProfile['locality_name'] . ', ' : '') . ($safeProfile['city_name'] ?? ''));
        $seoDesc = $perm['can_view_about'] && !empty($safeProfile['tagline'])
            ? (string) $safeProfile['tagline'] . ($cityLoc !== '' ? ' · ' . $cityLoc : '')
            : (string) $safeProfile['display_name'] . ' on COLLABZA — Where Brands Meet Creators.';

        $canonicalPath = ($expectedRole === 'brand' ? '/brands/' : '/creators/') . rawurlencode((string) $safeProfile['username']);
        $appUrl = rtrim((string) (Bootstrap::config('app')['url'] ?? 'http://127.0.0.1:8080'), '/');

        $html = View::render('public/profile', [
            'pageTitle' => (string) $safeProfile['display_name'] . ' — COLLABZA',
            'metaDescription' => $seoDesc,
            'canonicalUrl' => $appUrl . $canonicalPath,
            'currentPath' => $expectedRole === 'brand' ? '/brands' : '/creators',
            'profile' => $safeProfile,
            'expectedRole' => $expectedRole,
            'additionalCategories' => $additionalCategories,
            'serviceTree' => $serviceTree,
            'portfolioConfigsMap' => $portfolioConfigsMap,
            'portfolioItems' => $portfolioItems,
            'socialLinks' => $socialLinks,
            'perm' => $perm,
            'isLoggedIn' => $viewer !== null,
            'followCounts' => $followCounts,
            'followStatus' => $followStatus,
            'reviewsData' => $reviewsData,
        ]);
        Response::html($html);
    }
}
