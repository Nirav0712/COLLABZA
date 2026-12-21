<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Live Database Metrics</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Lead Distribution &amp; Ranking Analytics</h1>
            <p class="muted" style="margin:0;">Real-time metrics for requirements, staged delivery, tier counts, and geographic coverage.</p>
        </div>
        <a href="<?= url('/admin/distribution-settings') ?>" class="btn btn-outline btn-sm">Distribution Settings</a>
    </div>

    <div class="kpi-grid" style="margin-top:18px;">
        <div class="kpi-card">
            <span class="pill pill-slate">Total Requirements</span>
            <div class="kpi-val"><?= (int) $analytics['total_requirements'] ?></div>
            <div class="muted" style="font-size:0.82rem;">Awaiting: <?= (int) $analytics['awaiting_distribution'] ?></div>
        </div>
        <div class="kpi-card">
            <span class="pill pill-verified">Distributed Briefs</span>
            <div class="kpi-val"><?= (int) $analytics['distributed_requirements'] ?></div>
            <div class="muted" style="font-size:0.82rem;">Failures logged: <?= (int) $analytics['failed_runs'] ?></div>
        </div>
        <div class="kpi-card">
            <span class="pill pill-indigo">Paid Creators Reached</span>
            <div class="kpi-val"><?= (int) $analytics['paid_creators_reached'] ?></div>
            <div class="muted" style="font-size:0.82rem;">Eligible pool: <?= (int) $analytics['eligible_paid_creators'] ?></div>
        </div>
        <div class="kpi-card">
            <span class="pill pill-amber">Free Creators Reached</span>
            <div class="kpi-val"><?= (int) $analytics['free_creators_reached'] ?></div>
            <div class="muted" style="font-size:0.82rem;">Stage 4 (24h+)</div>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Distributions by Stage</h2>
        <div class="kv-list">
            <div class="kv-item"><span>Stage 1 (Top Paid)</span><strong><?= (int) ($analytics['stage_counts']['stage_1_top5'] ?? 0) ?></strong></div>
            <div class="kv-item"><span>Stage 2 (Next Paid)</span><strong><?= (int) ($analytics['stage_counts']['stage_2_6_10'] ?? 0) ?></strong></div>
            <div class="kv-item"><span>Stage 3 (Remaining Paid)</span><strong><?= (int) ($analytics['stage_counts']['stage_3_paid'] ?? 0) ?></strong></div>
            <div class="kv-item"><span>Stage 4 (Free Creators)</span><strong><?= (int) ($analytics['stage_counts']['stage_4_free'] ?? 0) ?></strong></div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Geographic Ranking Coverage</h2>
        <?php if ($geoCoverage === []): ?>
            <p class="muted" style="margin:0;">No active geographic rankings calculated yet.</p>
        <?php else: ?>
            <div class="kv-list">
                <?php foreach ($geoCoverage as $gc): ?>
                    <div class="kv-item">
                        <span><?= e(ucfirst((string) $gc['location_type'])) ?></span>
                        <strong><?= (int) $gc['creator_count'] ?> creator(s) · <?= (int) $gc['location_count'] ?> loc(s)</strong>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Ranking Distribution by Tier</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Tier</th><th>Range</th><th>Ranked Creators</th><th>Active Slots</th></tr>
            </thead>
            <tbody>
                <?php foreach ($tierDistribution as $td): ?>
                    <tr>
                        <td><strong><?= e((string) $td['name']) ?></strong></td>
                        <td><?= (int) $td['position_min'] ?>–<?= $td['position_max'] !== null ? (int) $td['position_max'] : '∞' ?></td>
                        <td><?= (int) $td['creator_count'] ?></td>
                        <td><?= (int) $td['slot_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Recent Distribution Execution Logs</h2>
    <?php if ($analytics['recent_logs'] === []): ?>
        <p class="muted" style="margin:0;">No distribution runs logged yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Timestamp</th><th>Requirement</th><th>Stage</th><th>Delivered / Attempted</th><th>Status</th><th>Notes</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($analytics['recent_logs'] as $lg): ?>
                        <tr>
                            <td><?= e((string) $lg['created_at']) ?></td>
                            <td><?= e((string) $lg['requirement_title']) ?></td>
                            <td><span class="pill pill-slate"><?= e((string) $lg['stage']) ?></span></td>
                            <td><?= (int) $lg['delivered_count'] ?> / <?= (int) $lg['attempted_count'] ?></td>
                            <td><span class="pill <?= $lg['status'] === 'completed' ? 'pill-verified' : ($lg['status'] === 'failed' ? 'pill-danger' : 'pill-amber') ?>"><?= e(ucfirst((string) $lg['status'])) ?></span></td>
                            <td><?= e((string) ($lg['notes'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
