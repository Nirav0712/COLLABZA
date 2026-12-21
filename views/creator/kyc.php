<?php
$kycPill = static function (string $status): string {
    switch ($status) {
        case 'approved':
            return 'pill-verified';
        case 'pending_review':
            return 'pill-amber';
        case 'rejected':
        case 'reupload_required':
            return 'pill-danger';
        default:
            return 'pill-slate';
    }
};
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill <?= $kycPill($currentStatus) ?>"><?= e(ucwords(str_replace('_', ' ', $currentStatus))) ?></span>
            <h1 style="margin:10px 0 4px;font-size:1.55rem;font-weight:800;">Identity Verification (KYC)</h1>
            <p class="muted" style="margin:0;">Mandatory for paid creators. The KYC Verified badge appears only after an authorized administrator approves your documents.</p>
        </div>
        <?php if ((int) ($profile['is_verified'] ?? 0) === 1): ?>
            <span class="pill pill-verified">Verified Badge: Active</span>
        <?php else: ?>
            <span class="pill pill-slate">Verified Badge: Inactive</span>
        <?php endif; ?>
    </div>

    <?php if ($latest !== null): ?>
        <div class="kv-list" style="margin-top:20px;">
            <div class="kv-item">
                <span>Submitted Document</span>
                <strong><?= e($documentTypes[$latest['document_type']]['label'] ?? (string) $latest['document_type']) ?> (<?= e((string) ($latest['id_number_masked'] ?? '')) ?>)</strong>
            </div>
            <div class="kv-item">
                <span>Submission Date</span>
                <strong><?= e((string) $latest['submitted_at']) ?></strong>
            </div>
            <div class="kv-item">
                <span>Reviewed Date</span>
                <strong><?= !empty($latest['reviewed_at']) ? e((string) $latest['reviewed_at']) : 'Pending Admin Review' ?></strong>
            </div>
            <div class="kv-item">
                <span>Uploaded Files (Private)</span>
                <strong>
                    <a href="<?= url('/private/kyc/' . (int) $latest['id'] . '/front') ?>" target="_blank" rel="noopener noreferrer" style="color:var(--brand-primary);">Front Side</a>
                    <?php if (!empty($latest['back_file_path'])): ?>
                        &middot; <a href="<?= url('/private/kyc/' . (int) $latest['id'] . '/back') ?>" target="_blank" rel="noopener noreferrer" style="color:var(--brand-primary);">Back Side</a>
                    <?php endif; ?>
                </strong>
            </div>
        </div>

        <?php if (in_array($currentStatus, ['rejected', 'reupload_required'], true) && !empty($latest['rejection_reason'])): ?>
            <div class="alert alert-warning" style="margin-top:16px;margin-bottom:0;">
                <strong>Admin Reason:</strong> <?= e((string) $latest['rejection_reason']) ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if ($canSubmit): ?>
<div class="card">
    <h2 style="margin:0 0 8px;font-size:1.15rem;">
        <?= $currentStatus === 'not_submitted' ? 'Submit KYC Documents' : 'Submit Corrected KYC Documents' ?>
    </h2>
    <p class="muted" style="margin:0 0 18px;font-size:0.88rem;">Documents are stored in private non-public storage (`storage/kyc/`). PAN and Passport require front upload; Aadhaar, Driving License, Voter ID, and Business ID require both front and back uploads.</p>

    <form action="<?= url('/creator/kyc') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="kycDocType">Document Type <span class="req">*</span></label>
                <select id="kycDocType" name="document_type" class="form-control <?= isset($errors['document_type']) ? 'is-invalid' : '' ?>" required>
                    <?php foreach ($documentTypes as $dk => $meta): ?>
                        <option value="<?= e($dk) ?>" <?= old('document_type', 'aadhaar') === $dk ? 'selected' : '' ?>><?= e($meta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'document_type') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="kycIdNum">Document / ID Number <span class="req">*</span></label>
                <input id="kycIdNum" type="text" name="id_number" class="form-control <?= isset($errors['id_number']) ? 'is-invalid' : '' ?>" placeholder="Stored masked (last 4 digits shown)" required>
                <?= field_error($errors, 'id_number') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="kycFront">Document Front Side (JPG, PNG, PDF &middot; Max 8 MB) <span class="req">*</span></label>
                <input id="kycFront" type="file" name="front_file" accept="image/jpeg,image/png,application/pdf" class="form-control <?= isset($errors['front_file']) ? 'is-invalid' : '' ?>" required>
                <?= field_error($errors, 'front_file') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="kycBack">Document Back Side (Required for Aadhaar/DL/Voter/Business ID)</label>
                <input id="kycBack" type="file" name="back_file" accept="image/jpeg,image/png,application/pdf" class="form-control <?= isset($errors['back_file']) ? 'is-invalid' : '' ?>">
                <?= field_error($errors, 'back_file') ?>
            </div>

            <div class="form-group full">
                <label class="checkbox-row">
                    <input type="checkbox" name="confirmation_accepted" value="1" <?= old('confirmation_accepted') === '1' ? 'checked' : '' ?> required>
                    <span>I confirm that the submitted identity documents belong to me and are accurate and authentic.</span>
                </label>
                <?= field_error($errors, 'confirmation_accepted') ?>
            </div>
        </div>

        <div style="margin-top:20px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Uploading Documents...">Submit KYC for Verification</button>
        </div>
    </form>
</div>
<?php elseif ($currentStatus === 'pending_review'): ?>
<div class="alert alert-info" style="margin:0;">
    Your KYC documents are currently under review by our compliance team. You will receive a notification once reviewed.
</div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 16px;font-size:1.15rem;">KYC Submission &amp; Review History (<?= count($reviewHistory) ?>)</h2>
    <?php if ($reviewHistory === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No KYC review decisions recorded yet.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Previous Status</th>
                        <th>New Status</th>
                        <th>Reason / Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviewHistory as $hr): ?>
                        <tr>
                            <td><?= e((string) $hr['created_at']) ?></td>
                            <td><?= e(ucwords(str_replace('_', ' ', (string) $hr['previous_status']))) ?></td>
                            <td><span class="pill <?= $kycPill((string) $hr['new_status']) ?>"><?= e(ucwords(str_replace('_', ' ', (string) $hr['new_status']))) ?></span></td>
                            <td><?= e((string) ($hr['reason'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
