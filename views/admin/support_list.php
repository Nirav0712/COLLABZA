<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo"><?= !empty($scope['is_global']) ? 'Global Support Operations' : 'Territory Support Queue: ' . e((string) ($scope['partner_name'] ?? 'Partner')) ?></span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Support Tickets &amp; SLA Desk</h1>
            <p class="muted" style="margin:0;">City-routed support with automatic 24-hour escalation to Superadmin for unresolved tickets.</p>
        </div>
    </div>

    <div class="stats-strip" style="margin-top:16px;">
        <div class="stat-item"><strong><?= (int) ($metrics['total'] ?? 0) ?></strong><span>Total Tickets</span></div>
        <div class="stat-item"><strong><?= (int) ($metrics['open'] ?? 0) ?></strong><span>Open / Assigned</span></div>
        <div class="stat-item"><strong><?= (int) ($metrics['in_progress'] ?? 0) ?></strong><span>In Progress</span></div>
        <div class="stat-item"><strong><?= (int) ($metrics['waiting_user'] ?? 0) ?></strong><span>Waiting for User</span></div>
        <div class="stat-item"><strong><?= (int) ($metrics['resolved'] ?? 0) ?></strong><span>Resolved / Closed</span></div>
        <div class="stat-item"><strong><?= (int) ($metrics['escalated'] ?? 0) ?></strong><span>Escalated</span></div>
        <div class="stat-item"><strong><?= (int) ($metrics['overdue'] ?? 0) ?></strong><span>Overdue (&gt;24h)</span></div>
        <div class="stat-item"><strong><?= number_format((float) ($metrics['avg_resolution_hours'] ?? 0), 1) ?>h</strong><span>Avg Resolution</span></div>
    </div>
</div>

<div class="card">
    <form action="<?= url('/admin/support') ?>" method="GET" class="form-grid">
        <div class="form-group">
            <label class="form-label">Ticket Reference</label>
            <input type="text" name="ref" class="form-control" value="<?= e((string) ($filters['ref'] ?? '')) ?>" placeholder="CZT-...">
        </div>
        <div class="form-group">
            <label class="form-label">User / Subject</label>
            <input type="text" name="user_q" class="form-control" value="<?= e((string) ($filters['user_q'] ?? '')) ?>" placeholder="Name or keyword">
        </div>
        <div class="form-group">
            <label class="form-label">City</label>
            <select name="city_id" class="form-control">
                <option value="">All Cities</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($filters['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (!empty($scope['is_global'])): ?>
            <div class="form-group">
                <label class="form-label">Partner Team</label>
                <select name="partner_id" class="form-control">
                    <option value="">All Queues / Partners</option>
                    <?php foreach ($partners as $pt): ?>
                        <option value="<?= (int) $pt['id'] ?>" <?= (int) ($filters['partner_id'] ?? 0) === (int) $pt['id'] ? 'selected' : '' ?>><?= e((string) $pt['partner_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $sk => $sLabel): ?>
                    <option value="<?= e($sk) ?>" <?= ($filters['status'] ?? '') === $sk ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-control">
                <option value="">All Priorities</option>
                <?php foreach ($priorities as $pk => $pLabel): ?>
                    <option value="<?= e($pk) ?>" <?= ($filters['priority'] ?? '') === $pk ? 'selected' : '' ?>><?= e($pLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Created From</label>
            <input type="date" name="date_from" class="form-control" value="<?= e((string) ($filters['date_from'] ?? '')) ?>">
        </div>
        <div class="form-group" style="justify-content:flex-end;">
            <label class="checkbox-row">
                <input type="checkbox" name="escalated_only" value="1" <?= ($filters['escalated_only'] ?? '') === '1' ? 'checked' : '' ?>>
                <span>Escalated Only</span>
            </label>
        </div>
        <div class="form-group full" style="display:flex;flex-direction:row;gap:10px;">
            <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
            <a href="<?= url('/admin/support') ?>" class="btn btn-outline btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Tickets (<?= count($tickets) ?>)</h2>
    <?php if (empty($tickets)): ?>
        <p class="muted" style="margin:0;">No support tickets match the selected filters.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Reference</th><th>User &amp; Role</th><th>City</th><th>Subject &amp; Category</th><th>Queue / Team</th><th>SLA / Age</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $t): ?>
                        <?php
                        $isOverdue = !in_array($t['status'], ['resolved', 'closed'], true) && strtotime((string) $t['sla_deadline_at']) <= time();
                        ?>
                        <tr>
                            <td><code><?= e((string) $t['ticket_ref']) ?></code></td>
                            <td>
                                <strong><?= e((string) $t['user_name']) ?></strong>
                                <div class="muted" style="font-size:0.78rem;"><?= e(ucfirst((string) $t['user_role'])) ?></div>
                            </td>
                            <td><?= e((string) ($t['city_name'] ?? 'Unassigned')) ?></td>
                            <td>
                                <strong><?= e((string) $t['subject']) ?></strong>
                                <div class="muted" style="font-size:0.78rem;"><?= e((string) ($t['category_name'] ?? '—')) ?> &middot; <?= e(ucfirst((string) $t['priority'])) ?></div>
                            </td>
                            <td><?= e($t['assigned_queue'] === 'partner' && !empty($t['assigned_partner_name']) ? (string) $t['assigned_partner_name'] : 'Superadmin Queue') ?></td>
                            <td>
                                <div><?= (int) ($t['age_hours'] ?? 0) ?>h old</div>
                                <?php if ($isOverdue): ?>
                                    <span class="pill pill-danger">Overdue SLA</span>
                                <?php else: ?>
                                    <span class="muted" style="font-size:0.76rem;">Due: <?= e((string) $t['sla_deadline_at']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="pill <?= $t['status'] === 'escalated' ? 'pill-danger' : (in_array($t['status'], ['resolved','closed'], true) ? 'pill-verified' : 'pill-amber') ?>">
                                    <?= e($statuses[$t['status']] ?? ucfirst((string) $t['status'])) ?>
                                </span>
                            </td>
                            <td><a href="<?= url('/admin/support/' . (int) $t['id']) ?>" class="btn btn-primary btn-sm">Inspect</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($cityBreakdown)): ?>
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.12rem;">City-Wise Support Ticket Report</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>City</th><th>Total</th><th>Open / Assigned</th><th>In Progress</th><th>Overdue</th><th>Escalated</th><th>Resolved / Closed</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($cityBreakdown as $cb): ?>
                        <tr>
                            <td><strong><?= e((string) $cb['city_name']) ?></strong></td>
                            <td><?= (int) $cb['total_tickets'] ?></td>
                            <td><?= (int) $cb['open_tickets'] ?></td>
                            <td><?= (int) $cb['in_progress_tickets'] ?></td>
                            <td><?= (int) $cb['overdue_tickets'] ?></td>
                            <td><?= (int) $cb['escalated_tickets'] ?></td>
                            <td><?= (int) $cb['resolved_tickets'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
