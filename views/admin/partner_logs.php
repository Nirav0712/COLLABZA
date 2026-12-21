<div class="card">
    <span class="pill pill-indigo">Franchise Audit Trail</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Partner &amp; Territory Activity Logs</h1>
</div>
<div class="card">
    <?php if (empty($logs)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No franchise activity logged yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Reason</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $lg): ?>
                        <tr>
                            <td><?= e((string) $lg['created_at']) ?></td>
                            <td><?= e((string) ($lg['admin_name'] ?? 'System')) ?></td>
                            <td><strong><?= e((string) $lg['action']) ?></strong></td>
                            <td><?= e((string) ($lg['reason'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
