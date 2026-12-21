<div class="card">
    <span class="pill pill-indigo">Marketplace Oversight</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Quotations Metadata (<?= count($quotations) ?>)</h1>
    <form action="<?= url('/admin/quotations') ?>" method="GET" style="display:flex;gap:8px;margin-top:12px;">
        <select name="status" class="form-control" style="max-width:180px;">
            <option value="">All Statuses</option>
            <?php foreach (['submitted', 'viewed', 'shortlisted', 'accepted', 'completed', 'rejected', 'withdrawn', 'expired'] as $st): ?>
                <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="card">
    <?php if (empty($quotations)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No quotations found.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>ID</th><th>Requirement</th><th>Brand &rarr; Creator</th><th>Proposed Price</th><th>Version</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    <?php foreach ($quotations as $q): ?>
                        <tr>
                            <td>#<?= (int) $q['id'] ?></td>
                            <td><strong><?= e((string) $q['requirement_title']) ?></strong><div class="muted" style="font-size:0.78rem;"><?= e((string) $q['proposal_title']) ?></div></td>
                            <td><?= e((string) $q['brand_name']) ?> &rarr; <?= e((string) $q['creator_name']) ?></td>
                            <td><?= e((string) $q['currency']) ?> <?= e(number_format((float) $q['proposed_price'], 2)) ?></td>
                            <td>v<?= (int) $q['version_no'] ?></td>
                            <td><span class="pill pill-indigo"><?= e(ucfirst((string) $q['status'])) ?></span></td>
                            <td><?= e(substr((string) $q['created_at'], 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
