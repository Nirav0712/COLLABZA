<section class="section">
    <div class="container" style="max-width:560px;">
        <div class="card" style="padding:32px;text-align:center;">
            <span class="pill pill-indigo"><?= $isRegister ? 'Phase 03 Upcoming' : 'Authentication' ?></span>
            <h1 style="margin:14px 0 10px;font-size:1.75rem;">
                <?= $isRegister ? 'Create Your COLLABZA Account' : 'Sign In to COLLABZA' ?>
            </h1>
            <p class="muted" style="margin-bottom:22px;">
                Selected track: <strong><?= e(ucfirst($role ?? 'creator')) ?></strong>. Full registration, password hashing, CSRF-protected login, password reset, and profile onboarding will be implemented in <strong>Phase 03</strong>.
            </p>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="<?= url('/') ?>" class="btn btn-primary">Back to Homepage</a>
                <a href="<?= url('/creators') ?>" class="btn btn-outline">Browse Creators</a>
            </div>
        </div>
    </div>
</section>
