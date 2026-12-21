<div class="card">
    <span class="pill pill-indigo">Immutable Governance Trail</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Admin Audit Logs (<?= (int) $total ?>)</h1>
    <p class="muted" style="margin:0;">Sensitive credentials and tokens are automatically redacted. Audit logs are strictly read-only.</p>

    <form action="<?= url('/admin/audit-logs') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
        <select name="module" class="form-control" style="max-width:170px;">
            <option value="">All Modules</option>
            <?php foreach ($modules as $m): ?>
                <option value="<?= e($m) ?>" <?= ($filters['module'] ?? '') === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="action" class="form-control" style="max-width:220px;" placeholder="Filter action..." value="<?= e($filters['action'] ?? '') ?>">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="card">
    <?php if (empty($logs)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No audit logs match your filter.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Timestamp</th><th>Admin</th><th>Module / Action</th><th>Target</th><th>Reason</th><th>Request ID</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $lg): ?>
                        <tr>
                            <td><?= e((string) $lg['created_at']) ?></td>
                            <td><?= e((string) ($lg['admin_name'] ?? 'System')) ?></td>
                            <td><span class="pill pill-indigo"><?= e((string) ($lg['module'] ?? 'system')) ?></span> <strong><?= e((string) $lg['action']) ?></strong></td>
                            <td><?= e((string) ($lg['target_type'] ?? '—')) ?> <?= !empty($lg['target_id']) ? '#' . (int) $lg['target_id'] : '' ?></td>
                            <td><?= e((string) ($lg['reason'] ?? '—')) ?></td>
                            <td><code style="font-size:0.75rem;"><?= e((string) ($lg['request_id'] ?? '—')) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
