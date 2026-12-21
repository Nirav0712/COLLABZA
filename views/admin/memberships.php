<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-indigo">Membership Directory</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Creator Memberships</h1>
            <p class="muted" style="margin:0;">Active: <strong><?= (int) ($summary['active'] ?? 0) ?></strong> &middot; Expired: <strong><?= (int) ($summary['expired'] ?? 0) ?></strong></p>
        </div>

        <form action="<?= url('/admin/memberships') ?>" method="GET" style="display:flex;gap:8px;align-items:center;">
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="expired" <?= ($statusFilter ?? '') === 'expired' ? 'selected' : '' ?>>Expired</option>
                <option value="suspended" <?= ($statusFilter ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    <?php if ($memberships === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No membership records match this filter.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Creator</th>
                        <th>Package</th>
                        <th>Price Snapshot</th>
                        <th>Start</th>
                        <th>Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($memberships as $m): ?>
                        <tr>
                            <td>#<?= (int) $m['id'] ?></td>
                            <td>
                                <strong><?= e((string) ($m['display_name'] ?: $m['full_name'])) ?></strong>
                                <div style="font-size:0.8rem;color:var(--text-muted);"><?= e((string) $m['email']) ?></div>
                            </td>
                            <td>
                                <?= e((string) $m['package_name']) ?>
                                <?php if ((int) ($m['is_renewal'] ?? 0) === 1): ?>
                                    <span class="pill pill-slate">Renewal</span>
                                <?php endif; ?>
                            </td>
                            <td>INR <?= e(number_format((float) ($m['package_price_snapshot'] ?? 0), 2)) ?></td>
                            <td><?= e((string) ($m['start_date'] ?? '—')) ?></td>
                            <td><?= e((string) ($m['expiry_date'] ?? '—')) ?></td>
                            <td><span class="pill <?= (string) $m['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $m['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
