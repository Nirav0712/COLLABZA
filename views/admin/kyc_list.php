<?php
$kycBadge = static function (string $st): string {
    switch ($st) {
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
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-amber"><?= (int) ($pendingCount ?? 0) ?> Pending KYC</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Creator KYC Verification Queue</h1>
            <p class="muted" style="margin:0;">Review front &amp; back identity documents privately. KYC approval grants the Verified badge independently of membership payments.</p>
        </div>
    </div>

    <form action="<?= url('/admin/kyc') ?>" method="GET" class="filter-bar" style="grid-template-columns:1.5fr 1fr auto;box-shadow:none;padding:12px;">
        <input type="text" name="q" class="form-control" placeholder="Search creator name or email..." value="<?= e($filters['q'] ?? '') ?>">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <option value="pending_review" <?= ($filters['status'] ?? '') === 'pending_review' ? 'selected' : '' ?>>Pending Review</option>
            <option value="approved" <?= ($filters['status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="reupload_required" <?= ($filters['status'] ?? '') === 'reupload_required' ? 'selected' : '' ?>>Re-upload Required</option>
            <option value="rejected" <?= ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <?php if ($verifications === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No KYC submissions found for the selected filter.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Creator</th>
                        <th>Document</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($verifications as $v): ?>
                        <tr>
                            <td>#<?= (int) $v['id'] ?></td>
                            <td>
                                <strong><?= e((string) ($v['display_name'] ?: $v['full_name'])) ?></strong>
                                <div style="font-size:0.8rem;color:var(--text-muted);"><?= e((string) $v['email']) ?></div>
                            </td>
                            <td>
                                <div><?= e(ucwords(str_replace('_', ' ', (string) $v['document_type']))) ?></div>
                                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e((string) ($v['id_number_masked'] ?? '')) ?></div>
                            </td>
                            <td><?= e((string) $v['submitted_at']) ?></td>
                            <td><span class="pill <?= $kycBadge((string) $v['status']) ?>"><?= e(ucwords(str_replace('_', ' ', (string) $v['status']))) ?></span></td>
                            <td><a href="<?= url('/admin/kyc/' . (int) $v['id']) ?>" class="btn btn-outline btn-sm">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
