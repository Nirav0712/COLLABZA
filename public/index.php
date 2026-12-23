<?php

declare(strict_types=1);

use App\Controllers\Admin\AdminBlogController;
use App\Controllers\Admin\AdminCitiesController;
use App\Controllers\Admin\AdminCmsController;
use App\Controllers\Admin\AdminDistributionController;
use App\Controllers\Admin\AdminFranchiseController;
use App\Controllers\Admin\AdminInquiryController;
use App\Controllers\Admin\AdminMembershipController;
use App\Controllers\Admin\AdminOversightController;
use App\Controllers\Admin\AdminPeopleController;
use App\Controllers\Admin\AdminPhase8Controller;
use App\Controllers\Admin\AdminRankingController;
use App\Controllers\Admin\AdminRequirementController;
use App\Controllers\Admin\AdminSupportController;
use App\Controllers\Admin\AdminSystemController;
use App\Controllers\AuthController;
use App\Controllers\BlogController;
use App\Controllers\BrandRequirementController;
use App\Controllers\CityDirectoryController;
use App\Controllers\ConversationController;
use App\Controllers\CreatorRankingController;
use App\Controllers\CustomServiceRequestController;
use App\Controllers\DashboardController;
use App\Controllers\FollowerController;
use App\Controllers\HomeController;
use App\Controllers\InquiryController;
use App\Controllers\KycController;
use App\Controllers\LegalController;
use App\Controllers\LocationApiController;
use App\Controllers\MembershipController;
use App\Controllers\NotificationController;
use App\Controllers\PortfolioController;
use App\Controllers\PrivacyController;
use App\Controllers\PrivateFileController;
use App\Controllers\ProfileController;
use App\Controllers\PublicBriefController;
use App\Controllers\PublicProfileController;
use App\Controllers\QuotationController;
use App\Controllers\RecommendationController;
use App\Controllers\ReviewController;
use App\Controllers\SocialLinkController;
use App\Controllers\SupportController;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AdminOnlyMiddleware;
use App\Middleware\AdminPermissionMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\BrandOnlyMiddleware;
use App\Middleware\CreatorOnlyMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Bootstrap.php';

Bootstrap::init($rootDir);

$router = new Router();

$adminPerm = static function (string $perm): callable {
    return static function (Request $req) use ($perm): void {
        (new AdminPermissionMiddleware($perm))->handle($req);
    };
};

// Phase 02 & Phase 04 Public Website & Public Profile Routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/creators', [HomeController::class, 'creators']);
$router->get('/creators/{slug}', [PublicProfileController::class, 'showCreator']);
$router->get('/brands/{slug}', [PublicProfileController::class, 'showBrand']);
$router->get('/requirements', [HomeController::class, 'requirements']);
$router->get('/briefs/{slug}', [PublicBriefController::class, 'show']);
$router->post('/briefs/{slug}/recommend', [RecommendationController::class, 'submit'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/pricing', [HomeController::class, 'pricing']);
$router->get('/how-it-works', [HomeController::class, 'howItWorks']);

// Phase 03 Authentication & Registration Routes
$router->get('/register', [AuthController::class, 'registerChoice'], [GuestMiddleware::class]);
$router->get('/register/brand', [AuthController::class, 'showBrandRegister'], [GuestMiddleware::class]);
$router->post('/register/brand', [AuthController::class, 'registerBrand'], [GuestMiddleware::class, CsrfMiddleware::class]);
$router->get('/register/creator', [AuthController::class, 'showCreatorRegister'], [GuestMiddleware::class]);
$router->post('/register/creator', [AuthController::class, 'registerCreator'], [GuestMiddleware::class, CsrfMiddleware::class]);

$router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, CsrfMiddleware::class]);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

// Phase 03 & Phase 04 Role-Protected Dashboards, Profiles, Portfolio, Social Links & Privacy
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);

