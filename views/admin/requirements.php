<div class="card">
    <span class="pill pill-indigo">Moderation &amp; Activation</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Brand Requirements Moderation</h1>
    <p class="muted" style="margin:0;">Approve pending briefs to trigger Phase 06 staged lead distribution, or reject/request edits with mandatory reasons.</p>

    <form action="<?= url('/admin/requirements') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:16px;">
        <input type="text" name="search" class="form-control" style="max-width:210px;" placeholder="Title or Brand..." value="<?= e((string) ($filters['search'] ?? '')) ?>">
        <select name="status" class="form-control" style="max-width:170px;">
            <option value="">All Statuses</option>
            <?php foreach (['pending_review', 'open', 'in_progress', 'paused', 'rejected', 'draft', 'closed', 'cancelled'] as $st): ?>
                <option value="<?= e($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category_id" class="form-control" style="max-width:180px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="city_id" class="form-control" style="max-width:150px;">
            <option value="">All Cities</option>
            <?php foreach ($cities as $ct): ?>
                <option value="<?= (int) $ct['id'] ?>" <?= (string) ($filters['city_id'] ?? '') === (string) $ct['id'] ? 'selected' : '' ?>><?= e((string) $ct['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="card">
    <?php if ($requirements === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No requirements match these filters.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Requirement &amp; Brand</th><th>Category &amp; Location</th><th>Status</th><th>Leads / Quotes</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($requirements as $r): ?>
                        <?php $st = (string) $r['status']; ?>
                        <tr>
                            <td>#<?= (int) $r['id'] ?></td>
                            <td>
                                <strong><?= e((string) $r['title']) ?></strong>
                                <div class="muted" style="font-size:0.8rem;"><?= e((string) ($r['brand_name'] ?: $r['brand_email'])) ?></div>
                            </td>
                            <td>
                                <div><?= e((string) $r['category_name']) ?></div>
                                <div class="muted" style="font-size:0.8rem;"><?= e(trim(implode(', ', array_filter([(string) ($r['locality_name'] ?? ''), (string) ($r['city_name'] ?? '')]))) ?: 'Remote / India') ?></div>
                            </td>
                            <td><span class="pill <?= $st === 'open' ? 'pill-verified' : ($st === 'rejected' ? 'pill-danger' : 'pill-amber') ?>"><?= e(ucwords(str_replace('_', ' ', $st))) ?></span></td>
                            <td>Leads: <strong><?= (int) $r['distributed_count'] ?></strong> · Quotes: <?= (int) $r['quotation_count'] ?></td>
                            <td><a href="<?= url('/admin/requirements/' . (int) $r['id']) ?>" class="btn btn-outline btn-sm">Moderate</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
