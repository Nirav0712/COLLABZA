<?php
$st = (string) $payment['status'];
$isActionable = in_array($st, ['pending', 'under_review'], true);
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill <?= $st === 'approved' ? 'pill-verified' : ($st === 'rejected' ? 'pill-danger' : 'pill-amber') ?>">
                <?= e(ucwords(str_replace('_', ' ', $st))) ?>
            </span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Payment Review #<?= (int) $payment['id'] ?></h1>
            <p class="muted" style="margin:0;">Creator: <strong><?= e((string) ($payment['display_name'] ?: $payment['full_name'])) ?></strong> (<?= e((string) $payment['email']) ?>)</p>
        </div>
        <a href="<?= url('/admin/payments') ?>" class="btn btn-outline btn-sm">Back to Payments</a>
    </div>

    <div class="kv-list" style="margin-bottom:20px;">
        <div class="kv-item">
            <span>Package &amp; Snapshot Validity</span>
            <strong><?= e((string) $payment['package_name']) ?> (<?= (int) ($payment['validity_days_snapshot'] ?? 365) ?> days)</strong>
        </div>
        <div class="kv-item">
            <span>Amount / Server Price Snapshot</span>
            <strong><?= e((string) $payment['currency']) ?> <?= e(number_format((float) $payment['amount'], 2)) ?> (Snapshot: <?= e(number_format((float) ($payment['package_price_snapshot'] ?? $payment['amount']), 2)) ?>)</strong>
        </div>
        <div class="kv-item">
            <span>Method &amp; Reference</span>
            <strong><?= e(ucwords(str_replace('_', ' ', (string) $payment['payment_method']))) ?> &middot; <?= e((string) ($payment['transaction_reference'] ?? '—')) ?></strong>
        </div>
        <div class="kv-item">
            <span>Payment Date</span>
            <strong><?= e((string) $payment['payment_date']) ?></strong>
        </div>
        <?php if (!empty($payment['proof_note'])): ?>
            <div class="kv-item" style="grid-column:1 / -1;">
                <span>Creator Remarks</span>
                <strong><?= e((string) $payment['proof_note']) ?></strong>
            </div>
        <?php endif; ?>
        <?php if (!empty($payment['rejection_reason'])): ?>
            <div class="kv-item" style="grid-column:1 / -1;border-color:var(--border-danger);background:var(--danger-soft);">
                <span>Rejection Reason</span>
                <strong style="color:var(--danger);"><?= e((string) $payment['rejection_reason']) ?></strong>
            </div>
        <?php endif; ?>
    </div>

    <div class="card" style="box-shadow:none;background:var(--bg-page);margin-bottom:20px;">
        <h2 style="margin:0 0 12px;font-size:1.05rem;">Private Payment Receipt</h2>
        <?php if (!empty($payment['proof_file_path'])): ?>
            <?php $isPdf = str_ends_with(strtolower((string) $payment['proof_file_path']), '.pdf'); ?>
            <?php if (!$isPdf): ?>
                <img src="<?= url('/private/payments/' . (int) $payment['id'] . '/receipt') ?>" alt="Payment Receipt" class="doc-preview-frame" style="margin-bottom:10px;">
            <?php endif; ?>
            <a href="<?= url('/private/payments/' . (int) $payment['id'] . '/receipt') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Open Full Private Receipt</a>
        <?php else: ?>
            <p class="muted" style="margin:0;">No receipt file attached.</p>
        <?php endif; ?>
    </div>

    <?php if ($isActionable): ?>
        <div class="grid-2">
            <div class="card" style="box-shadow:none;">
                <h3 style="margin:0 0 10px;">Approve &amp; Activate Membership</h3>
                <p class="muted" style="font-size:0.86rem;margin-bottom:14px;">Approving activates or extends the creator's membership transactionally without altering KYC verification status.</p>
                <form action="<?= url('/admin/payments/' . (int) $payment['id'] . '/approve') ?>" method="POST" onsubmit="return confirm('Approve this payment and activate membership?');">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label">Internal Admin Remarks (Optional)</label>
                        <input type="text" name="admin_remarks" class="form-control" value="<?= e((string) ($payment['admin_remarks'] ?? '')) ?>" placeholder="Verified in bank statement">
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="submit" class="btn btn-primary">Approve Payment</button>
                    </div>
                </form>

                <?php if ($st === 'pending'): ?>
                    <form action="<?= url('/admin/payments/' . (int) $payment['id'] . '/review') ?>" method="POST" style="margin-top:10px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="admin_remarks" value="Marked under review by admin">
                        <button type="submit" class="btn btn-outline btn-sm">Mark Under Review</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card" style="box-shadow:none;border-color:var(--border-danger);">
                <h3 style="margin:0 0 10px;color:var(--danger);">Reject Payment</h3>
                <p class="muted" style="font-size:0.86rem;margin-bottom:14px;">Rejection requires a clear reason shown to the creator. Does not activate membership.</p>
                <form action="<?= url('/admin/payments/' . (int) $payment['id'] . '/reject') ?>" method="POST" onsubmit="return confirm('Reject this payment submission?');">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label">Rejection Reason <span class="req">*</span></label>
                        <textarea name="rejection_reason" rows="2" class="form-control" placeholder="Transaction reference not found / mismatched amount" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Internal Remarks (Optional)</label>
                        <input type="text" name="admin_remarks" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-outline" style="color:var(--danger);border-color:var(--border-danger);">Reject Payment</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info" style="margin:0;">
            Reviewed on <strong><?= e((string) ($payment['reviewed_at'] ?? '')) ?></strong> by <strong><?= e((string) ($payment['reviewer_name'] ?? 'Admin')) ?></strong>.
            <?php if (!empty($payment['admin_remarks'])): ?>
                Remarks: <?= e((string) $payment['admin_remarks']) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
