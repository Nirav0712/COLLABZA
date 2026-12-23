<div class="dashboard-header">
    <div>
        <h1>Recommended Collaboration Opportunities</h1>
        <p class="muted" style="margin:4px 0 0;">Public brand briefs that peers or clients thought fit your skills and portfolio.</p>
    </div>
    <a href="<?= url('/creator/leads') ?>" class="btn btn-outline btn-sm">Open Lead Inbox</a>
</div>

<?php if ($recommendations === []): ?>
    <div class="empty-state">
        <h2 style="margin:0 0 8px;font-size:1.35rem;">No Recommendations Yet</h2>
        <p class="muted" style="margin:0 auto 16px;max-width:460px;">When community members or partners recommend your profile for an active brand brief, opportunities appear here.</p>
        <a href="<?= url('/requirements') ?>" class="btn btn-primary">Explore Active Brand Briefs</a>
    </div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($recommendations as $rec): ?>
            <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
                        <span class="pill pill-indigo"><?= e((string) ($rec['category_name'] ?? 'Campaign')) ?></span>
                        <?php
                        $st = (string) ($rec['status'] ?? 'pending');
                        $pillCls = $st === 'pending' ? 'pill-amber' : ($st === 'viewed' ? 'pill-verified' : 'pill-slate');
                        ?>
                        <span class="pill <?= $pillCls ?>"><?= e(ucfirst($st)) ?></span>
                    </div>
                    <h3 style="margin:0 0 6px;">
                        <a href="<?= url('/briefs/' . rawurlencode((string) $rec['brief_slug'])) ?>" style="color:inherit;"><?= e((string) $rec['brief_title']) ?></a>
                    </h3>
                    <p class="muted" style="margin:0 0 10px;font-size:0.86rem;">
                        Brand: <strong><?= e((string) $rec['brand_name']) ?></strong>
                        &middot; Recommended by <strong><?= e((string) $rec['recommender_name']) ?></strong>
                        <?php if (!empty($rec['city_name'])): ?>
                            &middot; <?= e(trim((string) $rec['city_name'] . (!empty($rec['state_name']) ? ', ' . $rec['state_name'] : ''))) ?>
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($rec['message'])): ?>
                        <div style="padding:10px 12px;border-radius:10px;background:var(--bg-soft);font-size:0.88rem;color:var(--text-secondary);">
                            “<?= e((string) $rec['message']) ?>”
                        </div>
                    <?php endif; ?>
                </div>

                <div style="padding-top:12px;border-top:1px solid var(--border-light);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <?php if (in_array((string) $rec['brief_status'], ['open', 'in_progress'], true)): ?>
                            <a href="<?= url('/briefs/' . rawurlencode((string) $rec['brief_slug'])) ?>" class="btn btn-primary btn-sm">View Brief Details</a>
                        <?php else: ?>
                            <span class="pill pill-slate">Brief <?= e(ucfirst((string) $rec['brief_status'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex;gap:6px;">
                        <?php if ((string) $rec['status'] === 'pending'): ?>
                            <form action="<?= url('/creator/recommendations/' . (int) $rec['id'] . '/status') ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="viewed">
                                <button type="submit" class="btn btn-outline btn-sm">Mark Viewed</button>
                            </form>
                        <?php endif; ?>
                        <?php if ((string) $rec['status'] !== 'dismissed'): ?>
                            <form action="<?= url('/creator/recommendations/' . (int) $rec['id'] . '/status') ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="dismissed">
                                <button type="submit" class="btn btn-secondary btn-sm">Archive</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
