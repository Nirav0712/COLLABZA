<?php
use App\Core\Auth;
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Franchise &amp; Territory Network</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">City &amp; Franchise Partners</h1>
            <p class="muted" style="margin:0;">Centralized Superadmin multi-city partner governance and territory-scoped partner overview.</p>
        </div>
        <?php if (!empty($scope['is_global']) && Auth::hasPermission('partners.manage')): ?>
            <a href="<?= url('/admin/partners/create') ?>" class="btn btn-primary btn-sm">+ Add Partner</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($scope['is_global'])): ?>
    <div class="kpi-grid" style="margin-bottom:18px;">
        <div class="kpi-card"><span class="pill pill-indigo">Total Partners</span><div class="kpi-val"><?= (int) ($summary['total_partners'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Active: <?= (int) ($summary['active_partners'] ?? 0) ?> · Suspended: <?= (int) ($summary['suspended_partners'] ?? 0) ?></div></div>
        <div class="kpi-card"><span class="pill pill-verified">Countries</span><div class="kpi-val"><?= (int) ($summary['countries_covered'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Assigned country territories</div></div>
        <div class="kpi-card"><span class="pill pill-amber">States</span><div class="kpi-val"><?= (int) ($summary['states_covered'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Assigned state territories</div></div>
        <div class="kpi-card"><span class="pill pill-slate">Cities</span><div class="kpi-val"><?= (int) ($summary['cities_covered'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Assigned city territories</div></div>
    </div>
<?php endif; ?>

<div class="card">
    <?php if (empty($partners)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No franchise partners configured yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Partner</th><th>Partner Admin</th><th>Territories</th><th>Users</th><th>Active Memberships</th><th>Revenue</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($partners as $p): ?>
                        <tr>
                            <td><strong><?= e((string) $p['partner_name']) ?></strong> <span class="pill pill-slate"><?= e((string) $p['partner_code']) ?></span><div class="muted" style="font-size:0.78rem;"><?= e((string) $p['business_name']) ?></div></td>
                            <td><?= e((string) ($p['admin_name'] ?? $p['contact_person'])) ?><div class="muted" style="font-size:0.78rem;"><?= e((string) ($p['admin_email'] ?? $p['contact_email'])) ?></div></td>
                            <td><?= (int) $p['territory_count'] ?></td>
                            <td><?= (int) $p['assigned_users'] ?></td>
                            <td><?= (int) $p['active_memberships'] ?></td>
                            <td>₹<?= e(number_format((float) $p['revenue_total'], 0)) ?></td>
                            <td><span class="pill <?= $p['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $p['status'])) ?></span></td>
                            <td>
                                <?php if (!empty($scope['is_global']) && Auth::hasPermission('partners.manage')): ?>
                                    <form action="<?= url('/admin/partners/' . (int) $p['id'] . '/status') ?>" method="POST" style="display:flex;gap:4px;align-items:center;">
                                        <?= csrf_field() ?>
                                        <select name="status" class="form-control" style="max-width:120px;">
                                            <option value="active" <?= $p['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                            <option value="suspended" <?= $p['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                            <option value="deactivated" <?= $p['status'] === 'deactivated' ? 'selected' : '' ?>>Deactivated</option>
                                        </select>
                                        <input type="hidden" name="reason" value="Superadmin partner status update">
                                        <button type="submit" class="btn btn-outline btn-sm">Save</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
