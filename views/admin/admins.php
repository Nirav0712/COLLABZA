<div class="card">
    <span class="pill pill-indigo">Superadmin Governance</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Admin &amp; Superadmin Accounts</h1>
    <p class="muted" style="margin:0;">Create administrative accounts, assign RBAC roles, and enforce last-active-Superadmin protection.</p>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Create Admin Account</h2>
    <form action="<?= url('/admin/admins/store') ?>" method="POST" class="form-grid">
        <?= csrf_field() ?>
        <div class="form-group">
            <label class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" name="full_name" class="form-control" required>
        </div>
        <div class="form-group">
            <label class="form-label">Email <span class="req">*</span></label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
            <label class="form-label">Temporary Password <span class="req">*</span></label>
            <input type="password" name="password" class="form-control" minlength="8" required>
        </div>
        <div class="form-group">
            <label class="form-label">Account Level</label>
            <select name="account_role" class="form-control">
                <option value="admin" selected>Admin (Role-Restricted)</option>
                <?php if (($user['role'] ?? '') === 'superadmin'): ?>
                    <option value="superadmin">Superadmin (Unrestricted)</option>
                <?php endif; ?>
            </select>
        </div>
        <div class="form-group full">
            <label class="form-label">Assigned Admin Role</label>
            <select name="admin_role_id" class="form-control">
                <?php foreach ($roles as $r): ?>
                    <?php if ($r['slug'] === 'superadmin') continue; ?>
                    <option value="<?= (int) $r['id'] ?>"><?= e((string) $r['name']) ?> (<?= e((string) $r['slug']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group full">
            <button type="submit" class="btn btn-primary btn-sm">Create Admin</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Existing Administrative Accounts (<?= count($admins) ?>)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Admin</th><th>Account Role</th><th>Assigned RBAC Role</th><th>Status</th><th>Update Assignment</th></tr></thead>
            <tbody>
                <?php foreach ($admins as $a): ?>
                    <tr>
                        <td><strong><?= e((string) $a['full_name']) ?></strong><div class="muted" style="font-size:0.78rem;"><?= e((string) $a['email']) ?></div></td>
                        <td><span class="pill <?= $a['role'] === 'superadmin' ? 'pill-amber' : 'pill-indigo' ?>"><?= e(ucfirst((string) $a['role'])) ?></span></td>
                        <td><?= e((string) ($a['admin_role_name'] ?? 'Superadmin')) ?></td>
                        <td><span class="pill <?= $a['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $a['status'])) ?></span></td>
                        <td>
                            <form action="<?= url('/admin/admins/' . (int) $a['id'] . '/update') ?>" method="POST" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                <?= csrf_field() ?>
                                <?php if ($a['role'] !== 'superadmin'): ?>
                                    <select name="admin_role_id" class="form-control" style="max-width:165px;">
                                        <?php foreach ($roles as $r): if ($r['slug'] === 'superadmin') continue; ?>
                                            <option value="<?= (int) $r['id'] ?>" <?= (int) $a['admin_role_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e((string) $r['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input type="hidden" name="admin_role_id" value="<?= (int) ($a['admin_role_id'] ?? 1) ?>">
                                <?php endif; ?>
                                <select name="status" class="form-control" style="max-width:130px;">
                                    <?php foreach (['active', 'suspended', 'deactivated'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $a['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="reason" class="form-control" style="max-width:150px;" placeholder="Reason" value="Admin update">
                                <button type="submit" class="btn btn-outline btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
