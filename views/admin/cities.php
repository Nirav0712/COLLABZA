<div class="card">
    <span class="pill pill-indigo">Superadmin City Acquisition Governance</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Gujarat City Directory &amp; Acquisition Management</h1>
    <p class="muted" style="margin:0;">Activate/acquire Gujarat cities for the public <code>/cities</code> directory, assign city support partners, and inspect live DB member &amp; ticket metrics. Deactivating preserves all historical users, memberships, and tickets.</p>

    <div class="stats-strip" style="margin-top:16px;">
        <div class="stat-item"><strong><?= (int) ($summary['total_cities'] ?? 0) ?></strong><span>Master Gujarat Cities</span></div>
        <div class="stat-item"><strong><?= (int) ($summary['acquired_cities'] ?? 0) ?></strong><span>Acquired / Public Cities</span></div>
        <div class="stat-item"><strong><?= (int) ($summary['partner_cities'] ?? 0) ?></strong><span>Partner Assigned Cities</span></div>
        <div class="stat-item"><strong><?= (int) ($summary['creators'] ?? 0) ?></strong><span>Active Creators</span></div>
        <div class="stat-item"><strong><?= (int) ($summary['paid_creators'] ?? 0) ?></strong><span>Active Paid Creators</span></div>
        <div class="stat-item"><strong><?= (int) ($summary['brands'] ?? 0) ?></strong><span>Active Brands</span></div>
        <div class="stat-item"><strong><?= (int) ($summary['open_tickets'] ?? 0) ?></strong><span>Open City Tickets</span></div>
    </div>
</div>

