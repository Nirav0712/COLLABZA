<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div style="margin-bottom:24px;">
                <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-auth">
                <span class="pill pill-indigo">Creator &amp; Professional Track</span>
                <h1 style="margin:10px 0 6px;font-size:1.75rem;font-weight:800;">Register as a Creator</h1>
                <p style="margin:0;color:var(--text-secondary);font-size:0.94rem;">Build your professional profile on <strong>COLLABZA</strong> to showcase work and quote on brand briefs.</p>
            </div>

            <form action="<?= url('/register/creator') ?>" method="POST" data-submit-loading>
                <?= csrf_field() ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="creatorFullName">Full Legal Name <span class="req">*</span></label>
                        <input id="creatorFullName" type="text" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" value="<?= old('full_name') ?>" placeholder="Your Full Name" required>
                        <?= field_error($errors, 'full_name') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorDisplayName">Professional Display Name <span class="req">*</span></label>
                        <input id="creatorDisplayName" type="text" name="display_name" class="form-control <?= isset($errors['display_name']) ? 'is-invalid' : '' ?>" value="<?= old('display_name') ?>" placeholder="Your Studio or Brand Name" required>
                        <?= field_error($errors, 'display_name') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorEmail">Email Address <span class="req">*</span></label>
                        <input id="creatorEmail" type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= old('email') ?>" placeholder="creator@example.com" required>
                        <?= field_error($errors, 'email') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorMobile">Mobile Number <span class="req">*</span></label>
                        <input id="creatorMobile" type="tel" name="mobile_number" class="form-control <?= isset($errors['mobile_number']) ? 'is-invalid' : '' ?>" value="<?= old('mobile_number') ?>" placeholder="9876543210" required>
                        <?= field_error($errors, 'mobile_number') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorCategory">Professional Category <span class="req">*</span></label>
                        <select id="creatorCategory" name="category_id" class="form-control <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Select category...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= old('category_id') === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'category_id') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorType">Professional Role</label>
                        <select id="creatorType" name="account_type" class="form-control <?= isset($errors['account_type']) ? 'is-invalid' : '' ?>">
                            <?php foreach ($creatorTypes as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= old('account_type', 'influencer') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'account_type') ?>
                    </div>

                    <div class="form-group full">
                        <?php require dirname(__DIR__) . '/partials/location_picker.php'; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorCity">City <span class="req">*</span></label>
                        <select id="creatorCity" name="city_id" class="form-control <?= isset($errors['city_id']) ? 'is-invalid' : '' ?>" data-city-select required>
                            <option value="">Select city...</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= (int) $city['id'] ?>" <?= old('city_id') === (string) $city['id'] ? 'selected' : '' ?>>
                                    <?= e($city['name']) ?><?= !empty($city['state_name']) ? ', ' . e($city['state_name']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'city_id') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorLocality">Locality / Area</label>
                        <select id="creatorLocality" name="locality_id" class="form-control <?= isset($errors['locality_id']) ? 'is-invalid' : '' ?>" data-locality-select>
                            <option value="">Select locality (optional)...</option>
                            <?php foreach ($localities as $loc): ?>
                                <option value="<?= (int) $loc['id'] ?>" data-city-id="<?= (int) $loc['city_id'] ?>" <?= old('locality_id') === (string) $loc['id'] ? 'selected' : '' ?>>
                                    <?= e($loc['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'locality_id') ?>
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="creatorBio">Short Professional Introduction <span class="req">*</span></label>
                        <textarea id="creatorBio" name="bio" rows="3" class="form-control <?= isset($errors['bio']) ? 'is-invalid' : '' ?>" placeholder="Describe your creative specialty, experience, and typical deliverables (do not include phone/email here)..." required><?= old('bio') ?></textarea>
                        <?= field_error($errors, 'bio') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorPassword">Password <span class="req">*</span></label>
                        <div class="password-wrap">
                            <input id="creatorPassword" type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" minlength="8" required>
                            <button type="button" class="password-toggle" data-toggle-password="creatorPassword" aria-pressed="false">Show</button>
                        </div>
                        <span class="field-hint">Min 8 chars, including a letter and a number.</span>
                        <?= field_error($errors, 'password') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="creatorPasswordConfirm">Confirm Password <span class="req">*</span></label>
                        <div class="password-wrap">
                            <input id="creatorPasswordConfirm" type="password" name="password_confirmation" class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>" minlength="8" required>
                            <button type="button" class="password-toggle" data-toggle-password="creatorPasswordConfirm" aria-pressed="false">Show</button>
                        </div>
                        <?= field_error($errors, 'password_confirmation') ?>
                    </div>

                    <div class="form-group full" style="display:flex;flex-direction:column;gap:10px;">
                        <label class="checkbox-row">
                            <input type="checkbox" name="terms_accepted" value="1" <?= old('terms_accepted') === '1' ? 'checked' : '' ?> required>
                            <span>I agree to COLLABZA&rsquo;s <a href="<?= url('/terms') ?>" target="_blank" rel="noopener noreferrer" style="color:var(--brand-primary);font-weight:700;">Terms &amp; Conditions</a> and mandatory KYC verification rules. <span class="req">*</span></span>
                        </label>
                        <?= field_error($errors, 'terms_accepted') ?>

                        <label class="checkbox-row">
                            <input type="checkbox" name="privacy_accepted" value="1" <?= old('privacy_accepted') === '1' ? 'checked' : '' ?> required>
                            <span>I have read and accept COLLABZA&rsquo;s <a href="<?= url('/privacy') ?>" target="_blank" rel="noopener noreferrer" style="color:var(--brand-primary);font-weight:700;">Privacy Policy</a>. <span class="req">*</span></span>
                        </label>
                        <?= field_error($errors, 'privacy_accepted') ?>

                        <label class="checkbox-row">
                            <input type="checkbox" name="marketing_consent" value="1" <?= old('marketing_consent') === '1' ? 'checked' : '' ?>>
                            <span class="muted">Optional: Send me platform news, ranking tips, and product announcements (optional, unchecked by default).</span>
                        </label>
                    </div>
                </div>

                <div style="margin-top:22px;">
                    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;" data-loading-text="Creating Creator Account...">Create Creator Account</button>
                </div>
            </form>

            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border-light);display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:0.88rem;color:var(--text-secondary);">
                <span>Hiring talent as a brand? <a href="<?= url('/register/brand') ?>" style="color:var(--brand-primary);font-weight:700;">Brand Signup (Free)</a></span>
                <span>Have an account? <a href="<?= url('/login') ?>" style="color:var(--brand-primary);font-weight:700;">Sign In</a></span>
            </div>
        </div>
    </div>
</section>
