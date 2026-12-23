<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <code><?= e((string) $inquiry['inquiry_ref']) ?></code>
            <span class="pill pill-indigo" style="margin-left:6px;"><?= e($types[$inquiry['inquiry_type']] ?? ucfirst((string) $inquiry['inquiry_type'])) ?></span>
            <span class="pill pill-slate" style="margin-left:6px;"><?= e($statuses[$inquiry['status']] ?? ucfirst((string) $inquiry['status'])) ?></span>
            <h1 style="margin:8px 0 4px;font-size:1.38rem;font-weight:800;"><?= e((string) $inquiry['subject']) ?></h1>
            <p class="muted" style="margin:0;font-size:0.86rem;">
                From: <strong><?= e((string) $inquiry['name']) ?></strong> (<?= e(ucwords(str_replace('_', ' ', (string) ($inquiry['user_type'] ?? 'other')))) ?> &middot; <?= e((string) $inquiry['email']) ?><?= !empty($inquiry['mobile_number']) ? ' &middot; ' . e((string) $inquiry['mobile_number']) : '' ?>)
                <?php if (!empty($inquiry['organization'])): ?> &middot; Org: <?= e((string) $inquiry['organization']) ?><?php endif; ?>
                <?php if (!empty($inquiry['city_name'])): ?> &middot; City: <?= e((string) $inquiry['city_name']) ?><?php endif; ?>
                &middot; Submitted: <?= e((string) $inquiry['created_at']) ?>
            </p>
        </div>
        <a href="<?= url('/admin/inquiries') ?>" class="btn btn-outline btn-sm">&larr; Back to Inquiries</a>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.08rem;">Inquiry Message</h2>
        <p style="margin:0 0 14px;white-space:pre-line;line-height:1.65;"><?= e((string) $inquiry['message']) ?></p>
        <?php if (!empty($inquiry['attachment_path'])): ?>
            <a href="<?= url('/private/inquiries/' . (int) $inquiry['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Open Attachment &rarr;</a>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.08rem;">Update Status, Assign &amp; Internal Notes</h2>
        <form action="<?= url('/admin/inquiries/' . (int) $inquiry['id'] . '/update') ?>" method="POST" class="form-grid" data-submit-loading>
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <?php foreach ($statuses as $sk => $sLabel): ?>
                        <option value="<?= e($sk) ?>" <?= $inquiry['status'] === $sk ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Assign Internal Admin</label>
                <select name="assigned_admin_id" class="form-control">
                    <option value="">Unassigned (Superadmin Queue)</option>
                    <?php foreach ($admins as $adm): ?>
                        <option value="<?= (int) $adm['id'] ?>" <?= (int) ($inquiry['assigned_admin_id'] ?? 0) === (int) $adm['id'] ? 'selected' : '' ?>><?= e((string) $adm['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full">
                <label class="form-label">Internal Note / Follow-up Log</label>
                <textarea name="note" class="form-control" rows="4" maxlength="2000" placeholder="Record internal review notes or response details..."></textarea>
            </div>
            <div class="form-group full">
                <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Saving...">Save Inquiry Update</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.08rem;">Internal History &amp; Notes (<?= count($notes) ?>)</h2>
    <?php if (empty($notes)): ?>
        <p class="muted" style="margin:0;">No internal notes or status history recorded yet.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($notes as $n): ?>
                <div style="padding:10px 12px;border-radius:8px;border:1px solid var(--border-light);">
                    <div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;">
                        <strong><?= e((string) ($n['actor_name'] ?? 'Superadmin')) ?> &middot; <?= e(ucwords(str_replace('_', ' ', (string) $n['note_type']))) ?></strong>
                        <span class="muted"><?= e((string) $n['created_at']) ?></span>
                    </div>
                    <p style="margin:0;white-space:pre-line;"><?= e((string) $n['note']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
