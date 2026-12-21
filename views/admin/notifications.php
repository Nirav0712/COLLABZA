<div class="card">
    <span class="pill pill-indigo">Platform Messaging</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Notifications Activity</h1>
    <p class="muted" style="margin:0;">
        Total Sent: <strong><?= (int) ($summary['total'] ?? 0) ?></strong> ·
        Unread: <strong><?= (int) ($summary['unread'] ?? 0) ?></strong>
    </p>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Recent System &amp; User Notifications</h2>
    <?php if (empty($recent)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No notifications recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Recipient</th><th>Type</th><th>Title</th><th>State</th><th>Created</th></tr></thead>
                <tbody>
                    <?php foreach ($recent as $n): ?>
                        <tr>
                            <td><?= e((string) $n['recipient_name']) ?></td>
                            <td><span class="pill pill-slate"><?= e((string) $n['type']) ?></span></td>
                            <td><?= e((string) $n['title']) ?></td>
                            <td><?= (int) $n['is_read'] === 1 ? 'Read' : 'Unread' ?></td>
                            <td><?= e((string) $n['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
