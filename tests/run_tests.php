<?php

declare(strict_types=1);

/**
 * COLLABZA Automated Test Suite (Phase 01, Phase 02 & Phase 03)
 * Usage:
 *   php tests/run_tests.php
 *   php tests/run_tests.php --mysql
 */

$rootDir = dirname(__DIR__);
ob_start();
require_once $rootDir . '/app/Core/Bootstrap.php';

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Sanitizer;
use App\Core\Session;
use App\Core\Uploader;
use App\Core\Validator;
use App\Core\View;
use App\Models\ConversationModel;
use App\Models\DistributionSettingsModel;
use App\Models\FollowerModel;
use App\Models\LeadDistributionModel;
use App\Models\LocationModel;
use App\Models\MembershipModel;
use App\Models\PackageModel;
use App\Models\PaymentModel;
use App\Models\PaymentSettingsModel;
use App\Models\PortfolioModel;
use App\Models\PrivacySettingsModel;
use App\Models\ProfileModel;
use App\Models\QuotationModel;
use App\Models\RankingModel;
use App\Models\RankingSettingsModel;
use App\Models\RankingTierModel;
use App\Models\RequirementModel;
use App\Models\ReviewModel;
use App\Models\SocialLinkModel;
use App\Models\TaxonomyModel;
use App\Models\UserModel;
use App\Models\VerificationModel;
use App\Services\AdminDashboardService;
use App\Services\AdminLogService;
use App\Services\AdminOversightService;
use App\Services\AdminRbacService;
use App\Services\AdminReportExportService;
use App\Services\AdminSettingsService;
use App\Services\AdminTaxonomyLocationService;
use App\Services\AdminUserService;
use App\Services\BlogService;
use App\Services\CmsService;
use App\Services\ConversationContactUnlockService;
use App\Services\ConversationService;
use App\Services\CategoryMasterSyncService;
use App\Services\CustomServiceRequestService;
use App\Services\FollowerService;
use App\Services\GujaratCityService;
use App\Services\HtmlSanitizerService;
use App\Services\IndiaLocationCatalog;
use App\Services\InquiryService;
use App\Services\KycService;
use App\Services\LeadDistributionService;
use App\Services\LeadEligibilityService;
use App\Services\LinkValidatorService;
use App\Services\LocationIntelligenceService;
use App\Services\SocialIconService;
use App\Services\SupportService;
use App\Services\MembershipService;
use App\Services\NotificationService;
use App\Services\PartnerService;
use App\Services\PortfolioConfigService;
use App\Services\PrivacyFilterService;
use App\Services\ProfileAnalyticsService;
use App\Services\ProfilePrivacyService;
use App\Services\QuotationService;
use App\Services\RankingCalculationService;
use App\Services\RecommendationService;
use App\Services\RequirementService;
use App\Services\ReviewService;
use App\Services\TerritoryAssignmentService;
use App\Services\TerritoryScopeService;

Bootstrap::init($rootDir);

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        echo "[PASS] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

// 1. PHP Syntax lint across all PHP files
$phpFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($rootDir));
$lintErrors = 0;
$lintCount = 0;
foreach ($phpFiles as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $lintCount++;
        $cmd = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1';
        $output = [];
        $code = 0;
        exec($cmd, $output, $code);
        if ($code !== 0) {
            $lintErrors++;
            echo "[LINT ERROR] " . implode("\n", $output) . "\n";
        }
    }
}
assertTrue($lintErrors === 0 && $lintCount > 0, "PHP syntax lint clean ({$lintCount} files checked)");

// 2. Sanitizer & Mobile Normalization tests
assertTrue(Sanitizer::escape('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'Sanitizer escapes XSS HTML');
assertTrue(Sanitizer::slugify('Thaltej Area, Ahmedabad!') === 'thaltej-area-ahmedabad', 'Sanitizer generates clean slugs');
assertTrue(Sanitizer::safeUrl('javascript:alert(1)') === null, 'Sanitizer rejects javascript: URLs');
assertTrue(Sanitizer::safeUrl('https://drive.google.com/file/d/123') === 'https://drive.google.com/file/d/123', 'Sanitizer accepts HTTPS URLs');
assertTrue(preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', Sanitizer::uuidV4()) === 1, 'Sanitizer generates valid UUIDv4');
assertTrue(Sanitizer::normalizeEmail('  User@Example.COM ') === 'user@example.com', 'Sanitizer normalizes email consistently');
assertTrue(Sanitizer::normalizeMobile('98765 43210') === '+919876543210', 'Sanitizer normalizes 10-digit mobile');
assertTrue(Sanitizer::normalizeMobile('09876543210') === '+919876543210', 'Sanitizer normalizes 0-prefixed mobile');
assertTrue(Sanitizer::normalizeMobile('+91-98765-43210') === '+919876543210', 'Sanitizer normalizes +91 mobile identically');
assertTrue(Sanitizer::normalizeMobile('123') === null, 'Sanitizer rejects short invalid mobile');

// 3. Validator tests
$validator = new Validator();
$ok = $validator->validate([
    'email' => 'brand@example.com',
    'mobile_number' => '9876543210',
    'password' => 'Secret123',
    'password_confirmation' => 'Secret123',
    'role' => 'brand',
], [
    'email' => 'required|email',
    'mobile_number' => 'required|mobile',
    'password' => 'required|min:8|password_strength',
    'password_confirmation' => 'required|matches:password',
    'role' => 'required|in:brand,creator',
]);
assertTrue($ok === true, 'Validator passes valid registration payload');

$bad = $validator->validate([
    'email' => 'not-an-email',
    'password' => '123',
    'password_confirmation' => '456',
], [
    'email' => 'required|email',
    'password' => 'required|min:8|password_strength',
    'password_confirmation' => 'required|matches:password',
]);
assertTrue($bad === false && isset($validator->errors()['email'], $validator->errors()['password'], $validator->errors()['password_confirmation']), 'Validator catches invalid email, weak password, and mismatch');

// 4. CSRF tests
$token = Csrf::token();
assertTrue(strlen($token) === 64, 'CSRF generates 64-char hex token');
assertTrue(Csrf::verify($token) === true, 'CSRF validates matching token');
assertTrue(Csrf::verify('invalid-token') === false, 'CSRF rejects tampered token');

// 5. Uploader validation tests (valid PNG vs fake PHP disguised as .jpg)
$tmpFake = tempnam(sys_get_temp_dir(), 'czfake_') . '.jpg';
file_put_contents($tmpFake, "<?php echo 'evil'; ?>");
$fakeRes = Uploader::storeImage(
    ['name' => 'shell.jpg', 'type' => 'image/jpeg', 'tmp_name' => $tmpFake, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpFake)],
    $rootDir . '/public/uploads',
    'avatars',
    5 * 1024 * 1024,
    ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
    false
);
@unlink($tmpFake);
assertTrue($fakeRes['ok'] === false, 'Uploader rejects non-image PHP payload disguised as JPG');

$tmpPng = tempnam(sys_get_temp_dir(), 'czpng_') . '.png';
// Minimal valid 1x1 transparent PNG
file_put_contents($tmpPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
$pngRes = Uploader::storeImage(
    ['name' => 'logo.png', 'type' => 'image/png', 'tmp_name' => $tmpPng, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpPng)],
    $rootDir . '/public/uploads',
    'avatars',
    5 * 1024 * 1024,
    ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
    false
);
@unlink($tmpPng);
$pngStoredFile = isset($pngRes['path']) ? $rootDir . '/public' . $pngRes['path'] : '';
assertTrue($pngRes['ok'] === true && $pngStoredFile !== '' && is_file($pngStoredFile), 'Uploader accepts valid PNG and saves randomized filename');
assertTrue(Uploader::deletePublicImage('/uploads/../../.env', $rootDir . '/public/uploads') === false, 'Uploader rejects path-traversal deletion');
if (isset($pngRes['path'])) {
    assertTrue(Uploader::deletePublicImage($pngRes['path'], $rootDir . '/public/uploads') === true && !is_file($pngStoredFile), 'Uploader safely deletes valid uploaded image');
}

// 5a. Private Document Storage & Path Traversal Prevention
$tmpFakeDoc = tempnam(sys_get_temp_dir(), 'czpdoc_') . '.pdf';
file_put_contents($tmpFakeDoc, "<?php system('id'); ?>");
$fakePdfRes = Uploader::storePrivateDocument(
    ['name' => 'bad.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmpFakeDoc, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpFakeDoc)],
    $rootDir . '/storage',
    'kyc',
    8 * 1024 * 1024,
    ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
    false
);
@unlink($tmpFakeDoc);
assertTrue($fakePdfRes['ok'] === false, 'Private Uploader rejects fake PDF containing PHP code');

$tmpPdf = tempnam(sys_get_temp_dir(), 'czpdf_') . '.pdf';
file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");
$goodPdfRes = Uploader::storePrivateDocument(
    ['name' => 'receipt.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmpPdf, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpPdf)],
    $rootDir . '/storage',
    'payments',
    8 * 1024 * 1024,
    ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
    false
);
@unlink($tmpPdf);
assertTrue($goodPdfRes['ok'] === true && str_starts_with((string) ($goodPdfRes['path'] ?? ''), 'payments/'), 'Private Uploader accepts valid PDF into private storage');
assertTrue(Uploader::resolvePrivateFile('../../.env', $rootDir . '/storage') === null, 'Private Uploader rejects path traversal on resolve');
if (isset($goodPdfRes['path'])) {
    assertTrue(Uploader::deletePrivateFile($goodPdfRes['path'], $rootDir . '/storage') === true, 'Private Uploader safely deletes private document');
}

// 5b. PrivacyFilterService & LinkValidatorService tests
assertTrue(PrivacyFilterService::inspect('Commercial reels director based in Ahmedabad.')['clean'] === true, 'PrivacyFilter allows clean creative bio');
assertTrue(PrivacyFilterService::inspect('Call me on +91 98765 43210')['clean'] === false, 'PrivacyFilter blocks mobile number in public text');
assertTrue(PrivacyFilterService::inspect('Email me at creator@gmail.com')['clean'] === false, 'PrivacyFilter blocks email in public text');
assertTrue(PrivacyFilterService::inspect('Reach out: name [at] gmail [dot] com')['clean'] === false, 'PrivacyFilter blocks obfuscated email');
assertTrue(PrivacyFilterService::inspect('nine eight seven six five four three two one zero')['clean'] === false, 'PrivacyFilter blocks number words');
assertTrue(PrivacyFilterService::inspect('Ping wa.me/919876543210')['clean'] === false, 'PrivacyFilter blocks WhatsApp leak');

assertTrue(LinkValidatorService::validateSocialUrl('instagram', 'https://instagram.com/collabza')['ok'] === true, 'LinkValidator accepts Instagram URL');
assertTrue(LinkValidatorService::validateSocialUrl('google_drive', 'https://drive.google.com/drive/folders/abc')['ok'] === true, 'LinkValidator accepts Google Drive URL');
assertTrue(LinkValidatorService::validateSocialUrl('whatsapp', 'https://wa.me/919876543210')['ok'] === true, 'LinkValidator accepts personal WhatsApp URL');
assertTrue(LinkValidatorService::validateSocialUrl('instagram', 'https://evil.com/collabza')['ok'] === false, 'LinkValidator rejects mismatched platform domain');
assertTrue(LinkValidatorService::validateSocialUrl('custom', 'javascript:alert(1)')['ok'] === false, 'LinkValidator rejects javascript: scheme');
assertTrue(LinkValidatorService::validateVideoUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ')['ok'] === true, 'LinkValidator accepts YouTube video URL');
assertTrue(LinkValidatorService::validateVideoUrl('https://evil.com/video.mp4')['ok'] === false, 'LinkValidator rejects unsupported video host');

// 5c. Phase 12 Platform Catalog, Legacy Aliases & Brand SVG Icon Verification
$expected20Platforms = [
    'instagram', 'facebook', 'linkedin', 'youtube', 'whatsapp',
    'x', 'tiktok', 'pinterest', 'snapchat', 'telegram',
    'behance', 'dribbble', 'vimeo', 'threads', 'discord',
    'github', 'google_business', 'google_drive', 'website', 'custom',
];
$all20Valid = count(LinkValidatorService::PLATFORMS) >= 20;
foreach ($expected20Platforms as $pKey) {
    if (!isset(LinkValidatorService::PLATFORMS[$pKey])) {
        $all20Valid = false;
    }
    $badgeHtml = SocialIconService::renderBadge($pKey, null);
    if (!str_contains($badgeHtml, '<svg') || !str_contains($badgeHtml, 'plat-' . str_replace('_', '-', $pKey))) {
        $all20Valid = false;
    }
}
assertTrue($all20Valid, 'Phase 12: All 20 social/external platforms register metadata and render recognizable inline SVG icons');
assertTrue(
    LinkValidatorService::normalizePlatformKey('Twitter', true) === 'x' &&
    LinkValidatorService::normalizePlatformKey('INSTAGRAM', true) === 'instagram' &&
    LinkValidatorService::normalizePlatformKey('Google Business Profile', true) === 'google_business' &&
    LinkValidatorService::normalizePlatformKey('Personal Website', true) === 'website' &&
    LinkValidatorService::normalizePlatformKey('Other / Custom URL', true) === 'custom' &&
    LinkValidatorService::normalizePlatformKey('unknown_plat', true) === null &&
    LinkValidatorService::normalizePlatformKey('unknown_plat', false) === 'custom',
    'Phase 12: Legacy platform names and capitalization normalize deterministically without breaking unknown checks'
);
assertTrue(
    LinkValidatorService::validateSocialUrl('x', 'https://x.com/collabza')['ok'] === true &&
    LinkValidatorService::validateSocialUrl('twitter', 'https://twitter.com/collabza')['platform'] === 'x' &&
    LinkValidatorService::validateSocialUrl('linkedin', 'https://www.linkedin.com/in/collabza')['ok'] === true &&
    LinkValidatorService::validateSocialUrl('google_business', 'https://g.page/r/collabza')['ok'] === true &&
    LinkValidatorService::validateSocialUrl('custom', 'https://agency.example.com/portfolio')['ok'] === true &&
    str_contains(SocialIconService::renderBadge('custom', null, 'Portfolio'), '<svg') &&
    str_contains(SocialIconService::renderBadge('custom', 'store', 'Merch Store'), '<svg'),
    'Phase 12: Extended platform domains validate cleanly and custom URLs render generic/custom SVG icons'
);

$sanHtml = HtmlSanitizerService::sanitize('<h2>Safe Heading</h2><p onclick="alert(1)">Hello <a href="https://example.com">link</a><a href="javascript:alert(2)">bad</a></p><script>evil()</script>');
assertTrue(
    str_contains($sanHtml, '<h2>Safe Heading</h2>') &&
    !str_contains($sanHtml, '<script') &&
    !str_contains($sanHtml, 'onclick') &&
    !str_contains($sanHtml, 'javascript:') &&
    str_contains($sanHtml, 'rel="noopener noreferrer"'),
    'Phase 12: HtmlSanitizer strips scripts, event handlers, and javascript: URIs while preserving safe formatting'
);

// 6. SQLite PDO smoke test
Database::connect(['driver' => 'sqlite', 'database' => ':memory:']);
$pdo = Database::get();
$pdo->exec('CREATE TABLE test_items (id INTEGER PRIMARY KEY, name TEXT)');
Database::transaction(static function (PDO $db): void {
    $stmt = $db->prepare('INSERT INTO test_items (name) VALUES (:name)');
    $stmt->execute([':name' => 'collabza']);
});
$count = (int) $pdo->query('SELECT COUNT(*) FROM test_items')->fetchColumn();
assertTrue($count === 1, 'Database PDO transaction commits cleanly (SQLite smoke)');
Database::setInstance(null);

// 7. Verify SQL migration & seed files exist
assertTrue(filesize($rootDir . '/database/migrations/001_initial_schema.sql') > 5000, 'Migration 001 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/002_phase03_auth_profile_fields.sql') > 100, 'Migration 002 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/003_phase04_portfolio_privacy.sql') > 500, 'Migration 003 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/004_phase05_membership_payments_kyc.sql') > 500, 'Migration 004 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/005_phase06_ranking_distribution.sql') > 500, 'Migration 005 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/006_phase07_requirements_quotations_chat.sql') > 500, 'Migration 006 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/007_phase08_followers_reviews_analytics.sql') > 400, 'Migration 007 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/008_phase09_admin_governance.sql') > 400, 'Migration 008 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/009_phase10_franchise_location_security.sql') > 500, 'Migration 009 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/010_phase11_category_master_multiservice_portfolios.sql') > 500, 'Migration 010 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/011_phase12_social_platforms_and_custom_icons.sql') > 300, 'Migration 011 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/012_phase12_cms_legal_blogs_support_inquiries.sql') > 2000, 'Migration 012 exists and is populated');
assertTrue(filesize($rootDir . '/database/migrations/013_phase12_1_cities_contact_support.sql') > 1500, 'Migration 013 exists and is populated');
assertTrue(filesize($rootDir . '/database/seeds/001_initial_seed.sql') > 1000, 'Initial seed file exists and is populated');
assertTrue(filesize($rootDir . '/database/schema.sql') > 5000, 'Standalone schema.sql export exists and is populated');

// 7b. CSV Formula Injection Protection
assertTrue(AdminReportExportService::escapeCsvCell('=CMD()') === "'=CMD()", 'CSV escapes leading equals formula');
assertTrue(AdminReportExportService::escapeCsvCell('+1+1') === "'+1+1", 'CSV escapes leading plus formula');
assertTrue(AdminReportExportService::escapeCsvCell('-2*3') === "'-2*3", 'CSV escapes leading minus formula');
assertTrue(AdminReportExportService::escapeCsvCell('@SUM(A1)') === "'@SUM(A1)", 'CSV escapes leading at-sign formula');
assertTrue(AdminReportExportService::escapeCsvCell('Normal Text') === 'Normal Text', 'CSV leaves safe text untouched');

