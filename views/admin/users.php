<?php
use App\Core\Auth;
?>
<div class="card">
    <span class="pill pill-indigo">People Governance</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">All Users (<?= (int) $total ?>)</h1>
    <p class="muted" style="margin:0;">Search by name, email, or mobile. Mobile numbers remain masked by default for contact privacy.</p>

    <form action="<?= url('/admin/users') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;">
        <input type="text" name="search" class="form-control" style="max-width:220px;" placeholder="Name, email, or mobile..." value="<?= e($filters['search'] ?? '') ?>">
        <select name="role" class="form-control" style="max-width:140px;">
            <option value="">All Roles</option>
            <option value="brand" <?= ($filters['role'] ?? '') === 'brand' ? 'selected' : '' ?>>Brand</option>
            <option value="creator" <?= ($filters['role'] ?? '') === 'creator' ? 'selected' : '' ?>>Creator</option>
            <option value="admin" <?= ($filters['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="superadmin" <?= ($filters['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>>Superadmin</option>
        </select>
        <select name="status" class="form-control" style="max-width:145px;">
            <option value="">All Statuses</option>
            <?php foreach (['active', 'suspended', 'pending', 'deactivated'] as $st): ?>
                <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date_from" class="form-control" style="max-width:145px;" value="<?= e($filters['date_from'] ?? '') ?>">
        <input type="date" name="date_to" class="form-control" style="max-width:145px;" value="<?= e($filters['date_to'] ?? '') ?>">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="card">
    <?php if (empty($items)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No users matched your search criteria.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>User</th><th>Role</th><th>Location &amp; Category</th><th>Status</th><th>KYC / Membership</th><th>Joined</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $u): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($u['display_name'] ?: $u['full_name'])) ?></strong>
                                <div class="muted" style="font-size:0.78rem;"><?= e((string) $u['email']) ?> <?= $u['masked_mobile'] ? '· ' . e((string) $u['masked_mobile']) : '' ?></div>
                            </td>
                            <td><span class="pill pill-indigo"><?= e(ucfirst((string) $u['role'])) ?></span></td>
                            <td><?= e((string) ($u['city_name'] ?? '—')) ?> · <?= e((string) ($u['category_name'] ?? '—')) ?></td>
                            <td><span class="pill <?= $u['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $u['status'])) ?></span></td>
                            <td><span class="muted" style="font-size:0.8rem;">KYC: <?= e((string) ($u['kyc_status'] ?? 'none')) ?> · Mem: <?= e((string) ($u['membership_status'] ?? 'none')) ?></span></td>
                            <td><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
                            <td><a href="<?= url('/admin/users/' . (int) $u['id']) ?>" class="btn btn-outline btn-sm">Inspect</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
