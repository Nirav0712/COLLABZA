<?php
$footer = [
    'brand_title' => 'The COLLABZA',
    'brand_subtitle' => 'Connecting brands with KYC-verified influencers, designers, photographers, videographers, and creative teams.',
    'tdc_prefix' => 'Developed by',
    'tdc_label' => 'TDC',
    'tdc_full_name' => 'The Digital Connect',
    'tdc_url' => null,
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
    // Fallback to safe defaults when rendered outside DB context
}
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid footer-grid-5">
            <div>
                <a href="<?= url('/') ?>" class="brand-logo" aria-label="The Collabza — COLLABZA Home">
                    <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-footer">
                </a>
                <p style="margin:0 0 6px;font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:#B8B2C0;">
                    <span style="opacity:0.75;">The</span> <strong style="color:#FFFFFF;font-family:var(--font-display);">COLLABZA</strong>
                </p>
                <p style="margin:0;color:#B8B2C0;font-size:0.88rem;max-width:290px;">
                    <?= e($appTagline ?? 'Where Brands Meet Creators.') ?> <?= e($footer['brand_subtitle']) ?>
                </p>
            </div>

            <div>
                <div class="footer-heading"><?= e($footer['marketplace_heading']) ?></div>
                <ul class="footer-links">
                    <li><a href="<?= url('/creators') ?>">Explore Creators</a></li>
                    <li><a href="<?= url('/requirements') ?>">Brand Requirements</a></li>
                    <li><a href="<?= url('/pricing') ?>">Membership Plans</a></li>
                    <li><a href="<?= url('/how-it-works') ?>">How It Works</a></li>
                    <li><a href="<?= url('/cities') ?>">Acquired Cities</a></li>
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
