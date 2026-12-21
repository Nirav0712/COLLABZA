<div class="card">
    <span class="pill pill-indigo">Brand Directory</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Brands Management (<?= (int) $total ?>)</h1>
    <form action="<?= url('/admin/brands') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
        <input type="text" name="search" class="form-control" style="max-width:220px;" placeholder="Brand or email..." value="<?= e($filters['search'] ?? '') ?>">
        <select name="status" class="form-control" style="max-width:150px;">
            <option value="">All Statuses</option>
            <?php foreach (['active', 'suspended', 'pending', 'deactivated'] as $st): ?>
                <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="card">
    <?php if (empty($items)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No brands found.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Brand</th><th>Category &amp; City</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $b): ?>
                        <tr>
                            <td><strong><?= e((string) ($b['display_name'] ?: $b['full_name'])) ?></strong><div class="muted" style="font-size:0.78rem;"><?= e((string) $b['email']) ?></div></td>
                            <td><?= e((string) ($b['category_name'] ?? '—')) ?> · <?= e((string) ($b['city_name'] ?? '—')) ?></td>
                            <td><span class="pill <?= $b['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $b['status'])) ?></span></td>
                            <td><?= e(substr((string) $b['created_at'], 0, 10)) ?></td>
                            <td><a href="<?= url('/admin/users/' . (int) $b['id']) ?>" class="btn btn-outline btn-sm">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
