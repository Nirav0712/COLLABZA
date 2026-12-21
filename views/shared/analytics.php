<div class="card">
    <span class="pill pill-indigo">Privacy-Safe Aggregated Insights</span>
    <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">Profile &amp; Engagement Analytics</h1>
    <p class="muted" style="margin:0;">Genuine deduplicated profile view metrics, follower growth, and published review ratings. Anonymous visitor identities remain strictly private.</p>
</div>

<div class="kpi-grid" style="margin-bottom:18px;">
    <div class="kpi-card"><span class="pill pill-indigo">Total Profile Views</span><div class="kpi-val"><?= (int) $stats['total_views'] ?></div><div class="muted" style="font-size:0.8rem;">Today: <?= (int) $stats['views_today'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-slate">Last 7 Days</span><div class="kpi-val"><?= (int) $stats['views_7d'] ?></div><div class="muted" style="font-size:0.8rem;">Last 30 Days: <?= (int) $stats['views_30d'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-verified">Followers</span><div class="kpi-val"><?= (int) $stats['followers'] ?></div><div class="muted" style="font-size:0.8rem;">Following: <?= (int) $stats['following'] ?> · Pending: <?= (int) $stats['pending_follow_requests'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-amber">Review Rating</span><div class="kpi-val">★ <?= e(number_format((float) $stats['avg_rating'], 1)) ?></div><div class="muted" style="font-size:0.8rem;">Published Reviews: <?= (int) $stats['total_reviews'] ?></div></div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.15rem;">Monthly Profile View Trend</h2>
    <?php if (empty($stats['monthly_trend'])): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No profile views recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Month</th><th>Unique Daily Views</th></tr></thead>
                <tbody>
                    <?php foreach ($stats['monthly_trend'] as $mt): ?>
                        <tr><td><strong><?= e((string) $mt['ym']) ?></strong></td><td><?= (int) $mt['views'] ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
