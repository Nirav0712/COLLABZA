<?php
$footer = [
    'brand_title' => 'The COLLABZA',
    'brand_subtitle' => 'COLLABZA connects brands with creators, influencers, models, designers and creative professionals to make meaningful collaborations easier.',
    'tdc_prefix' => 'Developed by',
    'tdc_label' => 'TDC',
    'tdc_full_name' => 'The Digital Connect',
    'tdc_url' => 'https://www.thedigitalconnect.in/',
    'show_blog_link' => true,
    'show_support_link' => true,
    'show_inquiry_link' => true,
    'show_cookie_link' => true,
    'marketplace_heading' => 'Marketplace',
    'legal_heading' => 'Legal',
    'resources_heading' => 'Resources',
    'trust_heading' => 'Platform Trust',
];
try {
    $footer = (new \App\Services\CmsService(\App\Core\Bootstrap::db()))->footerData();
} catch (\Throwable $e) {
    // Fallback to clean defaults when rendered outside DB context
}
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-brand-bar">
            <a href="<?= url('/') ?>" class="brand-logo" aria-label="The Collabza — COLLABZA Home">
                <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-footer" style="margin-bottom:0;">
            </a>
            <div style="flex:1;min-width:240px;">
                <div style="font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:#B8B2C0;margin-bottom:4px;">
                    <span style="opacity:0.78;">The</span> <strong style="color:#FFFFFF;font-family:var(--font-display);">COLLABZA</strong> &middot; <?= e($appTagline ?? 'Where Brands Meet Creators.') ?>
                </div>
                <p style="margin:0;color:#B8B2C0;font-size:0.9rem;max-width:720px;line-height:1.55;">
                    <?= e($footer['brand_subtitle']) ?>
                </p>
            </div>
        </div>

        <div class="footer-grid footer-cols-4">
            <div>
                <div class="footer-heading"><?= e($footer['marketplace_heading']) ?></div>
                <ul class="footer-links">
                    <li><a href="<?= url('/creators') ?>">Explore Creators</a></li>
                    <li><a href="<?= url('/requirements') ?>">Brand Requirements</a></li>
                    <li><a href="<?= url('/pricing') ?>">Membership Plans</a></li>
                    <li><a href="<?= url('/how-it-works') ?>">How It Works</a></li>
                    <li><a href="<?= url('/cities') ?>">City Directory</a></li>
                </ul>
            </div>

            <div>
                <div class="footer-heading"><?= e($footer['legal_heading']) ?></div>
                <ul class="footer-links">
                    <li><a href="<?= url('/terms') ?>">Terms &amp; Conditions</a></li>
                    <li><a href="<?= url('/privacy') ?>">Privacy Policy</a></li>
                    <?php if ($footer['show_cookie_link']): ?>
                        <li><a href="<?= url('/cookie-policy') ?>">Cookie Policy</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div>
                <div class="footer-heading"><?= e($footer['resources_heading']) ?></div>
                <ul class="footer-links">
                    <?php if ($footer['show_blog_link']): ?>
                        <li><a href="<?= url('/blog') ?>">Blogs</a></li>
                    <?php endif; ?>
                    <?php if ($footer['show_support_link']): ?>
                        <li><a href="<?= url('/support') ?>">Support</a></li>
                    <?php endif; ?>
                    <?php if ($footer['show_inquiry_link']): ?>
                        <li><a href="<?= url('/contact') ?>">Contact Us</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div>
                <div class="footer-heading"><?= e($footer['trust_heading']) ?></div>
                <ul class="footer-links">
                    <li><a href="<?= url('/how-it-works#staged-leads') ?>">Staged Lead Distribution</a></li>
                    <li><a href="<?= url('/pricing#ranking') ?>">Hyperlocal City &amp; Area Ranking</a></li>
                    <li><a href="<?= url('/how-it-works#kyc') ?>">KYC Verification Policy</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> COLLABZA. All rights reserved.</span>
            <span>
                <?= e($footer['tdc_prefix']) ?>
                <?php if (!empty($footer['tdc_url'])): ?>
                    <a href="<?= e((string) $footer['tdc_url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($footer['tdc_full_name']) ?>" style="color:#FFFFFF;font-weight:700;text-decoration:underline;text-underline-offset:3px;"><?= e($footer['tdc_label']) ?></a>
                <?php else: ?>
                    <strong title="<?= e($footer['tdc_full_name']) ?>" style="color:#FFFFFF;font-weight:700;"><?= e($footer['tdc_label']) ?></strong>
                <?php endif; ?>
            </span>
        </div>
    </div>
</footer>
