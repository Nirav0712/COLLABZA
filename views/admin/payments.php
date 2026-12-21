<?php
$payBadge = static function (string $st): string {
    switch ($st) {
        case 'approved':
            return 'pill-verified';
        case 'pending':
        case 'under_review':
            return 'pill-amber';
        case 'rejected':
            return 'pill-danger';
        default:
            return 'pill-slate';
    }
};
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-amber"><?= (int) ($pendingCount ?? 0) ?> Pending Review</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Manual Payment Submissions</h1>
            <p class="muted" style="margin:0;">Active Memberships: <strong><?= (int) ($memSummary['active'] ?? 0) ?></strong> &middot; Expired: <strong><?= (int) ($memSummary['expired'] ?? 0) ?></strong></p>
        </div>
        <a href="<?= url('/admin/payment-settings') ?>" class="btn btn-outline btn-sm">Payment Instructions</a>
    </div>

    <form action="<?= url('/admin/payments') ?>" method="GET" class="filter-bar" style="box-shadow:none;padding:12px;">
        <input type="text" name="q" class="form-control" placeholder="Creator name, email, UTR..." value="<?= e($filters['q'] ?? '') ?>">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <option value="pending" <?= ($filters['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="under_review" <?= ($filters['status'] ?? '') === 'under_review' ? 'selected' : '' ?>>Under Review</option>
            <option value="approved" <?= ($filters['status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
        <input type="date" name="date_from" class="form-control" value="<?= e($filters['date_from'] ?? '') ?>" title="From Date">
        <input type="date" name="date_to" class="form-control" value="<?= e($filters['date_to'] ?? '') ?>" title="To Date">
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <?php if ($payments === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No payment submissions match the selected filters.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Creator</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Reference / Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td>#<?= (int) $pay['id'] ?></td>
                            <td>
                                <strong><?= e((string) ($pay['display_name'] ?: $pay['full_name'])) ?></strong>
                                <div style="font-size:0.8rem;color:var(--text-muted);"><?= e((string) $pay['email']) ?></div>
                            </td>
                            <td><?= e((string) $pay['package_name']) ?></td>
                            <td><?= e((string) $pay['currency']) ?> <?= e(number_format((float) $pay['amount'], 2)) ?></td>
                            <td>
                                <div><?= e((string) ($pay['transaction_reference'] ?? '—')) ?></div>
                                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e((string) $pay['payment_date']) ?> &middot; <?= e(ucwords(str_replace('_', ' ', (string) $pay['payment_method']))) ?></div>
                            </td>
                            <td><span class="pill <?= $payBadge((string) $pay['status']) ?>"><?= e(ucwords(str_replace('_', ' ', (string) $pay['status']))) ?></span></td>
                            <td><a href="<?= url('/admin/payments/' . (int) $pay['id']) ?>" class="btn btn-outline btn-sm">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
