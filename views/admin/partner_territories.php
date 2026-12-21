<?php
use App\Core\Auth;
?>
<div class="card">
    <span class="pill pill-indigo">Territory Governance</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Territory &amp; City Assignments</h1>
    <p class="muted" style="margin:0;">Assign multi-level territories, transfer cities safely without altering historical revenue attribution, or reassign user partner ownership.</p>
</div>

<?php if (!empty($scope['is_global']) && Auth::hasPermission('territories.manage')): ?>
    <div class="grid-2">
        <div class="card">
            <h2 style="margin:0 0 10px;font-size:1.05rem;">Assign Territories to Partner</h2>
            <form action="<?= url('/admin/territories/assign') ?>" method="POST" class="form-grid">
                <?= csrf_field() ?>
                <div class="form-group full">
                    <label class="form-label">Partner</label>
                    <select name="partner_id" class="form-control" required>
                        <?php foreach ($partners as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= e((string) $p['partner_name']) ?> (<?= e((string) $p['partner_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label class="form-label">Locations (Multi-Select)</label>
                    <select name="location_ids[]" class="form-control" multiple size="5" required>
                        <?php foreach ($locations as $l): ?>
                            <option value="<?= (int) $l['id'] ?>">[<?= e(ucfirst((string) $l['type'])) ?>] <?= e((string) $l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Priority (Lower Wins)</label><input type="number" name="priority" class="form-control" value="100"></div>
                <div class="form-group"><label class="form-label">Reason</label><input type="text" name="reason" class="form-control" value="Superadmin territory assignment" required></div>
                <div class="form-group full"><button type="submit" class="btn btn-primary btn-sm">Assign Territories</button></div>
            </form>
        </div>

        <div class="card">
            <h2 style="margin:0 0 10px;font-size:1.05rem;">Transfer Territory Safely</h2>
            <form action="<?= url('/admin/territories/transfer') ?>" method="POST" class="form-grid">
                <?= csrf_field() ?>
                <div class="form-group full">
                    <label class="form-label">Location</label>
                    <select name="location_id" class="form-control" required>
                        <?php foreach ($locations as $l): ?>
                            <option value="<?= (int) $l['id'] ?>">[<?= e(ucfirst((string) $l['type'])) ?>] <?= e((string) $l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">From Partner</label>
                    <select name="from_partner_id" class="form-control" required>
                        <?php foreach ($partners as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e((string) $p['partner_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">To Partner</label>
                    <select name="to_partner_id" class="form-control" required>
                        <?php foreach ($partners as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e((string) $p['partner_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full"><label class="form-label">Audit Reason <span class="req">*</span></label><input type="text" name="reason" class="form-control" required></div>
                <div class="form-group full"><button type="submit" class="btn btn-outline btn-sm">Transfer Territory</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.1rem;">Assigned Territories (<?= count($territories) ?>)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Partner</th><th>Location</th><th>Scope</th><th>Priority</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($territories as $t): ?>
                    <tr>
                        <td><strong><?= e((string) $t['partner_name']) ?></strong> (<?= e((string) $t['partner_code']) ?>)</td>
                        <td><?= e((string) $t['location_name']) ?></td>
                        <td><span class="pill pill-indigo"><?= e(ucfirst((string) $t['scope_level'])) ?></span></td>
                        <td><?= (int) $t['priority'] ?></td>
                        <td><span class="pill <?= (int) $t['is_active'] === 1 ? 'pill-verified' : 'pill-danger' ?>"><?= (int) $t['is_active'] === 1 ? 'Active' : 'Removed' ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
