<div class="card">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">
        <div>
            <span class="pill pill-indigo">Creator Workspace</span>
            <h1 style="margin:10px 0 4px;font-size:1.65rem;font-weight:800;">
                Welcome, <?= e($profile['display_name'] ?? $user['full_name'] ?? 'Creator') ?>
                <?php if ((int) ($profile['is_verified'] ?? 0) === 1): ?>
                    <span class="pill pill-verified" style="vertical-align:middle;margin-left:6px;">KYC Verified</span>
                <?php endif; ?>
            </h1>
            <p class="muted" style="margin:0;">@<?= e($profile['username'] ?? '') ?> &middot; Visibility: <strong><?= e(ucfirst((string) ($privacy['profile_visibility'] ?? 'public'))) ?></strong></p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= url('/creator/profile') ?>" class="btn btn-primary">Edit Creator Profile</a>
            <?php if (!empty($profile['username'])): ?>
                <a href="<?= url('/creators/' . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline">Public Profile</a>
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
            <p class="muted" style="font-size:0.84rem;">Next: <?= e(implode(', ', array_slice($completion['missing'], 0, 3))) ?></p>
        <?php else: ?>
            <p class="muted" style="font-size:0.84rem;">Profile checklist complete.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <?php
        $hasPendingPay = false;
        foreach ($payments ?? [] as $payItem) {
            if (in_array((string) $payItem['status'], ['pending', 'under_review'], true)) {
                $hasPendingPay = true;
                break;
            }
        }
        $memStatusLabel = 'Not Purchased';
        $memPillClass = 'pill-slate';
        if (!empty($activeMembership)) {
            $memStatusLabel = 'Active';
            $memPillClass = 'pill-verified';
        } elseif ($hasPendingPay) {
            $memStatusLabel = 'Payment Pending';
            $memPillClass = 'pill-amber';
        } elseif (!empty($membership['status']) && (string) $membership['status'] === 'expired') {
            $memStatusLabel = 'Expired';
            $memPillClass = 'pill-danger';
        } elseif (!empty($payments) && (string) $payments[0]['status'] === 'rejected') {
            $memStatusLabel = 'Rejected';
            $memPillClass = 'pill-danger';
        }
        ?>
        <span class="pill <?= $memPillClass ?>">Annual Membership</span>
        <div class="price-amount" style="font-size:1.35rem;"><?= e($memStatusLabel) ?></div>
        <?php if (!empty($activeMembership)): ?>
            <p class="muted" style="font-size:0.85rem;margin-top:8px;">
                <strong><?= e((string) $activeMembership['package_name']) ?></strong> &middot; <?= (int) ($remainingDays ?? 0) ?> days left (Expires <?= e((string) $activeMembership['expiry_date']) ?>)
            </p>
        <?php else: ?>
            <p class="muted" style="font-size:0.85rem;margin-top:8px;">
                <a href="<?= url('/creator/membership') ?>" style="color:var(--brand-primary);font-weight:700;">Manage Membership &amp; Payments &rarr;</a>
            </p>
        <?php endif; ?>
    </div>

    <div class="card">
        <?php
        $kycStatus = (string) ($verification['status'] ?? 'not_submitted');
        $kycPill = $kycStatus === 'approved' ? 'pill-verified' : (in_array($kycStatus, ['rejected', 'reupload_required'], true) ? 'pill-danger' : ($kycStatus === 'pending_review' ? 'pill-amber' : 'pill-slate'));
        ?>
        <span class="pill <?= $kycPill ?>">Identity (KYC)</span>
        <div class="price-amount" style="font-size:1.35rem;"><?= e(ucwords(str_replace('_', ' ', $kycStatus))) ?></div>
        <p class="muted" style="font-size:0.85rem;margin-top:8px;">
            <?php if ($kycStatus === 'approved' && (int) ($profile['is_verified'] ?? 0) === 1): ?>
                Your KYC is approved and your Verified badge is active.
            <?php else: ?>
                <a href="<?= url('/creator/kyc') ?>" style="color:var(--brand-primary);font-weight:700;">Open KYC Verification &rarr;</a>
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
        <h2 style="margin:0;font-size:1.15rem;">Creator Showcase &amp; Quick Actions</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/creator/membership') ?>" class="btn btn-sm btn-primary">Membership &amp; Payments</a>
            <a href="<?= url('/creator/kyc') ?>" class="btn btn-sm btn-outline">KYC Verification</a>
            <a href="<?= url('/creator/portfolio') ?>" class="btn btn-sm btn-outline">Portfolio (<?= (int) ($portfolioCount ?? 0) ?>)</a>
            <a href="<?= url('/creator/links') ?>" class="btn btn-sm btn-outline">Links (<?= (int) ($socialCount ?? 0) ?>)</a>
        </div>
    </div>

    <div class="kv-list">
        <div class="kv-item">
            <span>Display Name &amp; Headline</span>
            <strong><?= e($profile['display_name'] ?? 'Not set') ?><?= !empty($profile['tagline']) ? ' — ' . e($profile['tagline']) : '' ?></strong>
        </div>
        <div class="kv-item">
            <span>Category &amp; Specialty</span>
            <strong>
                <?= e($profile['category_name'] ?? 'Not selected') ?>
                <?= !empty($profile['subcategory_name']) ? ' / ' . e($profile['subcategory_name']) : '' ?>
            </strong>
        </div>
        <div class="kv-item">
            <span>Location</span>
            <strong>
                <?= e(trim((!empty($profile['locality_name']) ? $profile['locality_name'] . ', ' : '') . ($profile['city_name'] ?? 'Not set'))) ?>
            </strong>
        </div>
        <div class="kv-item">
            <span>Starting Price &amp; Experience</span>
            <strong>
                <?= !empty($profile['starting_price']) ? 'INR ' . e(number_format((float) $profile['starting_price'])) : 'On request' ?>
                <?= !empty($profile['experience']) ? ' · ' . e($profile['experience']) : '' ?>
            </strong>
        </div>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
        <h2 style="margin:0;font-size:1.15rem;">Your Rankings &amp; Lead Inbox</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/creator/rankings') ?>" class="btn btn-sm btn-outline">My Rankings (<?= count($creatorRankings ?? []) ?>)</a>
            <a href="<?= url('/creator/leads') ?>" class="btn btn-sm btn-primary">Lead Inbox (<?= (int) ($leadCount ?? 0) ?>)</a>
        </div>
    </div>
    <?php if (empty($creatorRankings)): ?>
        <p class="muted" style="margin:0;font-size:0.88rem;">No active geographic rankings calculated yet. Open <a href="<?= url('/creator/rankings') ?>" style="color:var(--brand-primary);font-weight:600;">My Rankings</a> to check your eligibility status.</p>
    <?php else: ?>
        <div class="kv-list">
            <?php foreach (array_slice($creatorRankings, 0, 4) as $rk): ?>
                <div class="kv-item">
                    <span><?= e(ucfirst((string) $rk['location_type']) . ' · ' . (string) ($rk['category_name'] ?? 'General')) ?></span>
                    <strong><?= e((string) $rk['location_name']) ?>: #<?= (int) $rk['rank_position'] ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
        <h2 style="margin:0;font-size:1.15rem;">Collaboration Recommendations</h2>
        <a href="<?= url('/creator/recommendations') ?>" class="btn btn-sm btn-outline">
            View All<?= !empty($recommendationCount) ? ' (' . (int) $recommendationCount . ' Pending)' : '' ?>
        </a>
    </div>
    <?php if (empty($recentRecommendations)): ?>
        <p class="muted" style="margin:0;font-size:0.88rem;">No recommendations received yet. When members recommend your profile on active brand briefs, opportunities appear here.</p>
    <?php else: ?>
        <div class="kv-list">
            <?php foreach ($recentRecommendations as $rec): ?>
                <div class="kv-item">
                    <span><?= e((string) ($rec['brand_name'] ?? 'Brand')) ?> &middot; Recommended by <?= e((string) ($rec['recommender_name'] ?? 'Member')) ?></span>
                    <a href="<?= url('/briefs/' . rawurlencode((string) $rec['brief_slug'])) ?>" style="font-weight:700;color:var(--brand-primary);"><?= e((string) $rec['brief_title']) ?></a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
