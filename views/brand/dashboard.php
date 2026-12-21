<div class="card">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">
        <div>
            <span class="pill pill-verified">Brand Workspace &middot; Free Plan</span>
            <h1 style="margin:10px 0 4px;font-size:1.65rem;font-weight:800;">Welcome, <?= e($profile['display_name'] ?? $user['full_name'] ?? 'Brand') ?></h1>
            <p class="muted" style="margin:0;">Signed in as <?= e($user['full_name'] ?? '') ?> (<?= e($user['email'] ?? '') ?>)</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= url('/brand/profile') ?>" class="btn btn-primary">Edit Brand Profile</a>
            <?php if (!empty($profile['username'])): ?>
                <a href="<?= url('/brands/' . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline">Public Brand Page</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid-3">
    <div class="card">
        <span class="pill pill-indigo">Profile Completion</span>
        <div class="price-amount"><?= (int) ($completion['percent'] ?? 0) ?>%</div>
        <div class="progress-track">
            <div class="progress-fill" style="width:<?= (int) ($completion['percent'] ?? 0) ?>%;"></div>
        </div>
        <?php if (!empty($completion['missing'])): ?>
            <p class="muted" style="font-size:0.84rem;">Missing: <?= e(implode(', ', array_slice($completion['missing'], 0, 3))) ?></p>
        <?php else: ?>
            <p class="muted" style="font-size:0.84rem;">Your brand profile is 100% complete.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <span class="pill pill-verified">Visibility &amp; Links</span>
        <div class="price-amount" style="font-size:1.4rem;"><?= e(ucfirst((string) ($privacy['profile_visibility'] ?? 'public'))) ?></div>
        <p class="muted" style="font-size:0.86rem;margin-top:8px;">
            Showcase Items: <strong><?= (int) ($portfolioCount ?? 0) ?></strong> &middot;
            Links: <strong><?= (int) ($socialCount ?? 0) ?></strong>
        </p>
    </div>

    <div class="card">
        <span class="pill pill-indigo">Campaign Briefs</span>
        <div class="price-amount" style="font-size:1.4rem;"><?= count($brandRequirements ?? []) ?> Briefs</div>
        <p class="muted" style="font-size:0.86rem;margin-top:8px;">
            <a href="<?= url('/brand/requirements/create') ?>" style="color:var(--brand-primary);font-weight:700;">Post Requirement &rarr;</a>
            &middot; <a href="<?= url('/conversations') ?>" style="color:var(--brand-primary);font-weight:600;">Chats</a>
        </p>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
        <h2 style="margin:0;font-size:1.15rem;">Brand Profile Summary</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/brand/portfolio') ?>" class="btn btn-sm btn-outline">Campaign Showcase</a>
            <a href="<?= url('/brand/links') ?>" class="btn btn-sm btn-outline">Social Links</a>
            <a href="<?= url('/brand/privacy') ?>" class="btn btn-sm btn-outline">Privacy</a>
        </div>
    </div>

    <div class="kv-list">
        <div class="kv-item">
            <span>Brand / Business Name</span>
            <strong><?= e($profile['display_name'] ?? 'Not set') ?></strong>
        </div>
        <div class="kv-item">
            <span>Business Category</span>
            <strong><?= e($profile['category_name'] ?? 'Not selected') ?></strong>
        </div>
        <div class="kv-item">
            <span>Location</span>
            <strong>
                <?= e(trim((!empty($profile['locality_name']) ? $profile['locality_name'] . ', ' : '') . ($profile['city_name'] ?? 'Not set'))) ?>
            </strong>
        </div>
        <div class="kv-item">
            <span>Website</span>
            <strong><?= !empty($profile['website_url']) ? e($profile['website_url']) : 'Not added yet' ?></strong>
        </div>
        <div class="kv-item" style="grid-column:1 / -1;">
            <span>Brand Description</span>
            <strong><?= !empty($profile['bio']) ? e($profile['bio']) : 'Add a short brand description in Brand Profile so creators understand your campaigns.' ?></strong>
        </div>
    </div>
</div>
