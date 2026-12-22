<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="<?= url('/') ?>" class="brand-logo" aria-label="The Collabza — COLLABZA Home">
                    <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-footer">
                </a>
                <p style="margin:0 0 6px;font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:#B8B2C0;">
                    <span style="opacity:0.75;">The</span> <strong style="color:#FFFFFF;font-family:var(--font-display);">COLLABZA</strong>
                </p>
                <p style="margin:0;color:#B8B2C0;font-size:0.9rem;max-width:300px;">
                    <?= e($appTagline ?? 'Where Brands Meet Creators.') ?> Connecting brands with KYC-verified influencers, designers, photographers, videographers, and agencies.
                </p>
            </div>

            <div>
                <div class="footer-heading">Marketplace</div>
                <ul class="footer-links">
                    <li><a href="<?= url('/creators') ?>">Explore Creators</a></li>
                    <li><a href="<?= url('/requirements') ?>">Brand Requirements</a></li>
                    <li><a href="<?= url('/pricing') ?>">Creator Memberships</a></li>
                    <li><a href="<?= url('/how-it-works') ?>">How It Works</a></li>
                </ul>
            </div>

            <div>
                <div class="footer-heading">For Talent & Brands</div>
                <ul class="footer-links">
                    <li><a href="<?= url('/register?role=brand') ?>">Post a Requirement (Free)</a></li>
                    <li><a href="<?= url('/register?role=creator') ?>">Apply as a Creator</a></li>
                    <li><a href="<?= url('/how-it-works#privacy') ?>">Privacy & Mobile Unlock</a></li>
                    <li><a href="<?= url('/how-it-works#kyc') ?>">KYC Verification Policy</a></li>
                </ul>
            </div>

            <div>
                <div class="footer-heading">Platform Trust</div>
                <ul class="footer-links">
                    <li><a href="<?= url('/how-it-works#staged-leads') ?>">Staged Lead Distribution</a></li>
                    <li><a href="<?= url('/pricing#ranking') ?>">Hyperlocal City & Area Ranking</a></li>
                    <li><a href="<?= url('/login') ?>">Member Sign In</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> COLLABZA. All rights reserved.</span>
            <span>Built on PHP 8 + MySQL &middot; Privacy-First Marketplace</span>
        </div>
    </div>
</footer>
