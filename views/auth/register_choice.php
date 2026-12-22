<section class="auth-section">
    <div class="container" style="max-width:860px;">
        <div style="text-align:center;margin-bottom:32px;">
            <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-auth" style="margin:0 auto 14px;">
            <span class="pill pill-indigo">Get Started</span>
            <h1 style="margin:12px 0 8px;font-size:clamp(1.75rem,3vw,2.35rem);font-weight:800;">Join <span class="brand-gradient-text">COLLABZA</span></h1>
            <p style="color:var(--text-secondary);margin:0 auto;max-width:560px;">Choose your account track to continue. Brands register free; creators build verified profiles and unlock leads.</p>
        </div>

        <div class="grid-2">
            <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:20px;">
                <div>
                    <span class="pill pill-verified">100% Free Forever</span>
                    <h2 style="margin:14px 0 8px;font-size:1.35rem;">I am a Brand / Business</h2>
                    <p class="muted">Publish campaign requirements, compare creator quotations, shortlist verified professionals, and collaborate securely.</p>
                    <ul class="feature-list">
                        <li>Free registration &amp; business profile</li>
                        <li>Unlimited requirement publishing</li>
                        <li>Protected privacy &amp; direct collaboration</li>
                    </ul>
                </div>
                <a href="<?= url('/register/brand') ?>" class="btn btn-dark btn-lg" style="width:100%;">Register as Brand</a>
            </div>

            <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:20px;border-color:var(--border-info);">
                <div>
                    <span class="pill pill-indigo">Creators, Designers &amp; Agencies</span>
                    <h2 style="margin:14px 0 8px;font-size:1.35rem;">I am a Creator / Professional</h2>
                    <p class="muted">Showcase your creative profile, get ranked by locality and city, submit quotations, and grow with verified leads.</p>
                    <ul class="feature-list">
                        <li>Profile &amp; portfolio showcase</li>
                        <li>Locality &amp; city ranking eligibility</li>
                        <li>Annual membership &amp; KYC verification</li>
                    </ul>
                </div>
                <a href="<?= url('/register/creator') ?>" class="btn btn-primary btn-lg" style="width:100%;">Register as Creator</a>
            </div>
        </div>

        <p style="text-align:center;margin-top:24px;color:var(--text-secondary);font-size:0.92rem;">
            Already have an account? <a href="<?= url('/login') ?>" style="color:var(--brand-primary);font-weight:700;">Sign in here</a>
        </p>
    </div>
</section>
