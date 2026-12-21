<div class="card">
    <span class="pill pill-indigo">Platform Engagement Metrics</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Followers, Reviews, Notifications &amp; Profile Analytics</h1>
    <p class="muted" style="margin:0;">Live aggregated engagement statistics across COLLABZA.</p>
</div>

<div class="kpi-grid" style="margin-bottom:18px;">
    <div class="kpi-card"><span class="pill pill-indigo">Accepted Followers</span><div class="kpi-val"><?= (int) $followers['accepted'] ?></div><div class="muted" style="font-size:0.8rem;">Pending Requests: <?= (int) $followers['pending'] ?> · Total: <?= (int) $followers['total_requests'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-verified">Published Reviews</span><div class="kpi-val"><?= (int) $reviews['published'] ?></div><div class="muted" style="font-size:0.8rem;">Avg Rating: ★ <?= e(number_format((float) $reviews['avg_rating'], 2)) ?> · Hidden: <?= (int) $reviews['hidden'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-amber">Notifications Sent</span><div class="kpi-val"><?= (int) $notifications['total'] ?></div><div class="muted" style="font-size:0.8rem;">Unread: <?= (int) $notifications['unread'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-slate">Total Profile Views</span><div class="kpi-val"><?= (int) $views['total_views'] ?></div><div class="muted" style="font-size:0.8rem;">Today: <?= (int) $views['views_today'] ?> · 30d: <?= (int) $views['views_30d'] ?></div></div>
</div>

<div class="grid-2">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Monthly Profile Views Trend</h2>
        <?php if (empty($views['monthly_trend'])): ?>
            <p class="muted" style="margin:0;">No views recorded yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Month</th><th>Views</th></tr></thead>
                    <tbody>
                        <?php foreach ($views['monthly_trend'] as $mt): ?>
                            <tr><td><?= e((string) $mt['ym']) ?></td><td><strong><?= (int) $mt['views'] ?></strong></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Top Notification Categories</h2>
        <?php if (empty($notifications['by_type'])): ?>
            <p class="muted" style="margin:0;">No notifications recorded yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Type</th><th>Count</th></tr></thead>
                    <tbody>
                        <?php foreach ($notifications['by_type'] as $bt): ?>
                            <tr><td><?= e((string) $bt['type']) ?></td><td><strong><?= (int) $bt['cnt'] ?></strong></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