<div class="grid-2" style="align-items:start;">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.08rem;">Filter Gujarat Cities</h2>
        <form action="<?= url('/admin/cities') ?>" method="GET" class="form-grid">
            <div class="form-group">
                <label class="form-label">City Name / Code</label>
                <input type="text" name="q" class="form-control" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="Search Ahmedabad, Surat...">
            </div>
            <div class="form-group">
                <label class="form-label">Acquisition Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="acquired" <?= ($filters['status'] ?? '') === 'acquired' ? 'selected' : '' ?>>Acquired &amp; Active (Public)</option>
                    <option value="unacquired" <?= ($filters['status'] ?? '') === 'unacquired' ? 'selected' : '' ?>>Not Yet Acquired</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Support Coverage</label>
                <select name="partner" class="form-control">
                    <option value="">All Cities</option>
                    <option value="assigned" <?= ($filters['partner'] ?? '') === 'assigned' ? 'selected' : '' ?>>Support Partner Assigned</option>
                    <option value="unassigned" <?= ($filters['partner'] ?? '') === 'unassigned' ? 'selected' : '' ?>>No Partner (Superadmin Queue)</option>
                </select>
            </div>
            <div class="form-group" style="display:flex;flex-direction:row;align-items:flex-end;gap:8px;">
                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                <a href="<?= url('/admin/cities') ?>" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.08rem;">Add Additional Gujarat City</h2>
        <form action="<?= url('/admin/cities/create') ?>" method="POST" class="form-grid" data-submit-loading>
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">City Name <span class="req">*</span></label>
                <input type="text" name="name" class="form-control" maxlength="120" required placeholder="e.g. Jamkhambhalia">
            </div>
            <div class="form-group">
                <label class="form-label">City Code</label>
                <input type="text" name="code" class="form-control" maxlength="16" placeholder="Optional short code">
            </div>
            <div class="form-group full">
                <label class="form-label">Notes (Optional)</label>
                <input type="text" name="acquisition_notes" class="form-control" maxlength="255" placeholder="Coverage or launch notes">
            </div>
            <div class="form-group full">
                <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Adding...">Add to Master List</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Gujarat Master Cities (<?= count($cities) ?>)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>City &amp; Code</th>
                    <th>Status</th>
                    <th>Live Counts (Creators / Paid / Brands / Total)</th>
                    <th>Support Partner Coverage</th>
                    <th>Support Tickets</th>
                    <th>Acquisition &amp; Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cities as $c): ?>
                    <?php $isAcq = (int) ($c['is_acquired'] ?? 0) === 1 && (int) ($c['is_active'] ?? 0) === 1; ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $c['name']) ?></strong>
                            <div class="muted" style="font-size:0.78rem;">Gujarat &middot; Code: <?= e((string) ($c['code'] ?? '—')) ?></div>
                            <?php if (!empty($c['acquisition_notes'])): ?>
                                <div class="muted" style="font-size:0.75rem;margin-top:2px;"><?= e((string) $c['acquisition_notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="pill <?= $isAcq ? 'pill-verified' : 'pill-slate' ?>">
                                <?= $isAcq ? 'Acquired / Active' : 'Not Acquired' ?>
                            </span>
                        </td>
                        <td>
                            <strong><?= (int) $c['creators_count'] ?></strong> creators &middot;
                            <strong><?= (int) $c['paid_creators_count'] ?></strong> paid &middot;
                            <strong><?= (int) $c['brands_count'] ?></strong> brands &middot;
                            <strong><?= (int) $c['total_members_count'] ?></strong> total
                        </td>
                        <td>
                            <?php if (!empty($c['support_partner_name'])): ?>
                                <span class="pill pill-indigo"><?= e((string) $c['support_partner_name']) ?></span>
                            <?php else: ?>
                                <span class="pill pill-slate">Superadmin Queue</span>
                            <?php endif; ?>
                            <form action="<?= url('/admin/cities/' . (int) $c['id'] . '/partner') ?>" method="POST" style="display:flex;gap:6px;margin-top:6px;align-items:center;">
                                <?= csrf_field() ?>
                                <select name="partner_id" class="form-control" style="max-width:170px;padding:4px 8px;font-size:0.8rem;">
                                    <option value="">None (Superadmin)</option>
                                    <?php foreach ($partners as $pt): ?>
                                        <?php if ($pt['status'] !== 'active') continue; ?>
                                        <option value="<?= (int) $pt['id'] ?>" <?= (int) ($c['support_partner_id'] ?? 0) === (int) $pt['id'] ? 'selected' : '' ?>><?= e((string) $pt['partner_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm">Assign</button>
                            </form>
                        </td>
                        <td>
                            <strong><?= (int) ($c['tickets_open'] ?? 0) ?></strong> open /
                            <span class="muted"><?= (int) ($c['tickets_total'] ?? 0) ?> total</span>
                        </td>
                        <td>
                            <div style="display:flex;flex-direction:column;gap:6px;">
                                <form action="<?= url('/admin/cities/' . (int) $c['id'] . '/toggle') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="acquire" value="<?= $isAcq ? '0' : '1' ?>">
                                    <button type="submit" class="btn <?= $isAcq ? 'btn-outline' : 'btn-primary' ?> btn-sm">
                                        <?= $isAcq ? 'Deactivate City' : 'Acquire / Activate' ?>
                                    </button>
                                </form>
                                <details>
                                    <summary style="cursor:pointer;font-size:0.78rem;color:var(--brand-primary);font-weight:600;">Edit Details</summary>
                                    <form action="<?= url('/admin/cities/' . (int) $c['id'] . '/update') ?>" method="POST" style="display:flex;flex-direction:column;gap:6px;margin-top:6px;">
                                        <?= csrf_field() ?>
                                        <input type="text" name="name" class="form-control" value="<?= e((string) $c['name']) ?>" required style="padding:4px 8px;font-size:0.8rem;">
                                        <input type="text" name="code" class="form-control" value="<?= e((string) ($c['code'] ?? '')) ?>" placeholder="Code" style="padding:4px 8px;font-size:0.8rem;">
                                        <input type="text" name="acquisition_notes" class="form-control" value="<?= e((string) ($c['acquisition_notes'] ?? '')) ?>" placeholder="City notes" style="padding:4px 8px;font-size:0.8rem;">
                                        <button type="submit" class="btn btn-outline btn-sm">Save City</button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