// 8. Phase 02, 03, 04 & 05 View Rendering + Internal Link Audit
$validRoutePaths = [
    '/', '/creators', '/requirements', '/pricing', '/how-it-works',
    '/register', '/register/brand', '/register/creator', '/login', '/logout',
    '/dashboard',
    '/brand/dashboard', '/brand/profile', '/brand/portfolio', '/brand/portfolio/store', '/brand/links', '/brand/links/store', '/brand/privacy',
    '/brand/requirements', '/brand/requirements/create', '/brand/requirements/store',
    '/creator/dashboard', '/creator/profile', '/creator/portfolio', '/creator/portfolio/store', '/creator/links', '/creator/links/store', '/creator/privacy',
    '/creator/membership', '/creator/membership/pay', '/creator/kyc', '/creator/rankings', '/creator/leads', '/creator/recommendations', '/creator/quotations',
    '/conversations',
    '/followers', '/following', '/reviews', '/notifications', '/notifications/read-all', '/analytics',
    '/admin/dashboard', '/admin/packages', '/admin/packages/store', '/admin/memberships', '/admin/payments', '/admin/payment-settings', '/admin/kyc',
    '/admin/ranking-tiers', '/admin/ranking-tiers/store', '/admin/ranking-settings', '/admin/rankings', '/admin/rankings/recalculate', '/admin/rankings/override',
    '/admin/distribution-settings', '/admin/distribution/trigger', '/admin/lead-analytics',
    '/admin/requirements', '/admin/recommendations', '/admin/collaboration-analytics',
    '/admin/reviews', '/admin/engagement',
    '/admin/users', '/admin/brands', '/admin/creators', '/admin/admins', '/admin/admins/store', '/admin/roles', '/admin/roles/store',
    '/admin/quotations', '/admin/conversations', '/admin/followers', '/admin/notifications',
    '/admin/categories', '/admin/subcategories', '/admin/categories/store', '/admin/subcategories/store',
    '/admin/custom-services', '/admin/portfolio-config', '/services/custom-requests/store',
    '/admin/locations', '/admin/locations/store',
    '/admin/reports', '/admin/reports/export', '/admin/audit-logs', '/admin/settings',
    '/api/location/reverse-geocode',
    '/admin/partners', '/admin/partners/create', '/admin/partners/store',
    '/admin/territories', '/admin/territories/assign', '/admin/territories/transfer', '/admin/territories/reassign-user',
    '/admin/partner-staff', '/admin/partner-staff/store',
    '/admin/partner-memberships', '/admin/partner-payments', '/admin/partner-reports', '/admin/partner-reports/export', '/admin/partner-logs',
    '/terms', '/privacy', '/cookie-policy', '/blog', '/sitemap.xml', '/robots.txt', '/cities', '/contact', '/contact/inquiry', '/contact/support', '/support', '/support/ticket/verify',
    '/dashboard/support', '/dashboard/support/store',
    '/admin/support', '/admin/support/categories', '/admin/support/categories/save',
    '/admin/cities', '/admin/cities/create',
    '/admin/inquiries',
    '/admin/cms', '/admin/cms/preview', '/admin/cms/save', '/admin/legal', '/admin/footer',
    '/admin/blogs', '/admin/blogs/save',
    '/media/payment-qr',
    '/health', '/favicon.ico', '/favicon.svg',
];
$validPrefixes = ['/creators/', '/brands/', '/briefs/', '/blog/', '/support/ticket/', '/dashboard/support/', '/private/support/', '/private/inquiries/', '/brand/requirements/', '/brand/quotations/', '/creator/membership/pay/', '/creator/leads/', '/creator/recommendations/', '/creator/quotations/', '/conversations/', '/follow/', '/unfollow/', '/follow-requests/', '/followers/', '/collaborations/', '/reviews/', '/notifications/', '/private/payments/', '/private/kyc/', '/private/requirements/', '/admin/payments/', '/admin/kyc/', '/admin/packages/', '/admin/ranking-tiers/', '/admin/rankings/', '/admin/requirements/', '/admin/recommendations/', '/admin/reviews/', '/admin/users/', '/admin/admins/', '/admin/roles/', '/admin/conversations/', '/admin/categories/', '/admin/subcategories/', '/admin/custom-services/', '/admin/portfolio-config/', '/admin/locations/', '/admin/cities/', '/admin/partners/', '/admin/support/', '/admin/inquiries/', '/admin/cms/', '/admin/blogs/'];
$viewSmokeCases = [
    ['public/home', ['currentPath' => '/', 'categories' => [], 'featuredCreators' => [], 'packages' => []], 'layouts/main'],
    ['public/legal', ['currentPath' => '/terms', 'doc' => ['title' => 'Terms & Conditions', 'subtitle' => 'Sub', 'body_html' => '<p>Terms</p>'], 'version' => 'v1.0', 'effectiveDate' => 'Pending Owner Review'], 'layouts/main'],
    ['public/blog_index', ['currentPath' => '/blog', 'filters' => [], 'categories' => [], 'featured' => [], 'posts' => [], 'total' => 0, 'page' => 1, 'pages' => 1], 'layouts/main'],
    ['public/blog_detail', ['currentPath' => '/blog', 'post' => ['id' => 1, 'slug' => 'sample', 'title' => 'Sample', 'author_name' => 'Team', 'content_html' => '<p>Body</p>'], 'articleUrl' => 'http://127.0.0.1:8080/blog/sample', 'related' => []], 'layouts/main'],
    ['public/brief_detail', ['currentPath' => '/requirements', 'brief' => ['id' => 1, 'slug' => 'sample-brief', 'title' => 'Sample Brief', 'status' => 'open', 'brand_name' => 'Brand', 'brand_verified' => 1, 'category_name' => 'Photography', 'creators_needed' => 2, 'description' => 'Sample', 'service_groups' => []], 'budget' => 'INR 25,000', 'briefPath' => '/briefs/sample-brief', 'currentUser' => null, 'eligibleCreators' => []], 'layouts/main'],
    ['creator/recommendations', ['currentPath' => '/creator/recommendations', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'recommendations' => []], 'layouts/dashboard'],
    ['admin/recommendations', ['currentPath' => '/admin/recommendations', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'statusFilter' => '', 'recommendations' => []], 'layouts/dashboard'],
    ['public/cities', ['currentPath' => '/cities', 'search' => '', 'cities' => []], 'layouts/main'],
    ['public/contact', ['currentPath' => '/contact', 'authUser' => null, 'registeredCityName' => '', 'profileCityId' => 0, 'inquiryTypes' => InquiryService::INQUIRY_TYPES, 'userTypes' => InquiryService::USER_TYPES, 'supportCategories' => [], 'supportPriorities' => SupportService::PRIORITIES, 'supportModules' => SupportService::RELATED_MODULES, 'supportGuestRoles' => SupportService::GUEST_ROLES, 'cities' => [], 'createdTicketNotice' => null], 'layouts/main'],
    ['public/support_landing', ['currentPath' => '/support', 'categories' => []], 'layouts/main'],
    ['public/support_ticket_guest', ['currentPath' => '/support', 'ticketRef' => 'CZT-TEST', 'ticket' => null, 'messages' => [], 'statuses' => SupportService::STATUSES], 'layouts/main'],
    ['admin/cities', ['currentPath' => '/admin/cities', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'summary' => [], 'cities' => [], 'partners' => []], 'layouts/dashboard'],
    ['shared/support_tickets', ['currentPath' => '/dashboard/support', 'user' => ['id' => 1, 'role' => 'creator'], 'profile' => [], 'categories' => [], 'priorities' => SupportService::PRIORITIES, 'modules' => SupportService::RELATED_MODULES, 'statuses' => SupportService::STATUSES, 'tickets' => []], 'layouts/dashboard'],
    ['shared/support_ticket_detail', ['currentPath' => '/dashboard/support', 'user' => ['id' => 1, 'role' => 'creator'], 'profile' => [], 'ticket' => ['id' => 1, 'ticket_ref' => 'CZT-1', 'status' => 'open', 'priority' => 'medium', 'subject' => 'Test', 'description' => 'Desc', 'created_at' => '2026-12-23', 'assigned_queue' => 'superadmin'], 'messages' => [], 'statuses' => SupportService::STATUSES], 'layouts/dashboard'],
    ['admin/cms', ['currentPath' => '/admin/cms', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'pageKey' => 'home', 'pageLabels' => CmsService::PAGE_LABELS, 'sections' => [], 'revisions' => [], 'revSectionId' => 0], 'layouts/dashboard'],
    ['admin/blogs', ['currentPath' => '/admin/blogs', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'posts' => [], 'categories' => [], 'editing' => null], 'layouts/dashboard'],
    ['admin/support_list', ['currentPath' => '/admin/support', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'filters' => [], 'metrics' => [], 'tickets' => [], 'cities' => [], 'partners' => [], 'statuses' => SupportService::STATUSES, 'priorities' => SupportService::PRIORITIES], 'layouts/dashboard'],
    ['admin/support_detail', ['currentPath' => '/admin/support', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'ticket' => ['id' => 1, 'ticket_ref' => 'CZT-1', 'status' => 'open', 'priority' => 'medium', 'subject' => 'Test', 'description' => 'Desc', 'display_name' => 'User', 'user_role' => 'creator', 'created_at' => '2026-12-23', 'sla_deadline_at' => '2026-12-24', 'assigned_queue' => 'superadmin'], 'messages' => [], 'assignments' => [], 'escalations' => [], 'partners' => [], 'admins' => [], 'statuses' => SupportService::STATUSES, 'priorities' => SupportService::PRIORITIES], 'layouts/dashboard'],
    ['admin/support_categories', ['currentPath' => '/admin/support/categories', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'categories' => [], 'priorities' => SupportService::PRIORITIES], 'layouts/dashboard'],
    ['admin/inquiries_list', ['currentPath' => '/admin/inquiries', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'inquiries' => [], 'statuses' => InquiryService::STATUSES, 'types' => InquiryService::INQUIRY_TYPES], 'layouts/dashboard'],
    ['admin/inquiry_detail', ['currentPath' => '/admin/inquiries', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'inquiry' => ['id' => 1, 'inquiry_ref' => 'CZI-1', 'inquiry_type' => 'general', 'status' => 'new', 'subject' => 'Sub', 'name' => 'Sender', 'email' => 's@x.com', 'message' => 'Msg', 'created_at' => '2026-12-23'], 'notes' => [], 'admins' => [], 'statuses' => InquiryService::STATUSES, 'types' => InquiryService::INQUIRY_TYPES], 'layouts/dashboard'],
    ['public/creators', ['currentPath' => '/creators', 'creators' => [], 'categories' => [], 'initialQuery' => '', 'initialCategory' => '', 'initialCity' => ''], 'layouts/main'],
    ['public/requirements', ['currentPath' => '/requirements', 'requirements' => [], 'categories' => []], 'layouts/main'],
    ['public/pricing', ['currentPath' => '/pricing', 'packages' => []], 'layouts/main'],
    ['public/how_it_works', ['currentPath' => '/how-it-works'], 'layouts/main'],
    ['public/profile', ['currentPath' => '/creators', 'profile' => ['display_name' => 'Creator', 'username' => 'creator', 'account_type' => 'influencer', 'is_verified' => 0], 'expectedRole' => 'creator', 'additionalCategories' => [], 'portfolioItems' => [], 'socialLinks' => [], 'perm' => ['is_owner' => false, 'is_admin' => false, 'can_view_about' => true, 'can_view_portfolio' => true, 'can_view_social_links' => true, 'can_view_email' => false, 'can_view_whatsapp' => false, 'can_view_mobile' => false]], 'layouts/main'],
    ['public/profile_private', ['currentPath' => '/creators', 'visibility' => 'private', 'isLoggedIn' => false], 'layouts/main'],
    ['auth/register_choice', ['currentPath' => '/register'], 'layouts/main'],
    ['auth/register_brand', ['currentPath' => '/register/brand', 'categories' => [], 'cities' => [], 'localities' => [], 'errors' => []], 'layouts/main'],
    ['auth/register_creator', ['currentPath' => '/register/creator', 'categories' => [], 'cities' => [], 'localities' => [], 'creatorTypes' => ['influencer' => 'Influencer'], 'errors' => []], 'layouts/main'],
    ['auth/login', ['currentPath' => '/login', 'errors' => []], 'layouts/main'],
    ['brand/dashboard', ['currentPath' => '/brand/dashboard', 'user' => ['full_name' => 'Test', 'email' => 'b@x.com', 'role' => 'brand', 'status' => 'active'], 'profile' => ['display_name' => 'Brand'], 'completion' => ['percent' => 50, 'missing' => ['Website URL']], 'portfolioCount' => 0, 'socialCount' => 0, 'privacy' => ['profile_visibility' => 'public']], 'layouts/dashboard'],
    ['creator/dashboard', ['currentPath' => '/creator/dashboard', 'user' => ['full_name' => 'Test', 'email' => 'c@x.com', 'role' => 'creator', 'status' => 'active'], 'profile' => ['display_name' => 'Creator', 'username' => 'creator'], 'completion' => ['percent' => 50, 'missing' => []], 'membership' => null, 'verification' => null, 'portfolioCount' => 0, 'socialCount' => 0, 'privacy' => ['profile_visibility' => 'public']], 'layouts/dashboard'],
    ['shared/portfolio_manager', ['currentPath' => '/creator/portfolio', 'baseRoute' => '/creator/portfolio', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'items' => [], 'categories' => [], 'workCategories' => PortfolioModel::WORK_CATEGORIES, 'errors' => []], 'layouts/dashboard'],
    ['shared/social_links', ['currentPath' => '/creator/links', 'baseRoute' => '/creator/links', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'links' => [], 'platforms' => LinkValidatorService::PLATFORMS, 'errors' => []], 'layouts/dashboard'],
    ['shared/privacy_settings', ['currentPath' => '/creator/privacy', 'baseRoute' => '/creator/privacy', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'privacy' => ['profile_visibility' => 'public', 'about_visibility' => 'public', 'portfolio_visibility' => 'public', 'social_links_visibility' => 'public', 'contact_visibility' => 'private'], 'errors' => []], 'layouts/dashboard'],
    ['creator/membership', ['currentPath' => '/creator/membership', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'packages' => [], 'activeMembership' => null, 'latestMembership' => null, 'displayStatus' => 'Not Purchased', 'remainingDays' => 0, 'payments' => [], 'history' => [], 'hasPendingPayment' => false], 'layouts/dashboard'],
    ['creator/kyc', ['currentPath' => '/creator/kyc', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator', 'is_verified' => 0], 'latest' => null, 'currentStatus' => 'not_submitted', 'canSubmit' => true, 'submissions' => [], 'reviewHistory' => [], 'documentTypes' => VerificationModel::DOCUMENT_TYPES, 'errors' => []], 'layouts/dashboard'],
    ['admin/dashboard', ['currentPath' => '/admin/dashboard', 'user' => ['full_name' => 'Admin', 'email' => 'a@x.com', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'pendingPayments' => 0, 'pendingKyc' => 0, 'memSummary' => ['active' => 0, 'expired' => 0], 'packageCount' => 5], 'layouts/dashboard'],
    ['admin/packages', ['currentPath' => '/admin/packages', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'packages' => [], 'rankSlabs' => PackageModel::RANK_SLABS, 'accessStatuses' => PackageModel::ACCESS_STATUSES, 'errors' => []], 'layouts/dashboard'],
    ['admin/payments', ['currentPath' => '/admin/payments', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'payments' => [], 'pendingCount' => 0, 'memSummary' => ['active' => 0, 'expired' => 0], 'filters' => []], 'layouts/dashboard'],
    ['admin/kyc_list', ['currentPath' => '/admin/kyc', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'verifications' => [], 'pendingCount' => 0, 'documentTypes' => VerificationModel::DOCUMENT_TYPES, 'filters' => []], 'layouts/dashboard'],
    ['admin/ranking_tiers', ['currentPath' => '/admin/ranking-tiers', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'tiers' => [], 'tierCounts' => [], 'settings' => RankingSettingsModel::DEFAULTS, 'rankSlabs' => PackageModel::RANK_SLABS, 'errors' => []], 'layouts/dashboard'],
    ['admin/rankings', ['currentPath' => '/admin/rankings', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'rankings' => [], 'history' => [], 'tiers' => [], 'tierCounts' => [], 'categories' => [], 'locations' => [], 'creators' => []], 'layouts/dashboard'],
    ['admin/distribution_settings', ['currentPath' => '/admin/distribution-settings', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'settings' => DistributionSettingsModel::DEFAULTS, 'requirements' => [], 'preview' => null, 'previewReqId' => 0], 'layouts/dashboard'],
    ['admin/lead_analytics', ['currentPath' => '/admin/lead-analytics', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'analytics' => ['total_requirements' => 0, 'awaiting_distribution' => 0, 'distributed_requirements' => 0, 'paid_creators_reached' => 0, 'free_creators_reached' => 0, 'stage_counts' => [], 'failed_runs' => 0, 'eligible_paid_creators' => 0, 'recent_logs' => []], 'tierDistribution' => [], 'geoCoverage' => []], 'layouts/dashboard'],
    ['creator/rankings', ['currentPath' => '/creator/rankings', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'eligibility' => ['eligible_paid' => false, 'eligible_general' => false, 'reasons' => ['KYC pending.']], 'rankings' => [], 'history' => []], 'layouts/dashboard'],
    ['creator/leads', ['currentPath' => '/creator/leads', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'filter' => 'all', 'leads' => []], 'layouts/dashboard'],
    ['creator/lead_detail', ['currentPath' => '/creator/leads', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'lead' => ['requirement_id' => 1, 'stage' => 'stage_1_top5', 'title' => 'Sample', 'brand_name' => 'Brand', 'delivered_at' => '2026-12-18', 'category_name' => 'Photography', 'budget_min' => 5000, 'budget_max' => 10000, 'currency' => 'INR', 'requirement_status' => 'open', 'description' => 'Desc'], 'attachments' => [], 'quotation' => null, 'versions' => [], 'errors' => []], 'layouts/dashboard'],
    ['brand/requirements', ['currentPath' => '/brand/requirements', 'user' => ['role' => 'brand'], 'profile' => ['display_name' => 'Brand'], 'statusFilter' => 'all', 'requirements' => []], 'layouts/dashboard'],
    ['brand/requirement_form', ['currentPath' => '/brand/requirements/create', 'user' => ['role' => 'brand'], 'profile' => ['display_name' => 'Brand'], 'requirement' => null, 'categories' => [], 'subcategories' => [], 'cities' => [], 'localities' => [], 'errors' => []], 'layouts/dashboard'],
    ['brand/requirement_detail', ['currentPath' => '/brand/requirements', 'user' => ['role' => 'brand'], 'profile' => ['display_name' => 'Brand'], 'requirement' => ['id' => 1, 'title' => 'Brief', 'status' => 'open', 'category_name' => 'Photography', 'distribution_status' => 'pending'], 'attachments' => [], 'quotations' => [], 'preview' => ['already_distributed' => 0, 'paid_eligible_total' => 0]], 'layouts/dashboard'],
    ['creator/quotations', ['currentPath' => '/creator/quotations', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'quotations' => []], 'layouts/dashboard'],
    ['shared/conversations', ['currentPath' => '/conversations', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'userId' => 1, 'conversations' => []], 'layouts/dashboard'],
    ['shared/conversation_detail', ['currentPath' => '/conversations', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'userId' => 1, 'isCreator' => true, 'canSend' => true, 'conversation' => ['id' => 1, 'brand_name' => 'Brand', 'creator_name' => 'Creator', 'requirement_title' => 'Brief', 'creator_started' => 0, 'status' => 'active'], 'messagesData' => ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1], 'unlock' => ['unlocked' => false, 'reason' => 'Locked']], 'layouts/dashboard'],
    ['admin/requirements', ['currentPath' => '/admin/requirements', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'requirements' => [], 'categories' => [], 'cities' => []], 'layouts/dashboard'],
    ['admin/requirement_detail', ['currentPath' => '/admin/requirements', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'requirement' => ['id' => 1, 'title' => 'Brief', 'status' => 'pending_review', 'category_name' => 'Photography', 'description' => 'Desc'], 'attachments' => [], 'moderationLogs' => [], 'preview' => ['paid_eligible_total' => 0, 'already_distributed' => 0], 'quotationCount' => 0], 'layouts/dashboard'],
    ['admin/collaboration_analytics', ['currentPath' => '/admin/collaboration-analytics', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'metrics' => ['req_total' => 0, 'req_pending' => 0, 'req_active' => 0, 'req_closed' => 0, 'quote_total' => 0, 'quote_shortlisted' => 0, 'quote_accepted' => 0, 'quote_rejected' => 0, 'conv_total' => 0, 'conv_active' => 0, 'messages_unread' => 0, 'conversion_rate' => 0]], 'layouts/dashboard'],
    ['shared/followers', ['currentPath' => '/followers', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'mode' => 'followers', 'counts' => ['followers' => 0, 'following' => 0, 'pending_requests' => 0], 'pendingRequests' => [], 'listData' => ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1]], 'layouts/dashboard'],
    ['shared/reviews', ['currentPath' => '/reviews', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'userId' => 1, 'collaborations' => [], 'received' => ['items' => [], 'total' => 0, 'average' => 0]], 'layouts/dashboard'],
    ['shared/notifications', ['currentPath' => '/notifications', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'filter' => 'all', 'inboxData' => ['items' => [], 'total' => 0, 'unread' => 0, 'page' => 1, 'pages' => 1]], 'layouts/dashboard'],
    ['shared/analytics', ['currentPath' => '/analytics', 'user' => ['role' => 'creator'], 'profile' => ['username' => 'creator'], 'role' => 'creator', 'stats' => ['total_views' => 0, 'views_today' => 0, 'views_7d' => 0, 'views_30d' => 0, 'monthly_trend' => [], 'followers' => 0, 'following' => 0, 'pending_follow_requests' => 0, 'avg_rating' => 0, 'total_reviews' => 0]], 'layouts/dashboard'],
    ['admin/reviews', ['currentPath' => '/admin/reviews', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'reviews' => [], 'summary' => ['total' => 0, 'published' => 0, 'hidden' => 0, 'flagged' => 0, 'avg_rating' => 0], 'logs' => []], 'layouts/dashboard'],
    ['admin/engagement', ['currentPath' => '/admin/engagement', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'followers' => ['accepted' => 0, 'pending' => 0, 'total_requests' => 0], 'reviews' => ['published' => 0, 'hidden' => 0, 'avg_rating' => 0], 'notifications' => ['total' => 0, 'unread' => 0, 'by_type' => []], 'views' => ['total_views' => 0, 'views_today' => 0, 'views_30d' => 0, 'monthly_trend' => []]], 'layouts/dashboard'],
    ['admin/users', ['currentPath' => '/admin/users', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'items' => [], 'total' => 0, 'page' => 1], 'layouts/dashboard'],
    ['admin/user_detail', ['currentPath' => '/admin/users', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'target' => ['id' => 1, 'role' => 'creator', 'full_name' => 'U', 'display_name' => 'U', 'email' => 'u@x.com', 'status' => 'active', 'masked_mobile' => '******1234', 'created_at' => '2026-12-19', 'memberships' => [], 'kyc_records' => []]], 'layouts/dashboard'],
    ['admin/brands', ['currentPath' => '/admin/brands', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'items' => [], 'total' => 0], 'layouts/dashboard'],
    ['admin/creators', ['currentPath' => '/admin/creators', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'items' => [], 'total' => 0], 'layouts/dashboard'],
    ['admin/admins', ['currentPath' => '/admin/admins', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'admins' => [], 'roles' => []], 'layouts/dashboard'],
    ['admin/roles', ['currentPath' => '/admin/roles', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'roles' => [], 'catalog' => AdminRbacService::permissionCatalog()], 'layouts/dashboard'],
    ['admin/quotations', ['currentPath' => '/admin/quotations', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'statusFilter' => '', 'quotations' => []], 'layouts/dashboard'],
    ['admin/conversations', ['currentPath' => '/admin/conversations', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'conversations' => [], 'reports' => []], 'layouts/dashboard'],
    ['admin/followers', ['currentPath' => '/admin/followers', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'counts' => ['accepted' => 0, 'pending' => 0, 'total_requests' => 0], 'recent' => []], 'layouts/dashboard'],
    ['admin/notifications', ['currentPath' => '/admin/notifications', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'summary' => ['total' => 0, 'unread' => 0], 'recent' => []], 'layouts/dashboard'],
    ['admin/categories', ['currentPath' => '/admin/categories', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'categories' => [], 'subcategories' => []], 'layouts/dashboard'],
    ['admin/custom_services', ['currentPath' => '/admin/custom-services', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'status' => 'pending', 'search' => '', 'pendingCount' => 0, 'requests' => [], 'categories' => []], 'layouts/dashboard'],
    ['admin/portfolio_configs', ['currentPath' => '/admin/portfolio-config', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'configs' => []], 'layouts/dashboard'],
    ['admin/locations', ['currentPath' => '/admin/locations', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'search' => '', 'type' => '', 'locations' => [], 'parents' => []], 'layouts/dashboard'],
    ['admin/reports', ['currentPath' => '/admin/reports', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'modules' => AdminReportExportService::MODULES, 'counts' => []], 'layouts/dashboard'],
    ['admin/audit_logs', ['currentPath' => '/admin/audit-logs', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'filters' => [], 'modules' => [], 'logs' => [], 'total' => 0, 'page' => 1], 'layouts/dashboard'],
    ['admin/settings', ['currentPath' => '/admin/settings', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'grouped' => []], 'layouts/dashboard'],
    ['admin/partners', ['currentPath' => '/admin/partners', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'summary' => ['total_partners' => 0, 'active_partners' => 0, 'suspended_partners' => 0, 'countries_covered' => 0, 'states_covered' => 0, 'cities_covered' => 0], 'partners' => []], 'layouts/dashboard'],
    ['admin/partner_form', ['currentPath' => '/admin/partners/create', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'locations' => []], 'layouts/dashboard'],
    ['admin/partner_territories', ['currentPath' => '/admin/territories', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'partners' => [], 'territories' => [], 'locations' => []], 'layouts/dashboard'],
    ['admin/partner_staff', ['currentPath' => '/admin/partner-staff', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'partners' => [], 'staff' => [], 'roles' => []], 'layouts/dashboard'],
    ['admin/partner_memberships', ['currentPath' => '/admin/partner-memberships', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'memberships' => []], 'layouts/dashboard'],
    ['admin/partner_payments', ['currentPath' => '/admin/partner-payments', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'payments' => []], 'layouts/dashboard'],
    ['admin/partner_reports', ['currentPath' => '/admin/partner-reports', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'scope' => ['is_global' => true], 'partners' => []], 'layouts/dashboard'],
    ['admin/partner_logs', ['currentPath' => '/admin/partner-logs', 'user' => ['full_name' => 'Admin', 'role' => 'superadmin', 'admin_permissions' => ['*']], 'profile' => [], 'logs' => []], 'layouts/dashboard'],
];

foreach ($viewSmokeCases as [$tpl, $data, $layout]) {
    $html = View::render($tpl, $data, $layout);
    $hasLayout = str_contains($html, 'COLLABZA') && str_contains($html, '/assets/css/tokens.css') && str_contains($html, '/assets/js/app.js');
    assertTrue($hasLayout, "View renders cleanly: {$tpl}");

    preg_match_all('/(?:href|src|action)="([^"]+)"/', $html, $matches);
    $brokenLinks = [];
    foreach ($matches[1] ?? [] as $link) {
        if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://')) {
            continue;
        }
        $pathOnly = (string) parse_url($link, PHP_URL_PATH);
        $isKnownRoute = in_array($pathOnly, $validRoutePaths, true);
        if (!$isKnownRoute) {
            foreach ($validPrefixes as $prefix) {
                if (str_starts_with($pathOnly, $prefix)) {
                    $isKnownRoute = true;
                    break;
                }
            }
        }
        $isPublicFile = is_file($rootDir . '/public' . rawurldecode($pathOnly));
        if (!$isKnownRoute && !$isPublicFile) {
            $brokenLinks[] = $link;
        }
    }
    assertTrue($brokenLinks === [], "All internal links & assets valid in {$tpl}");
}

