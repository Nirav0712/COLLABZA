<div class="card">
    <span class="pill pill-indigo">RBAC Matrix</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Admin Roles &amp; Granular Permissions</h1>
    <p class="muted" style="margin:0;">Create custom admin roles and assign least-privilege backend permissions.</p>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Create Custom Admin Role</h2>
    <form action="<?= url('/admin/roles/store') ?>" method="POST">
        <?= csrf_field() ?>
        <div class="form-grid" style="margin-bottom:14px;">
            <div class="form-group">
                <label class="form-label">Role Name <span class="req">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Reporting Analyst" required>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <input type="text" name="description" class="form-control" placeholder="Scope of this role">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:14px;">
            <?php foreach ($catalog as $group => $perms): ?>
                <div style="padding:10px;border:1px solid var(--border-light);border-radius:10px;">
                    <strong style="font-size:0.84rem;"><?= e($group) ?></strong>
                    <div style="display:flex;flex-direction:column;gap:4px;margin-top:6px;">
                        <?php foreach ($perms as $p): ?>
                            <label style="font-size:0.8rem;display:flex;align-items:center;gap:6px;">
                                <input type="checkbox" name="permissions[]" value="<?= e($p) ?>"> <?= e($p) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Create Custom Role</button>
    </form>
</div>

<?php foreach ($roles as $r): ?>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
            <div>
                <h3 style="margin:0;font-size:1.05rem;"><?= e((string) $r['name']) ?> <span class="pill pill-slate"><?= e((string) $r['slug']) ?></span></h3>
                <p class="muted" style="margin:2px 0 0;font-size:0.82rem;"><?= e((string) ($r['description'] ?? '')) ?> · Assigned Users: <?= (int) $r['assigned_users'] ?></p>
            </div>
        </div>
        <?php if ($r['slug'] === 'superadmin'): ?>
            <span class="pill pill-amber">* (Unrestricted Platform Superadmin)</span>
        <?php else: ?>
            <form action="<?= url('/admin/roles/' . (int) $r['id'] . '/update') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="name" value="<?= e((string) $r['name']) ?>">
                <input type="hidden" name="description" value="<?= e((string) ($r['description'] ?? '')) ?>">
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                    <?php foreach ($catalog as $group => $perms): ?>
                        <?php foreach ($perms as $p): ?>
                            <label style="font-size:0.78rem;padding:4px 8px;border:1px solid var(--border-light);border-radius:8px;display:inline-flex;align-items:center;gap:5px;">
                                <input type="checkbox" name="permissions[]" value="<?= e($p) ?>" <?= in_array($p, $r['permissions'], true) ? 'checked' : '' ?>> <?= e($p) ?>
                            </label>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn-outline btn-sm">Update Role Permissions</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
