<?php
$b = $brief;
$locationParts = array_filter([
    $b['locality_name'] ?? '',
    $b['city_name'] ?? '',
    $b['state_name'] ?? '',
]);
$locDisplay = $locationParts !== [] ? implode(', ', $locationParts) : (!empty($b['is_remote']) ? 'Remote / India' : 'India');
$deadlineDisplay = !empty($b['deadline']) ? (string) $b['deadline'] : ((string) ($b['project_duration'] ?? 'Flexible'));
$serviceGroups = is_array($b['service_groups'] ?? null) ? $b['service_groups'] : [];
?>
<section class="page-header" style="padding-bottom:28px;">
    <div class="container">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px;">
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                <a href="<?= url('/requirements') ?>" class="pill pill-slate">&larr; All Brand Briefs</a>
                <span class="pill pill-indigo"><?= e((string) ($b['category_name'] ?? 'Campaign')) ?></span>
                <?php if (!empty($b['subcategory_name'])): ?>
                    <span class="pill pill-slate"><?= e((string) $b['subcategory_name']) ?></span>
                <?php endif; ?>
                <span class="pill pill-verified"><?= e(ucwords(str_replace('_', ' ', (string) ($b['status'] ?? 'open')))) ?></span>
            </div>
            <?php
            $shareUrl = (string) ($briefPath ?? '/requirements');
            $shareTitle = (string) $b['title'] . ' — COLLABZA Brief';
            $shareText = 'Explore this collaboration brief on COLLABZA: ' . (string) $b['title'];
            $shareLabel = 'Share Brief';
            $shareClass = 'btn btn-outline btn-sm';
            require dirname(__DIR__) . '/partials/share_button.php';
            ?>
        </div>
        <h1><?= e((string) $b['title']) ?></h1>
        <p>
            Posted by <strong><?= e((string) ($b['brand_name'] ?? 'Verified Brand')) ?></strong>
            <?php if ((int) ($b['brand_verified'] ?? 0) === 1): ?>
                <span class="pill pill-verified" style="margin-left:4px;">Verified Brand</span>
            <?php endif; ?>
            &middot; <?= e($locDisplay) ?>
        </p>
    </div>
</section>

<section class="section" style="padding-top:16px;">
    <div class="container">
        <div class="profile-layout">
            <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
                <div class="card">
                    <h2 style="margin:0 0 12px;font-size:1.15rem;">Project Overview &amp; Scope</h2>
                    <?php if (!empty($b['description'])): ?>
                        <p style="margin:0 0 16px;color:var(--text-secondary);white-space:pre-line;line-height:1.7;"><?= e((string) $b['description']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($b['deliverables'])): ?>
                        <div style="padding-top:14px;border-top:1px solid var(--border-light);">
                            <h3 style="margin:0 0 8px;font-size:1rem;">Expected Deliverables</h3>
                            <p style="margin:0;color:var(--text-secondary);white-space:pre-line;"><?= e((string) $b['deliverables']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($serviceGroups !== []): ?>
                    <div class="card">
                        <h2 style="margin:0 0 12px;font-size:1.15rem;">Required Skills &amp; Categories</h2>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <?php foreach ($serviceGroups as $grp): ?>
                                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                    <span class="pill <?= !empty($grp['is_primary']) ? 'pill-indigo' : 'pill-slate' ?>" style="font-weight:700;"><?= e((string) $grp['name']) ?></span>
                                    <?php foreach ($grp['subcategories'] ?? [] as $sub): ?>
                                        <span class="pill pill-slate" style="font-size:0.75rem;"><?= e((string) $sub['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <h2 style="margin:0 0 12px;font-size:1.15rem;">Brief Specifications</h2>
                    <div class="kv-list">
                        <div class="kv-item">
                            <span>Estimated Budget</span>
                            <strong><?= e((string) $budget) ?></strong>
                        </div>
                        <div class="kv-item">
                            <span>Creators Needed</span>
                            <strong><?= (int) ($b['creators_needed'] ?? 1) ?></strong>
                        </div>
                        <div class="kv-item">
                            <span>Target Location</span>
                            <strong><?= e($locDisplay) ?></strong>
                        </div>
                        <div class="kv-item">
                            <span>Timeline / Deadline</span>
                            <strong><?= e($deadlineDisplay) ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <aside style="display:flex;flex-direction:column;gap:20px;">
                <div class="card">
                    <h2 style="margin:0 0 10px;font-size:1.1rem;">Interested in Collaborating?</h2>
                    <p class="muted" style="margin:0 0 16px;font-size:0.9rem;">
                        Creators send the first message after submitting an eligible quotation. Brand contact information stays private until unlocked during collaboration.
                    </p>
                    <?php if (($currentUser['role'] ?? '') === 'creator'): ?>
                        <a href="<?= url('/creator/leads') ?>" class="btn btn-primary" style="width:100%;justify-content:center;">Open Creator Lead Inbox</a>
                    <?php elseif (!empty($currentUser)): ?>
                        <a href="<?= url('/creators') ?>" class="btn btn-outline" style="width:100%;justify-content:center;">Browse Creators</a>
                    <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <a href="<?= url('/register/creator') ?>" class="btn btn-primary" style="width:100%;justify-content:center;">Join as Creator &amp; Apply</a>
                            <a href="<?= url('/login') ?>" class="btn btn-outline" style="width:100%;justify-content:center;">Sign In</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card" id="recommend-creator">
                    <h2 style="margin:0 0 8px;font-size:1.1rem;">Recommend a Creator</h2>
                    <p class="muted" style="margin:0 0 14px;font-size:0.88rem;">
                        Know a verified creator, model, blogger, or studio ideal for this brief? Recommend their profile so they can review the opportunity.
                    </p>
                    <?php if (!empty($currentUser)): ?>
                        <?php if ($eligibleCreators === []): ?>
                            <p class="muted" style="font-size:0.86rem;margin:0;">No eligible public creator profiles are available to recommend right now.</p>
                        <?php else: ?>
                            <form action="<?= url('/briefs/' . rawurlencode((string) $b['slug']) . '/recommend') ?>" method="POST" style="display:flex;flex-direction:column;gap:12px;">
                                <?= csrf_field() ?>
                                <div class="form-group">
                                    <label class="form-label" for="recommendCreatorSelect">Select Creator *</label>
                                    <select id="recommendCreatorSelect" name="creator_user_id" class="form-control" required>
                                        <option value="">Choose an active creator...</option>
                                        <?php foreach ($eligibleCreators as $ec): ?>
                                            <option value="<?= (int) $ec['user_id'] ?>">
                                                <?= e((string) $ec['display_name']) ?> (@<?= e((string) $ec['username']) ?>)
                                                <?= !empty($ec['city_name']) ? ' — ' . e((string) $ec['city_name']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="recommendNote">Short Note (optional)</label>
                                    <textarea id="recommendNote" name="message" class="form-control" rows="3" maxlength="500" placeholder="Why would they be a strong match for this campaign?"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Send Recommendation</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?= url('/login') ?>" class="btn btn-outline" style="width:100%;justify-content:center;">Sign In to Recommend a Creator</a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>