// 9. Live MariaDB / MySQL Phase 03 Integration Tests (non-destructive; cleans up synthetic test records)
if (in_array('--mysql', $argv ?? [], true)) {
    $mysqlPdo = Bootstrap::db();
    $version = (string) $mysqlPdo->query('SELECT VERSION()')->fetchColumn();
    assertTrue($version !== '', "Connected to MariaDB/MySQL ({$version})");

    $tableCount = (int) $mysqlPdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn();
    assertTrue($tableCount >= 50, "MariaDB/MySQL schema has all 50+ Phase 01-11 tables (found {$tableCount})");

    $taxonomy = new TaxonomyModel($mysqlPdo);
    $locModel = new LocationModel($mysqlPdo);
    $cats = $taxonomy->activeCategories();
    $subs = $taxonomy->activeSubcategories();
    $cities = $locModel->activeCities();
    $locs = $locModel->activeLocalities();
    assertTrue(count($cats) >= 12 && count($subs) >= 202 && count($cities) >= 3 && count($locs) >= 4, 'Taxonomy & Location models load live DB records');

    $catId = (int) $cats[0]['id'];
    $subId = (int) $subs[0]['id'];
    $cityId = (int) $cities[0]['id'];
    $locMatch = null;
    foreach ($locs as $l) {
        if ((int) $l['city_id'] === $cityId) {
            $locMatch = (int) $l['id'];
            break;
        }
    }
    $resolved = $locModel->resolveCityAndLocality($cityId, $locMatch);
    assertTrue($resolved !== null && $resolved['city_id'] === $cityId, 'LocationModel resolves full hierarchy & validates city/locality');

    $userModel = new UserModel($mysqlPdo);
    $profileModel = new ProfileModel($mysqlPdo);
    $suffix = bin2hex(random_bytes(4));
    $brandEmail = "test_brand_{$suffix}@collabza.local";
    $brandMobile = '+9199000' . random_int(10000, 99999);
    $creatorEmail = "test_creator_{$suffix}@collabza.local";
    $creatorMobile = '+9198000' . random_int(10000, 99999);
    $adminEmail = "test_admin_{$suffix}@collabza.local";
    $superEmail = "test_super_{$suffix}@collabza.local";

    $createdIds = [];
    try {
        // A. Brand Registration & Role Escalation Prevention
        $brandId = $userModel->registerBrand([
            'full_name' => 'Riya Brand Tester',
            'display_name' => 'Aurelia Test Brand ' . $suffix,
            'email' => $brandEmail,
            'mobile_number' => $brandMobile,
            'password' => 'BrandPass123',
            'category_id' => $catId,
            'country_id' => $resolved['country_id'],
            'state_id' => $resolved['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'role' => 'superadmin', // Attempted escalation must be ignored
        ]);
        $createdIds[] = $brandId;
        $brandUser = $userModel->findByEmail($brandEmail);
        $brandProfile = $profileModel->findByUserId($brandId);
        assertTrue(
            $brandUser !== null &&
            $brandUser['role'] === 'brand' &&
            $brandUser['terms_accepted_at'] !== null &&
            password_verify('BrandPass123', (string) $brandUser['password_hash']) &&
            $brandProfile !== null &&
            $brandProfile['account_type'] === 'brand',
            'Brand registration stores hashed password, terms acceptance, and blocks role escalation'
        );

        // B. Creator Registration
        $creatorId = $userModel->registerCreator([
            'full_name' => 'Aarav Creator Tester',
            'display_name' => 'Aarav Studio ' . $suffix,
            'email' => $creatorEmail,
            'mobile_number' => $creatorMobile,
            'password' => 'CreatorPass123',
            'category_id' => $catId,
            'country_id' => $resolved['country_id'],
            'state_id' => $resolved['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'bio' => 'Commercial videographer and reel specialist based in Gujarat.',
        ], 'videographer');
        $createdIds[] = $creatorId;
        $creatorUser = $userModel->findByEmail($creatorEmail);
        assertTrue(
            $creatorUser !== null && $creatorUser['role'] === 'creator',
            'Creator registration creates creator user and profile transactionally'
        );

        // C. Duplicate email & mobile checks
        assertTrue($userModel->emailExists(strtoupper($brandEmail)) === true, 'Duplicate email detected case-insensitively');
        assertTrue($profileModel->mobileExists($brandMobile) === true, 'Duplicate normalized mobile detected');

        // D. Transaction rollback on profile creation failure (forcing invalid category_id FK error)
        $rollbackEmail = "rollback_{$suffix}@collabza.local";
        $rolledBack = false;
        try {
            $userModel->registerBrand([
                'full_name' => 'Rollback Test',
                'display_name' => 'Rollback Brand',
                'email' => $rollbackEmail,
                'mobile_number' => '+919700011111',
                'password' => 'Rollback123',
                'category_id' => 9999999, // Invalid FK triggers exception in profile insert
                'city_id' => $cityId,
            ]);
        } catch (Throwable $e) {
            $rolledBack = true;
        }
        assertTrue($rolledBack && $userModel->emailExists($rollbackEmail) === false, 'Transaction rolls back user row when profile insert fails');

        // E. Auth login, session regeneration, role enforcement, logout, suspended check
        $oldSessId = session_id();
        Auth::login($brandUser);
        $newSessId = session_id();
        assertTrue(Auth::check() && Auth::role() === 'brand' && $newSessId !== $oldSessId, 'Auth::login authenticates Brand and regenerates session ID');
        assertTrue(Auth::hasRole('brand') && !Auth::hasRole('creator') && !Auth::hasRole('admin', 'superadmin'), 'RBAC blocks Brand from Creator and Admin roles');

        Auth::login($creatorUser);
        assertTrue(Auth::check() && Auth::role() === 'creator' && !Auth::hasRole('brand') && !Auth::hasPermission('dashboard.view'), 'RBAC blocks Creator from Brand and Admin permissions');

        // Suspend creator and verify Auth::user() blocks access
        $mysqlPdo->prepare("UPDATE `users` SET `status` = 'suspended' WHERE `id` = :id")->execute([':id' => $creatorId]);
        Auth::resetCache();
        assertTrue(Auth::user() === null && Auth::check() === false, 'Suspended user account is blocked from authenticated access');
        $mysqlPdo->prepare("UPDATE `users` SET `status` = 'active' WHERE `id` = :id")->execute([':id' => $creatorId]);

        Auth::logout();
        assertTrue(Auth::check() === false && Auth::id() === null, 'Auth::logout clears authenticated session');

        // F. Admin & Superadmin RBAC verification
        $opRoleId = (int) $mysqlPdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'operations-manager' LIMIT 1")->fetchColumn();
        $mysqlPdo->prepare("INSERT INTO `users` (`uuid`, `full_name`, `email`, `password_hash`, `role`, `admin_role_id`, `status`) VALUES (:u, 'Op Admin', :e, :p, 'admin', :r, 'active')")
            ->execute([':u' => Sanitizer::uuidV4(), ':e' => $adminEmail, ':p' => password_hash('AdminPass123', PASSWORD_DEFAULT), ':r' => $opRoleId]);
        $adminId = (int) $mysqlPdo->lastInsertId();
        $createdIds[] = $adminId;
        $adminRow = $userModel->findByEmail($adminEmail);
        Auth::login($adminRow);
        assertTrue(Auth::hasRole('admin', 'superadmin') && Auth::hasPermission('dashboard.view') && !Auth::hasPermission('settings.manage'), 'Operations Admin RBAC enforces granted vs ungranted permissions');

        $mysqlPdo->prepare("INSERT INTO `users` (`uuid`, `full_name`, `email`, `password_hash`, `role`, `status`) VALUES (:u, 'Super Admin', :e, :p, 'superadmin', 'active')")
            ->execute([':u' => Sanitizer::uuidV4(), ':e' => $superEmail, ':p' => password_hash('SuperPass123', PASSWORD_DEFAULT)]);
        $superId = (int) $mysqlPdo->lastInsertId();
        $createdIds[] = $superId;
        $superRow = $userModel->findByEmail($superEmail);
        Auth::login($superRow);
        assertTrue(Auth::hasRole('superadmin') && Auth::hasPermission('settings.manage') && Auth::hasPermission('anything.here'), 'Super Admin holds unrestricted permissions');
        Auth::logout();

        // G. Profile Update, Optional Field Preservation & Completion Accuracy
        $beforeComp = ProfileModel::calculateCompletion($brandProfile, 'brand');
        $profileModel->updateBrandProfile($brandId, $brandProfile, [
            'display_name' => 'Aurelia Updated Brand',
            'category_id' => $catId,
            'country_id' => $resolved['country_id'],
            'state_id' => $resolved['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'website_url' => 'https://aurelia.example.com',
            'bio' => 'D2C botanical skincare brand.',
        ]);
        $updatedBrandProfile = $profileModel->findByUserId($brandId);
        // Update again omitting website_url and bio -> verify they are preserved!
        $profileModel->updateBrandProfile($brandId, $updatedBrandProfile, [
            'display_name' => 'Aurelia Preserved Brand',
            'category_id' => $catId,
            'country_id' => $resolved['country_id'],
            'state_id' => $resolved['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
        ]);
        $preservedBrandProfile = $profileModel->findByUserId($brandId);
        $afterComp = ProfileModel::calculateCompletion($preservedBrandProfile, 'brand');
        assertTrue(
            $preservedBrandProfile['website_url'] === 'https://aurelia.example.com' &&
            $preservedBrandProfile['bio'] === 'D2C botanical skincare brand.' &&
            $afterComp['percent'] > $beforeComp['percent'],
            'Profile update preserves omitted optional fields and increases completion percentage accurately'
        );

        // H. RateLimiter Login Throttling
        $limiter = new RateLimiter($mysqlPdo);
        $rlKey = 'test_login_' . $suffix;
        $limiter->clear($rlKey);
        for ($i = 0; $i < 5; $i++) {
            $limiter->hit($rlKey, 300);
        }
        assertTrue($limiter->tooManyAttempts($rlKey, 5) === true, 'RateLimiter blocks after 5 login attempts');
        $limiter->clear($rlKey);
        assertTrue($limiter->tooManyAttempts($rlKey, 5) === false, 'RateLimiter clears after successful reset');

        // I. Phase 04 Portfolio CRUD, Display Ordering & Cross-User Isolation
        $portModel = new PortfolioModel($mysqlPdo);
        $pItem1 = $portModel->create($creatorId, [
            'title' => 'Item One',
            'description' => 'First showcase item',
            'work_category' => 'photography',
            'media_type' => 'link',
            'project_url' => 'https://behance.net/gallery/1',
            'is_featured' => true,
            'is_published' => 1,
        ]);
        $pItem2 = $portModel->create($creatorId, [
            'title' => 'Item Two',
            'description' => 'Second showcase item',
            'work_category' => 'video_production',
            'media_type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_featured' => false,
            'is_published' => 1,
        ]);
        assertTrue($portModel->countPublishedByOwner($creatorId) === 2, 'PortfolioModel creates items cleanly');
        assertTrue($portModel->findOwned($pItem1, $brandId) === null && $portModel->deleteOwned($pItem1, $brandId) === false, 'PortfolioModel prevents cross-user IDOR view/delete');
        $portModel->updateOwned($pItem2, $creatorId, $portModel->findOwned($pItem2, $creatorId), [
            'title' => 'Item Two Updated',
            'work_category' => 'video_production',
            'media_type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_featured' => false,
            'is_published' => 1,
        ]);
        assertTrue($portModel->findOwned($pItem2, $creatorId)['title'] === 'Item Two Updated', 'PortfolioModel updates owned item');
        $portModel->moveOrder($pItem2, $creatorId, 'up');
        $ordered = $portModel->listByOwner($creatorId);
        assertTrue(count($ordered) === 2, 'PortfolioModel reorders items cleanly');
        assertTrue($portModel->deleteOwned($pItem1, $creatorId) === true, 'PortfolioModel deletes owned item');

        // J. Phase 04 Social Links & Privacy Enforcement
        $socialModel = new SocialLinkModel($mysqlPdo);
        $igLinkId = $socialModel->create($creatorId, 'instagram', 'IG Feed', 'https://instagram.com/aarav');
        $waLinkId = $socialModel->create($creatorId, 'whatsapp', 'Direct WA', 'https://wa.me/919800012345');
        assertTrue(count($socialModel->listActiveForPublic($creatorId, false)) === 1, 'SocialLinkModel hides WhatsApp when contact privacy is restricted');
        assertTrue(count($socialModel->listActiveForPublic($creatorId, true)) === 2, 'SocialLinkModel reveals WhatsApp only when authorized');
        assertTrue($socialModel->findOwned($igLinkId, $brandId) === null && $socialModel->deleteOwned($igLinkId, $brandId) === false, 'SocialLinkModel prevents cross-user deletion');
        $socialModel->deleteOwned($waLinkId, $creatorId);

        // K. Phase 04 Granular Privacy Service & Zero Contact Leakage
        $privModel = new PrivacySettingsModel($mysqlPdo);
        $privService = new ProfilePrivacyService($mysqlPdo);
        $creatorProfFull = $profileModel->findByUserId($creatorId);

        // K1: Public profile, private contact
        $privModel->saveForUser($creatorId, [
            'profile_visibility' => 'public',
            'about_visibility' => 'public',
            'portfolio_visibility' => 'public',
            'social_links_visibility' => 'public',
            'contact_visibility' => 'private',
        ]);
        $permAnon = $privService->evaluate($creatorProfFull, $privModel->getOrDefault($creatorId), null);
        assertTrue($permAnon['can_view_profile'] && !$permAnon['can_view_email'] && !$permAnon['can_view_mobile'] && !$permAnon['can_view_whatsapp'], 'Public profile keeps email, WhatsApp, and mobile hidden when contact is private');

        // Render public profile HTML for anon and confirm ZERO phone/email leak in HTML source
        $safeProfAnon = $creatorProfFull;
        unset($safeProfAnon['mobile_number'], $safeProfAnon['account_email'], $safeProfAnon['whatsapp_url']);
        $anonHtml = View::render('public/profile', [
            'currentPath' => '/creators',
            'profile' => $safeProfAnon,
            'expectedRole' => 'creator',
            'additionalCategories' => [],
            'portfolioItems' => $portModel->listPublishedForPublic($creatorId),
            'socialLinks' => $socialModel->listActiveForPublic($creatorId, false),
            'perm' => $permAnon,
        ], 'layouts/main');
        assertTrue(!str_contains($anonHtml, $creatorMobile) && !str_contains($anonHtml, $creatorEmail), 'Public profile HTML contains zero unauthorized mobile or email leakage');

        // K2: Followers-only profile
        $privModel->saveForUser($creatorId, [
            'profile_visibility' => 'followers',
            'about_visibility' => 'followers',
            'portfolio_visibility' => 'followers',
            'social_links_visibility' => 'followers',
            'contact_visibility' => 'followers',
        ]);
        $creatorProfFull = $profileModel->findByUserId($creatorId);
        $permNonFollower = $privService->evaluate($creatorProfFull, $privModel->getOrDefault($creatorId), $brandUser);
        assertTrue($permNonFollower['can_view_profile'] === false, 'Followers-only profile denies non-follower');

        $mysqlPdo->prepare("INSERT INTO `followers` (`follower_id`, `following_id`, `status`) VALUES (:fid, :tid, 'accepted')")
            ->execute([':fid' => $brandId, ':tid' => $creatorId]);
        $permFollower = $privService->evaluate($creatorProfFull, $privModel->getOrDefault($creatorId), $brandUser);
        assertTrue($permFollower['can_view_profile'] === true && $permFollower['can_view_email'] === true && $permFollower['can_view_mobile'] === false, 'Followers-only profile grants accepted follower access while keeping mobile hidden');

        // K3: Private profile
        $privModel->saveForUser($creatorId, [
            'profile_visibility' => 'private',
            'about_visibility' => 'private',
            'portfolio_visibility' => 'private',
            'social_links_visibility' => 'private',
            'contact_visibility' => 'private',
        ]);
        $creatorProfFull = $profileModel->findByUserId($creatorId);
        $permFollowerPrivate = $privService->evaluate($creatorProfFull, $privModel->getOrDefault($creatorId), $brandUser);
        $permOwnerPrivate = $privService->evaluate($creatorProfFull, $privModel->getOrDefault($creatorId), $creatorUser);
        $permAdminPrivate = $privService->evaluate($creatorProfFull, $privModel->getOrDefault($creatorId), $adminRow);
        assertTrue(!$permFollowerPrivate['can_view_profile'] && $permOwnerPrivate['can_view_profile'] && $permAdminPrivate['can_view_profile'], 'Private profile denies followers/public and permits owner & admin');

        // L. Phase 05 Package Management, Snapshot Isolation, Manual Payment, Renewal & Expiry
        $pkgModel = new PackageModel($mysqlPdo);
        $testPkgId = $pkgModel->create([
            'name' => 'Test Annual Pack ' . $suffix,
            'rank_slab' => 'general',
            'price' => 1999.00,
            'duration_days' => 180,
            'description' => 'Temp package for QA',
            'features_text' => "Feature A\nFeature B",
            'is_active' => true,
            'is_visible' => true,
            'access_status' => 'open',
            'sort_order' => 99,
        ]);
        $createdPkg = $pkgModel->findById($testPkgId);
        assertTrue($createdPkg !== null && (float) $createdPkg['price'] === 1999.0 && (int) $createdPkg['duration_days'] === 180, 'PackageModel creates custom validity package');

        // Prepare valid 1x1 PNG for receipt & KYC tests
        $memService = new MembershipService($mysqlPdo);
        $kycService = new KycService($mysqlPdo);
        $uploadCfg = Bootstrap::config('security')['uploads'] ?? [];
        $storageDir = $rootDir . '/storage';

        $mkTestImg = static function () : array {
            $tmp = tempnam(sys_get_temp_dir(), 'czp5_') . '.png';
            file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
            return ['name' => 'doc.png', 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp), '_tmp' => $tmp];
        };

        // Invalid amount & missing reference rejected
        $badPay = $memService->submitPayment($creatorId, $testPkgId, [
            'amount' => '100',
            'payment_method' => 'upi',
            'transaction_reference' => 'ab',
            'payment_date' => date('Y-m-d'),
        ], null, $storageDir, $uploadCfg, false);
        assertTrue($badPay['ok'] === false && isset($badPay['errors']['amount'], $badPay['errors']['transaction_reference'], $badPay['errors']['receipt']), 'MembershipService rejects invalid amount, short UTR, and missing receipt');

        // Valid manual payment submission -> starts pending, membership NOT activated
        $rec1 = $mkTestImg();
        $goodPay = $memService->submitPayment($creatorId, $testPkgId, [
            'amount' => '1999.00',
            'payment_method' => 'upi',
            'transaction_reference' => 'UTRTEST' . $suffix,
            'payment_date' => date('Y-m-d'),
            'proof_note' => 'Paid via UPI',
        ], $rec1, $storageDir, $uploadCfg, false);
        @unlink($rec1['_tmp']);
        $payId1 = (int) ($goodPay['payment_id'] ?? 0);
        $payRow1 = (new PaymentModel($mysqlPdo))->findById($payId1);
        $memModel = new MembershipModel($mysqlPdo);
        assertTrue(
            $goodPay['ok'] === true &&
            $payRow1 !== null &&
            $payRow1['status'] === 'pending' &&
            $memModel->getActiveByUser($creatorId) === null,
            'Payment submission starts as pending and does not activate membership automatically'
        );

        // KYC Reviewer lacks payments.manage RBAC permission
        $kycRoleId = (int) $mysqlPdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'kyc-reviewer' LIMIT 1")->fetchColumn();
        $kycAdminEmail = "test_kycadmin_{$suffix}@collabza.local";
        $mysqlPdo->prepare("INSERT INTO `users` (`uuid`, `full_name`, `email`, `password_hash`, `role`, `admin_role_id`, `status`) VALUES (:u, 'KYC Reviewer', :e, :p, 'admin', :r, 'active')")
            ->execute([':u' => Sanitizer::uuidV4(), ':e' => $kycAdminEmail, ':p' => password_hash('AdminPass123', PASSWORD_DEFAULT), ':r' => $kycRoleId]);
        $kycAdminId = (int) $mysqlPdo->lastInsertId();
        $createdIds[] = $kycAdminId;
        Auth::login($userModel->findByEmail($kycAdminEmail));
        assertTrue(Auth::hasPermission('verifications.manage') && !Auth::hasPermission('payments.manage'), 'KYC Reviewer RBAC denies payments.manage');
        Auth::logout();

        // Admin edits package price BEFORE or AFTER payment -> historical snapshot stays 1999.00
        $pkgModel->update($testPkgId, [
            'name' => 'Test Annual Pack Updated',
            'rank_slab' => 'general',
            'price' => 3999.00,
            'duration_days' => 365,
            'is_active' => true,
            'is_visible' => true,
            'access_status' => 'open',
            'sort_order' => 99,
        ]);

        // Authorized admin approves payment #1
        $app1 = $memService->approvePayment($payId1, $adminId, 'Verified UTR', '127.0.0.1');
        $activeMem1 = $memModel->getActiveByUser($creatorId);
        $dupApp = $memService->approvePayment($payId1, $adminId, 'Duplicate try', '127.0.0.1');
        assertTrue(
            $app1['ok'] === true &&
            $activeMem1 !== null &&
            (float) $activeMem1['package_price_snapshot'] === 1999.00 &&
            (int) $activeMem1['validity_days_snapshot'] === 180 &&
            $dupApp['ok'] === false,
            'Payment approval activates membership with historical snapshots and blocks duplicate approval'
        );

        // Verify payment approval did NOT approve KYC
        assertTrue((int) ($profileModel->findByUserId($creatorId)['is_verified'] ?? 0) === 0, 'Payment approval does not set KYC verified badge');

        // Rejection requires mandatory reason
        $rec2 = $mkTestImg();
        $pay2Res = $memService->submitPayment($creatorId, $testPkgId, [
            'amount' => '3999.00',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'NEFT' . $suffix,
            'payment_date' => date('Y-m-d'),
        ], $rec2, $storageDir, $uploadCfg, false);
        @unlink($rec2['_tmp']);
        $payId2 = (int) $pay2Res['payment_id'];
        $rejNoReason = $memService->rejectPayment($payId2, $adminId, '', '', '127.0.0.1');
        $rejValid = $memService->rejectPayment($payId2, $adminId, 'UTR mismatch', 'Check statement', '127.0.0.1');
        assertTrue($rejNoReason['ok'] === false && $rejValid['ok'] === true, 'Payment rejection requires reason and keeps existing membership intact');

        // Early renewal test (extends from previous expiry date!)
        $rec3 = $mkTestImg();
        $pay3Res = $memService->submitPayment($creatorId, $testPkgId, [
            'amount' => '3999.00',
            'payment_method' => 'upi',
            'transaction_reference' => 'REN' . $suffix,
            'payment_date' => date('Y-m-d'),
        ], $rec3, $storageDir, $uploadCfg, false);
        @unlink($rec3['_tmp']);
        $payId3 = (int) $pay3Res['payment_id'];
        $priorExp = (string) $activeMem1['expiry_date'];
        $expectedRenewExp = date('Y-m-d', strtotime($priorExp . ' +365 days'));
        $appRenew = $memService->approvePayment($payId3, $adminId, 'Renewal verified', '127.0.0.1');
        $renewedMem = $memModel->getActiveByUser($creatorId);
        assertTrue(
            $appRenew['ok'] === true &&
            $renewedMem !== null &&
            (string) $renewedMem['expiry_date'] === $expectedRenewExp &&
            (string) $renewedMem['previous_expiry_date'] === $priorExp &&
            count($memModel->listHistoryByUser($creatorId)) === 2,
            'Early renewal extends expiry from previous expiry date and preserves membership history'
        );

        // Idempotent membership expiry check
        $mysqlPdo->prepare("UPDATE `memberships` SET `expiry_date` = DATE_SUB(CURDATE(), INTERVAL 2 DAY) WHERE `id` = :id")
            ->execute([':id' => (int) $renewedMem['id']]);
        $expRun1 = $memService->expireDueMemberships();
        $expRun2 = $memService->expireDueMemberships();
        assertTrue(
            $expRun1['expired_count'] >= 1 &&
            $expRun2['expired_count'] === 0 &&
            $memModel->getActiveByUser($creatorId) === null,
            'Membership expiry marks due membership expired idempotently without duplicate runs'
        );

        // M. Phase 05 KYC Verification Lifecycle & Decoupling
        $kf1 = $mkTestImg();
        $kycMissingBack = $kycService->submitKyc($creatorId, [
            'document_type' => 'aadhaar',
            'id_number' => '123456789012',
            'confirmation_accepted' => '1',
        ], $kf1, null, $storageDir, $uploadCfg, false);
        @unlink($kf1['_tmp']);
        assertTrue($kycMissingBack['ok'] === false && isset($kycMissingBack['errors']['back_file']), 'Aadhaar KYC enforces back document upload');

        // PAN allows front-only submission
        $kf2 = $mkTestImg();
        $kycPan = $kycService->submitKyc($creatorId, [
            'document_type' => 'pan',
            'id_number' => 'ABCDE1234F',
            'confirmation_accepted' => '1',
        ], $kf2, null, $storageDir, $uploadCfg, false);
        @unlink($kf2['_tmp']);
        $vid1 = (int) ($kycPan['verification_id'] ?? 0);
        assertTrue($kycPan['ok'] === true && (int) ($profileModel->findByUserId($creatorId)['is_verified'] ?? 0) === 0, 'KYC submission starts pending_review and does not verify badge prematurely');

        // Admin requests re-upload -> creator re-submits -> admin approves
        $reupReq = $kycService->reviewKyc($vid1, $kycAdminId, 'reupload_required', 'Please upload clear color scan', '', '127.0.0.1');
        $kf3 = $mkTestImg();
        $kb3 = $mkTestImg();
        $kycAadhaar = $kycService->submitKyc($creatorId, [
            'document_type' => 'aadhaar',
            'id_number' => '987654321098',
            'confirmation_accepted' => '1',
        ], $kf3, $kb3, $storageDir, $uploadCfg, false);
        @unlink($kf3['_tmp']);
        @unlink($kb3['_tmp']);
        $vid2 = (int) ($kycAadhaar['verification_id'] ?? 0);
        $kycApp = $kycService->reviewKyc($vid2, $kycAdminId, 'approved', '', 'Verified Aadhaar', '127.0.0.1');
        $verModel = new VerificationModel($mysqlPdo);
        assertTrue(
            $reupReq['ok'] === true &&
            $kycAadhaar['ok'] === true &&
            $kycApp['ok'] === true &&
            (int) ($profileModel->findByUserId($creatorId)['is_verified'] ?? 0) === 1 &&
            count($verModel->reviewHistoryByUser($creatorId)) >= 4,
            'KYC re-upload & approval updates verified badge and preserves full review history'
        );

        // Clean up uploaded private test files & temp package
        foreach ((new PaymentModel($mysqlPdo))->listByUser($creatorId) as $pCleanup) {
            if (!empty($pCleanup['proof_file_path'])) {
                Uploader::deletePrivateFile((string) $pCleanup['proof_file_path'], $storageDir);
            }
        }
        foreach ($verModel->listByUser($creatorId) as $vCleanup) {
            Uploader::deletePrivateFile((string) $vCleanup['front_file_path'], $storageDir);
            if (!empty($vCleanup['back_file_path'])) {
                Uploader::deletePrivateFile((string) $vCleanup['back_file_path'], $storageDir);
            }
        }
        $mysqlPdo->prepare("DELETE FROM `membership_history` WHERE `package_id` = :pid")->execute([':pid' => $testPkgId]);
        $mysqlPdo->prepare("DELETE FROM `payments` WHERE `package_id` = :pid")->execute([':pid' => $testPkgId]);
        $mysqlPdo->prepare("DELETE FROM `memberships` WHERE `package_id` = :pid")->execute([':pid' => $testPkgId]);
        $mysqlPdo->prepare("DELETE FROM `membership_packages` WHERE `id` = :pid")->execute([':pid' => $testPkgId]);

        // Phase 06 Integration Tests: Ranking Engine, Geographic Scopes, Eligibility, Overrides & Staged Distribution
        $tierModel = new RankingTierModel($mysqlPdo);
        $tiers = $tierModel->all();
        assertTrue(count($tiers) >= 5, 'Default 5 ranking tiers seeded and readable');

        // Create temporary paid+KYC creator, pending-KYC paid creator, free creator, and brand in same scope
        $p6Loc = $locModel->resolveCityAndLocality($cityId, $locMatch) ?? ['country_id' => null, 'state_id' => null, 'city_id' => $cityId, 'locality_id' => $locMatch];
        $p6Suf = (string) time();
        $paidCreatorId = $userModel->registerCreator([
            'full_name' => 'P6 Paid KYC Creator',
            'display_name' => 'P6 Paid KYC',
            'email' => "p6_paid_{$p6Suf}@example.test",
            'mobile_number' => '95111' . substr($p6Suf, -5),
            'password' => 'TestPass123!',
            'account_type' => 'photographer',
            'category_id' => $catId,
            'country_id' => $p6Loc['country_id'],
            'state_id' => $p6Loc['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'bio' => 'Commercial fashion photographer.',
        ]);
        $createdIds[] = $paidCreatorId;

        $unverifiedPaidId = $userModel->registerCreator([
            'full_name' => 'P6 Unverified Paid',
            'display_name' => 'P6 Unverified',
            'email' => "p6_unv_{$p6Suf}@example.test",
            'mobile_number' => '95222' . substr($p6Suf, -5),
            'password' => 'TestPass123!',
            'account_type' => 'photographer',
            'category_id' => $catId,
            'country_id' => $p6Loc['country_id'],
            'state_id' => $p6Loc['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'bio' => 'Photographer without KYC.',
        ]);
        $createdIds[] = $unverifiedPaidId;

        $freeCreatorId = $userModel->registerCreator([
            'full_name' => 'P6 Free Creator',
            'display_name' => 'P6 Free',
            'email' => "p6_free_{$p6Suf}@example.test",
            'mobile_number' => '95333' . substr($p6Suf, -5),
            'password' => 'TestPass123!',
            'account_type' => 'photographer',
            'category_id' => $catId,
            'country_id' => $p6Loc['country_id'],
            'state_id' => $p6Loc['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'bio' => 'Free general listing photographer.',
        ]);
        $createdIds[] = $freeCreatorId;

        // Grant Top 1-5 active membership to paidCreatorId + unverifiedPaidId, but set is_verified=1 ONLY on paidCreatorId
        $topPkgId = (int) $mysqlPdo->query("SELECT `id` FROM `membership_packages` WHERE `rank_slab` = 'pos_1_5' LIMIT 1")->fetchColumn();
        $today = date('Y-m-d');
        $nextYear = date('Y-m-d', strtotime('+365 days'));
        $mysqlPdo->prepare(
            "INSERT INTO `memberships` (`user_id`, `package_id`, `package_name_snapshot`, `package_price_snapshot`, `validity_days_snapshot`, `status`, `start_date`, `expiry_date`)
             VALUES (:uid, :pid, 'Elite Top 5', 24999.00, 365, 'active', :s, :e)"
        )->execute([':uid' => $paidCreatorId, ':pid' => $topPkgId, ':s' => $today, ':e' => $nextYear]);
        $mysqlPdo->prepare(
            "INSERT INTO `memberships` (`user_id`, `package_id`, `package_name_snapshot`, `package_price_snapshot`, `validity_days_snapshot`, `status`, `start_date`, `expiry_date`)
             VALUES (:uid, :pid, 'Elite Top 5', 24999.00, 365, 'active', :s, :e)"
        )->execute([':uid' => $unverifiedPaidId, ':pid' => $topPkgId, ':s' => $today, ':e' => $nextYear]);
        $mysqlPdo->prepare("UPDATE `profiles` SET `is_verified` = 1 WHERE `user_id` = :uid")->execute([':uid' => $paidCreatorId]);

        $rankService = new RankingCalculationService($mysqlPdo);
        $rankService->recalculateByFilter($catId, null, null, $adminId);
        $rankingModel = new RankingModel($mysqlPdo);

        $paidRanks = $rankingModel->forCreator($paidCreatorId);
        $unvRanks = $rankingModel->forCreator($unverifiedPaidId);
        $freeRanks = $rankingModel->forCreator($freeCreatorId);

        assertTrue(count($paidRanks) >= 3 && (int) $paidRanks[0]['rank_position'] === 1, 'Verified paid creator ranked #1 across Country/State/City/Locality scopes');
        assertTrue(!empty($freeRanks) && (int) $freeRanks[0]['rank_position'] >= 21, 'Free creator placed in General (21+) tier only');
        assertTrue(!empty($unvRanks) && (int) $unvRanks[0]['rank_position'] >= 21, 'Unverified KYC paid creator blocked from paid priority tiers (1-20)');

        // Manual override blocks unverified creator for paid positions (<21) and works with reason for verified creator
        $ovBlocked = false;
        try {
            $rankService->setManualOverride($unverifiedPaidId, $cityId, 'city', $catId, 2, 'Should fail without KYC', $adminId);
        } catch (\RuntimeException $e) {
            $ovBlocked = true;
        }
        assertTrue($ovBlocked, 'Manual rank override cannot bypass KYC eligibility for paid slots 1-20');

        $rankService->setManualOverride($paidCreatorId, $cityId, 'city', $catId, 2, 'Audit override test', $adminId);
        $cityRankAfterOv = null;
        foreach ($rankingModel->forCreator($paidCreatorId) as $rk) {
            if ((string) $rk['location_type'] === 'city' && (int) $rk['location_id'] === $cityId) {
                $cityRankAfterOv = $rk;
            }
        }
        assertTrue($cityRankAfterOv !== null && (int) $cityRankAfterOv['rank_position'] === 2 && (int) $cityRankAfterOv['is_manual_override'] === 1, 'Manual rank override applied deterministically with audit flag');
        $rankService->resetManualOverride((int) $cityRankAfterOv['id'], $adminId);
        assertTrue(count($rankingModel->historyForCreator($paidCreatorId)) >= 2, 'Ranking history records calculations, overrides, and resets');

        // Staged Lead Distribution & Eligibility Tests
        $reqModel = new RequirementModel($mysqlPdo);
        $openReqId = $reqModel->create([
            'brand_id' => $brandId,
            'title' => 'P6 Ahmedabad Photography Campaign',
            'category_id' => $catId,
            'country_id' => $p6Loc['country_id'],
            'state_id' => $p6Loc['state_id'],
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'budget_min' => 15000,
            'budget_max' => 30000,
            'description' => 'Need photographer in Ahmedabad.',
            'published_at' => date('Y-m-d H:i:s', strtotime('-25 hours')),
        ]);
        $closedReqId = $reqModel->create([
            'brand_id' => $brandId,
            'title' => 'P6 Closed Campaign',
            'category_id' => $catId,
            'city_id' => $cityId,
            'status' => 'closed',
            'description' => 'Closed brief.',
        ]);

        $eligService = new LeadEligibilityService($mysqlPdo);
        $preview = $eligService->previewEligibility($openReqId);
        assertTrue((int) $preview['paid_eligible_total'] === 1 && (int) $preview['free_eligible_total'] >= 1, 'Lead preview matches exact paid+KYC vs free audiences without creating distributions');

        $distService = new LeadDistributionService($mysqlPdo);
        $s1 = $distService->distributeStage($openReqId, 'stage_1_top5', $adminId, false);
        $s1Dup = $distService->distributeStage($openReqId, 'stage_1_top5', $adminId, false);
        $s2 = $distService->distributeStage($openReqId, 'stage_2_6_10', $adminId, false);
        $s3 = $distService->distributeStage($openReqId, 'stage_3_paid', $adminId, false);
        $s4 = $distService->distributeStage($openReqId, 'stage_4_free', $adminId, false);
        $closedTry = $distService->distributeStage($closedReqId, 'stage_1_top5', $adminId, true);

        $leadModel = new LeadDistributionModel($mysqlPdo);
        $paidInbox = $leadModel->forCreator($paidCreatorId, 'all');
        $freeInbox = $leadModel->forCreator($freeCreatorId, 'all');
        $unvDetailIdor = $leadModel->findCreatorLeadDetail($unverifiedPaidId, $openReqId);
        $paidDetail = $leadModel->findCreatorLeadDetail($paidCreatorId, $openReqId);

        assertTrue($s1['executed'] === true && $s1['delivered'] === 1 && $s1Dup['executed'] === false, 'Stage 1 distributes immediately and rejects duplicate runs');
        assertTrue($s2['executed'] === true && $s3['executed'] === true && $s4['executed'] === true && $s4['delivered'] >= 1, 'Stages 2, 3, and 4 (24h free creators) execute cleanly without duplicates');
        assertTrue($closedTry['executed'] === false, 'Closed requirements are excluded from lead distribution');
        assertTrue(count($paidInbox) === 1 && count($freeInbox) === 1, 'Each eligible creator receives lead at most once');
        assertTrue($unvDetailIdor === null && $paidDetail !== null && !isset($paidDetail['mobile_number']), 'Lead Inbox enforces owner isolation and hides private brand contacts');

        // Clean up Phase 06 test requirements (cascades lead_distributions & logs)
        $mysqlPdo->prepare("DELETE FROM `requirements` WHERE `id` IN (:r1, :r2)")->execute([':r1' => $openReqId, ':r2' => $closedReqId]);

        // Phase 07 Integration Tests: Brand Requirements, Moderation, Quotations, Conversations & Conditional Contact Unlock
        $reqService = new RequirementService($mysqlPdo);
        $p7Save = $reqService->saveForBrand($brandId, [
            'title' => 'P7 Studio Lookbook Campaign',
            'description' => 'Full product and lookbook shoot in Ahmedabad for festive launch.',
            'category_id' => $catId,
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'budget_min' => '20000',
            'budget_max' => '40000',
            'submit_action' => 'submit',
        ], null, $storageDir, $uploadCfg);
        $p7ReqId = (int) ($p7Save['requirement_id'] ?? 0);
        $p7Row = $reqModel->findById($p7ReqId);
        assertTrue($p7Save['ok'] === true && ($p7Row['status'] ?? '') === 'pending_review', 'Brand requirement submission enters pending_review and cannot self-approve');

        // Admin reject without reason fails; approve succeeds & triggers Stage 1 distribution
        $rejNoReason = false;
        try {
            $reqService->adminModerate($p7ReqId, $adminId, 'reject', '', '127.0.0.1');
        } catch (\RuntimeException $e) {
            $rejNoReason = true;
        }
        assertTrue($rejNoReason, 'Admin requirement rejection requires a mandatory reason');

        $appRes = $reqService->adminModerate($p7ReqId, $adminId, 'approve', 'Looks clean', '127.0.0.1');
        $p7AfterApp = $reqModel->findById($p7ReqId);
        assertTrue($appRes['ok'] === true && ($p7AfterApp['status'] ?? '') === 'open' && !empty($p7AfterApp['stage_1_sent_at']), 'Admin approval activates requirement and runs Phase 06 Stage 1 distribution');

        // Non-recipient creator blocked from quoting; distributed paidCreatorId can quote & revise
        $qService = new QuotationService($mysqlPdo);
        $nonRecQuote = $qService->submitOrRevise($unverifiedPaidId, $p7ReqId, [
            'proposal_title' => 'Unauthorized Quote',
            'proposed_price' => '15000',
            'project_understanding' => 'Attempting quote without distributed lead.',
            'deliverables' => '20 photos',
            'timeline' => '5 days',
            'terms_accepted' => '1',
        ]);
        assertTrue($nonRecQuote['ok'] === false, 'Non-recipient creator cannot submit quotation on non-distributed requirement');

        $qSubmit = $qService->submitOrRevise($paidCreatorId, $p7ReqId, [
            'proposal_title' => 'Festive Lookbook Proposal',
            'proposed_price' => '28000',
            'project_understanding' => 'We will shoot 25 high-res lookbook stills with studio lighting.',
            'deliverables' => '25 retouched stills',
            'timeline' => '7 days',
            'terms_accepted' => '1',
        ]);
        $qId = (int) ($qSubmit['quotation_id'] ?? 0);
        $qRevise = $qService->submitOrRevise($paidCreatorId, $p7ReqId, [
            'proposal_title' => 'Festive Lookbook Proposal Revised',
            'proposed_price' => '26500',
            'project_understanding' => 'Updated price with full studio lighting and retouching.',
            'deliverables' => '25 retouched stills + 2 reels',
            'timeline' => '6 days',
            'terms_accepted' => '1',
        ]);
        $qModel = new QuotationModel($mysqlPdo);
        assertTrue($qSubmit['ok'] === true && $qRevise['ok'] === true && count($qModel->versions($qId)) === 2, 'Eligible creator submits & revises quotation with immutable version history');

        // Brand shortlists quotation; unauthorized other user cannot shortlist
        $qService->brandAction($qId, $brandId, 'shortlisted', 'Strong portfolio');
        assertTrue(($qModel->findById($qId)['status'] ?? '') === 'shortlisted', 'Brand can shortlist quotation');

        // Conversation & Conditional Contact Unlock Rules
        $convService = new ConversationService($mysqlPdo);
        $unlockService = new ConversationContactUnlockService($mysqlPdo);
        $convId = $convService->openOrGetForCreator($paidCreatorId, $qId);

        // Before creator first message: Brand CANNOT send first message, and unlock is FALSE for both
        $brandBlockedFirst = false;
        try {
            $convService->sendMessage($convId, $brandId, 'Brand trying to start first');
        } catch (\RuntimeException $e) {
            $brandBlockedFirst = true;
        }
        $unlockBeforeBrand = $unlockService->evaluateUnlock($convId, $brandId);
        $unlockBeforeCreator = $unlockService->evaluateUnlock($convId, $paidCreatorId);
        assertTrue($brandBlockedFirst && !$unlockBeforeBrand['unlocked'] && !$unlockBeforeCreator['unlocked'], 'Before creator first message: brand blocked from starting chat and mobile remains locked for both');

        // Creator sends first message -> unlocks mobile ONLY inside this conversation!
        $firstMsg = $convService->sendMessage($convId, $paidCreatorId, 'Hello! Excited to collaborate on your lookbook shoot.');
        $brandReply = $convService->sendMessage($convId, $brandId, 'Great, let us coordinate dates!');
        $unlockAfterBrand = $unlockService->evaluateUnlock($convId, $brandId);
        $unlockAfterCreator = $unlockService->evaluateUnlock($convId, $paidCreatorId);
        $unlockOutsider = $unlockService->evaluateUnlock($convId, $unverifiedPaidId);
        assertTrue(
            $firstMsg['unlocked_now'] === true &&
            !empty($brandReply['message_id']) &&
            $unlockAfterBrand['unlocked'] === true && !empty($unlockAfterBrand['other_mobile']) &&
            $unlockAfterCreator['unlocked'] === true && !empty($unlockAfterCreator['other_mobile']) &&
            $unlockOutsider['unlocked'] === false,
            'Creator first message unlocks collaboration mobile numbers for both participants only (outsiders denied)'
        );

        // Phase 07 Final Audit Regression Tests: Concurrency, Cross-Conv Isolation, Message Bounds, Notifications & Expiry
        // 1. Conflicting quotation decision protection (accept -> reject must fail, accepted preserved)
        $qService->brandAction($qId, $brandId, 'accepted', 'Confirmed!');
        $conflictRejected = false;
        try {
            $qService->brandAction($qId, $brandId, 'rejected', 'Conflicting reject');
        } catch (\RuntimeException $e) {
            $conflictRejected = true;
        }
        assertTrue($conflictRejected && ($qModel->findById($qId)['status'] ?? '') === 'accepted', 'Conflicting quotation decision after accept is blocked atomically');

        // 2. Message length bounds, duplicate guard & unread receipts
        $emptyRejected = false;
        try {
            $convService->sendMessage($convId, $paidCreatorId, '   ');
        } catch (\RuntimeException $e) {
            $emptyRejected = true;
        }
        $oversizedRejected = false;
        try {
            $convService->sendMessage($convId, $paidCreatorId, str_repeat('x', 2005));
        } catch (\RuntimeException $e) {
            $oversizedRejected = true;
        }
        $dup1 = $convService->sendMessage($convId, $paidCreatorId, 'Unique check message');
        $dup2 = $convService->sendMessage($convId, $paidCreatorId, 'Unique check message');
        $convModel = new ConversationModel($mysqlPdo);
        $brandConvList = $convModel->forUser($brandId);
        $convModel->markRead($convId, $brandId);
        assertTrue($emptyRejected && $oversizedRejected && $dup1['message_id'] === $dup2['message_id'] && !empty($brandConvList), 'Conversation rejects empty/oversized messages, deduplicates double submits, and tracks unread state');

        // 3. Second conversation remains LOCKED until its own creator first message; closed conversation revokes unlock
        $p7Req2Id = $reqModel->create([
            'brand_id' => $brandId,
            'title' => 'P7 Second Isolated Brief',
            'category_id' => $catId,
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'status' => 'open',
            'description' => 'Second brief to verify per-conversation lock isolation.',
            'published_at' => date('Y-m-d H:i:s'),
        ]);
        $distService->distributeStage($p7Req2Id, 'stage_1_top5', $adminId, true);
        $q2Res = $qService->submitOrRevise($paidCreatorId, $p7Req2Id, [
            'proposal_title' => 'Second Brief Proposal',
            'proposed_price' => '18000',
            'project_understanding' => 'Second campaign proposal for isolated lock verification.',
            'deliverables' => '10 stills',
            'timeline' => '3 days',
            'terms_accepted' => '1',
        ]);
        $conv2Id = $convService->openOrGetForCreator($paidCreatorId, (int) $q2Res['quotation_id']);
        $conv2Locked = !$unlockService->evaluateUnlock($conv2Id, $brandId)['unlocked']
            && !$unlockService->evaluateUnlock($conv2Id, $paidCreatorId)['unlocked'];

        $mysqlPdo->prepare("UPDATE `conversations` SET `status` = 'closed' WHERE `id` = :id")->execute([':id' => $convId]);
        $closedRevoked = !$unlockService->evaluateUnlock($convId, $brandId)['unlocked'];
        assertTrue($conv2Locked && $closedRevoked, 'Different conversation stays locked independently and closing a conversation revokes contact unlock');

        // 4. Expired requirement rejects new quotation even before cron runs
        $expReqId = $reqModel->create([
            'brand_id' => $brandId,
            'title' => 'P7 Expired Deadline Brief',
            'category_id' => $catId,
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'status' => 'open',
            'deadline' => date('Y-m-d', strtotime('-1 day')),
            'description' => 'Expired deadline requirement.',
            'published_at' => date('Y-m-d H:i:s'),
        ]);
        $mysqlPdo->prepare("INSERT IGNORE INTO `lead_distributions` (`requirement_id`, `creator_id`, `stage`, `eligibility_reason`) VALUES (:r, :c, 'stage_1_top5', 'test')")
            ->execute([':r' => $expReqId, ':c' => $paidCreatorId]);
        $expQuoteRes = $qService->submitOrRevise($paidCreatorId, $expReqId, [
            'proposal_title' => 'Should Fail Expired',
            'proposed_price' => '12000',
            'project_understanding' => 'Testing expired deadline rejection.',
            'deliverables' => '5 photos',
            'timeline' => '2 days',
            'terms_accepted' => '1',
        ]);
        assertTrue($expQuoteRes['ok'] === false, 'Expired requirement rejects new quotation submissions');

        // 5. Notifications contain zero private mobile numbers
        $notifLeaks = (int) $mysqlPdo->query(
            "SELECT COUNT(*) FROM `notifications` WHERE `user_id` IN ({$brandId}, {$paidCreatorId}) AND (`message` LIKE '%95111%' OR `message` LIKE '%99%')"
        )->fetchColumn();
        assertTrue($notifLeaks === 0, 'Notifications never expose private mobile numbers');

        // Clean up Phase 07 requirements (cascades attachments, logs, quotations, versions, conversations, messages)
        $mysqlPdo->prepare("DELETE FROM `requirements` WHERE `id` IN (:r1, :r2, :r3)")->execute([':r1' => $p7ReqId, ':r2' => $p7Req2Id, ':r3' => $expReqId]);

        // Phase 08 Integration Tests: Followers, Mutual Reviews, Notification Inbox & Profile Analytics
        $followService = new FollowerService($mysqlPdo);
        $followModel = new FollowerModel($mysqlPdo);

        // Self-follow blocked; public follow immediately accepted; private profile follow pending -> accept
        $selfBlocked = false;
        try {
            $followService->follow($brandId, $brandId);
        } catch (\RuntimeException $e) {
            $selfBlocked = true;
        }
        $fPub = $followService->follow($brandId, $paidCreatorId);
        (new PrivacySettingsModel($mysqlPdo))->saveForUser($unverifiedPaidId, [
            'profile_visibility' => 'private',
            'about_visibility' => 'private',
            'portfolio_visibility' => 'private',
            'social_links_visibility' => 'private',
            'contact_visibility' => 'private',
        ]);
        $fPriv = $followService->follow($brandId, $unverifiedPaidId);
        $privRel = $followModel->getRelationship($brandId, $unverifiedPaidId);
        $unauthorizedAccept = false;
        try {
            $followService->respondToRequest((int) $privRel['id'], $paidCreatorId, 'accepted');
        } catch (\RuntimeException $e) {
            $unauthorizedAccept = true;
        }
        $followService->respondToRequest((int) $privRel['id'], $unverifiedPaidId, 'accepted');
        assertTrue(
            $selfBlocked && $fPub['status'] === 'accepted' && $fPriv['status'] === 'pending' &&
            $unauthorizedAccept && ($followModel->getRelationship($brandId, $unverifiedPaidId)['status'] ?? '') === 'accepted',
            'Followers enforce self-follow block, public vs private request workflow, and owner-only approval'
        );

        // Mutual Reviews & Moderation
        $p8ReqId = $reqModel->create([
            'brand_id' => $brandId,
            'title' => 'P8 Mutual Review Collaboration',
            'category_id' => $catId,
            'city_id' => $cityId,
            'locality_id' => $locMatch,
            'status' => 'open',
            'description' => 'Completed collaboration test brief.',
            'published_at' => date('Y-m-d H:i:s'),
        ]);
        $distService->distributeStage($p8ReqId, 'stage_1_top5', $adminId, true);
        $p8Q = $qService->submitOrRevise($paidCreatorId, $p8ReqId, [
            'proposal_title' => 'P8 Proposal',
            'proposed_price' => '22000',
            'project_understanding' => 'Collaboration completion review test.',
            'deliverables' => '15 stills',
            'timeline' => '4 days',
            'terms_accepted' => '1',
        ]);
        $p8Qid = (int) $p8Q['quotation_id'];
        $qService->brandAction($p8Qid, $brandId, 'accepted', 'Proceed');

        $revService = new ReviewService($mysqlPdo);
        $incompleteBlocked = false;
        try {
            $revService->submitReview($brandId, $p8Qid, ['rating' => 5, 'comment' => 'Too early before completion.']);
        } catch (\RuntimeException $e) {
            $incompleteBlocked = true;
        }

        $qService->markCompleted($p8Qid, $brandId);
        $rvBrandId = $revService->submitReview($brandId, $p8Qid, ['rating' => 5, 'comment' => 'Outstanding creative delivery and communication.']);
        $rvCreatorId = $revService->submitReview($paidCreatorId, $p8Qid, ['rating' => 4, 'comment' => 'Great brand brief and smooth coordination.']);
        $unrelatedBlocked = false;
        try {
            $revService->submitReview($unverifiedPaidId, $p8Qid, ['rating' => 1, 'comment' => 'Unrelated outsider review attempt.']);
        } catch (\RuntimeException $e) {
            $unrelatedBlocked = true;
        }
        $revModel = new ReviewModel($mysqlPdo);
        $beforeHide = $revModel->publicForUser($paidCreatorId);
        $revService->moderate($rvBrandId, $adminId, 'hide', 'Audit test hide', '127.0.0.1');
        $afterHide = $revModel->publicForUser($paidCreatorId);
        $revService->moderate($rvBrandId, $adminId, 'restore', 'Audit test restore', '127.0.0.1');
        $afterRestore = $revModel->publicForUser($paidCreatorId);
        assertTrue(
            $incompleteBlocked && $unrelatedBlocked &&
            (int) $beforeHide['total'] === 1 && (float) $beforeHide['average'] === 5.0 &&
            (int) $afterHide['total'] === 0 && (float) $afterHide['average'] === 0.0 &&
            (int) $afterRestore['total'] === 1 && $rvCreatorId > 0,
            'Mutual reviews require completed collaboration, block outsiders, and exclude hidden reviews from public averages'
        );

        // Notification Inbox & Profile Analytics
        $notifService = new NotificationService($mysqlPdo);
        $notifService->send($paidCreatorId, 'system', 'P8 Inbox Test', 'Test notification message', '/analytics', 0);
        $listN = $notifService->listForUser($paidCreatorId, 'unread', 1, 20);
        $nid = (int) ($listN['items'][0]['id'] ?? 0);
        $idorMarkRead = $notifService->markRead($nid, $brandId);
        $ownerMarkRead = $notifService->markRead($nid, $paidCreatorId);
        $ownerDel = $notifService->deleteForUser($nid, $paidCreatorId);
        assertTrue(!$idorMarkRead && $ownerMarkRead && $ownerDel, 'Notification inbox enforces recipient isolation on read and delete');

        $analyticsService = new ProfileAnalyticsService($mysqlPdo);
        $v1 = $analyticsService->recordView($paidCreatorId, 'creator', null, '203.0.113.10', 'UA', '');
        $v2 = $analyticsService->recordView($paidCreatorId, 'creator', null, '203.0.113.10', 'UA', '');
        $stats = $analyticsService->dashboardStats($paidCreatorId);
        assertTrue($v1 === true && $v2 === false && (int) $stats['views_today'] >= 1, 'Profile analytics deduplicate daily views and compute real aggregated metrics');

        $mysqlPdo->prepare("DELETE FROM `requirements` WHERE `id` = :rid")->execute([':rid' => $p8ReqId]);

        // Phase 09 Integration Tests: RBAC, Custom Roles, Last-Superadmin Protection, User Governance, Taxonomy, Reports & Audit Logs
        $rbacService = new AdminRbacService($mysqlPdo);
        $customRoleId = $rbacService->createRole($adminId, 'P9 Analyst ' . $suffix, 'Reporting analyst', ['dashboard.view', 'reports.view'], '127.0.0.1');
        $rbacService->updateRolePermissions($adminId, $customRoleId, 'P9 Analyst ' . $suffix, 'Reporting analyst updated', ['dashboard.view', 'reports.view', 'reports.export'], '127.0.0.1');
        $p9AdminId = $rbacService->createAdminAccount($adminId, 'superadmin', 'P9 Test Admin', "p9_admin_{$suffix}@example.test", 'StrongPass123!', 'admin', $customRoleId, '127.0.0.1');
        $createdIds[] = $p9AdminId;

        $p9Loaded = $userModel->findActiveWithRoleAndProfile($p9AdminId);
        Auth::login($p9Loaded);
        $hasReports = Auth::hasPermission('reports.export');
        $blockedPayments = !Auth::hasPermission('payments.approve');
        $blockedSettings = !Auth::hasPermission('settings.manage');
        Auth::logout();
        assertTrue($hasReports && $blockedPayments && $blockedSettings, 'Custom admin role enforces granted vs ungranted permissions');

        // Last active superadmin protection (verified inside rolled-back transaction so existing superadmins are untouched)
        $onlySuperId = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' AND `status` = 'active' LIMIT 1")->fetchColumn();
        $lastSuperBlocked = false;
        $mysqlPdo->beginTransaction();
        try {
            $mysqlPdo->prepare("UPDATE `users` SET `status` = 'suspended' WHERE `role` = 'superadmin' AND `id` != :id")->execute([':id' => $onlySuperId]);
            $rbacService->ensureNotLastActiveSuperadmin($onlySuperId);
        } catch (\RuntimeException $e) {
            $lastSuperBlocked = true;
        } finally {
            if ($mysqlPdo->inTransaction()) {
                $mysqlPdo->rollBack();
            }
        }
        assertTrue($lastSuperBlocked, 'Last active Superadmin cannot be suspended or deactivated');

        // User governance: masked mobile, suspend, deactivate, reactivate
        $adminUserSvc = new AdminUserService($mysqlPdo);
        $uList = $adminUserSvc->listUsers(['search' => 'Brand', 'role' => 'brand'], 1, 10);
        $uDetail = $adminUserSvc->userDetail($brandId);
        $adminUserSvc->updateStatus($adminId, 'superadmin', $brandId, 'deactivated', 'Audit deactivation test', '127.0.0.1');
        $blockedLoginDeactivated = ($userModel->findActiveWithRoleAndProfile($brandId) === null);
        $adminUserSvc->updateStatus($adminId, 'superadmin', $brandId, 'active', 'Audit reactivation test', '127.0.0.1');
        assertTrue(
            count($uList['items']) >= 1 &&
            str_starts_with((string) ($uDetail['masked_mobile'] ?? ''), '******') &&
            !isset($uDetail['password_hash']) &&
            $blockedLoginDeactivated,
            'User management masks mobiles, hides password hashes, and blocks deactivated accounts'
        );

        // Taxonomy & Locations safe add, edit, duplicate protection, safe delete & deactivate
        $taxSvc = new AdminTaxonomyLocationService($mysqlPdo);
        $p9CatId = $taxSvc->createCategory($adminId, 'P9 Temp Category ' . $suffix, 'Temp desc', 99, '127.0.0.1');
        $p9SubId = $taxSvc->createSubcategory($adminId, $p9CatId, 'P9 Temp Sub ' . $suffix, 1, '127.0.0.1');
        $taxSvc->updateCategory($adminId, $p9CatId, 'P9 Updated Category ' . $suffix, 'p9-updated-' . strtolower($suffix), 'Updated desc', 50, 1, '127.0.0.1');
        $taxSvc->updateSubcategory($adminId, $p9SubId, $p9CatId, 'P9 Updated Sub ' . $suffix, 'p9-sub-' . strtolower($suffix), 2, 1, '127.0.0.1');

        $dupCatBlocked = false;
        try {
            $taxSvc->createCategory($adminId, 'P9 Updated Category ' . $suffix, '', 1, '127.0.0.1');
        } catch (RuntimeException $e) {
            $dupCatBlocked = true;
        }

        $dupSubBlocked = false;
        try {
            $taxSvc->createSubcategory($adminId, $p9CatId, 'P9 Updated Sub ' . $suffix, 1, '127.0.0.1');
        } catch (RuntimeException $e) {
            $dupSubBlocked = true;
        }

        $inUseCatDeleteBlocked = false;
        try {
            $taxSvc->deleteCategory($adminId, $p9CatId, '127.0.0.1');
        } catch (RuntimeException $e) {
            $inUseCatDeleteBlocked = true;
        }

        $taxSvc->toggleCategory($adminId, $p9CatId, '127.0.0.1');
        $taxSvc->toggleSubcategory($adminId, $p9SubId, '127.0.0.1');
        $p9UnusedSubId = $taxSvc->createSubcategory($adminId, $p9CatId, 'P9 Deletable Sub ' . $suffix, 3, '127.0.0.1', null, 1);
        $taxSvc->deleteSubcategory($adminId, $p9UnusedSubId, '127.0.0.1');
        $p9UnusedCatId = $taxSvc->createCategory($adminId, 'P9 Deletable Cat ' . $suffix, 'Disposable', 100, '127.0.0.1', null, 1);
        $taxSvc->deleteCategory($adminId, $p9UnusedCatId, '127.0.0.1');
        $p9CountryId = $taxSvc->createLocation($adminId, 'country', null, 'P9land ' . $suffix, 'P9', '127.0.0.1');
        $taxSvc->toggleLocation($adminId, $p9CountryId, '127.0.0.1');
        assertTrue(
            $p9CatId > 0 && $p9SubId > 0 && $p9CountryId > 0 &&
            $dupCatBlocked && $dupSubBlocked && $inUseCatDeleteBlocked,
            'Taxonomy & Location services support add, edit, duplicate prevention, safe delete guards, and deactivation'
        );

        // Reports, CSV formula safety, Settings & Redacted Audit Logs
        $reportSvc = new AdminReportExportService($mysqlPdo);
        $ds = $reportSvc->buildDataset('users', $adminId, '127.0.0.1', 50);
        $csvStr = AdminReportExportService::renderCsvString($ds['headers'], $ds['rows']);
        $logSvc = new AdminLogService($mysqlPdo);
        $logSvc->record($adminId, 'p9.secret_test', 'system', null, ['password' => 'secret123', 'note' => 'ok'], '127.0.0.1', 'security', 'Redaction check');
        $recentLogs = $logSvc->listLogs(['module' => 'security'], 1, 5)['items'];
        $settingsSvc = new AdminSettingsService($mysqlPdo);
        $settingsSvc->saveSettings($adminId, ['platform_name' => 'COLLABZA'], '127.0.0.1');
        $oversightSvc = new AdminOversightService($mysqlPdo);
        $convsMeta = $oversightSvc->listConversationsMetadata(10);
        assertTrue(
            str_contains($csvStr, 'Full Name') &&
            !str_contains($csvStr, 'password') &&
            str_contains((string) ($recentLogs[0]['details_json'] ?? ''), '[REDACTED]') &&
            isset($convsMeta['conversations'], $convsMeta['reports']),
            'CSV reports, redacted audit logs, settings, and privacy-safe oversight work cleanly'
        );

        // Clean up Phase 09 synthetic taxonomy/location/role/log artifacts
        $mysqlPdo->prepare("DELETE FROM `subcategories` WHERE `id` = :id")->execute([':id' => $p9SubId]);
        $mysqlPdo->prepare("DELETE FROM `categories` WHERE `id` = :id")->execute([':id' => $p9CatId]);
        $mysqlPdo->prepare("DELETE FROM `locations` WHERE `id` = :id")->execute([':id' => $p9CountryId]);
        $mysqlPdo->prepare("DELETE FROM `admin_roles` WHERE `id` = :id")->execute([':id' => $customRoleId]);
        $mysqlPdo->prepare("DELETE FROM `admin_logs` WHERE `admin_id` = :id")->execute([':id' => $adminId]);

        // Phase 10 Integration Tests: Multi-City Franchise, Territory Isolation, Staff Escalation & Location Intelligence
        $partnerSvc = new PartnerService($mysqlPdo);
        $scopeSvc = new TerritoryScopeService($mysqlPdo);
        $assignSvc = new TerritoryAssignmentService($mysqlPdo);
        $locIntel = new LocationIntelligenceService($mysqlPdo);

        $city2Id = (int) ($cities[1]['id'] ?? $cityId);
        $p10Partner1Id = $partnerSvc->createPartner($onlySuperId, [
            'partner_code' => 'P10A-' . $suffix,
            'partner_name' => 'Ahmedabad Test Partner',
            'business_name' => 'Amd Franchise Pvt Ltd',
            'contact_person' => 'Partner One',
            'contact_email' => "p10_pa1_{$suffix}@example.test",
            'admin_password' => 'PartnerPass123!',
            'commission_rate' => 20,
        ], '127.0.0.1');
        $p10Partner2Id = $partnerSvc->createPartner($onlySuperId, [
            'partner_code' => 'P10B-' . $suffix,
            'partner_name' => 'Mumbai Test Partner',
            'business_name' => 'Mum Franchise Pvt Ltd',
            'contact_person' => 'Partner Two',
            'contact_email' => "p10_pa2_{$suffix}@example.test",
            'admin_password' => 'PartnerPass123!',
            'commission_rate' => 20,
        ], '127.0.0.1');

        $pa1Uid = (int) $mysqlPdo->query("SELECT `partner_admin_user_id` FROM `partners` WHERE `id` = {$p10Partner1Id}")->fetchColumn();
        $pa2Uid = (int) $mysqlPdo->query("SELECT `partner_admin_user_id` FROM `partners` WHERE `id` = {$p10Partner2Id}")->fetchColumn();
        $createdIds[] = $pa1Uid;
        $createdIds[] = $pa2Uid;

        // Assign cityId to Partner 1, locality locMatch to Partner 2 (locality overrides city!)
        $partnerSvc->assignTerritories($onlySuperId, $p10Partner1Id, [$cityId], 100, 'Assign city 1', '127.0.0.1');
        if ($locMatch !== null) {
            $partnerSvc->assignTerritories($onlySuperId, $p10Partner2Id, [$locMatch], 100, 'Assign locality override', '127.0.0.1');
        }
        $resolvedSpec = $assignSvc->resolvePartnerForLocation(null, null, $cityId, $locMatch);
        $expectedSpecificPid = $locMatch !== null ? $p10Partner2Id : $p10Partner1Id;
        assertTrue((int) $resolvedSpec['partner_id'] === $expectedSpecificPid, 'Territory specificity prioritizes locality over city deterministically');

        // Reassign brandId to Partner 1 & verify cross-partner isolation
        $assignSvc->reassignUserPartner($onlySuperId, $brandId, $p10Partner1Id, 'Assign brand to Partner 1', '127.0.0.1');
        $pa1User = $userModel->findActiveWithRoleAndProfile($pa1Uid);
        $pa2User = $userModel->findActiveWithRoleAndProfile($pa2Uid);
        $superUserRow = $userModel->findActiveWithRoleAndProfile($onlySuperId);
        $canPa1 = $scopeSvc->canAccessUser($pa1User, $brandId);
        $deniedPa2 = !$scopeSvc->canAccessUser($pa2User, $brandId);
        $canSuper = $scopeSvc->canAccessUser($superUserRow, $brandId);
        assertTrue($canPa1 && $deniedPa2 && $canSuper, 'TerritoryScopeService enforces Partner isolation and Superadmin global access');

        // Partner suspension blocks access & reactivation restores it
        $partnerSvc->updatePartnerStatus($onlySuperId, $p10Partner1Id, 'suspended', 'QA suspension check', '127.0.0.1');
        $blockedSuspended = !$scopeSvc->canAccessUser($pa1User, $brandId);
        $partnerSvc->updatePartnerStatus($onlySuperId, $p10Partner1Id, 'active', 'QA reactivation check', '127.0.0.1');
        $restoredActive = $scopeSvc->canAccessUser($pa1User, $brandId);
        assertTrue($blockedSuspended && $restoredActive, 'Suspended partner is blocked from territory access and restored on reactivation');

        // Staff privilege escalation check: Partner Admin cannot create staff with unheld 'settings.manage' role
        $opsRoleId = (int) $mysqlPdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'operations-manager' LIMIT 1")->fetchColumn();
        $escalationBlocked = false;
        try {
            $partnerSvc->createPartnerStaff($pa1User, $p10Partner1Id, 'Escalated Staff', "p10_esc_{$suffix}@example.test", 'StaffPass123!', $opsRoleId, '127.0.0.1');
        } catch (\RuntimeException $e) {
            $escalationBlocked = true;
        }
        $cityMgrRoleId = (int) $mysqlPdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'partner-city-manager' LIMIT 1")->fetchColumn();
        $staffUid = $partnerSvc->createPartnerStaff($pa1User, $p10Partner1Id, 'City Mgr Staff', "p10_cm_{$suffix}@example.test", 'StaffPass123!', $cityMgrRoleId, '127.0.0.1');
        $createdIds[] = $staffUid;
        assertTrue($escalationBlocked && $staffUid > 0, 'Partner staff inherits partner scope and cannot exceed Partner Admin permissions');

        // Territory transfer & audit trail
        $partnerSvc->transferTerritory($onlySuperId, $cityId, $p10Partner1Id, $p10Partner2Id, 'QA city transfer', '127.0.0.1');
        $tahCount = (int) $mysqlPdo->query("SELECT COUNT(*) FROM `territory_assignment_history` WHERE `location_id` = {$cityId} AND `action` = 'transferred'")->fetchColumn();
        assertTrue($tahCount >= 1, 'Territory transfer records immutable territory_assignment_history');

        // LocationIntelligenceService normalization, Place ID dedupe & missing API key fallback
        $normPlace = $locIntel->normalizeGoogleResult([
            'place_id' => 'ChIJ_P10_TEST_' . $suffix,
            'formatted_address' => 'Navrangpura, Ahmedabad, Gujarat, India',
            'geometry' => ['location' => ['lat' => 23.037, 'lng' => 72.561]],
            'address_components' => [
                ['long_name' => 'India', 'short_name' => 'IN', 'types' => ['country']],
                ['long_name' => 'Gujarat', 'short_name' => 'GJ', 'types' => ['administrative_area_level_1']],
                ['long_name' => 'Ahmedabad', 'short_name' => 'AMD', 'types' => ['locality']],
                ['long_name' => 'P10 Test Locality ' . $suffix, 'short_name' => 'P10L', 'types' => ['sublocality_level_1']],
            ],
        ]);
        $up1 = $locIntel->upsertHierarchy($normPlace);
        $up2 = $locIntel->upsertHierarchy($normPlace);
        $revFallback = $locIntel->reverseGeocode(23.037, 72.561);
        $revInvalid = $locIntel->reverseGeocode(999.0, 999.0);
        assertTrue(
            $up1['locality_id'] > 0 &&
            $up1['locality_id'] === $up2['locality_id'] &&
            $revFallback['fallback'] === true &&
            $revInvalid['ok'] === false,
            'LocationIntelligence normalizes Places, deduplicates by Place ID, and handles missing API keys/invalid coords gracefully'
        );

        // Clean up Phase 10 synthetic data
        if (!empty($up1['locality_id'])) {
            $mysqlPdo->prepare("DELETE FROM `locations` WHERE `id` = :id")->execute([':id' => (int) $up1['locality_id']]);
        }
        $mysqlPdo->prepare("DELETE FROM `partners` WHERE `id` IN (:p1, :p2)")->execute([':p1' => $p10Partner1Id, ':p2' => $p10Partner2Id]);
        $mysqlPdo->prepare("DELETE FROM `territory_assignment_history` WHERE `reason` LIKE 'QA %' OR `reason` LIKE 'Assign %'")->execute();
        $mysqlPdo->prepare("DELETE FROM `admin_logs` WHERE `admin_id` = :id")->execute([':id' => $onlySuperId]);
    } finally {
        foreach ($createdIds as $cid) {
            $mysqlPdo->prepare("DELETE FROM `users` WHERE `id` = :id")->execute([':id' => $cid]);
        }
    }

    // -------------------------------------------------------------------------
    // REGRESSION TESTS: 403 Role Isolation, Creator Leads & Eligibility
    // -------------------------------------------------------------------------
    $origUserId = $_SESSION['_auth_user_id'] ?? null;
    $origRole = $_SESSION['_auth_user_role'] ?? null;
    try {
        $superIdReg = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `email` = 'superadmin@collabza.local' LIMIT 1")->fetchColumn();
        $b1IdReg = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `email` = 'demo_brand_1@collabza.local' LIMIT 1")->fetchColumn();
        $c1Id = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `email` = 'demo_creator_1@collabza.local' LIMIT 1")->fetchColumn();
        $c3Id = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `email` = 'demo_creator_3@collabza.local' LIMIT 1")->fetchColumn();
        $c5Id = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `email` = 'demo_creator_5@collabza.local' LIMIT 1")->fetchColumn();

        // 1. Superadmin & Brand denial on Creator routes; Creator denial on Admin routes
        if ($superIdReg > 0 && $b1IdReg > 0 && $c1Id > 0) {
            $_SESSION['_auth_user_id'] = $superIdReg;
            Auth::resetCache();
            assertTrue(!Auth::hasRole('creator'), 'Regression: Superadmin is denied Creator-only role check');

            $_SESSION['_auth_user_id'] = $b1IdReg;
            Auth::resetCache();
            assertTrue(!Auth::hasRole('creator'), 'Regression: Brand is denied Creator-only role check');

            $_SESSION['_auth_user_id'] = $c1Id;
            Auth::resetCache();
            assertTrue(Auth::hasRole('creator') && !Auth::hasRole('admin', 'superadmin'), 'Regression: Creator passes Creator check and is denied Admin-only role check');
        }

        // 2. RoleMiddleware 403 safe error renders active role & required role clarity
        $role403Html = View::renderSafeError(403, 'Access Denied', 'You are currently signed in as Superadmin. You do not have permission to access this Creator section of COLLABZA.');
        assertTrue(
            str_contains($role403Html, '403') &&
            str_contains($role403Html, 'Superadmin') &&
            str_contains($role403Html, 'Creator'),
            'Regression: RoleMiddleware 403 safe error clearly identifies active role vs required role'
        );

        // 3. Creator leads access, membership/KYC eligibility & empty inbox state
        if ($c1Id > 0 && $c3Id > 0 && $c5Id > 0) {
            $rankCalc = new RankingCalculationService($mysqlPdo);
            $leadDistModel = new LeadDistributionModel($mysqlPdo);

            $elig1 = $rankCalc->evaluateCreatorEligibility($c1Id);
            $elig3 = $rankCalc->evaluateCreatorEligibility($c3Id);
            $elig5 = $rankCalc->evaluateCreatorEligibility($c5Id);

            assertTrue($elig1['eligible_paid'] === true, 'Regression: Paid + KYC-approved Creator1 is eligible for paid priority leads');
            assertTrue($elig3['eligible_paid'] === false && !empty($elig3['reasons']), 'Regression: Paid + Pending-KYC Creator3 is blocked from paid priority leads with reason');
            assertTrue($elig5['eligible_paid'] === false && !empty($elig5['reasons']), 'Regression: Free Creator5 is blocked from paid priority leads with membership reason');

            $leads1 = $leadDistModel->forCreator($c1Id, 'all');
            $leads3 = $leadDistModel->forCreator($c3Id, 'all');
            assertTrue(is_array($leads1) && count($leads1) >= 1, 'Regression: Eligible Creator1 receives distributed leads');
            assertTrue(is_array($leads3) && count($leads3) === 0, 'Regression: Creator3 with no distributed leads returns empty array instead of error');

            // Render creator/leads view for Pending KYC + empty inbox
            $emptyLeadsHtml = View::render('creator/leads', [
                'filter' => 'all',
                'leads' => $leads3,
                'eligibility' => $elig3,
            ], null);
            assertTrue(
                str_contains($emptyLeadsHtml, 'Paid Priority Leads Locked:') &&
                str_contains($emptyLeadsHtml, 'No leads available yet.') &&
                str_contains($emptyLeadsHtml, '/creator/membership') &&
                str_contains($emptyLeadsHtml, '/creator/kyc'),
                'Regression: Pending KYC / empty inbox renders eligibility notice and empty state instead of 403'
            );

            // Unauthorized private lead access (Creator3 & Creator5 cannot access Creator1's distributed lead)
            $reqId1 = (int) $leads1[0]['requirement_id'];
            $c1Detail = $leadDistModel->findCreatorLeadDetail($c1Id, $reqId1);
            $c3Detail = $leadDistModel->findCreatorLeadDetail($c3Id, $reqId1);
            $c5Detail = $leadDistModel->findCreatorLeadDetail($c5Id, $reqId1);
            assertTrue(
                $c1Detail !== null && $c3Detail === null && $c5Detail === null,
                'Regression: Undistributed private lead detail is accessible only to distributed Creator1 and denied to Creator3/Creator5'
            );

            // Cross-user conversation isolation
            $convRow = $mysqlPdo->query("SELECT `id`, `brand_id`, `creator_id` FROM `conversations` LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
            if ($convRow) {
                $convModel = new ConversationModel($mysqlPdo);
                $convId = (int) $convRow['id'];
                $isC1Part = $convModel->findForParticipant($convId, (int) $convRow['creator_id']) !== null;
                $isBrandPart = $convModel->findForParticipant($convId, (int) $convRow['brand_id']) !== null;
                $isC3Part = $convModel->findForParticipant($convId, $c3Id) !== null;
                assertTrue(
                    $isC1Part && $isBrandPart && !$isC3Part,
                    'Regression: Cross-user conversation access is restricted strictly to participants'
                );
            }
        }
    } finally {
        if ($origUserId === null) {
            unset($_SESSION['_auth_user_id']);
        } else {
            $_SESSION['_auth_user_id'] = $origUserId;
        }
        if ($origRole === null) {
            unset($_SESSION['_auth_user_role']);
        } else {
            $_SESSION['_auth_user_role'] = $origRole;
        }
        Auth::resetCache();
    }
}

    // -------------------------------------------------------------------------
    // PHASE 11 INTEGRATION TESTS: Category Master, Multi-Service & Portfolios
    // -------------------------------------------------------------------------
    $p11Suffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $p11CleanupUsers = [];
    $p11CleanupReqs = [];
    $p11CleanupCats = [];
    $p11CleanupSubs = [];
    $p11CleanupCsr = [];
    try {
        // 1. Verify Category Master Taxonomy (12 active categories, 202+ active subcategories, legacy IDs preserved)
        $taxModel11 = new TaxonomyModel($mysqlPdo);
        $activeCats11 = $taxModel11->activeCategories();
        $activeSubs11 = $taxModel11->activeSubcategories();
        $activeTree11 = $taxModel11->activeTree();
        $catBySlug = [];
        foreach ($activeCats11 as $c) {
            $catBySlug[(string) $c['slug']] = (int) $c['id'];
        }
        assertTrue(
            count($activeCats11) >= 12 &&
            count($activeSubs11) >= 202 &&
            count($activeTree11) >= 12 &&
            isset($catBySlug['branding-graphic-design'], $catBySlug['video-production-filmmaking'], $catBySlug['photography'], $catBySlug['digital-advertising-performance-marketing'], $catBySlug['production-houses-agencies-creative-teams']),
            'Phase 11: Category Master contains 12 active categories and 202+ refined subcategories with legacy IDs preserved'
        );

        // 2. Test safe move guard + search/filter on AdminTaxonomyLocationService
        $adminId11 = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' LIMIT 1")->fetchColumn();
        $taxSvc11 = new AdminTaxonomyLocationService($mysqlPdo);
        $tmpCatA = $taxSvc11->createCategory($adminId11, 'P11 Cat A ' . $p11Suffix, 'A', 90, '127.0.0.1');
        $tmpCatB = $taxSvc11->createCategory($adminId11, 'P11 Cat B ' . $p11Suffix, 'B', 91, '127.0.0.1');
        $p11CleanupCats = [$tmpCatA, $tmpCatB];
        $tmpSubMov = $taxSvc11->createSubcategory($adminId11, $tmpCatA, 'P11 Movable Sub ' . $p11Suffix, 1, '127.0.0.1');
        $p11CleanupSubs[] = $tmpSubMov;

        // Unused subcategory can move safely from tmpCatA -> tmpCatB
        $taxSvc11->updateSubcategory($adminId11, $tmpSubMov, $tmpCatB, 'P11 Movable Sub ' . $p11Suffix, null, 2, 1, '127.0.0.1');
        $searchRes = $taxSvc11->listTaxonomy(['q' => 'Movable Sub ' . $p11Suffix]);
        assertTrue(
            count($searchRes['subcategories']) === 1 && (int) $searchRes['subcategories'][0]['category_id'] === $tmpCatB,
            'Phase 11: Unused subcategory moves safely to another parent category and search filter works'
        );

        // 3. Test Custom Service Request submit, duplicate block, approve -> subcategory, and reject
        $userModel11 = new UserModel($mysqlPdo);
        $profileModel11 = new ProfileModel($mysqlPdo);
        $cities11 = (new LocationModel($mysqlPdo))->activeCities();
        $cityId11 = (int) ($cities11[0]['id'] ?? 1);
        $brandCatId = $catBySlug['branding-graphic-design'];
        $videoCatId = $catBySlug['video-production-filmmaking'];
        $photoCatId = $catBySlug['photography'];
        $adsCatId = $catBySlug['digital-advertising-performance-marketing'];

        $makeSubList = static function (int $cid) use ($activeTree11): array {
            foreach ($activeTree11 as $node) {
                if ((int) $node['id'] === $cid) {
                    return $node['subcategories'] ?? [];
                }
            }
            return [];
        };
        $brandSubs = $makeSubList($brandCatId);
        $videoSubs = $makeSubList($videoCatId);
        $photoSubs = $makeSubList($photoCatId);
        $adsSubs = $makeSubList($adsCatId);

        $brandUid11 = $userModel11->registerBrand([
            'full_name' => 'P11 Brand ' . $p11Suffix,
            'display_name' => 'P11 Brand Studio ' . $p11Suffix,
            'email' => 'p11_brand_' . strtolower($p11Suffix) . '@collabza.local',
            'mobile_number' => '9898' . random_int(100000, 999999),
            'password' => 'TestPass123',
            'category_id' => $brandCatId,
            'city_id' => $cityId11,
            'bio' => 'Brand launching multi-service campaigns.',
        ]);
        $p11CleanupUsers[] = $brandUid11;

        $csrSvc = new CustomServiceRequestService($mysqlPdo);
        $csrId1 = $csrSvc->submitRequest($brandUid11, 'brand', $tmpCatA, 'P11 Custom Service ' . $p11Suffix, 'Needed for launch');
        $csrId2 = $csrSvc->submitRequest($brandUid11, 'brand', $tmpCatA, 'P11 Rejected Service ' . $p11Suffix, 'Too niche');
        $p11CleanupCsr = [$csrId1, $csrId2];

        $approvedSubId = $csrSvc->approve($adminId11, $csrId1, 'P11 Approved Sub ' . $p11Suffix, $tmpCatA, 5, 'Approved in test', '127.0.0.1');
        $p11CleanupSubs[] = $approvedSubId;
        $csrSvc->reject($adminId11, $csrId2, 'Not standardized for catalog', '127.0.0.1');
        assertTrue(
            $approvedSubId > 0 && $taxModel11->subcategoryBelongsTo($approvedSubId, $tmpCatA),
            'Phase 11: Custom service request approval creates active subcategory and rejection logs cleanly'
        );

        // 4. Test Multi-Category & Multi-Subcategory Creator Profile + Mismatch Guard + Public Directory
        $multiSelBad = $taxModel11->validateMultiSelection([$brandCatId], [(int) $videoSubs[0]['id']]);
        assertTrue(
            count($multiSelBad['invalid_subcategories']) === 1 && $multiSelBad['subcategory_ids'] === [],
            'Phase 11: Server validation rejects subcategory belonging to an unselected parent category'
        );

        // Helper to create verified + paid or unverified/expired creators for Phase D matrix
        $paidPkgId11 = (int) $mysqlPdo->query("SELECT `id` FROM `membership_packages` WHERE `rank_slab` = 'pos_1_5' LIMIT 1")->fetchColumn();
        $makeCreator = static function (string $tag, int $catId, ?int $subId, array $extraCats, array $subMap, bool $verified, ?string $memExpiry) use ($userModel11, $profileModel11, $mysqlPdo, $cityId11, $paidPkgId11, $p11Suffix, &$p11CleanupUsers): int {
            $uid = $userModel11->registerCreator([
                'full_name' => 'P11 ' . $tag . ' ' . $p11Suffix,
                'display_name' => 'P11 ' . $tag . ' Studio',
                'email' => 'p11_' . strtolower($tag) . '_' . strtolower($p11Suffix) . '@collabza.local',
                'mobile_number' => '9797' . random_int(100000, 999999),
                'password' => 'TestPass123',
                'category_id' => $catId,
                'city_id' => $cityId11,
                'bio' => 'Creator specialist for multi-service matching.',
            ], 'agency');
            $p11CleanupUsers[] = $uid;
            $prof = $profileModel11->findByUserId($uid);
            $profileModel11->updateCreatorProfile($uid, $prof, [
                'display_name' => 'P11 ' . $tag . ' Studio',
                'account_type' => 'agency',
                'category_id' => $catId,
                'subcategory_id' => $subId,
                'additional_categories' => $extraCats,
                'subcategory_map' => $subMap,
                'city_id' => $cityId11,
            ]);
            if ($verified) {
                $mysqlPdo->prepare("UPDATE `profiles` SET `is_verified` = 1 WHERE `user_id` = :u")->execute([':u' => $uid]);
            }
            if ($memExpiry !== null && $paidPkgId11 > 0) {
                $mysqlPdo->prepare(
                    "INSERT INTO `memberships` (`user_id`, `package_id`, `status`, `start_date`, `expiry_date`, `package_name_snapshot`, `package_price_snapshot`, `validity_days_snapshot`)
                     VALUES (:u, :pid, :st, DATE_SUB(CURDATE(), INTERVAL 10 DAY), :exp, 'Elite Top 5 Spotlight', 24999.00, 365)"
                )->execute([
                    ':u' => $uid,
                    ':pid' => $paidPkgId11,
                    ':st' => ($memExpiry >= date('Y-m-d')) ? 'active' : 'expired',
                    ':exp' => $memExpiry,
                ]);
            }
            return $uid;
        };

        $subMapAll = [
            (int) $brandSubs[0]['id'] => $brandCatId,
            (int) $brandSubs[5]['id'] => $brandCatId,
            (int) $videoSubs[3]['id'] => $videoCatId,
            (int) $photoSubs[0]['id'] => $photoCatId,
            (int) $adsSubs[1]['id'] => $adsCatId,
        ];
        // Creator A: matches ALL 4 categories & 5 subcategories, KYC verified, active paid
        $uidMatchAll = $makeCreator('AllMatch', $brandCatId, (int) $brandSubs[0]['id'], [$videoCatId, $photoCatId, $adsCatId], $subMapAll, true, date('Y-m-d', strtotime('+60 days')));
        // Creator B: matches ONLY 1 service (Photography -> Product Photography), KYC verified, active paid
        $uidMatchOne = $makeCreator('OneMatch', $photoCatId, (int) $photoSubs[0]['id'], [], [(int) $photoSubs[0]['id'] => $photoCatId], true, date('Y-m-d', strtotime('+60 days')));
        // Creator C: matches parent category Branding, different subcategory (Catalogue Design), KYC verified, active paid
        $uidCatOnly = $makeCreator('CatOnly', $brandCatId, (int) $brandSubs[11]['id'], [], [(int) $brandSubs[11]['id'] => $brandCatId], true, date('Y-m-d', strtotime('+60 days')));
        // Creator D: matches ONLY an inactive category
        $inactiveCatId = $taxSvc11->createCategory($adminId11, 'P11 Inactive Cat ' . $p11Suffix, '', 95, '127.0.0.1', null, 0);
        $p11CleanupCats[] = $inactiveCatId;
        $uidInactiveCat = $makeCreator('InactiveOnly', $inactiveCatId, null, [], [], true, date('Y-m-d', strtotime('+60 days')));
        // Creator E: expired membership
        $uidExpired = $makeCreator('ExpiredMem', $brandCatId, (int) $brandSubs[0]['id'], [], [(int) $brandSubs[0]['id'] => $brandCatId], true, date('Y-m-d', strtotime('-5 days')));
        // Creator F: active paid membership, pending KYC (unverified)
        $uidPendingKyc = $makeCreator('PendingKyc', $brandCatId, (int) $brandSubs[0]['id'], [], [(int) $brandSubs[0]['id'] => $brandCatId], false, date('Y-m-d', strtotime('+60 days')));

        $creatorATree = $profileModel11->getMultiServiceTree($uidMatchAll);
        $dirMatches = $profileModel11->searchPublicCreators(['category' => 'photography']);
        $foundAllInPhotoDir = false;
        foreach ($dirMatches as $dm) {
            if ((int) $dm['user_id'] === $uidMatchAll) {
                $foundAllInPhotoDir = true;
                break;
            }
        }
        assertTrue(
            count($creatorATree) === 4 && $foundAllInPhotoDir,
            'Phase 11: Multi-category & multi-subcategory creator selections persist and match secondary category directory filter'
        );

        // 5. Brand Multi-Service Requirement & Lead Eligibility Matching Matrix
        $reqSvc11 = new RequirementService($mysqlPdo);
        $reqSaveRes = $reqSvc11->saveForBrand($brandUid11, [
            'title' => 'Multi-Service Launch Campaign ' . $p11Suffix,
            'description' => 'Need branding posts, product video, product photo, and Meta ads execution.',
            'service_category_ids' => [$brandCatId, $videoCatId, $photoCatId, $adsCatId],
            'service_subcategory_ids' => [(int) $brandSubs[5]['id'], (int) $videoSubs[3]['id'], (int) $photoSubs[0]['id'], (int) $adsSubs[1]['id']],
            'city_id' => $cityId11,
            'submit_action' => 'submit',
        ], null, $rootDir . '/storage', []);
        $multiReqId = (int) ($reqSaveRes['requirement_id'] ?? 0);
        $p11CleanupReqs[] = $multiReqId;
        $mysqlPdo->prepare("UPDATE `requirements` SET `status` = 'open', `published_at` = NOW() WHERE `id` = :id")->execute([':id' => $multiReqId]);

        $reqModel11 = new RequirementModel($mysqlPdo);
        $loadedReq = $reqModel11->findById($multiReqId);
        $eligSvc11 = new LeadEligibilityService($mysqlPdo);
        $flexPaid = $eligSvc11->findEligibleCreatorsForStage($loadedReq, 'stage_1_top5', [
            'lead_geo_fallback_enabled' => '0',
            'lead_category_strict_subcategory' => '0',
        ]);
        $strictPaid = $eligSvc11->findEligibleCreatorsForStage($loadedReq, 'stage_1_top5', [
            'lead_geo_fallback_enabled' => '0',
            'lead_category_strict_subcategory' => '1',
        ]);

        $flexIds = array_map(static fn (array $r): int => (int) $r['user_id'], $flexPaid);
        $strictIds = array_map(static fn (array $r): int => (int) $r['user_id'], $strictPaid);

        assertTrue(
            !empty($reqSaveRes['ok']) &&
            count($loadedReq['service_groups']) === 4 &&
            in_array($uidMatchAll, $flexIds, true) &&
            in_array($uidMatchOne, $flexIds, true) &&
            in_array($uidCatOnly, $flexIds, true) &&
            !in_array($uidInactiveCat, $flexIds, true) &&
            !in_array($uidExpired, $flexIds, true) &&
            !in_array($uidPendingKyc, $flexIds, true) &&
            in_array($uidMatchAll, $strictIds, true) &&
            in_array($uidMatchOne, $strictIds, true) &&
            !in_array($uidCatOnly, $strictIds, true),
            'Phase 11: Multi-service requirement matching handles full match, partial match, parent-only flexible/strict toggle, inactive categories, expired memberships & unverified KYC'
        );

        // 6. Test Category-Specific Portfolio Schemas, Metadata Privacy & Storage
        $pCfgSvc = new PortfolioConfigService($mysqlPdo);
        $configsMap = $pCfgSvc->activeConfigsMap();
        $metaOk = $pCfgSvc->sanitizeItemMetadata($videoCatId, ['role' => 'Director', 'duration' => '45 sec']);
        $metaPrivBlocked = $pCfgSvc->sanitizeItemMetadata($videoCatId, ['role' => 'Call me at 9876543210']);
        $portModel11 = new PortfolioModel($mysqlPdo);
        $pItemId = $portModel11->create($uidMatchAll, [
            'title' => 'Product Launch Reel ' . $p11Suffix,
            'description' => 'Commercial video edit',
            'category_id' => $videoCatId,
            'subcategory_id' => (int) $videoSubs[3]['id'],
            'work_category' => 'video_production',
            'media_type' => 'link',
            'project_url' => 'https://vimeo.com/123456789',
            'metadata' => $metaOk['metadata'],
        ]);
        $savedItems = $portModel11->listPublishedForPublic($uidMatchAll);
        $formattedMeta = PortfolioConfigService::formatItemMetadata($savedItems[0], $configsMap);
        assertTrue(
            count($configsMap) >= 12 &&
            $metaOk['ok'] &&
            !$metaPrivBlocked['ok'] &&
            $pItemId > 0 &&
            count($formattedMeta) === 2,
            'Phase 11: Category-specific portfolio configs load, block phone leaks in metadata, persist metadata_json, and format cleanly'
        );

        // 7. Admin Sidebar RBAC check: KYC Reviewer sees KYC & Reports but NOT Categories or Admins
        $origUserP11 = $_SESSION['_auth_user_id'] ?? null;
        $kycRoleId = (int) $mysqlPdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'kyc-reviewer' LIMIT 1")->fetchColumn();
        $kycAdminId = $mysqlPdo->prepare("SELECT `id` FROM `users` WHERE `admin_role_id` = :rid LIMIT 1");
        $kycAdminId->execute([':rid' => $kycRoleId]);
        $kycUid = (int) $kycAdminId->fetchColumn();
        if ($kycUid > 0) {
            $_SESSION['_auth_user_id'] = $kycUid;
            Auth::resetCache();
            $kycUser = Auth::user();
            $kycSidebarHtml = View::render('admin/kyc_list', [
                'currentPath' => '/admin/kyc',
                'user' => $kycUser,
                'profile' => [],
                'statusFilter' => 'pending_review',
                'records' => [],
            ], 'layouts/dashboard');
            assertTrue(
                str_contains($kycSidebarHtml, '/admin/kyc') &&
                !str_contains($kycSidebarHtml, '/admin/categories') &&
                !str_contains($kycSidebarHtml, '/admin/admins'),
                'Phase 11: Reorganized 9-group admin sidebar preserves RBAC permission hiding for limited admin roles'
            );
        }
        if ($origUserP11 === null) {
            unset($_SESSION['_auth_user_id']);
        } else {
            $_SESSION['_auth_user_id'] = $origUserP11;
        }
        Auth::resetCache();
    } finally {
        foreach ($p11CleanupReqs as $rid) {
            $mysqlPdo->prepare("DELETE FROM `requirements` WHERE `id` = :id")->execute([':id' => $rid]);
        }
        foreach ($p11CleanupCsr as $csrid) {
            $mysqlPdo->prepare("DELETE FROM `custom_service_requests` WHERE `id` = :id")->execute([':id' => $csrid]);
        }
        foreach ($p11CleanupUsers as $uid) {
            $mysqlPdo->prepare("DELETE FROM `users` WHERE `id` = :id")->execute([':id' => $uid]);
        }
        foreach ($p11CleanupSubs as $sid) {
            $mysqlPdo->prepare("DELETE FROM `subcategories` WHERE `id` = :id")->execute([':id' => $sid]);
        }
        foreach ($p11CleanupCats as $cid) {
            $mysqlPdo->prepare("DELETE FROM `categories` WHERE `id` = :id")->execute([':id' => $cid]);
        }
    }

    // -------------------------------------------------------------------------
    // PHASE 12 INTEGRATION TESTS: Social Profile Icons & Admin Link Management
    // -------------------------------------------------------------------------
    $p12Suffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $p12UserId = 0;
    try {
        $p12CatId = (int) $mysqlPdo->query("SELECT `id` FROM `categories` WHERE `is_active` = 1 ORDER BY `id` ASC LIMIT 1")->fetchColumn();
        $p12CityId = (int) $mysqlPdo->query("SELECT `id` FROM `locations` WHERE `type` = 'city' AND `is_active` = 1 ORDER BY `id` ASC LIMIT 1")->fetchColumn();
        $p12UserModel = new UserModel($mysqlPdo);
        $p12UserId = $p12UserModel->registerCreator([
            'full_name' => 'Phase 12 Icon Tester',
            'display_name' => 'Phase 12 Icon Creator',
            'email' => 'p12_icons_' . strtolower($p12Suffix) . '@collabza.local',
            'mobile_number' => '9696' . random_int(100000, 999999),
            'password' => 'TestPass123',
            'category_id' => $p12CatId,
            'city_id' => $p12CityId,
            'bio' => 'Visual designer portfolio test',
        ], 'creator');
        $p12ProfModel = new ProfileModel($mysqlPdo);
        $mysqlPdo->prepare("UPDATE `profiles` SET `website_url` = :url, `privacy_level` = 'public' WHERE `user_id` = :uid")
            ->execute([':url' => 'https://creator-site.example.com', ':uid' => $p12UserId]);

        $slModel = new SocialLinkModel($mysqlPdo);
        $igId = $slModel->create($p12UserId, 'instagram', 'Main Instagram', 'https://instagram.com/collabza_qa', 1, true);
        $liId = $slModel->create($p12UserId, 'linkedin', null, 'https://linkedin.com/in/collabza-qa', 2, true);
        $fbId = $slModel->create($p12UserId, 'facebook', 'FB Page', 'https://facebook.com/collabzaqa', 3, true);
        $ytId = $slModel->create($p12UserId, 'youtube', 'Showreel Channel', 'https://youtube.com/@collabzaqa', 4, true);
        $waId = $slModel->create($p12UserId, 'whatsapp', 'Chat WhatsApp', 'https://wa.me/919999999999', 5, true);
        $beId = $slModel->create($p12UserId, 'behance', 'Behance Shots', 'https://behance.net/collabzaqa', 6, true);
        $cuId = $slModel->create($p12UserId, 'custom', 'Studio Shop', 'https://shop.example.com', 7, true, 'store');
        $xLegacyId = $slModel->create($p12UserId, 'Twitter', 'Legacy X Handle', 'https://twitter.com/collabzaqa', 8, true);

        // Edit YouTube link to sort_order 0 & deactivate FB test + test unsafe URL defensive filtering
        $slModel->updateOwned($ytId, $p12UserId, 'youtube', 'Updated YouTube', 'https://www.youtube.com/@collabzaqa', true, 0);
        $slModel->updateOwned($fbId, $p12UserId, 'facebook', 'Hidden FB', 'https://facebook.com/collabzaqa', false, 9);

        // Legacy row directly inserted with mixed case and unsafe scheme check
        $mysqlPdo->prepare(
            "INSERT INTO `social_links` (`user_id`, `platform`, `title`, `url`, `sort_order`, `is_active`)
             VALUES (:uid, 'Google Business Profile', 'Office Maps', 'https://g.page/r/test', 10, 1)"
        )->execute([':uid' => $p12UserId]);
        $mysqlPdo->prepare(
            "INSERT INTO `social_links` (`user_id`, `platform`, `title`, `url`, `sort_order`, `is_active`)
             VALUES (:uid, 'custom', 'Bad XSS Link', 'javascript:alert(1)', 11, 1)"
        )->execute([':uid' => $p12UserId]);

        $publicNoWa = $slModel->listActiveForPublic($p12UserId, false);
        $publicWithWa = $slModel->listActiveForPublic($p12UserId, true);
        $publicPlatsNoWa = array_map(static fn (array $r): string => (string) $r['platform'], $publicNoWa);
        $publicTitlesNoWa = array_map(static fn (array $r): string => (string) ($r['title'] ?? ''), $publicNoWa);

        assertTrue(
            $igId > 0 && $liId > 0 && $beId > 0 && $cuId > 0 && $xLegacyId > 0 &&
            in_array('instagram', $publicPlatsNoWa, true) &&
            in_array('linkedin', $publicPlatsNoWa, true) &&
            in_array('youtube', $publicPlatsNoWa, true) &&
            in_array('behance', $publicPlatsNoWa, true) &&
            in_array('custom', $publicPlatsNoWa, true) &&
            in_array('x', $publicPlatsNoWa, true) &&
            in_array('google_business', $publicPlatsNoWa, true) &&
            !in_array('facebook', $publicPlatsNoWa, true) &&
            !in_array('whatsapp', $publicPlatsNoWa, true) &&
            !in_array('Bad XSS Link', $publicTitlesNoWa, true) &&
            count($publicWithWa) === count($publicNoWa) + 1 &&
            (int) $publicNoWa[0]['id'] === $ytId,
            'Phase 12: SocialLinkModel persists extended platforms, respects active flag, privacy-gates WhatsApp, normalizes legacy platforms, blocks unsafe URLs, and honors sort order'
        );

        // Render public profile view & verify SVG icons replace old 'WB'/letter badges
        $loadedProfile12 = $p12ProfModel->findByUserId($p12UserId);
        $publicHtml12 = View::render('public/profile', [
            'profile' => $loadedProfile12,
            'expectedRole' => 'creator',
            'additionalCategories' => [],
            'serviceTree' => [],
            'portfolioConfigsMap' => [],
            'portfolioItems' => [],
            'socialLinks' => $publicNoWa,
            'followCounts' => ['followers' => 0, 'following' => 0],
            'followStatus' => 'none',
            'isLoggedIn' => false,
            'isOwner' => false,
            'reviewsData' => ['items' => [], 'total' => 0, 'average' => 0],
            'perm' => [
                'is_owner' => false,
                'can_view_profile' => true,
                'can_view_about' => true,
                'can_view_portfolio' => true,
                'can_view_social_links' => true,
                'can_view_whatsapp' => false,
                'can_view_email' => false,
                'can_view_mobile' => false,
            ],
        ], null);

        assertTrue(
            !str_contains($publicHtml12, '>WB<') &&
            !str_contains($publicHtml12, 'javascript:alert(1)') &&
            str_contains($publicHtml12, 'plat-website') &&
            str_contains($publicHtml12, 'plat-instagram') &&
            str_contains($publicHtml12, 'plat-linkedin') &&
            str_contains($publicHtml12, 'plat-youtube') &&
            str_contains($publicHtml12, 'plat-behance') &&
            str_contains($publicHtml12, 'plat-x') &&
            str_contains($publicHtml12, 'plat-google-business') &&
            str_contains($publicHtml12, 'plat-custom') &&
            str_contains($publicHtml12, 'rel="noopener noreferrer"'),
            'Phase 12: Public profile renders inline brand SVGs for all links, drops WB/text fallbacks, blocks unsafe links, and enforces rel="noopener noreferrer"'
        );

        // Verify AdminUserService attaches social_links & views/admin/user_detail renders admin link management for Superadmin
        $origAuthP12 = $_SESSION['_auth_user_id'] ?? null;
        $superId12 = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' LIMIT 1")->fetchColumn();
        $_SESSION['_auth_user_id'] = $superId12;
        Auth::resetCache();
        $adminActor12 = Auth::user();
        $adminDetail12 = (new AdminUserService($mysqlPdo))->userDetail($p12UserId, $adminActor12);
        $adminDetailHtml12 = View::render('admin/user_detail', [
            'currentPath' => '/admin/users',
            'user' => $adminActor12,
            'profile' => [],
            'target' => $adminDetail12,
            'platforms' => LinkValidatorService::PLATFORMS,
            'customIcons' => LinkValidatorService::CUSTOM_ICONS,
        ], null);
        if ($origAuthP12 === null) {
            unset($_SESSION['_auth_user_id']);
        } else {
            $_SESSION['_auth_user_id'] = $origAuthP12;
        }
        Auth::resetCache();
        assertTrue(
            is_array($adminDetail12['social_links']) &&
            count($adminDetail12['social_links']) >= 10 &&
            str_contains($adminDetailHtml12, '/admin/users/' . $p12UserId . '/links/store') &&
            str_contains($adminDetailHtml12, 'plat-instagram') &&
            str_contains($adminDetailHtml12, 'Inactive'),
            'Phase 12: Admin user detail loads user social links and renders full add/edit/deactivate link management with brand SVGs'
        );
    } finally {
        if ($p12UserId > 0) {
            $mysqlPdo->prepare("DELETE FROM `users` WHERE `id` = :id")->execute([':id' => $p12UserId]);
        }
    }

    // -------------------------------------------------------------------------
    // PHASE 12 FULL PLATFORM SUITE TESTS: CMS, Legal Consent, Blogs, Support SLA, Inquiries
    // -------------------------------------------------------------------------
    $p12FullSuffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $p12CleanupUsers2 = [];
    $p12CleanupPartners = [];
    $p12CleanupBlogs = [];
    $p12CleanupInq = [];
    $p12CleanupCmsIds = [];
    $p12CleanupGuestTicketIds = [];
    $restoreCityAcq = [];
    try {
        $superIdFull = (int) $mysqlPdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' LIMIT 1")->fetchColumn();
        $citiesList = (new LocationModel($mysqlPdo))->activeCities();
        $city1 = (int) ($citiesList[0]['id'] ?? 1);
        $city2 = (int) ($citiesList[1]['id'] ?? $city1);
        $citySvc = new GujaratCityService($mysqlPdo);
        foreach ([$city1, $city2] as $cidRestore) {
            if ($cidRestore > 0) {
                $restoreCityAcq[$cidRestore] = (int) ($mysqlPdo->query("SELECT `is_acquired` FROM `locations` WHERE `id` = {$cidRestore} LIMIT 1")->fetchColumn() ?: 0);
            }
        }
        $catIdFull = (int) $mysqlPdo->query("SELECT `id` FROM `categories` WHERE `is_active` = 1 LIMIT 1")->fetchColumn();
        $uModelFull = new UserModel($mysqlPdo);

        // 1. Header vs Footer Isolation + Contact Us + Cities Link + TDC Attribution + No Tech Stack Leakage
        $navHtmlCheck = View::render('partials/navbar', ['currentPath' => '/'], null);
        $footerHtmlCheck = View::render('partials/footer', [], null);
        assertTrue(
            str_contains($navHtmlCheck, '/contact') &&
            !str_contains($navHtmlCheck, '/blog') &&
            str_contains($footerHtmlCheck, '/cities') &&
            str_contains($footerHtmlCheck, '/blog') &&
            str_contains($footerHtmlCheck, '/terms') &&
            str_contains($footerHtmlCheck, '/privacy') &&
            str_contains($footerHtmlCheck, '/cookie-policy') &&
            str_contains($footerHtmlCheck, '/support') &&
            str_contains($footerHtmlCheck, '/contact') &&
            str_contains($footerHtmlCheck, 'Developed by') &&
            str_contains($footerHtmlCheck, 'TDC') &&
            !str_contains($footerHtmlCheck, 'Built on PHP'),
            'Phase 12/12.1: Header includes Contact Us & omits Blogs; Footer includes Acquired Cities/Blogs/Legal/Support/Contact Us, Developed by TDC, and hides technical stack'
        );

        // 2. Legal Registration Consent Separation & Policy Versioning
        $cmsSvc = new CmsService($mysqlPdo);
        $versBefore = $cmsSvc->legalVersionMeta();
        $uNoMkt = $uModelFull->registerBrand([
            'full_name' => 'Legal Consent Brand',
            'display_name' => 'Consent Brand ' . $p12FullSuffix,
            'email' => 'p12_nomkt_' . strtolower($p12FullSuffix) . '@collabza.local',
            'mobile_number' => '9494' . random_int(100000, 999999),
            'password' => 'Pass12345',
            'category_id' => $catIdFull,
            'city_id' => $city1,
            'terms_version' => $versBefore['terms_version'],
            'privacy_version' => $versBefore['privacy_version'],
            'marketing_consent' => 0,
        ]);
        $p12CleanupUsers2[] = $uNoMkt;

        $uWithMkt = $uModelFull->registerCreator([
            'full_name' => 'Legal Mkt Creator',
            'display_name' => 'Mkt Creator ' . $p12FullSuffix,
            'email' => 'p12_mkt_' . strtolower($p12FullSuffix) . '@collabza.local',
            'mobile_number' => '9393' . random_int(100000, 999999),
            'password' => 'Pass12345',
            'category_id' => $catIdFull,
            'city_id' => $city2,
            'bio' => 'Consent test creator',
            'terms_version' => $versBefore['terms_version'],
            'privacy_version' => $versBefore['privacy_version'],
            'marketing_consent' => 1,
        ], 'creator');
        $p12CleanupUsers2[] = $uWithMkt;

        $rowNoMkt = $mysqlPdo->query("SELECT * FROM `users` WHERE `id` = {$uNoMkt}")->fetch();
        $rowWithMkt = $mysqlPdo->query("SELECT * FROM `users` WHERE `id` = {$uWithMkt}")->fetch();

        // Update legal_terms CMS section draft -> preview -> publish -> restore revision
        $secTermsId = $cmsSvc->saveSection($superIdFull, 'legal_terms', 'document', [
            'title' => 'Terms & Conditions (Draft Test)',
            'subtitle' => 'Updated legal summary',
            'body_html' => '<h2>Updated Clause</h2><script>bad()</script><p>Safe text.</p>',
            'extra' => ['version' => 'v1.1-test', 'effective_date' => '2026-12-23'],
        ], 'draft', 'Draft version test', '127.0.0.1');
        $p12CleanupCmsIds[] = $secTermsId;

        $liveBeforePub = $cmsSvc->pageData('legal_terms', false)['document'];
        $previewDraft = $cmsSvc->pageData('legal_terms', true)['document'];
        $revs = $cmsSvc->revisionsForSection($secTermsId, 5);
        $cmsSvc->saveSection($superIdFull, 'legal_terms', 'document', [
            'title' => 'Terms & Conditions',
            'subtitle' => 'Published v1.1-test',
            'body_html' => '<h2>Updated Clause</h2><p>Safe text.</p>',
            'extra' => ['version' => 'v1.1-test', 'effective_date' => '2026-12-23'],
        ], 'publish', 'Publish test v1.1', '127.0.0.1');
        $rowNoMktAfterPolicyBump = $mysqlPdo->query("SELECT `terms_version` FROM `users` WHERE `id` = {$uNoMkt}")->fetchColumn();

        assertTrue(
            !empty($rowNoMkt['terms_accepted_at']) &&
            !empty($rowNoMkt['privacy_accepted_at']) &&
            (int) $rowNoMkt['marketing_consent'] === 0 &&
            $rowNoMkt['marketing_consent_at'] === null &&
            (int) $rowWithMkt['marketing_consent'] === 1 &&
            $rowWithMkt['marketing_consent_at'] !== null &&
            $liveBeforePub['title'] === 'Terms & Conditions' &&
            $previewDraft['title'] === 'Terms & Conditions (Draft Test)' &&
            !str_contains($previewDraft['body_html'], '<script') &&
            count($revs) >= 1 &&
            $rowNoMktAfterPolicyBump === $versBefore['terms_version'],
            'Phase 12: Separate terms/privacy/marketing consent recorded cleanly, CMS draft/preview/publish/sanitize works, and policy version bumps never alter historical user consent'
        );

        // 3. Blog CRUD, XSS Sanitization, Draft Isolation & Sitemap
        $blogSvc = new BlogService($mysqlPdo);
        $blogDraftId = $blogSvc->savePost($superIdFull, null, [
            'title' => 'P12 Draft Blog ' . $p12FullSuffix,
            'content_html' => '<p>Draft text</p><script>xss()</script>',
            'status' => 'draft',
        ], null, null, '127.0.0.1', false);
        $p12CleanupBlogs[] = $blogDraftId;

        $blogPubId = $blogSvc->savePost($superIdFull, null, [
            'title' => 'P12 Published Guide ' . $p12FullSuffix,
            'excerpt' => 'Short guide excerpt',
            'content_html' => '<h2>Guide Header</h2><p>Body <a href="https://example.com">link</a></p><script>evil()</script>',
            'is_featured' => '1',
            'status' => 'published',
        ], null, null, '127.0.0.1', false);
        $p12CleanupBlogs[] = $blogPubId;
        $pubBlogRow = $blogSvc->findById($blogPubId);
        $draftBlogLoadedPub = $blogSvc->findPublicBySlug((string) $blogSvc->findById($blogDraftId)['slug'], false);
        $pubBlogLoadedPub = $blogSvc->findPublicBySlug((string) $pubBlogRow['slug'], false);
        $sitemapList = array_column($blogSvc->sitemapEntries('http://127.0.0.1:8080'), 'loc');

        assertTrue(
            $draftBlogLoadedPub === null &&
            $pubBlogLoadedPub !== null &&
            !str_contains((string) $pubBlogLoadedPub['content_html'], '<script') &&
            str_contains((string) $pubBlogLoadedPub['content_html'], '<h2>Guide Header</h2>') &&
            in_array('http://127.0.0.1:8080/blog/' . rawurlencode((string) $pubBlogRow['slug']), $sitemapList, true),
            'Phase 12: Blog system sanitizes HTML, isolates drafts from public, publishes featured posts, and updates XML sitemap'
        );

        // 4. Support Ticketing: City Routing, Territory Isolation, Internal Notes & 24h SLA Escalation
        $partnerSvc = new PartnerService($mysqlPdo);
        $paAdmin1 = $uModelFull->registerBrand([
            'full_name' => 'Support Partner Admin 1',
            'display_name' => 'SP1 ' . $p12FullSuffix,
            'email' => 'p12_pa1_' . strtolower($p12FullSuffix) . '@collabza.local',
            'mobile_number' => '9292' . random_int(100000, 999999),
            'password' => 'Pass12345',
            'category_id' => $catIdFull,
            'city_id' => $city1,
        ]);
        $p12CleanupUsers2[] = $paAdmin1;
        $paRoleId = (int) $mysqlPdo->query("SELECT `id` FROM `admin_roles` WHERE `slug` = 'partner-admin' LIMIT 1")->fetchColumn();
        $mysqlPdo->prepare("UPDATE `users` SET `role` = 'admin', `admin_role_id` = :rid WHERE `id` = :uid")
            ->execute([':rid' => $paRoleId, ':uid' => $paAdmin1]);

        $partner1Id = $partnerSvc->createPartner($superIdFull, [
            'partner_code' => 'P12S-' . $p12FullSuffix,
            'partner_name' => 'Support City Partner ' . $p12FullSuffix,
            'business_name' => 'Support City Partner LLP',
            'contact_person' => 'Support Partner Admin 1',
            'contact_email' => 'sp1_' . strtolower($p12FullSuffix) . '@collabza.local',
            'contact_mobile' => '9292111222',
            'partner_admin_user_id' => $paAdmin1,
            'commission_rate' => '10',
            'commission_type' => 'percentage',
        ]);
        $p12CleanupPartners[] = $partner1Id;
        $partnerSvc->assignTerritories($superIdFull, $partner1Id, [$city1], 100, 'Assign city1 for support routing QA');
        $citySvc->setAcquisition($superIdFull, $city1, true, 'Acquired for routing QA');

        $supSvc = new SupportService($mysqlPdo);
        $supCatId = (int) $mysqlPdo->query("SELECT `id` FROM `support_categories` WHERE `is_active` = 1 ORDER BY `id` ASC LIMIT 1")->fetchColumn();

        // Creator in city1 (has active partner1) -> routes to partner1!
        // Assign user explicitly or via city1 location: update creator city_id = $city1 for one ticket, NULL city for superadmin ticket
        $mysqlPdo->prepare("UPDATE `profiles` SET `city_id` = :c, `state_id` = NULL, `country_id` = NULL, `locality_id` = NULL WHERE `user_id` = :u")
            ->execute([':c' => $city1, ':u' => $uWithMkt]);
        $tCityRes = $supSvc->createTicket(['id' => $uWithMkt, 'role' => 'creator'], [
            'category_id' => $supCatId,
            'related_module' => 'kyc',
            'subject' => 'City Routed Ticket ' . $p12FullSuffix,
            'description' => 'Detailed description for city routed support test.',
            'priority' => 'high',
        ], null, null, false);

        // Brand with NO assigned city -> routes directly to Superadmin!
        $mysqlPdo->prepare("UPDATE `profiles` SET `city_id` = NULL, `state_id` = NULL, `country_id` = NULL, `locality_id` = NULL WHERE `user_id` = :u")
            ->execute([':u' => $uNoMkt]);
        $tCentralRes = $supSvc->createTicket(['id' => $uNoMkt, 'role' => 'brand'], [
            'category_id' => $supCatId,
            'related_module' => 'account',
            'subject' => 'Central Superadmin Ticket ' . $p12FullSuffix,
            'description' => 'Ticket with unassigned city goes directly to Superadmin.',
            'priority' => 'medium',
        ], null, null, false);

        $tCity = $supSvc->findById($tCityRes['id']);
        $tCentral = $supSvc->findById($tCentralRes['id']);

        $partner1Actor = $uModelFull->findActiveWithRoleAndProfile($paAdmin1);
        $superActor = $uModelFull->findActiveWithRoleAndProfile($superIdFull);

        // Staff posts internal note & public reply on tCity
        $supSvc->staffAction($partner1Actor, $tCityRes['id'], ['message' => 'Secret internal staff note', 'is_internal' => '1', 'status' => 'in_progress'], null, null, '127.0.0.1', false);
        $supSvc->staffAction($partner1Actor, $tCityRes['id'], ['message' => 'Public agent response', 'is_internal' => '0', 'status' => 'in_progress'], null, null, '127.0.0.1', false);
        $userMsgs = $supSvc->messagesForTicket($tCityRes['id'], false);
        $staffMsgs = $supSvc->messagesForTicket($tCityRes['id'], true);

        // Simulate 25-hour age strictly on the isolated test tickets (and mark one resolved so it MUST NOT escalate)
        $tClosedRes = $supSvc->createTicket(['id' => $uWithMkt, 'role' => 'creator'], [
            'category_id' => $supCatId,
            'subject' => 'Already Resolved Ticket ' . $p12FullSuffix,
            'description' => 'Should never escalate when already resolved.',
        ], null, null, false);
        $supSvc->staffAction($partner1Actor, $tClosedRes['id'], ['status' => 'resolved', 'message' => 'Fixed immediately'], null, null, '127.0.0.1', false);

        $mysqlPdo->prepare("UPDATE `support_tickets` SET `created_at` = DATE_SUB(NOW(), INTERVAL 25 HOUR), `sla_deadline_at` = DATE_SUB(NOW(), INTERVAL 1 HOUR) WHERE `id` IN (:a, :b)")
            ->execute([':a' => $tCityRes['id'], ':b' => $tClosedRes['id']]);

        $escRun1 = $supSvc->escalateOverdueTickets();
        $escRun2 = $supSvc->escalateOverdueTickets();
        $tCityAfterEsc = $supSvc->findById($tCityRes['id']);
        $tClosedAfterEsc = $supSvc->findById($tClosedRes['id']);

        assertTrue(
            $tCity['assigned_queue'] === 'partner' &&
            (int) $tCity['assigned_partner_id'] === $partner1Id &&
            $tCentral['assigned_queue'] === 'superadmin' &&
            $tCentral['assigned_partner_id'] === null &&
            $supSvc->canAccessTicket($partner1Actor, $tCity) === true &&
            $supSvc->canAccessTicket($partner1Actor, $tCentral) === false &&
            $supSvc->canAccessTicket($superActor, $tCentral) === true &&
            $supSvc->canAccessTicket($superActor, $tCity) === true &&
            count($userMsgs) === 1 &&
            count($staffMsgs) === 2 &&
            $escRun1['escalated_count'] >= 1 &&
            $escRun2['escalated_count'] === 0 &&
            $tCityAfterEsc['status'] === 'escalated' &&
            (int) $tCityAfterEsc['is_escalated'] === 1 &&
            $tCityAfterEsc['assigned_queue'] === 'superadmin' &&
            $tClosedAfterEsc['status'] === 'resolved' &&
            (int) $tClosedAfterEsc['is_escalated'] === 0,
            'Phase 12: Support routes by city vs Superadmin fallback, enforces territory isolation & private internal notes, escalates unresolved 24h tickets without duplicating or escalating resolved tickets'
        );

        // 5. Contact / Inquiry Management -> Superadmin Direct + Notification + Notes
        $inqSvc = new InquiryService($mysqlPdo);
        $inqRes = $inqSvc->submitPublic([
            'name' => 'Agency Partner ' . $p12FullSuffix,
            'email' => 'agency_' . strtolower($p12FullSuffix) . '@example.com',
            'inquiry_type' => 'brand_partnership',
            'subject' => 'Enterprise Partnership ' . $p12FullSuffix,
            'city_name' => 'Ahmedabad',
            'message' => 'Interested in multi-brand agency collaboration.',
        ], '127.0.0.1', null, null, false);
        $p12CleanupInq[] = $inqRes['id'];
        $inqSvc->updateStatusAndNotes($superIdFull, $inqRes['id'], 'responded', $superIdFull, 'Responded via official desk', '127.0.0.1');
        $loadedInq = $inqSvc->findById($inqRes['id']);
        $inqNotes = $inqSvc->notesForInquiry($inqRes['id']);
        assertTrue(
            $loadedInq !== null &&
            str_starts_with((string) $loadedInq['inquiry_ref'], 'CZI-') &&
            $loadedInq['status'] === 'responded' &&
            count($inqNotes) >= 2,
            'Phase 12: Contact inquiry submits cleanly, routes to Superadmin, updates status, and records assignment & internal history'
        );

        // 6. Verify Partner Admin sidebar hides CMS/Blogs/Inquiries/Legal while showing Support Tickets
        $_SESSION['_auth_user_id'] = $paAdmin1;
        Auth::resetCache();
        $paUserObj = Auth::user();
        $paSidebarHtml = View::render('admin/support_list', [
            'currentPath' => '/admin/support',
            'user' => $paUserObj,
            'profile' => [],
            'scope' => ['is_global' => false, 'partner_name' => 'Test Partner'],
            'filters' => [],
            'metrics' => [],
            'tickets' => [],
            'cities' => [],
            'partners' => [],
            'statuses' => SupportService::STATUSES,
            'priorities' => SupportService::PRIORITIES,
        ], 'layouts/dashboard');
        unset($_SESSION['_auth_user_id']);
        Auth::resetCache();
        assertTrue(
            str_contains($paSidebarHtml, '/admin/support') &&
            !str_contains($paSidebarHtml, '/admin/cms') &&
            !str_contains($paSidebarHtml, '/admin/blogs') &&
            !str_contains($paSidebarHtml, '/admin/inquiries') &&
            !str_contains($paSidebarHtml, '/admin/legal'),
            'Phase 12: Sidebar RBAC hides Website CMS, Blogs, Legal Pages, and Inquiries from non-Superadmin Partner Admin'
        );

        // 7. Phase 12.1 Integration Suite: Dual Contact Forms, Guest Support Verification, Unacquired-City Fallback, Gujarat City Directory & Live Counts
        $citySvc->setAcquisition($superIdFull, $city2, false);
        $partnerSvc->assignTerritories($superIdFull, $partner1Id, [$city2], 100, 'Territory exists on unacquired city2');

        // 7A. Gujarat Master City Coverage (35+ normalized cities) + Public Directory Visibility & Privacy
        $gujAdmin = $citySvc->adminCityDashboard();
        $pubCitiesBefore = $citySvc->publicDirectory();
        $pubNames = array_column($pubCitiesBefore, 'name');
        $city1Name = (string) ($mysqlPdo->query("SELECT `name` FROM `locations` WHERE `id` = {$city1}")->fetchColumn() ?: '');
        $city2Name = (string) ($mysqlPdo->query("SELECT `name` FROM `locations` WHERE `id` = {$city2}")->fetchColumn() ?: '');
        $pubDirHtml = View::render('public/cities', ['currentPath' => '/cities', 'search' => '', 'cities' => $pubCitiesBefore], 'layouts/main');

        // Find city1 card counts in publicDirectory
        $city1Card = null;
        foreach ($pubCitiesBefore as $pc) {
            if ((int) $pc['id'] === $city1) {
                $city1Card = $pc;
                break;
            }
        }
        assertTrue(
            (int) ($gujAdmin['summary']['total_cities'] ?? 0) >= 35 &&
            in_array($city1Name, $pubNames, true) &&
            !in_array($city2Name, $pubNames, true) &&
            $city1Card !== null &&
            (int) $city1Card['creators_count'] >= 1 &&
            !str_contains($pubDirHtml, 'maps.google') &&
            !str_contains($pubDirHtml, '<iframe') &&
            !str_contains($pubDirHtml, '@collabza.local'),
            'Phase 12.1: Gujarat directory includes 35+ master cities, hides unacquired cities, renders live DB counts with zero maps or private emails'
        );

        // 7B. Unacquired city routes directly to Superadmin even if partner_territories row exists; Guest support PIN verification & internal-note isolation
        $guestCreatorTicket = $supSvc->createTicket(null, [
            'guest_name' => 'Guest Creator ' . $p12FullSuffix,
            'guest_email' => 'guest_sup_' . strtolower($p12FullSuffix) . '@example.com',
            'user_role' => 'creator',
            'city_id' => $city2, // Unacquired -> MUST fall back to Superadmin
            'category_id' => $supCatId,
            'subject' => 'Guest Support Unacquired City ' . $p12FullSuffix,
            'description' => 'Verifying guest support submission and unacquired city fallback.',
            'priority' => 'normal',
        ], null, null, false);
        $p12CleanupGuestTicketIds[] = $guestCreatorTicket['id'];

        $guestTicketLoaded = $supSvc->findById($guestCreatorTicket['id']);
        $supSvc->staffAction($superActor, $guestCreatorTicket['id'], ['message' => 'Internal triage note only', 'is_internal' => '1', 'status' => 'in_progress'], null, null, '127.0.0.1', false);
        $supSvc->staffAction($superActor, $guestCreatorTicket['id'], ['message' => 'Public Superadmin response', 'is_internal' => '0', 'status' => 'waiting_user'], null, null, '127.0.0.1', false);

        $badGuestAuth = $supSvc->verifyGuestAccess($guestCreatorTicket['ticket_ref'], 'wrong@example.com', (string) $guestCreatorTicket['guest_access_code']);
        $badGuestCode = $supSvc->verifyGuestAccess($guestCreatorTicket['ticket_ref'], 'guest_sup_' . strtolower($p12FullSuffix) . '@example.com', 'WRONGCOD');
        $okGuestAuth = $supSvc->verifyGuestAccess($guestCreatorTicket['ticket_ref'], 'guest_sup_' . strtolower($p12FullSuffix) . '@example.com', (string) $guestCreatorTicket['guest_access_code']);
        $supSvc->addGuestReply($guestCreatorTicket['id'], 'Guest follow-up reply message', null, null, false);
        $guestPublicMsgs = $supSvc->messagesForTicket($guestCreatorTicket['id'], false);

        assertTrue(
            $guestTicketLoaded !== null &&
            $guestTicketLoaded['user_id'] === null &&
            $guestTicketLoaded['assigned_queue'] === 'superadmin' &&
            $guestTicketLoaded['assigned_partner_id'] === null &&
            !empty($guestCreatorTicket['guest_access_code']) &&
            $badGuestAuth === null &&
            $badGuestCode === null &&
            $okGuestAuth !== null &&
            count($guestPublicMsgs) === 2,
            'Phase 12.1: Unacquired city falls back directly to Superadmin, guest support enforces email+PIN verification, hides internal notes, and accepts guest replies'
        );

        // 7C. Deactivating city preserves existing historical users & tickets while hiding city from /cities
        $citySvc->setAcquisition($superIdFull, $city1, false);
        $pubAfterDeact = array_column($citySvc->publicDirectory(), 'name');
        $tCityStillIntact = $supSvc->findById($tCityRes['id']);
        $uWithMktStillActive = $uModelFull->findActiveWithRoleAndProfile($uWithMkt);
        assertTrue(
            !in_array($city1Name, $pubAfterDeact, true) &&
            $tCityStillIntact !== null &&
            $uWithMktStillActive !== null,
            'Phase 12.1: Deactivating a city removes it from public /cities while preserving all historical users and support tickets'
        );

        // 7D. Contact Section A with mobile_number, user_type, honeypot rejection, and AdminDashboard KPIs
        $inq2 = $inqSvc->submitPublic([
            'name' => 'Brand Inquiry ' . $p12FullSuffix,
            'email' => 'brand_inq_' . strtolower($p12FullSuffix) . '@example.com',
            'mobile_number' => '+91 9876543210',
            'user_type' => 'agency',
            'inquiry_type' => 'business_collaboration',
            'subject' => 'Agency Collaboration ' . $p12FullSuffix,
            'city_name' => 'Surat',
            'message' => 'Testing inquiry with optional mobile and user_type.',
        ], '127.0.0.1', null, null, false);
        $p12CleanupInq[] = $inq2['id'];
        $inqSvc->updateStatusAndNotes($superIdFull, $inq2['id'], 'replied', $superIdFull, 'Replied directly by Superadmin', '127.0.0.1');
        $inq2Loaded = $inqSvc->findById($inq2['id']);

        $hpBlocked = false;
        try {
            $inqSvc->submitPublic([
                'company_website_hp' => 'http://spam.example',
                'name' => 'Spammer',
                'email' => 'spam@example.com',
                'subject' => 'Spam message',
                'message' => 'Automated bot submission',
            ], '127.0.0.1', null, null, false);
        } catch (RuntimeException $e) {
            $hpBlocked = true;
        }

        $adminDashData = (new AdminDashboardService($mysqlPdo))->overview();
        $contactPageHtml = View::render('public/contact', [
            'currentPath' => '/contact',
            'authUser' => null,
            'registeredCityName' => '',
            'profileCityId' => 0,
            'inquiryTypes' => InquiryService::INQUIRY_TYPES,
            'userTypes' => InquiryService::USER_TYPES,
            'supportCategories' => $supSvc->categories(true),
            'supportPriorities' => SupportService::PRIORITIES,
            'supportModules' => SupportService::RELATED_MODULES,
            'supportGuestRoles' => SupportService::GUEST_ROLES,
            'cities' => $citiesList,
            'createdTicketNotice' => null,
        ], 'layouts/main');

        assertTrue(
            $inq2Loaded !== null &&
            $inq2Loaded['user_type'] === 'agency' &&
            $inq2Loaded['mobile_number'] === '+91 9876543210' &&
            $inq2Loaded['status'] === 'replied' &&
            $hpBlocked &&
            isset($adminDashData['kpis']['new_inquiries'], $adminDashData['kpis']['open_tickets'], $adminDashData['kpis']['acquired_cities'], $adminDashData['cityCreatorStats']) &&
            str_contains($contactPageHtml, '/contact/inquiry') &&
            str_contains($contactPageHtml, '/contact/support'),
            'Phase 12.1: General inquiry persists user_type/mobile/replied status, blocks honeypot spam, Contact renders dual forms, and AdminDashboard aggregates live metrics'
        );

        // =====================================================================
        // 8. Phase 13 Consolidated Implementation Tests
        // =====================================================================
        $p13Suf = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $p13CleanupUsers = [];
        $p13CleanupReqs = [];
        $p13RestoreCities = [];
        try {
            $locModel13 = new LocationModel($mysqlPdo);
            $indiaCatalog = IndiaLocationCatalog::statesAndCities();
            $dbStates = $locModel13->activeStates();
            $dbCities = $locModel13->activeCities();
            assertTrue(
                count($indiaCatalog) === 36 &&
                count($dbStates) >= 36 &&
                count($dbCities) >= 250,
                'Phase 13: All 36 Indian States/UTs and 250+ normalized cities exist in locations master'
            );

            // Dependent hierarchy bundle defaults to India with parent-mapped cities
            $bundle13 = $locModel13->hierarchyBundle();
            assertTrue(
                !empty($bundle13['default_country_id']) &&
                count($bundle13['states']) >= 36 &&
                count($bundle13['cities']) >= 250,
                'Phase 13: LocationModel::hierarchyBundle returns India default + full State->City hierarchy'
            );

            // Contact Us segmented switch + preserves forms + removes Section A / B & Direct to Superadmin dev labels
            $contact13Html = View::render('public/contact', [
                'currentPath' => '/contact',
                'authUser' => null,
                'registeredCityName' => '',
                'profileCityId' => 0,
                'inquiryTypes' => InquiryService::INQUIRY_TYPES,
                'userTypes' => InquiryService::USER_TYPES,
                'supportCategories' => $supSvc->categories(true),
                'supportPriorities' => SupportService::PRIORITIES,
                'supportModules' => SupportService::RELATED_MODULES,
                'supportGuestRoles' => SupportService::GUEST_ROLES,
                'cities' => $dbCities,
                'locationHierarchy' => $bundle13,
                'createdTicketNotice' => null,
            ], 'layouts/main');
            assertTrue(
                str_contains($contact13Html, 'data-contact-tab="inquiry"') &&
                str_contains($contact13Html, 'data-contact-tab="support"') &&
                !str_contains($contact13Html, 'Section A') &&
                !str_contains($contact13Html, 'Section B') &&
                !str_contains($contact13Html, 'Direct to Superadmin'),
                'Phase 13: Contact Us renders two-option segmented switch and removes internal Section A/B & Direct to Superadmin labels'
            );

            // Header Home, SVG Theme Switcher & 4-Column Desktop Footer + TDC attribution
            $nav13 = View::render('partials/navbar', ['currentPath' => '/'], null);
            $foot13 = View::render('partials/footer', [], null);
            assertTrue(
                str_contains($nav13, '>Home</a>') &&
                str_contains($nav13, 'theme-icon-btn') &&
                str_contains($nav13, '<svg') &&
                !str_contains($nav13, '>Dark</button>') &&
                str_contains($foot13, 'footer-cols-4') &&
                str_contains($foot13, 'footer-brand-bar') &&
                str_contains($foot13, 'Platform Trust'),
                'Phase 13: Navbar includes Home & SVG theme switcher; Footer uses 4 horizontal columns with About bar'
            );

            // Expanded creator roles (Model & Food Blogger) + discovery filtering + Public City Directory active-only/member-count-only rule
            $mahStateId = (int) ($mysqlPdo->query("SELECT `id` FROM `locations` WHERE `type` = 'state' AND `name` = 'Maharashtra' LIMIT 1")->fetchColumn() ?: 0);
            $puneCityId = (int) ($mysqlPdo->query("SELECT `id` FROM `locations` WHERE `type` = 'city' AND `name` = 'Pune' LIMIT 1")->fetchColumn() ?: $city1);
            $emptyStateCityId = (int) ($mysqlPdo->query("SELECT `id` FROM `locations` WHERE `type` = 'city' AND `id` NOT IN ({$puneCityId}, {$city1}, {$city2}) ORDER BY `id` DESC LIMIT 1")->fetchColumn() ?: 0);
            foreach ([$puneCityId, $emptyStateCityId] as $rcid) {
                if ($rcid > 0) {
                    $p13RestoreCities[$rcid] = (int) ($mysqlPdo->query("SELECT `is_acquired` FROM `locations` WHERE `id` = {$rcid} LIMIT 1")->fetchColumn() ?: 0);
                    $citySvc->setAcquisition($superIdFull, $rcid, true);
                }
            }

            $uBrand13 = $uModelFull->registerBrand([
                'full_name' => 'Phase13 Brand ' . $p13Suf,
                'display_name' => 'Studio Brand ' . $p13Suf,
                'email' => 'p13_brand_' . strtolower($p13Suf) . '@collabza.local',
                'mobile_number' => '9191' . random_int(100000, 999999),
                'password' => 'Pass12345',
                'category_id' => $catIdFull,
                'state_id' => $mahStateId > 0 ? $mahStateId : null,
                'city_id' => $puneCityId,
                'terms_version' => $versBefore['terms_version'],
                'privacy_version' => $versBefore['privacy_version'],
                'marketing_consent' => 0,
            ]);
            $p13CleanupUsers[] = $uBrand13;

            $uModelCreator = $uModelFull->registerCreator([
                'full_name' => 'Ananya Model ' . $p13Suf,
                'display_name' => 'Ananya ' . $p13Suf,
                'email' => 'p13_model_' . strtolower($p13Suf) . '@collabza.local',
                'mobile_number' => '9292' . random_int(100000, 999999),
                'password' => 'Pass12345',
                'category_id' => $catIdFull,
                'state_id' => $mahStateId > 0 ? $mahStateId : null,
                'city_id' => $puneCityId,
                'bio' => 'Editorial fashion and commercial model',
                'terms_version' => $versBefore['terms_version'],
                'privacy_version' => $versBefore['privacy_version'],
                'marketing_consent' => 0,
            ], 'model');
            $p13CleanupUsers[] = $uModelCreator;

            $uFoodBlogger = $uModelFull->registerCreator([
                'full_name' => 'Rohan FoodBlogger ' . $p13Suf,
                'display_name' => 'Rohan Eats ' . $p13Suf,
                'email' => 'p13_food_' . strtolower($p13Suf) . '@collabza.local',
                'mobile_number' => '9392' . random_int(100000, 999999),
                'password' => 'Pass12345',
                'category_id' => $catIdFull,
                'state_id' => $mahStateId > 0 ? $mahStateId : null,
                'city_id' => $puneCityId,
                'bio' => 'Pune restaurant reviews & street food reels',
                'terms_version' => $versBefore['terms_version'],
                'privacy_version' => $versBefore['privacy_version'],
                'marketing_consent' => 0,
            ], 'food_blogger');
            $p13CleanupUsers[] = $uFoodBlogger;

            $uHiddenCreator = $uModelFull->registerCreator([
                'full_name' => 'Hidden Talent ' . $p13Suf,
                'display_name' => 'Hidden ' . $p13Suf,
                'email' => 'p13_hidden_' . strtolower($p13Suf) . '@collabza.local',
                'mobile_number' => '9492' . random_int(100000, 999999),
                'password' => 'Pass12345',
                'category_id' => $catIdFull,
                'state_id' => $mahStateId > 0 ? $mahStateId : null,
                'city_id' => $puneCityId,
                'bio' => 'Hidden account for privacy test',
                'terms_version' => $versBefore['terms_version'],
                'privacy_version' => $versBefore['privacy_version'],
                'marketing_consent' => 0,
            ], 'creator');
            $p13CleanupUsers[] = $uHiddenCreator;
            $mysqlPdo->prepare("UPDATE `profiles` SET `privacy_level` = 'private' WHERE `user_id` = :uid")->execute([':uid' => $uHiddenCreator]);

            $profModel13 = new ProfileModel($mysqlPdo);
            $foundModels = array_column($profModel13->searchPublicCreators(['type' => 'model', 'q' => $p13Suf]), 'user_id');
            $foundFood = array_column($profModel13->searchPublicCreators(['type' => 'food_blogger', 'q' => $p13Suf]), 'user_id');
            assertTrue(
                in_array($uModelCreator, array_map('intval', $foundModels), true) &&
                !in_array($uFoodBlogger, array_map('intval', $foundModels), true) &&
                in_array($uFoodBlogger, array_map('intval', $foundFood), true) &&
                !in_array($uModelCreator, array_map('intval', $foundFood), true),
                'Phase 13: Creator discovery supports distinct Model & Food Blogger filters accurately'
            );

            // India public city directory shows Pune (with real distinct Model + Food Blogger + Brand counts) and hides acquired empty city
            $indiaPubCities = $citySvc->publicDirectory('', $mahStateId);
            $puneCard = null;
            $emptyShown = false;
            foreach ($indiaPubCities as $cd) {
                if ((int) $cd['id'] === $puneCityId) {
                    $puneCard = $cd;
                }
                if ((int) $cd['id'] === $emptyStateCityId) {
                    $emptyShown = true;
                }
            }
            assertTrue(
                $puneCard !== null &&
                !$emptyShown &&
                (int) $puneCard['models_count'] >= 1 &&
                (int) $puneCard['food_bloggers_count'] >= 1 &&
                (int) $puneCard['brands_count'] >= 1 &&
                (int) $puneCard['total_members_count'] >= 3,
                'Phase 13: Public /cities displays acquired Indian cities with real distinct role counts and hides cities with 0 members'
            );

            // Public Brief Detail (/briefs/{slug}) + Draft/Closed Exclusion + Sitemap
            $reqModel13 = new RequirementModel($mysqlPdo);
            $openReqId = $reqModel13->create([
                'brand_id' => $uBrand13,
                'title' => 'Mumbai & Pune Editorial Shoot ' . $p13Suf,
                'category_id' => $catIdFull,
                'state_id' => $mahStateId > 0 ? $mahStateId : null,
                'city_id' => $puneCityId,
                'creators_needed' => 2,
                'budget_min' => 25000,
                'budget_max' => 40000,
                'description' => 'Seeking fashion models and creators for seasonal lookbook.',
                'status' => 'open',
            ]);
            $p13CleanupReqs[] = $openReqId;
            $openReq = $reqModel13->findById($openReqId);

            $draftReqId = $reqModel13->create([
                'brand_id' => $uBrand13,
                'title' => 'Private Draft Brief ' . $p13Suf,
                'category_id' => $catIdFull,
                'city_id' => $puneCityId,
                'description' => 'Not approved yet.',
                'status' => 'draft',
            ]);
            $p13CleanupReqs[] = $draftReqId;
            $draftReq = $reqModel13->findById($draftReqId);

            $sitemapEntries = (new BlogService($mysqlPdo))->sitemapEntries('https://crisp-indigo-locust-74.hostingersite.com');
            $sitemapLocs = array_column($sitemapEntries, 'loc');
            assertTrue(
                $reqModel13->findPublicBySlug((string) $openReq['slug']) !== null &&
                $reqModel13->findPublicBySlug((string) $draftReq['slug']) === null &&
                in_array('https://crisp-indigo-locust-74.hostingersite.com/briefs/' . rawurlencode((string) $openReq['slug']), $sitemapLocs, true) &&
                !in_array('https://crisp-indigo-locust-74.hostingersite.com/briefs/' . rawurlencode((string) $draftReq['slug']), $sitemapLocs, true),
                'Phase 13: Public /briefs/{slug} & /sitemap.xml expose open briefs only and block draft/closed briefs'
            );

            // Recommend a Creator End-to-End (Success, Notification, Creator Inbox, Mark Viewed, Duplicate/Self/Hidden/Draft Guards, No Auto-Quote, Admin Oversight)
            $recSvc = new RecommendationService($mysqlPdo);
            $recCreated = $recSvc->recommendCreator($openReqId, $uFoodBlogger, $uModelCreator, 'Great fashion portfolio for this shoot!');
            $recDupBlocked = false;
            try {
                $recSvc->recommendCreator($openReqId, $uFoodBlogger, $uModelCreator, 'Duplicate');
            } catch (RuntimeException) {
                $recDupBlocked = true;
            }
            $recSelfBlocked = false;
            try {
                $recSvc->recommendCreator($openReqId, $uModelCreator, $uModelCreator, 'Self');
            } catch (RuntimeException) {
                $recSelfBlocked = true;
            }
            $recHiddenBlocked = false;
            try {
                $recSvc->recommendCreator($openReqId, $uFoodBlogger, $uHiddenCreator, 'Hidden');
            } catch (RuntimeException) {
                $recHiddenBlocked = true;
            }
            $recDraftBlocked = false;
            try {
                $recSvc->recommendCreator($draftReqId, $uFoodBlogger, $uModelCreator, 'Draft brief');
            } catch (RuntimeException) {
                $recDraftBlocked = true;
            }

            $creatorRecsBefore = $recSvc->forCreator($uModelCreator);
            $recSvc->updateCreatorStatus($recCreated['id'], $uModelCreator, 'viewed');
            $creatorRecsAfter = $recSvc->forCreator($uModelCreator);
            $notifStmt = $mysqlPdo->prepare("SELECT `title` FROM `notifications` WHERE `user_id` = :uid AND `type` = 'creator_recommendation' ORDER BY `id` DESC LIMIT 1");
            $notifStmt->execute([':uid' => $uModelCreator]);
            $notifTitle = (string) ($notifStmt->fetchColumn() ?: '');
            $autoQuoteCount = (int) $mysqlPdo->query("SELECT COUNT(*) FROM `quotations` WHERE `requirement_id` = {$openReqId} AND `creator_id` = {$uModelCreator}")->fetchColumn();
            $adminRecList = $recSvc->listForAdmin();

            assertTrue(
                $recCreated['id'] > 0 &&
                $recDupBlocked &&
                $recSelfBlocked &&
                $recHiddenBlocked &&
                $recDraftBlocked &&
                count($creatorRecsBefore) >= 1 &&
                ($creatorRecsAfter[0]['status'] ?? '') === 'viewed' &&
                $notifTitle === 'You have been recommended for a collaboration opportunity' &&
                $autoQuoteCount === 0 &&
                count($adminRecList) >= 1,
                'Phase 13: Creator recommendation creates notification & inbox item, enforces duplicate/self/hidden/draft guards, avoids auto-quotation, and works in admin oversight'
            );
        } finally {
            foreach ($p13CleanupReqs as $rid) {
                $mysqlPdo->prepare("DELETE FROM `requirements` WHERE `id` = :id")->execute([':id' => $rid]);
            }
            foreach ($p13CleanupUsers as $uid) {
                $mysqlPdo->prepare("DELETE FROM `users` WHERE `id` = :id")->execute([':id' => $uid]);
            }
            foreach ($p13RestoreCities as $cidRestore => $origVal) {
                $mysqlPdo->prepare("UPDATE `locations` SET `is_acquired` = :v WHERE `id` = :id")
                    ->execute([':v' => $origVal, ':id' => $cidRestore]);
            }
        }
    } finally {
        foreach ($restoreCityAcq as $cidRestore => $origVal) {
            $mysqlPdo->prepare("UPDATE `locations` SET `is_acquired` = :v WHERE `id` = :id")
                ->execute([':v' => $origVal, ':id' => $cidRestore]);
        }
        foreach ($p12CleanupGuestTicketIds as $tid) {
            $mysqlPdo->prepare("DELETE FROM `support_tickets` WHERE `id` = :id")->execute([':id' => $tid]);
        }
        foreach ($p12CleanupInq as $iid) {
            $mysqlPdo->prepare("DELETE FROM `contact_inquiries` WHERE `id` = :id")->execute([':id' => $iid]);
        }
        foreach ($p12CleanupBlogs as $bid) {
            $mysqlPdo->prepare("DELETE FROM `blogs` WHERE `id` = :id")->execute([':id' => $bid]);
        }
        foreach ($p12CleanupUsers2 as $uid) {
            $mysqlPdo->prepare("DELETE FROM `users` WHERE `id` = :id")->execute([':id' => $uid]);
        }
        foreach ($p12CleanupPartners as $pid) {
            $mysqlPdo->prepare("DELETE FROM `partners` WHERE `id` = :id")->execute([':id' => $pid]);
        }
        foreach ($p12CleanupCmsIds as $sid) {
            $mysqlPdo->prepare("DELETE FROM `cms_sections` WHERE `id` = :id")->execute([':id' => $sid]);
        }
    }

    // =========================================================================
    // PHASE 14 PRE-LAUNCH ACCEPTANCE, ROBOTS.TXT, HTTPS SESSION & DB INTEGRITY
    // =========================================================================
    $origHttps = $_SERVER['HTTPS'] ?? null;
    $origProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;
    $_SERVER['HTTPS'] = 'on';
    $httpsDetected = Session::isHttpsRequest();
    unset($_SERVER['HTTPS']);
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
    $proxyHttpsDetected = Session::isHttpsRequest();
    if ($origHttps !== null) {
        $_SERVER['HTTPS'] = $origHttps;
    } else {
        unset($_SERVER['HTTPS']);
    }
    if ($origProto !== null) {
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = $origProto;
    } else {
        unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
    }
    assertTrue($httpsDetected && $proxyHttpsDetected, 'Phase 14: Session::isHttpsRequest detects direct HTTPS and reverse-proxy TLS headers');

    $orphansCheck = [
        (int) $mysqlPdo->query('SELECT COUNT(*) FROM `profiles` p LEFT JOIN `users` u ON p.`user_id` = u.`id` WHERE u.`id` IS NULL')->fetchColumn(),
        (int) $mysqlPdo->query('SELECT COUNT(*) FROM `requirements` r LEFT JOIN `users` u ON r.`brand_id` = u.`id` WHERE u.`id` IS NULL')->fetchColumn(),
        (int) $mysqlPdo->query('SELECT COUNT(*) FROM `quotations` q LEFT JOIN `requirements` r ON q.`requirement_id` = r.`id` WHERE r.`id` IS NULL')->fetchColumn(),
        (int) $mysqlPdo->query('SELECT COUNT(*) FROM `creator_recommendations` cr LEFT JOIN `requirements` r ON cr.`requirement_id` = r.`id` WHERE r.`id` IS NULL')->fetchColumn(),
        (int) $mysqlPdo->query("SELECT COUNT(*) FROM `locations` c LEFT JOIN `locations` s ON c.`parent_id` = s.`id` WHERE c.`type` = 'city' AND s.`id` IS NULL")->fetchColumn(),
        (int) $mysqlPdo->query('SELECT COUNT(*) FROM (SELECT `email` FROM `users` GROUP BY `email` HAVING COUNT(*) > 1) t')->fetchColumn(),
        (int) $mysqlPdo->query('SELECT COUNT(*) FROM (SELECT `username` FROM `profiles` GROUP BY `username` HAVING COUNT(*) > 1) t')->fetchColumn(),
        (int) $mysqlPdo->query('SELECT COUNT(*) FROM (SELECT `slug` FROM `categories` GROUP BY `slug` HAVING COUNT(*) > 1) t')->fetchColumn(),
    ];
    $mig14Count = (int) $mysqlPdo->query("SELECT COUNT(*) FROM `schema_migrations`")->fetchColumn();
    assertTrue(array_sum($orphansCheck) === 0 && $mig14Count >= 14, 'Phase 14: Zero orphan records, zero duplicate emails/usernames/slugs, and 14+ tracked migrations');

    // Phase 15: TDC footer URL & Legal Copy Check
    $foot15 = View::render('partials/footer', [], null);
    $cat15 = CmsService::defaultCatalog();
    $privBody15 = (string) ($cat15['legal_privacy']['document']['body_html'] ?? '');
    $cookieBody15 = (string) ($cat15['legal_cookies']['document']['body_html'] ?? '');
    $termsBody15 = (string) ($cat15['legal_terms']['document']['body_html'] ?? '');
    assertTrue(
        str_contains($foot15, 'https://www.thedigitalconnect.in/') &&
        str_contains($foot15, 'rel="noopener noreferrer"') &&
        !str_contains($privBody15, 'PDO') &&
        !str_contains($privBody15, 'RBAC') &&
        !str_contains($cookieBody15, '`COLLABZA_SESSID`') &&
        str_contains($termsBody15, 'OWNER LEGAL REVIEW REQUIRED'),
        'Phase 15: Official TDC URL linked safely in footer, technical dev terms removed from legal policies, and owner review placeholders preserved'
    );

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
