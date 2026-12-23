<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo">Gujarat City Directory</span>
        <h1>Active COLLABZA Cities in Gujarat</h1>
        <p>Live platform availability and verified marketplace statistics across Gujarat cities activated by COLLABZA administration.</p>

        <form action="<?= url('/cities') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:10px;max-width:520px;margin-top:16px;">
            <input type="text" name="q" class="form-control" style="flex:1;min-width:210px;" value="<?= e($search) ?>" placeholder="Search an acquired Gujarat city...">
            <button type="submit" class="btn btn-primary btn-sm">Filter Cities</button>
            <?php if ($search !== ''): ?>
                <a href="<?= url('/cities') ?>" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (empty($cities)): ?>
            <div class="empty-state">
                <h2 style="margin:0 0 8px;">No Cities Activated Yet</h2>
                <p class="muted" style="max-width:540px;margin:0 auto 18px;">
                    City availability will update automatically here as COLLABZA Superadmin activates cities across Gujarat. In the meantime, creators and brands can still register and browse profiles platform-wide.
                </p>
                <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                    <a href="<?= url('/creators') ?>" class="btn btn-primary">Explore Creators</a>
                    <a href="<?= url('/contact') ?>" class="btn btn-outline">Contact COLLABZA</a>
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
                                    <div class="muted" style="font-size:0.84rem;">State: <?= e((string) $c['state_name']) ?></div>
                                </div>
                                <span class="pill pill-verified">Acquired &amp; Active</span>
                            </div>

                            <?php if (!empty($c['acquisition_notes'])): ?>
                                <p class="muted" style="margin:0 0 10px;font-size:0.84rem;"><?= e((string) $c['acquisition_notes']) ?></p>
                            <?php endif; ?>

                            <div class="stats-strip" style="margin-top:8px;">
                                <div class="stat-item">
                                    <strong><?= (int) $c['creators_count'] ?></strong>
                                    <span>Creators &amp; Influencers</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) $c['paid_creators_count'] ?></strong>
                                    <span>Active Paid Creators</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) $c['brands_count'] ?></strong>
                                    <span>Registered Brands</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?= (int) $c['total_members_count'] ?></strong>
                                    <span>Total Connected</span>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;padding-top:10px;border-top:1px solid var(--border-light);">
                            <span class="pill <?= !empty($c['has_support_partner']) ? 'pill-indigo' : 'pill-slate' ?>">
                                <?= !empty($c['has_support_partner']) ? 'Local Support Active' : 'Central Support Active' ?>
                            </span>
                            <a href="<?= url('/creators?city_id=' . (int) $c['id']) ?>" class="btn btn-primary btn-sm">Browse Talent &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
