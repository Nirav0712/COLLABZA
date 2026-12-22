<section class="auth-section">
    <div class="container">
        <div class="auth-card auth-card-narrow">
            <div style="margin-bottom:22px;">
                <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-auth">
                <span class="pill pill-indigo">Member Access</span>
                <h1 style="margin:10px 0 6px;font-size:1.75rem;font-weight:800;">Sign In to <span class="brand-gradient-text">COLLABZA</span></h1>
                <p style="margin:0;color:var(--text-secondary);font-size:0.94rem;">Access your Brand, Creator, or Admin workspace on <span style="opacity:0.8;">The</span> <strong>COLLABZA</strong>.</p>
            </div>

            <form action="<?= url('/login') ?>" method="POST" data-submit-loading>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="loginEmail">Email Address</label>
                    <input id="loginEmail" type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= old('email') ?>" placeholder="you@company.com" autocomplete="email" required>
                    <?= field_error($errors, 'email') ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="loginPassword">Password</label>
                    <div class="password-wrap">
                        <input id="loginPassword" type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-toggle-password="loginPassword" aria-pressed="false">Show</button>
                    </div>
                    <?= field_error($errors, 'password') ?>
                </div>

                <div style="margin-top:20px;">
                    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;" data-loading-text="Signing In...">Sign In</button>
                </div>
            </form>

            <div style="margin-top:22px;padding-top:16px;border-top:1px solid var(--border-light);display:flex;flex-direction:column;gap:8px;font-size:0.88rem;color:var(--text-secondary);text-align:center;">
                <span>New to COLLABZA?</span>
                <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                    <a href="<?= url('/register/brand') ?>" class="btn btn-outline btn-sm">Join as Brand (Free)</a>
                    <a href="<?= url('/register/creator') ?>" class="btn btn-outline btn-sm">Join as Creator</a>
                </div>
            </div>
        </div>
    </div>
</section>
