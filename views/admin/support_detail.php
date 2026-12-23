<?php
use App\Core\Auth;

$slaTs = strtotime((string) $ticket['sla_deadline_at']) ?: time();
$overdueHours = max(0, round((time() - $slaTs) / 3600, 1));
$isOverdue = !in_array($ticket['status'], ['resolved', 'closed'], true) && $slaTs <= time();
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <code><?= e((string) $ticket['ticket_ref']) ?></code>
                <span class="pill <?= $ticket['status'] === 'escalated' ? 'pill-danger' : (in_array($ticket['status'], ['resolved','closed'], true) ? 'pill-verified' : 'pill-amber') ?>">
                    <?= e($statuses[$ticket['status']] ?? ucfirst((string) $ticket['status'])) ?>
                </span>
                <span class="pill pill-slate"><?= e(ucfirst((string) $ticket['priority'])) ?> Priority</span>
                <?php if ((int) ($ticket['is_escalated'] ?? 0) === 1): ?>
                    <span class="pill pill-danger">Escalated at <?= e((string) $ticket['escalated_at']) ?></span>
                <?php endif; ?>
                <?php if ($isOverdue): ?>
                    <span class="pill pill-danger">Overdue by <?= e((string) $overdueHours) ?>h</span>
                <?php endif; ?>
            </div>
            <h1 style="margin:8px 0 4px;font-size:1.38rem;font-weight:800;"><?= e((string) $ticket['subject']) ?></h1>
            <p class="muted" style="margin:0;font-size:0.86rem;">
                User: <strong><?= e((string) $ticket['display_name']) ?></strong> (<?= e(ucfirst((string) $ticket['user_role'])) ?>) ·
                City: <strong><?= e((string) ($ticket['city_name'] ?? 'Unassigned')) ?></strong> ·
                Category: <?= e((string) ($ticket['category_name'] ?? '—')) ?> ·
                Created: <?= e((string) $ticket['created_at']) ?> ·
                SLA Deadline: <?= e((string) $ticket['sla_deadline_at']) ?>
            </p>
        </div>
        <a href="<?= url('/admin/support') ?>" class="btn btn-outline btn-sm">&larr; Back to Queue</a>
    </div>
</div>

