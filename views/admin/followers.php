<div class="card">
    <span class="pill pill-indigo">Community Graph</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Followers &amp; Follow Requests</h1>
    <p class="muted" style="margin:0;">
        Accepted: <strong><?= (int) ($counts['accepted'] ?? 0) ?></strong> ·
        Pending Requests: <strong><?= (int) ($counts['pending'] ?? 0) ?></strong> ·
        Total Records: <strong><?= (int) ($counts['total_requests'] ?? 0) ?></strong>
    </p>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Recent Follow Activity</h2>
    <?php if (empty($recent)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No follow relationships recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Follower</th><th>Following</th><th>Status</th><th>Timestamp</th></tr></thead>
                <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= e((string) $r['follower_name']) ?></td>
                            <td><?= e((string) $r['following_name']) ?></td>
                            <td><span class="pill pill-slate"><?= e(ucfirst((string) $r['status'])) ?></span></td>
                            <td><?= e((string) $r['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
