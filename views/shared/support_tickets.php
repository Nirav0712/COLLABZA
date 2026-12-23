<div class="card">
    <span class="pill pill-indigo">Support Desk</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Help &amp; Support Tickets</h1>
    <p class="muted" style="margin:0;">Tickets automatically route to your authorized City Partner support team (or directly to Superadmin when unassigned) with a 24-hour SLA escalation guarantee.</p>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Open a New Support Ticket</h2>
    <form action="<?= url('/dashboard/support/store') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="stCat">Issue Category <span class="req">*</span></label>
                <select id="stCat" name="category_id" class="form-control" required>
                    <option value="">Select Issue Category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= e((string) $cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="stMod">Related Module</label>
                <select id="stMod" name="related_module" class="form-control">
                    <?php foreach ($modules as $mk => $mLabel): ?>
                        <option value="<?= e($mk) ?>"><?= e($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="stPrio">Priority</label>
                <select id="stPrio" name="priority" class="form-control">
                    <?php foreach ($priorities as $pk => $pLabel): ?>
                        <option value="<?= e($pk) ?>" <?= $pk === 'medium' ? 'selected' : '' ?>><?= e($pLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="stAtt">Attachment (Optional — JPG, PNG, PDF)</label>
                <input id="stAtt" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
            </div>

            <div class="form-group full">
                <label class="form-label" for="stSubject">Subject <span class="req">*</span></label>
                <input id="stSubject" type="text" name="subject" class="form-control" maxlength="200" required placeholder="Concise summary of the issue">
            </div>

            <div class="form-group full">
                <label class="form-label" for="stDesc">Detailed Description <span class="req">*</span></label>
                <textarea id="stDesc" name="description" class="form-control" rows="4" maxlength="4000" required placeholder="Describe what happened and any reference IDs (never share passwords)..."></textarea>
            </div>
        </div>

        <div style="margin-top:16px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Submitting Ticket...">Submit Support Ticket</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">My Support Tickets (<?= count($tickets) ?>)</h2>
    <?php if (empty($tickets)): ?>
        <p class="muted" style="margin:0;">You have not opened any support tickets yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Reference</th><th>Subject</th><th>Category</th><th>Assigned Team</th><th>Priority</th><th>Status</th><th>Updated</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td><code><?= e((string) $t['ticket_ref']) ?></code></td>
                            <td><strong><?= e((string) $t['subject']) ?></strong></td>
                            <td><?= e((string) ($t['category_name'] ?? '—')) ?></td>
                            <td><?= e($t['assigned_queue'] === 'partner' && !empty($t['assigned_partner_name']) ? (string) $t['assigned_partner_name'] . ' (City Support)' : 'COLLABZA Central Support') ?></td>
                            <td><span class="pill pill-slate"><?= e(ucfirst((string) $t['priority'])) ?></span></td>
                            <td><span class="pill <?= in_array($t['status'], ['resolved','closed'], true) ? 'pill-verified' : ($t['status'] === 'escalated' ? 'pill-danger' : 'pill-amber') ?>"><?= e($statuses[$t['status']] ?? ucfirst((string) $t['status'])) ?></span></td>
                            <td><?= e((string) $t['last_activity_at']) ?></td>
                            <td><a href="<?= url('/dashboard/support/' . (int) $t['id']) ?>" class="btn btn-outline btn-sm">Open &rarr;</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