// Brand Routes
$router->get('/brand/dashboard', [DashboardController::class, 'brand'], [BrandOnlyMiddleware::class]);
$router->get('/brand/profile', [ProfileController::class, 'editBrand'], [BrandOnlyMiddleware::class]);
$router->post('/brand/profile', [ProfileController::class, 'updateBrand'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/brand/portfolio', [PortfolioController::class, 'index'], [BrandOnlyMiddleware::class]);
$router->post('/brand/portfolio/store', [PortfolioController::class, 'store'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/brand/portfolio/{id}/update', [PortfolioController::class, 'update'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/brand/portfolio/{id}/delete', [PortfolioController::class, 'delete'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/brand/portfolio/{id}/move', [PortfolioController::class, 'move'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/brand/links', [SocialLinkController::class, 'index'], [BrandOnlyMiddleware::class]);
$router->post('/brand/links/store', [SocialLinkController::class, 'store'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/brand/links/{id}/update', [SocialLinkController::class, 'update'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/brand/links/{id}/delete', [SocialLinkController::class, 'delete'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/brand/privacy', [PrivacyController::class, 'edit'], [BrandOnlyMiddleware::class]);
$router->post('/brand/privacy', [PrivacyController::class, 'update'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);

// Creator Routes
$router->get('/creator/dashboard', [DashboardController::class, 'creator'], [CreatorOnlyMiddleware::class]);
$router->get('/creator/profile', [ProfileController::class, 'editCreator'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/profile', [ProfileController::class, 'updateCreator'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/creator/portfolio', [PortfolioController::class, 'index'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/portfolio/store', [PortfolioController::class, 'store'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/creator/portfolio/{id}/update', [PortfolioController::class, 'update'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/creator/portfolio/{id}/delete', [PortfolioController::class, 'delete'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/creator/portfolio/{id}/move', [PortfolioController::class, 'move'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/creator/links', [SocialLinkController::class, 'index'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/links/store', [SocialLinkController::class, 'store'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/creator/links/{id}/update', [SocialLinkController::class, 'update'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/creator/links/{id}/delete', [SocialLinkController::class, 'delete'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/creator/privacy', [PrivacyController::class, 'edit'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/privacy', [PrivacyController::class, 'update'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);

// Phase 05 Creator Membership, Manual Payments & KYC Routes
$router->get('/creator/membership', [MembershipController::class, 'index'], [CreatorOnlyMiddleware::class]);
$router->get('/creator/membership/pay/{packageId}', [MembershipController::class, 'payForm'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/membership/pay', [MembershipController::class, 'submitPayment'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/creator/kyc', [KycController::class, 'index'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/kyc', [KycController::class, 'submit'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);

// Phase 07 Brand Requirements & Quotations
$router->get('/brand/requirements', [BrandRequirementController::class, 'index'], [BrandOnlyMiddleware::class]);
$router->get('/brand/requirements/create', [BrandRequirementController::class, 'createForm'], [BrandOnlyMiddleware::class]);
$router->post('/brand/requirements/store', [BrandRequirementController::class, 'store'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/brand/requirements/{id}/edit', [BrandRequirementController::class, 'editForm'], [BrandOnlyMiddleware::class]);
$router->post('/brand/requirements/{id}/update', [BrandRequirementController::class, 'update'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->get('/brand/requirements/{id}', [BrandRequirementController::class, 'show'], [BrandOnlyMiddleware::class]);
$router->post('/brand/requirements/{id}/status', [BrandRequirementController::class, 'changeStatus'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/brand/quotations/{id}/{action}', [BrandRequirementController::class, 'quotationAction'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);

// Phase 06 Creator Rankings & Lead Inbox
$router->get('/creator/rankings', [CreatorRankingController::class, 'rankings'], [CreatorOnlyMiddleware::class]);
$router->get('/creator/leads', [CreatorRankingController::class, 'leads'], [CreatorOnlyMiddleware::class]);
$router->get('/creator/leads/{id}', [CreatorRankingController::class, 'leadDetail'], [CreatorOnlyMiddleware::class]);
$router->get('/creator/recommendations', [RecommendationController::class, 'creatorInbox'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/recommendations/{id}/status', [RecommendationController::class, 'markCreatorStatus'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);

// Phase 07 Creator Quotations
$router->get('/creator/quotations', [QuotationController::class, 'index'], [CreatorOnlyMiddleware::class]);
$router->post('/creator/leads/{id}/quote', [QuotationController::class, 'submit'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/creator/quotations/{id}/withdraw', [QuotationController::class, 'withdraw'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/creator/quotations/{id}/start-chat', [QuotationController::class, 'startChat'], [CreatorOnlyMiddleware::class, CsrfMiddleware::class]);

// Phase 07 Shared Brand-Creator Conversations
$router->get('/conversations', [ConversationController::class, 'index'], [AuthMiddleware::class]);
$router->get('/conversations/{id}', [ConversationController::class, 'show'], [AuthMiddleware::class]);
$router->post('/conversations/{id}/messages', [ConversationController::class, 'sendMessage'], [AuthMiddleware::class, CsrfMiddleware::class]);

// Phase 08 Followers, Mutual Reviews, Notifications Inbox & Profile Analytics
$router->get('/followers', [FollowerController::class, 'followers'], [AuthMiddleware::class]);
$router->get('/following', [FollowerController::class, 'following'], [AuthMiddleware::class]);
$router->post('/follow/{userId}', [FollowerController::class, 'follow'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/unfollow/{userId}', [FollowerController::class, 'unfollow'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/follow-requests/{id}/accept', [FollowerController::class, 'acceptRequest'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/follow-requests/{id}/reject', [FollowerController::class, 'rejectRequest'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/followers/{userId}/remove', [FollowerController::class, 'removeFollower'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/reviews', [ReviewController::class, 'index'], [AuthMiddleware::class]);
$router->post('/collaborations/{quotationId}/complete', [ReviewController::class, 'completeCollaboration'], [BrandOnlyMiddleware::class, CsrfMiddleware::class]);
$router->post('/reviews/{quotationId}', [ReviewController::class, 'submit'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/notifications', [NotificationController::class, 'index'], [AuthMiddleware::class]);
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/notifications/{id}/delete', [NotificationController::class, 'delete'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/analytics', [NotificationController::class, 'analytics'], [AuthMiddleware::class]);

// Phase 05 & 07 Protected Private Document Streaming Routes
$router->get('/private/payments/{id}/receipt', [PrivateFileController::class, 'paymentReceipt'], [AuthMiddleware::class]);
$router->get('/private/kyc/{id}/{side}', [PrivateFileController::class, 'kycDocument'], [AuthMiddleware::class]);
$router->get('/private/requirements/attachments/{id}', [PrivateFileController::class, 'requirementAttachment'], [AuthMiddleware::class]);
$router->get('/media/payment-qr', [PrivateFileController::class, 'paymentQr'], [AuthMiddleware::class]);

// Phase 03 & Phase 05 Admin Routes (RBAC Protected)
$router->get('/admin/dashboard', [DashboardController::class, 'admin'], [AdminOnlyMiddleware::class, $adminPerm('dashboard.view')]);

$router->get('/admin/packages', [AdminMembershipController::class, 'packages'], [AdminOnlyMiddleware::class, $adminPerm('memberships.manage')]);
$router->post('/admin/packages/store', [AdminMembershipController::class, 'storePackage'], [AdminOnlyMiddleware::class, $adminPerm('memberships.manage'), CsrfMiddleware::class]);
$router->post('/admin/packages/{id}/update', [AdminMembershipController::class, 'updatePackage'], [AdminOnlyMiddleware::class, $adminPerm('memberships.manage'), CsrfMiddleware::class]);
$router->post('/admin/packages/{id}/toggle', [AdminMembershipController::class, 'togglePackage'], [AdminOnlyMiddleware::class, $adminPerm('memberships.manage'), CsrfMiddleware::class]);
$router->get('/admin/memberships', [AdminMembershipController::class, 'memberships'], [AdminOnlyMiddleware::class, $adminPerm('memberships.manage')]);

$router->get('/admin/payment-settings', [AdminMembershipController::class, 'paymentSettings'], [AdminOnlyMiddleware::class, $adminPerm('payments.manage')]);
$router->post('/admin/payment-settings', [AdminMembershipController::class, 'savePaymentSettings'], [AdminOnlyMiddleware::class, $adminPerm('payments.manage'), CsrfMiddleware::class]);

$router->get('/admin/payments', [AdminMembershipController::class, 'payments'], [AdminOnlyMiddleware::class, $adminPerm('payments.manage')]);
$router->get('/admin/payments/{id}', [AdminMembershipController::class, 'paymentDetail'], [AdminOnlyMiddleware::class, $adminPerm('payments.manage')]);
$router->post('/admin/payments/{id}/review', [AdminMembershipController::class, 'markUnderReview'], [AdminOnlyMiddleware::class, $adminPerm('payments.manage'), CsrfMiddleware::class]);
$router->post('/admin/payments/{id}/approve', [AdminMembershipController::class, 'approvePayment'], [AdminOnlyMiddleware::class, $adminPerm('payments.manage'), CsrfMiddleware::class]);
$router->post('/admin/payments/{id}/reject', [AdminMembershipController::class, 'rejectPayment'], [AdminOnlyMiddleware::class, $adminPerm('payments.manage'), CsrfMiddleware::class]);

$router->get('/admin/kyc', [AdminMembershipController::class, 'kycList'], [AdminOnlyMiddleware::class, $adminPerm('verifications.manage')]);
$router->get('/admin/kyc/{id}', [AdminMembershipController::class, 'kycDetail'], [AdminOnlyMiddleware::class, $adminPerm('verifications.manage')]);
$router->post('/admin/kyc/{id}/{decision}', [AdminMembershipController::class, 'reviewKycAction'], [AdminOnlyMiddleware::class, $adminPerm('verifications.manage'), CsrfMiddleware::class]);

// Phase 06 Admin Ranking & Distribution Routes (RBAC Protected)
$router->get('/admin/ranking-tiers', [AdminRankingController::class, 'tiers'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage')]);
$router->post('/admin/ranking-tiers/store', [AdminRankingController::class, 'storeTier'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage'), CsrfMiddleware::class]);
$router->post('/admin/ranking-tiers/{id}/update', [AdminRankingController::class, 'updateTier'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage'), CsrfMiddleware::class]);
$router->post('/admin/ranking-tiers/{id}/toggle', [AdminRankingController::class, 'toggleTier'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage'), CsrfMiddleware::class]);
$router->post('/admin/ranking-settings', [AdminRankingController::class, 'saveSettings'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage'), CsrfMiddleware::class]);

$router->get('/admin/rankings', [AdminRankingController::class, 'index'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage')]);
$router->post('/admin/rankings/recalculate', [AdminRankingController::class, 'recalculate'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage'), CsrfMiddleware::class]);
$router->post('/admin/rankings/override', [AdminRankingController::class, 'override'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage'), CsrfMiddleware::class]);
$router->post('/admin/rankings/{id}/reset', [AdminRankingController::class, 'resetOverride'], [AdminOnlyMiddleware::class, $adminPerm('rankings.manage'), CsrfMiddleware::class]);

$router->get('/admin/distribution-settings', [AdminDistributionController::class, 'settings'], [AdminOnlyMiddleware::class, $adminPerm('leads.manage')]);
$router->post('/admin/distribution-settings', [AdminDistributionController::class, 'saveSettings'], [AdminOnlyMiddleware::class, $adminPerm('leads.manage'), CsrfMiddleware::class]);
$router->post('/admin/distribution/trigger', [AdminDistributionController::class, 'triggerManual'], [AdminOnlyMiddleware::class, $adminPerm('leads.manage'), CsrfMiddleware::class]);
$router->get('/admin/lead-analytics', [AdminDistributionController::class, 'analytics'], [AdminOnlyMiddleware::class, $adminPerm('analytics.view')]);

// Phase 07 Admin Requirements Moderation & Collaboration Analytics
$router->get('/admin/requirements', [AdminRequirementController::class, 'index'], [AdminOnlyMiddleware::class, $adminPerm('requirements.manage')]);
$router->get('/admin/requirements/{id}', [AdminRequirementController::class, 'detail'], [AdminOnlyMiddleware::class, $adminPerm('requirements.manage')]);
$router->post('/admin/requirements/{id}/moderate', [AdminRequirementController::class, 'moderate'], [AdminOnlyMiddleware::class, $adminPerm('requirements.manage'), CsrfMiddleware::class]);
$router->get('/admin/recommendations', [RecommendationController::class, 'adminIndex'], [AdminOnlyMiddleware::class, $adminPerm('requirements.view')]);
$router->post('/admin/recommendations/{id}/moderate', [RecommendationController::class, 'adminModerate'], [AdminOnlyMiddleware::class, $adminPerm('requirements.manage'), CsrfMiddleware::class]);
$router->get('/admin/collaboration-analytics', [AdminRequirementController::class, 'analytics'], [AdminOnlyMiddleware::class, $adminPerm('analytics.view')]);

// Phase 08 Admin Review Moderation & Engagement Overview (RBAC Protected)
$router->get('/admin/reviews', [AdminPhase8Controller::class, 'reviews'], [AdminOnlyMiddleware::class, $adminPerm('reviews.view')]);
$router->post('/admin/reviews/{id}/moderate', [AdminPhase8Controller::class, 'moderateReview'], [AdminOnlyMiddleware::class, $adminPerm('reviews.manage'), CsrfMiddleware::class]);
$router->get('/admin/engagement', [AdminPhase8Controller::class, 'engagement'], [AdminOnlyMiddleware::class, $adminPerm('analytics.view')]);

// Phase 09 Complete Admin & Superadmin Governance Routes (RBAC Protected)
$router->get('/admin/users', [AdminPeopleController::class, 'users'], [AdminOnlyMiddleware::class, $adminPerm('users.view')]);
$router->get('/admin/users/{id}', [AdminPeopleController::class, 'userDetail'], [AdminOnlyMiddleware::class, $adminPerm('users.view')]);
$router->post('/admin/users/{id}/status', [AdminPeopleController::class, 'updateUserStatus'], [AdminOnlyMiddleware::class, $adminPerm('users.suspend'), CsrfMiddleware::class]);
$router->post('/admin/users/{id}/links/store', [AdminPeopleController::class, 'storeUserLink'], [AdminOnlyMiddleware::class, $adminPerm('users.edit'), CsrfMiddleware::class]);
$router->post('/admin/users/{id}/links/{linkId}/update', [AdminPeopleController::class, 'updateUserLink'], [AdminOnlyMiddleware::class, $adminPerm('users.edit'), CsrfMiddleware::class]);
$router->post('/admin/users/{id}/links/{linkId}/delete', [AdminPeopleController::class, 'deleteUserLink'], [AdminOnlyMiddleware::class, $adminPerm('users.edit'), CsrfMiddleware::class]);
$router->get('/admin/brands', [AdminPeopleController::class, 'brands'], [AdminOnlyMiddleware::class, $adminPerm('brands.view')]);
$router->get('/admin/creators', [AdminPeopleController::class, 'creators'], [AdminOnlyMiddleware::class, $adminPerm('creators.view')]);
$router->get('/admin/admins', [AdminPeopleController::class, 'admins'], [AdminOnlyMiddleware::class, $adminPerm('admins.view')]);
$router->post('/admin/admins/store', [AdminPeopleController::class, 'storeAdmin'], [AdminOnlyMiddleware::class, $adminPerm('admins.manage'), CsrfMiddleware::class]);
$router->post('/admin/admins/{id}/update', [AdminPeopleController::class, 'updateAdmin'], [AdminOnlyMiddleware::class, $adminPerm('admins.manage'), CsrfMiddleware::class]);
$router->get('/admin/roles', [AdminPeopleController::class, 'roles'], [AdminOnlyMiddleware::class, $adminPerm('roles.view')]);
$router->post('/admin/roles/store', [AdminPeopleController::class, 'storeRole'], [AdminOnlyMiddleware::class, $adminPerm('roles.manage'), CsrfMiddleware::class]);
$router->post('/admin/roles/{id}/update', [AdminPeopleController::class, 'updateRole'], [AdminOnlyMiddleware::class, $adminPerm('permissions.manage'), CsrfMiddleware::class]);

$router->get('/admin/quotations', [AdminOversightController::class, 'quotations'], [AdminOnlyMiddleware::class, $adminPerm('quotations.view')]);
$router->get('/admin/conversations', [AdminOversightController::class, 'conversations'], [AdminOnlyMiddleware::class, $adminPerm('conversations.view_metadata')]);
$router->post('/admin/conversations/reports/{id}/resolve', [AdminOversightController::class, 'resolveReport'], [AdminOnlyMiddleware::class, $adminPerm('conversations.manage_reports'), CsrfMiddleware::class]);
$router->get('/admin/followers', [AdminOversightController::class, 'followers'], [AdminOnlyMiddleware::class, $adminPerm('followers.view')]);
$router->get('/admin/notifications', [AdminOversightController::class, 'notifications'], [AdminOnlyMiddleware::class, $adminPerm('notifications.view')]);

$router->get('/admin/categories', [AdminSystemController::class, 'categories'], [AdminOnlyMiddleware::class, $adminPerm('categories.view')]);
$router->get('/admin/subcategories', [AdminSystemController::class, 'categories'], [AdminOnlyMiddleware::class, $adminPerm('categories.view')]);
$router->get('/admin/custom-services', [AdminSystemController::class, 'customServices'], [AdminOnlyMiddleware::class, $adminPerm('categories.view')]);
$router->post('/admin/custom-services/{id}/approve', [AdminSystemController::class, 'approveCustomService'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/custom-services/{id}/reject', [AdminSystemController::class, 'rejectCustomService'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->get('/admin/portfolio-config', [AdminSystemController::class, 'portfolioConfigs'], [AdminOnlyMiddleware::class, $adminPerm('categories.view')]);
$router->post('/admin/portfolio-config/{id}/save', [AdminSystemController::class, 'savePortfolioConfig'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/services/custom-requests/store', [CustomServiceRequestController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/admin/categories/store', [AdminSystemController::class, 'storeCategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/categories/{id}/update', [AdminSystemController::class, 'updateCategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/categories/{id}/toggle', [AdminSystemController::class, 'toggleCategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/categories/{id}/delete', [AdminSystemController::class, 'deleteCategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/subcategories/store', [AdminSystemController::class, 'storeSubcategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/subcategories/{id}/update', [AdminSystemController::class, 'updateSubcategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/subcategories/{id}/toggle', [AdminSystemController::class, 'toggleSubcategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->post('/admin/subcategories/{id}/delete', [AdminSystemController::class, 'deleteSubcategory'], [AdminOnlyMiddleware::class, $adminPerm('categories.manage'), CsrfMiddleware::class]);
$router->get('/admin/locations', [AdminSystemController::class, 'locations'], [AdminOnlyMiddleware::class, $adminPerm('locations.view')]);
$router->post('/admin/locations/store', [AdminSystemController::class, 'storeLocation'], [AdminOnlyMiddleware::class, $adminPerm('locations.manage'), CsrfMiddleware::class]);
$router->post('/admin/locations/{id}/toggle', [AdminSystemController::class, 'toggleLocation'], [AdminOnlyMiddleware::class, $adminPerm('locations.manage'), CsrfMiddleware::class]);
$router->get('/admin/reports', [AdminSystemController::class, 'reports'], [AdminOnlyMiddleware::class, $adminPerm('reports.view')]);
$router->get('/admin/reports/export', [AdminSystemController::class, 'exportCsv'], [AdminOnlyMiddleware::class, $adminPerm('reports.export')]);
$router->get('/admin/audit-logs', [AdminSystemController::class, 'auditLogs'], [AdminOnlyMiddleware::class, $adminPerm('audit_logs.view')]);
$router->get('/admin/settings', [AdminSystemController::class, 'settings'], [AdminOnlyMiddleware::class, $adminPerm('settings.view')]);
$router->post('/admin/settings', [AdminSystemController::class, 'saveSettings'], [AdminOnlyMiddleware::class, $adminPerm('settings.manage'), CsrfMiddleware::class]);

// Phase 10 Multi-City Franchise, Territory & Location Intelligence Routes
$router->get('/api/location/reverse-geocode', [LocationApiController::class, 'reverseGeocode']);
$router->get('/admin/partners', [AdminFranchiseController::class, 'partners'], [AdminOnlyMiddleware::class, $adminPerm('partners.view')]);
$router->get('/admin/partners/create', [AdminFranchiseController::class, 'createForm'], [AdminOnlyMiddleware::class, $adminPerm('partners.manage')]);
$router->post('/admin/partners/store', [AdminFranchiseController::class, 'storePartner'], [AdminOnlyMiddleware::class, $adminPerm('partners.manage'), CsrfMiddleware::class]);
$router->post('/admin/partners/{id}/status', [AdminFranchiseController::class, 'updateStatus'], [AdminOnlyMiddleware::class, $adminPerm('partners.manage'), CsrfMiddleware::class]);
$router->get('/admin/territories', [AdminFranchiseController::class, 'territories'], [AdminOnlyMiddleware::class, $adminPerm('territories.manage')]);
$router->post('/admin/territories/assign', [AdminFranchiseController::class, 'assignTerritories'], [AdminOnlyMiddleware::class, $adminPerm('territories.manage'), CsrfMiddleware::class]);
$router->post('/admin/territories/transfer', [AdminFranchiseController::class, 'transferTerritory'], [AdminOnlyMiddleware::class, $adminPerm('territories.manage'), CsrfMiddleware::class]);
$router->post('/admin/territories/reassign-user', [AdminFranchiseController::class, 'reassignUserPartner'], [AdminOnlyMiddleware::class, $adminPerm('territories.manage'), CsrfMiddleware::class]);
$router->get('/admin/partner-staff', [AdminFranchiseController::class, 'staff'], [AdminOnlyMiddleware::class, $adminPerm('partner_staff.manage')]);
$router->post('/admin/partner-staff/store', [AdminFranchiseController::class, 'storeStaff'], [AdminOnlyMiddleware::class, $adminPerm('partner_staff.manage'), CsrfMiddleware::class]);
$router->get('/admin/partner-memberships', [AdminFranchiseController::class, 'memberships'], [AdminOnlyMiddleware::class, $adminPerm('partner_reports.view')]);
$router->get('/admin/partner-payments', [AdminFranchiseController::class, 'payments'], [AdminOnlyMiddleware::class, $adminPerm('partner_reports.view')]);
$router->get('/admin/partner-reports', [AdminFranchiseController::class, 'reports'], [AdminOnlyMiddleware::class, $adminPerm('partner_reports.view')]);
$router->get('/admin/partner-reports/export', [AdminFranchiseController::class, 'exportCsv'], [AdminOnlyMiddleware::class, $adminPerm('partner_reports.view')]);
$router->get('/admin/partner-logs', [AdminFranchiseController::class, 'logs'], [AdminOnlyMiddleware::class, $adminPerm('partner_reports.view')]);

// Phase 12 Legal Pages, Blogs (Footer-Only), Contact Inquiries, Support Ticketing & Website CMS
$router->get('/terms', [LegalController::class, 'terms']);
$router->get('/privacy', [LegalController::class, 'privacy']);
$router->get('/cookie-policy', [LegalController::class, 'cookies']);

$router->get('/blog', [BlogController::class, 'index']);
$router->get('/blog/{slug}', [BlogController::class, 'show']);
$router->get('/sitemap.xml', [BlogController::class, 'sitemap']);
$router->get('/robots.txt', [BlogController::class, 'robots']);

$router->get('/cities', [CityDirectoryController::class, 'index']);

$router->get('/contact', [InquiryController::class, 'show']);
$router->post('/contact', [InquiryController::class, 'submit'], [CsrfMiddleware::class]);
$router->post('/contact/inquiry', [InquiryController::class, 'submit'], [CsrfMiddleware::class]);
$router->post('/contact/support', [InquiryController::class, 'submitSupport'], [CsrfMiddleware::class]);

$router->get('/support', [SupportController::class, 'publicLanding']);
$router->post('/support/ticket/verify', [SupportController::class, 'verifyGuestTicket'], [CsrfMiddleware::class]);
$router->get('/support/ticket/{reference}', [SupportController::class, 'byReference']);
$router->post('/support/ticket/{reference}/verify', [SupportController::class, 'verifyGuestTicket'], [CsrfMiddleware::class]);
$router->post('/support/ticket/{reference}/reply', [SupportController::class, 'guestReply'], [CsrfMiddleware::class]);
$router->get('/dashboard/support', [SupportController::class, 'dashboardIndex'], [AuthMiddleware::class]);
$router->post('/dashboard/support/store', [SupportController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/dashboard/support/{id}', [SupportController::class, 'detail'], [AuthMiddleware::class]);
$router->post('/dashboard/support/{id}/reply', [SupportController::class, 'reply'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/dashboard/support/{id}/reopen', [SupportController::class, 'reopen'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/private/support/ticket/{id}', [PrivateFileController::class, 'supportTicketAttachment']);
$router->get('/private/support/message/{id}', [PrivateFileController::class, 'supportMessageAttachment']);
$router->get('/private/inquiries/{id}', [PrivateFileController::class, 'inquiryAttachment'], [AdminOnlyMiddleware::class, $adminPerm('inquiries.view')]);

$router->get('/admin/support', [AdminSupportController::class, 'index'], [AdminOnlyMiddleware::class, $adminPerm('support.view')]);
$router->get('/admin/support/categories', [AdminSupportController::class, 'categories'], [AdminOnlyMiddleware::class, $adminPerm('support.categories.manage')]);
$router->post('/admin/support/categories/save', [AdminSupportController::class, 'saveCategory'], [AdminOnlyMiddleware::class, $adminPerm('support.categories.manage'), CsrfMiddleware::class]);
$router->get('/admin/support/{id}', [AdminSupportController::class, 'detail'], [AdminOnlyMiddleware::class, $adminPerm('support.view')]);
$router->post('/admin/support/{id}/update', [AdminSupportController::class, 'update'], [AdminOnlyMiddleware::class, $adminPerm('support.reply'), CsrfMiddleware::class]);
$router->post('/admin/support/{id}/reassign', [AdminSupportController::class, 'reassign'], [AdminOnlyMiddleware::class, $adminPerm('support.manage'), CsrfMiddleware::class]);

$router->get('/admin/cities', [AdminCitiesController::class, 'index'], [AdminOnlyMiddleware::class, $adminPerm('locations.view')]);
$router->post('/admin/cities/create', [AdminCitiesController::class, 'create'], [AdminOnlyMiddleware::class, $adminPerm('locations.manage'), CsrfMiddleware::class]);
$router->post('/admin/cities/{id}/toggle', [AdminCitiesController::class, 'toggleAcquisition'], [AdminOnlyMiddleware::class, $adminPerm('locations.manage'), CsrfMiddleware::class]);
$router->post('/admin/cities/{id}/update', [AdminCitiesController::class, 'update'], [AdminOnlyMiddleware::class, $adminPerm('locations.manage'), CsrfMiddleware::class]);
$router->post('/admin/cities/{id}/partner', [AdminCitiesController::class, 'assignPartner'], [AdminOnlyMiddleware::class, $adminPerm('territories.manage'), CsrfMiddleware::class]);

$router->get('/admin/inquiries', [AdminInquiryController::class, 'index'], [AdminOnlyMiddleware::class, $adminPerm('inquiries.view')]);
$router->get('/admin/inquiries/{id}', [AdminInquiryController::class, 'detail'], [AdminOnlyMiddleware::class, $adminPerm('inquiries.view')]);
$router->post('/admin/inquiries/{id}/update', [AdminInquiryController::class, 'update'], [AdminOnlyMiddleware::class, $adminPerm('inquiries.manage'), CsrfMiddleware::class]);

$router->get('/admin/cms', [AdminCmsController::class, 'index'], [AdminOnlyMiddleware::class, $adminPerm('cms.view')]);
$router->get('/admin/cms/preview', [AdminCmsController::class, 'preview'], [AdminOnlyMiddleware::class, $adminPerm('cms.view')]);
$router->post('/admin/cms/save', [AdminCmsController::class, 'save'], [AdminOnlyMiddleware::class, $adminPerm('cms.manage'), CsrfMiddleware::class]);
$router->post('/admin/cms/revisions/{id}/restore', [AdminCmsController::class, 'restoreRevision'], [AdminOnlyMiddleware::class, $adminPerm('cms.manage'), CsrfMiddleware::class]);
$router->get('/admin/legal', [AdminCmsController::class, 'legal'], [AdminOnlyMiddleware::class, $adminPerm('legal.manage')]);
$router->get('/admin/footer', [AdminCmsController::class, 'footer'], [AdminOnlyMiddleware::class, $adminPerm('cms.view')]);

$router->get('/admin/blogs', [AdminBlogController::class, 'index'], [AdminOnlyMiddleware::class, $adminPerm('blogs.view')]);
$router->post('/admin/blogs/save', [AdminBlogController::class, 'save'], [AdminOnlyMiddleware::class, $adminPerm('blogs.manage'), CsrfMiddleware::class]);
$router->post('/admin/blogs/{id}/status', [AdminBlogController::class, 'status'], [AdminOnlyMiddleware::class, $adminPerm('blogs.manage'), CsrfMiddleware::class]);
$router->post('/admin/blogs/{id}/delete', [AdminBlogController::class, 'delete'], [AdminOnlyMiddleware::class, $adminPerm('blogs.manage'), CsrfMiddleware::class]);

$router->get('/favicon.ico', static function (): void {
    http_response_code(204);
});

$router->get('/health', static function (): void {
    Response::json([
        'status' => 'ok',
        'app' => 'COLLABZA',
        'php_version' => PHP_VERSION,
        'phase' => '12',
    ]);
});

$router->dispatch(new Request());
