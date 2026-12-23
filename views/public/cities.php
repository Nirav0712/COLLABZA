<?php
$selectedStateId = (int) ($stateId ?? 0);
$statesList = $states ?? [];
?>
<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo">India City Directory</span>
        <h1>Active Creator &amp; Brand Communities</h1>
        <p>Verified COLLABZA cities with active registered communities across India. Counts reflect real, active platform members only.</p>

        <form action="<?= url('/cities') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:10px;max-width:720px;margin-top:16px;">
            <?php if ($statesList !== []): ?>
                <select name="state_id" class="form-control" style="max-width:240px;">
                    <option value="">All States &amp; UTs</option>
                    <?php foreach ($statesList as $st): ?>
                        <option value="<?= (int) $st['id'] ?>" <?= $selectedStateId === (int) $st['id'] ? 'selected' : '' ?>>
                            <?= e((string) $st['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" value="<?= e($search) ?>" placeholder="Search city or state...">
            <button type="submit" class="btn btn-primary btn-sm">Filter Cities</button>
            <?php if ($search !== '' || $selectedStateId > 0): ?>
                <a href="<?= url('/cities') ?>" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (empty($cities)): ?>
            <div class="empty-state">
                <h2 style="margin:0 0 8px;">No Active Community Cities Yet</h2>
                <p class="muted" style="max-width:560px;margin:0 auto 18px;">
                    Active city communities appear here once a city is launched and has verified creators or brands registered. You can still browse all creators or post a brief platform-wide.
                </p>
                <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                    <a href="<?= url('/creators') ?>" class="btn btn-primary">Explore Creators</a>
                    <a href="<?= url('/contact') ?>" class="btn btn-outline">Contact Us</a>
                </div>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($cities as $c): ?>
                    <article class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:8px;">
                                <div>
                                    <h2 style="margin:0;font-size:1.22rem;font-weight:800;"><?= e((string) $c['name']) ?></h2>
                                    <div class="muted" style="font-size:0.84rem;"><?= e((string) ($c['state_name'] ?? 'India')) ?></div>
                                </div>
                                <span class="pill pill-verified">Active Community</span>
                            </div>

                            <?php if (!empty($c['acquisition_notes'])): ?>
                                <p class="muted" style="margin:0 0 10px;font-size:0.84rem;"><?= e((string) $c['acquisition_notes']) ?></p>
                            <?php endif; ?>

                            <div class="stats-strip" style="margin-top:8px;">
                                <div class="stat-item">
                                    <strong><?= (int) ($c['total_members_count'] ?? 0) ?></strong>
                                    <span>Connected Members</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) ($c['creators_count'] ?? 0) ?></strong>
                                    <span>All Creators</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) ($c['influencers_count'] ?? 0) ?></strong>
                                    <span>Influencers</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) ($c['models_count'] ?? 0) ?></strong>
                                    <span>Models</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) ($c['food_bloggers_count'] ?? 0) ?></strong>
                                    <span>Food Bloggers</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) ($c['other_creators_count'] ?? 0) ?></strong>
                                    <span>Other Creators</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) ($c['brands_count'] ?? 0) ?></strong>
                                    <span>Brands</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) ($c['paid_creators_count'] ?? 0) ?></strong>
                                    <span>Paid Creators</span>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;padding-top:10px;border-top:1px solid var(--border-light);">
                            <span class="pill <?= !empty($c['has_support_partner']) ? 'pill-indigo' : 'pill-slate' ?>">
                                <?= !empty($c['has_support_partner']) ? 'Local Support Team' : 'Central Support' ?>
                            </span>
                            <a href="<?= url('/creators?city=' . rawurlencode((string) $c['name'])) ?>" class="btn btn-primary btn-sm">Browse Talent &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