<?php if (!empty($escalations)): ?>
    <div class="card" style="border-color:var(--border-danger);">
        <h2 style="margin:0 0 10px;font-size:1.05rem;color:var(--danger);">Automatic Escalation Record</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Cycle</th><th>Previous Queue</th><th>Previous Partner</th><th>SLA Deadline</th><th>Escalated At</th><th>Overdue</th><th>Reason</th></tr></thead>
                <tbody>
                    <?php foreach ($escalations as $esc): ?>
                        <tr>
                            <td>#<?= (int) $esc['reopen_cycle'] ?></td>
                            <td><?= e((string) $esc['previous_queue']) ?></td>
                            <td><?= e((string) ($esc['previous_partner_name'] ?? '—')) ?></td>
                            <td><?= e((string) $esc['sla_deadline_at']) ?></td>
                            <td><?= e((string) $esc['escalated_at']) ?></td>
                            <td><?= (int) $esc['overdue_minutes'] ?> mins</td>
                            <td><?= e((string) $esc['reason']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.05rem;">Original User Issue</h2>
    <p style="margin:0 0 12px;white-space:pre-line;line-height:1.6;"><?= e((string) $ticket['description']) ?></p>
    <?php if (!empty($ticket['attachment_path'])): ?>
        <a href="<?= url('/private/support/ticket/' . (int) $ticket['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Open Attachment &rarr;</a>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.08rem;">Reply, Internal Note &amp; Status</h2>
        <?php if (Auth::hasPermission('support.reply')): ?>
            <form action="<?= url('/admin/support/' . (int) $ticket['id'] . '/update') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <?php foreach ($statuses as $sk => $sLabel): ?>
                                <option value="<?= e($sk) ?>" <?= $ticket['status'] === $sk ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-control">
                            <?php foreach ($priorities as $pk => $pLabel): ?>
                                <option value="<?= e($pk) ?>" <?= $ticket['priority'] === $pk ? 'selected' : '' ?>><?= e($pLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Reply / Note</label>
                        <textarea name="message" class="form-control" rows="4" maxlength="4000" placeholder="Enter public support response or private internal staff note..."></textarea>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Attachment (Optional — JPG, PNG, PDF)</label>
                        <input type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
                    </div>
                    <div class="form-group full">
                        <label class="checkbox-row">
                            <input type="checkbox" name="is_internal" value="1">
                            <span>Internal Staff Note Only (never visible to user)</span>
                        </label>
                    </div>
                </div>
                <div style="margin-top:12px;">
                    <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Updating...">Save Reply / Update Status</button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.08rem;">Queue &amp; Team Assignment</h2>
        <p class="muted" style="font-size:0.86rem;margin-top:0;">
            Current Queue: <strong><?= e(ucfirst((string) $ticket['assigned_queue'])) ?></strong> ·
            Partner: <strong><?= e((string) ($ticket['assigned_partner_name'] ?? 'None (Superadmin)')) ?></strong> ·
            Staff: <strong><?= e((string) ($ticket['assigned_staff_name'] ?? 'Unassigned')) ?></strong>
        </p>

        <?php if (Auth::hasPermission('support.manage')): ?>
            <form action="<?= url('/admin/support/' . (int) $ticket['id'] . '/reassign') ?>" method="POST" class="form-grid" style="margin-bottom:16px;">
                <?= csrf_field() ?>
                <?php if (!empty($scope['is_global'])): ?>
                    <div class="form-group">
                        <label class="form-label">Queue</label>
                        <select name="to_queue" class="form-control">
                            <option value="superadmin" <?= $ticket['assigned_queue'] === 'superadmin' ? 'selected' : '' ?>>Superadmin</option>
                            <option value="partner" <?= $ticket['assigned_queue'] === 'partner' ? 'selected' : '' ?>>City Partner</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Partner</label>
                        <select name="partner_id" class="form-control">
                            <option value="">None (Superadmin)</option>
                            <?php foreach ($partners as $pt): ?>
                                <option value="<?= (int) $pt['id'] ?>" <?= (int) ($ticket['assigned_partner_id'] ?? 0) === (int) $pt['id'] ? 'selected' : '' ?>><?= e((string) $pt['partner_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="to_queue" value="partner">
                    <input type="hidden" name="partner_id" value="<?= (int) ($scope['partner_id'] ?? 0) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label class="form-label">Assign Staff</label>
                    <select name="staff_user_id" class="form-control">
                        <option value="">Unassigned</option>
                        <?php foreach ($admins as $adm): ?>
                            <option value="<?= (int) $adm['id'] ?>" <?= (int) ($ticket['assigned_staff_user_id'] ?? 0) === (int) $adm['id'] ? 'selected' : '' ?>><?= e((string) $adm['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Reason <span class="req">*</span></label>
                    <input type="text" name="reason" class="form-control" required maxlength="255" placeholder="Audit reason for reassignment">
                </div>
                <div class="form-group full">
                    <button type="submit" class="btn btn-outline btn-sm">Reassign Ticket</button>
                </div>
            </form>
        <?php endif; ?>

        <h3 style="margin:0 0 8px;font-size:0.95rem;">Assignment History</h3>
        <?php if (empty($assignments)): ?>
            <p class="muted" style="margin:0;font-size:0.84rem;">No assignment changes logged.</p>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:8px;font-size:0.82rem;">
                <?php foreach ($assignments as $asg): ?>
                    <div style="padding:8px 10px;border-radius:8px;border:1px solid var(--border-light);">
                        <strong><?= e(strtoupper((string) ($asg['from_queue'] ?: 'NEW'))) ?> &rarr; <?= e(strtoupper((string) $asg['to_queue'])) ?></strong>
                        <?php if (!empty($asg['to_partner_name'])): ?> (<?= e((string) $asg['to_partner_name']) ?>)<?php endif; ?>
                        <div class="muted"><?= e((string) ($asg['reason'] ?? '')) ?> &middot; <?= e((string) $asg['created_at']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.08rem;">Full Thread (Public Replies &amp; Internal Notes)</h2>
    <?php if (empty($messages)): ?>
        <p class="muted" style="margin:0;">No messages recorded yet.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($messages as $m): ?>
                <?php $isInt = (int) ($m['is_internal'] ?? 0) === 1; ?>
                <div class="card" style="padding:12px 14px;box-shadow:none;<?= $isInt ? 'border-color:var(--warning);' : '' ?>">
                    <div style="display:flex;justify-content:space-between;gap:8px;font-size:0.82rem;margin-bottom:6px;">
                        <span>
                            <strong><?= e((string) $m['sender_name']) ?></strong> (<?= e(ucfirst((string) $m['sender_role'])) ?>)
                            <?php if ($isInt): ?>
                                <span class="pill pill-amber">Internal Note (Hidden from User)</span>
                            <?php endif; ?>
                        </span>
                        <span class="muted"><?= e((string) $m['created_at']) ?></span>
                    </div>
                    <p style="margin:0;white-space:pre-line;"><?= e((string) $m['message']) ?></p>
                    <?php if (!empty($m['attachment_path'])): ?>
                        <div style="margin-top:8px;">
                            <a href="<?= url('/private/support/message/' . (int) $m['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">Attachment &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
