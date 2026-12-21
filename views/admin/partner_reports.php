<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Territory Analytics</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Partner Performance &amp; Revenue Reports</h1>
        </div>
        <a href="<?= url('/admin/partner-reports/export') ?>" class="btn btn-primary btn-sm">Export Partner CSV</a>
    </div>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Partner</th><th>Status</th><th>Territories</th><th>Users</th><th>Active Memberships</th><th>Revenue</th></tr></thead>
            <tbody>
                <?php foreach ($partners as $p): ?>
                    <tr>
                        <td><strong><?= e((string) $p['partner_name']) ?></strong> (<?= e((string) $p['partner_code']) ?>)</td>
                        <td><span class="pill pill-slate"><?= e((string) $p['status']) ?></span></td>
                        <td><?= (int) $p['territory_count'] ?></td>
                        <td><?= (int) $p['assigned_users'] ?></td>
                        <td><?= (int) $p['active_memberships'] ?></td>
                        <td>₹<?= e(number_format((float) $p['revenue_total'], 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
