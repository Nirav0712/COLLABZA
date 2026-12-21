<?php
use App\Core\Auth;
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo"><?= e(ucfirst((string) $target['role'])) ?> Account</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= e((string) ($target['display_name'] ?: $target['full_name'])) ?></h1>
            <p class="muted" style="margin:0;">Email: <?= e((string) $target['email']) ?> · Mobile: <?= e((string) ($target['masked_mobile'] ?? 'Not set')) ?> · Joined: <?= e((string) $target['created_at']) ?></p>
        </div>
        <span class="pill <?= $target['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $target['status'])) ?></span>
    </div>
</div>

<?php if (Auth::hasPermission('users.suspend') || Auth::hasPermission('users.activate')): ?>
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.1rem;">Account Status Governance</h2>
        <form action="<?= url('/admin/users/' . (int) $target['id'] . '/status') ?>" method="POST" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
            <?= csrf_field() ?>
            <select name="status" class="form-control" style="max-width:170px;">
                <?php foreach (['active', 'suspended', 'pending', 'deactivated'] as $st): ?>
                    <option value="<?= $st ?>" <?= $target['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="reason" class="form-control" style="max-width:320px;" placeholder="Mandatory audit reason (min 3 chars)" required>
            <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
        </form>
    </div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.05rem;">Membership History (<?= count($target['memberships'] ?? []) ?>)</h2>
        <?php if (empty($target['memberships'])): ?>
            <p class="muted" style="margin:0;">No membership records.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Package</th><th>Status</th><th>Validity</th></tr></thead>
                    <tbody>
                        <?php foreach ($target['memberships'] as $m): ?>
                            <tr>
                                <td><?= e((string) $m['package_name_snapshot']) ?></td>
                                <td><span class="pill pill-slate"><?= e((string) $m['status']) ?></span></td>
                                <td><?= e((string) $m['start_date']) ?> &rarr; <?= e((string) $m['expiry_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.05rem;">KYC Verification History (<?= count($target['kyc_records'] ?? []) ?>)</h2>
        <?php if (empty($target['kyc_records'])): ?>
            <p class="muted" style="margin:0;">No KYC submissions.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Document</th><th>Status</th><th>Submitted</th></tr></thead>
                    <tbody>
                        <?php foreach ($target['kyc_records'] as $k): ?>
                            <tr>
                                <td><?= e(strtoupper((string) $k['document_type'])) ?></td>
                                <td><span class="pill pill-slate"><?= e((string) $k['status']) ?></span></td>
                                <td><?= e((string) $k['submitted_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
