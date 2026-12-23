<div class="card">
    <span class="pill pill-indigo">Superadmin Direct Inbox</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Contact &amp; Partnership Inquiries</h1>
    <p class="muted" style="margin:0;">All public contact/partnership inquiries go directly to Superadmin (never routed to city partners or exposed publicly).</p>
</div>

<div class="card">
    <form action="<?= url('/admin/inquiries') ?>" method="GET" class="form-grid">
        <div class="form-group">
            <label class="form-label">Search (Ref, Name, Email, City)</label>
            <input type="text" name="q" class="form-control" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="CZI-... or city or name">
        </div>
        <div class="form-group">
            <label class="form-label">Inquiry Type</label>
            <select name="type" class="form-control">
                <option value="">All Types</option>
                <?php foreach ($types as $tk => $tLabel): ?>
                    <option value="<?= e($tk) ?>" <?= ($filters['type'] ?? '') === $tk ? 'selected' : '' ?>><?= e($tLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $sk => $sLabel): ?>
                    <option value="<?= e($sk) ?>" <?= ($filters['status'] ?? '') === $sk ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;display:flex;flex-direction:row;gap:8px;align-items:flex-end;">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="<?= url('/admin/inquiries') ?>" class="btn btn-outline btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Inquiries (<?= count($inquiries) ?>)</h2>
    <?php if (empty($inquiries)): ?>
        <p class="muted" style="margin:0;">No inquiries recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Reference</th><th>Sender &amp; User Type</th><th>Category</th><th>Subject</th><th>City</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($inquiries as $inq): ?>
                        <tr>
                            <td><code><?= e((string) $inq['inquiry_ref']) ?></code></td>
                            <td>
                                <strong><?= e((string) $inq['name']) ?></strong>
                                <span class="pill pill-slate" style="margin-left:4px;"><?= e(ucwords(str_replace('_', ' ', (string) ($inq['user_type'] ?? 'other')))) ?></span>
                                <div class="muted" style="font-size:0.78rem;"><?= e((string) $inq['email']) ?><?= !empty($inq['mobile_number']) ? ' · ' . e((string) $inq['mobile_number']) : '' ?></div>
                            </td>
                            <td><?= e($types[$inq['inquiry_type']] ?? ucfirst((string) $inq['inquiry_type'])) ?></td>
                            <td><?= e((string) $inq['subject']) ?></td>
                            <td><?= e((string) ($inq['city_name'] ?? '—')) ?></td>
                            <td><span class="pill <?= $inq['status'] === 'responded' ? 'pill-verified' : ($inq['status'] === 'new' ? 'pill-indigo' : 'pill-slate') ?>"><?= e($statuses[$inq['status']] ?? ucfirst((string) $inq['status'])) ?></span></td>
                            <td><?= e((string) $inq['created_at']) ?></td>
                            <td><a href="<?= url('/admin/inquiries/' . (int) $inq['id']) ?>" class="btn btn-primary btn-sm">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
