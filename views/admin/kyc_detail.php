<?php
$st = (string) $verification['status'];
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill <?= $st === 'approved' ? 'pill-verified' : ($st === 'pending_review' ? 'pill-amber' : 'pill-danger') ?>">
                <?= e(ucwords(str_replace('_', ' ', $st))) ?>
            </span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">KYC Review #<?= (int) $verification['id'] ?></h1>
            <p class="muted" style="margin:0;">Creator: <strong><?= e((string) ($verification['display_name'] ?: $verification['full_name'])) ?></strong> (<?= e((string) $verification['email']) ?>)</p>
        </div>
        <a href="<?= url('/admin/kyc') ?>" class="btn btn-outline btn-sm">Back to Queue</a>
    </div>

    <div class="kv-list" style="margin-bottom:20px;">
        <div class="kv-item">
            <span>Document Type</span>
            <strong><?= e($documentTypes[$verification['document_type']]['label'] ?? (string) $verification['document_type']) ?></strong>
        </div>
        <div class="kv-item">
            <span>Masked ID Number</span>
            <strong><?= e((string) ($verification['id_number_masked'] ?? '—')) ?></strong>
        </div>
        <div class="kv-item">
            <span>Submitted At</span>
            <strong><?= e((string) $verification['submitted_at']) ?></strong>
        </div>
        <div class="kv-item">
            <span>Last Reviewed</span>
            <strong><?= !empty($verification['reviewed_at']) ? e((string) $verification['reviewed_at'] . ' by ' . ($verification['reviewer_name'] ?? 'Admin')) : 'Not reviewed yet' ?></strong>
        </div>
    </div>

    <div class="grid-2" style="margin-bottom:22px;">
        <div class="card" style="box-shadow:none;background:var(--bg-page);">
            <h3 style="margin:0 0 10px;">Front Document (Private)</h3>
            <?php $frontPdf = str_ends_with(strtolower((string) $verification['front_file_path']), '.pdf'); ?>
            <?php if (!$frontPdf): ?>
                <img src="<?= url('/private/kyc/' . (int) $verification['id'] . '/front') ?>" alt="KYC Front" class="doc-preview-frame" style="margin-bottom:10px;">
            <?php endif; ?>
            <a href="<?= url('/private/kyc/' . (int) $verification['id'] . '/front') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Open Front Document</a>
        </div>

        <div class="card" style="box-shadow:none;background:var(--bg-page);">
            <h3 style="margin:0 0 10px;">Back Document (Private)</h3>
            <?php if (!empty($verification['back_file_path'])): ?>
                <?php $backPdf = str_ends_with(strtolower((string) $verification['back_file_path']), '.pdf'); ?>
                <?php if (!$backPdf): ?>
                    <img src="<?= url('/private/kyc/' . (int) $verification['id'] . '/back') ?>" alt="KYC Back" class="doc-preview-frame" style="margin-bottom:10px;">
                <?php endif; ?>
                <a href="<?= url('/private/kyc/' . (int) $verification['id'] . '/back') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Open Back Document</a>
            <?php else: ?>
                <p class="muted" style="margin:0;">Not submitted (optional for this document type).</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-3">
        <div class="card" style="box-shadow:none;border-color:var(--border-success);">
            <h3 style="margin:0 0 8px;color:var(--success);">Approve KYC</h3>
            <p class="muted" style="font-size:0.84rem;margin-bottom:12px;">Grants the KYC Verified badge. Does not approve payments.</p>
            <form action="<?= url('/admin/kyc/' . (int) $verification['id'] . '/approved') ?>" method="POST" onsubmit="return confirm('Approve KYC and activate Verified badge?');">
                <?= csrf_field() ?>
                <div class="form-group">
                    <input type="text" name="admin_remarks" class="form-control" placeholder="Optional internal remarks">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Approve KYC</button>
            </form>
        </div>

        <div class="card" style="box-shadow:none;border-color:var(--border-warning);">
            <h3 style="margin:0 0 8px;color:var(--warning);">Request Re-upload</h3>
            <p class="muted" style="font-size:0.84rem;margin-bottom:12px;">Clears verified badge and prompts creator to re-upload.</p>
            <form action="<?= url('/admin/kyc/' . (int) $verification['id'] . '/reupload_required') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <input type="text" name="reason" class="form-control" placeholder="Reason (e.g. Blurry back image)" required>
                </div>
                <button type="submit" class="btn btn-outline" style="width:100%;">Request Re-upload</button>
            </form>
        </div>

        <div class="card" style="box-shadow:none;border-color:var(--border-danger);">
            <h3 style="margin:0 0 8px;color:var(--danger);">Reject KYC</h3>
            <p class="muted" style="font-size:0.84rem;margin-bottom:12px;">Rejects submission with mandatory reason.</p>
            <form action="<?= url('/admin/kyc/' . (int) $verification['id'] . '/rejected') ?>" method="POST" onsubmit="return confirm('Reject this KYC submission?');">
                <?= csrf_field() ?>
                <div class="form-group">
                    <input type="text" name="reason" class="form-control" placeholder="Rejection reason" required>
                </div>
                <button type="submit" class="btn btn-outline" style="width:100%;color:var(--danger);border-color:var(--border-danger);">Reject KYC</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.1rem;">Creator KYC Review History (<?= count($reviewHistory) ?>)</h2>
    <?php if ($reviewHistory === []): ?>
        <p class="muted" style="margin:0;">No history recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Submission #</th>
                        <th>Transition</th>
                        <th>Reason</th>
                        <th>Reviewer</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviewHistory as $hr): ?>
                        <tr>
                            <td><?= e((string) $hr['created_at']) ?></td>
                            <td>#<?= (int) $hr['verification_id'] ?></td>
                            <td><?= e((string) $hr['previous_status']) ?> &rarr; <strong><?= e((string) $hr['new_status']) ?></strong></td>
                            <td><?= e((string) ($hr['reason'] ?? '—')) ?></td>
                            <td><?= e((string) ($hr['reviewer_name'] ?? 'System / Creator')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
