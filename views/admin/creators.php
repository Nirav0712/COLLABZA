<div class="card">
    <span class="pill pill-indigo">Creator Directory</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Creators Management (<?= (int) $total ?>)</h1>
    <form action="<?= url('/admin/creators') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
        <input type="text" name="search" class="form-control" style="max-width:220px;" placeholder="Creator or email..." value="<?= e($filters['search'] ?? '') ?>">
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
        <div class="empty-state"><p class="muted" style="margin:0;">No creators found.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Creator</th><th>Category &amp; City</th><th>Membership / KYC</th><th>Rating</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $c): ?>
                        <tr>
                            <td><strong><?= e((string) ($c['display_name'] ?: $c['full_name'])) ?></strong><div class="muted" style="font-size:0.78rem;"><?= e((string) $c['email']) ?></div></td>
                            <td><?= e((string) ($c['category_name'] ?? '—')) ?> · <?= e((string) ($c['city_name'] ?? '—')) ?></td>
                            <td>Mem: <?= e((string) ($c['membership_status'] ?? 'none')) ?> · KYC: <?= e((string) ($c['kyc_status'] ?? 'none')) ?></td>
                            <td>★ <?= e(number_format((float) ($c['avg_rating'] ?? 0), 1)) ?> (<?= (int) ($c['total_reviews'] ?? 0) ?>)</td>
                            <td><span class="pill <?= $c['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $c['status'])) ?></span></td>
                            <td><a href="<?= url('/admin/users/' . (int) $c['id']) ?>" class="btn btn-outline btn-sm">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
