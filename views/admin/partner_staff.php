<?php
use App\Core\Auth;
?>
<div class="card">
    <span class="pill pill-indigo">Territory Staff</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Partner Staff Accounts (<?= count($staff) ?>)</h1>
    <p class="muted" style="margin:0;">Staff members inherit their partner's geographical territories and can never exceed the creating Partner Admin's permissions.</p>
</div>

<?php if (Auth::hasPermission('partner_staff.manage')): ?>
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.05rem;">Add Partner Staff Member</h2>
        <form action="<?= url('/admin/partner-staff/store') ?>" method="POST" class="form-grid">
            <?= csrf_field() ?>
            <?php if (!empty($scope['is_global'])): ?>
                <div class="form-group">
                    <label class="form-label">Partner</label>
                    <select name="partner_id" class="form-control" required>
                        <?php foreach ($partners as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e((string) $p['partner_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" required></div>
            <div class="form-group">
                <label class="form-label">Partner Staff Role</label>
                <select name="admin_role_id" class="form-control" required>
                    <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e((string) $r['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full"><button type="submit" class="btn btn-primary btn-sm">Create Partner Staff</button></div>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Staff Member</th><th>Partner</th><th>Role</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($staff as $s): ?>
                    <tr>
                        <td><strong><?= e((string) $s['full_name']) ?></strong><div class="muted" style="font-size:0.78rem;"><?= e((string) $s['email']) ?></div></td>
                        <td><?= e((string) $s['partner_name']) ?></td>
                        <td><?= e((string) ($s['role_name'] ?? $s['staff_role_name'])) ?></td>
                        <td><span class="pill <?= $s['user_status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $s['user_status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
