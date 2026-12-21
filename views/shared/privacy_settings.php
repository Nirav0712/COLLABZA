<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-indigo">Instagram-Style Privacy</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Profile &amp; Contact Privacy Controls</h1>
            <p class="muted" style="margin:0;">Control who can view your profile, portfolio, social links, and email/WhatsApp URLs.</p>
        </div>
        <?php if (!empty($profile['username'])): ?>
            <a href="<?= url(((string) ($user['role'] ?? 'creator') === 'brand' ? '/brands/' : '/creators/') . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline btn-sm">Preview Public Page</a>
        <?php endif; ?>
    </div>

    <div class="alert alert-info" style="margin-top:0;">
        <strong>Mobile Number Protection:</strong> Your mobile number is <strong>never</strong> exposed publicly—even when your profile is set to Public. Mobile numbers only unlock inside a specific collaboration thread after the creator initiates messaging (Phase 07).
    </div>

    <form action="<?= url($baseRoute) ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="pvProfile">Overall Profile Visibility</label>
                <select id="pvProfile" name="profile_visibility" class="form-control">
                    <?php $pv = (string) ($privacy['profile_visibility'] ?? 'public'); ?>
                    <option value="public" <?= $pv === 'public' ? 'selected' : '' ?>>Public (Visible in directory &amp; public URL)</option>
                    <option value="followers" <?= $pv === 'followers' ? 'selected' : '' ?>>Followers Only (Approved followers only)</option>
                    <option value="private" <?= $pv === 'private' ? 'selected' : '' ?>>Private (Only you and admins)</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="pvAbout">About, Skills &amp; Bio Visibility</label>
                <select id="pvAbout" name="about_visibility" class="form-control">
                    <?php $av = (string) ($privacy['about_visibility'] ?? 'public'); ?>
                    <option value="public" <?= $av === 'public' ? 'selected' : '' ?>>Public</option>
                    <option value="followers" <?= $av === 'followers' ? 'selected' : '' ?>>Followers Only</option>
                    <option value="private" <?= $av === 'private' ? 'selected' : '' ?>>Private</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="pvPortfolio">Portfolio Gallery Visibility</label>
                <select id="pvPortfolio" name="portfolio_visibility" class="form-control">
                    <?php $portv = (string) ($privacy['portfolio_visibility'] ?? 'public'); ?>
                    <option value="public" <?= $portv === 'public' ? 'selected' : '' ?>>Public</option>
                    <option value="followers" <?= $portv === 'followers' ? 'selected' : '' ?>>Followers Only</option>
                    <option value="private" <?= $portv === 'private' ? 'selected' : '' ?>>Private</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="pvSocial">Social &amp; External Links Visibility</label>
                <select id="pvSocial" name="social_links_visibility" class="form-control">
                    <?php $sv = (string) ($privacy['social_links_visibility'] ?? 'public'); ?>
                    <option value="public" <?= $sv === 'public' ? 'selected' : '' ?>>Public</option>
                    <option value="followers" <?= $sv === 'followers' ? 'selected' : '' ?>>Followers Only</option>
                    <option value="private" <?= $sv === 'private' ? 'selected' : '' ?>>Private</option>
                </select>
            </div>

            <div class="form-group full">
                <label class="form-label" for="pvContact">Email &amp; Personal WhatsApp Link Visibility</label>
                <select id="pvContact" name="contact_visibility" class="form-control">
                    <?php $cv = (string) ($privacy['contact_visibility'] ?? 'private'); ?>
                    <option value="private" <?= $cv === 'private' ? 'selected' : '' ?>>Private (Recommended — hidden from public &amp; followers)</option>
                    <option value="followers" <?= $cv === 'followers' ? 'selected' : '' ?>>Followers Only (Visible to approved followers)</option>
                    <option value="public" <?= $cv === 'public' ? 'selected' : '' ?>>Public (Visible on public profile; mobile still stays hidden)</option>
                </select>
            </div>
        </div>

        <div style="margin-top:20px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving Privacy...">Save Privacy Settings</button>
        </div>
    </form>
</div>
