<?php
$statusBadge = static function (string $status): string {
    switch ($status) {
        case 'Active':
        case 'approved':
        case 'activated':
        case 'renewed':
            return 'pill-verified';
        case 'Payment Pending':
        case 'pending':
        case 'under_review':
            return 'pill-amber';
        case 'Expired':
        case 'Suspended':
        case 'Rejected':
        case 'rejected':
        case 'expired':
            return 'pill-danger';
        default:
            return 'pill-slate';
    }
};
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px;">
        <div>
            <span class="pill <?= $statusBadge($displayStatus) ?>"><?= e($displayStatus) ?></span>
            <h1 style="margin:10px 0 4px;font-size:1.55rem;font-weight:800;">Creator Membership &amp; Manual Payments</h1>
            <p class="muted" style="margin:0;">Select an annual ranking slab, pay via bank transfer or UPI, and upload payment proof for admin verification.</p>
        </div>
        <a href="<?= url('/creator/kyc') ?>" class="btn btn-outline btn-sm">KYC Verification &rarr;</a>
    </div>

    <?php if ($activeMembership !== null): ?>
        <div class="kv-list" style="margin-top:20px;">
            <div class="kv-item">
                <span>Current Package</span>
                <strong><?= e((string) $activeMembership['package_name']) ?></strong>
            </div>
            <div class="kv-item">
                <span>Validity Window</span>
                <strong><?= e((string) $activeMembership['start_date']) ?> to <?= e((string) $activeMembership['expiry_date']) ?></strong>
            </div>
            <div class="kv-item">
                <span>Remaining Days</span>
                <strong><?= (int) $remainingDays ?> days</strong>
            </div>
            <div class="kv-item">
                <span>Snapshot Price Paid</span>
                <strong>INR <?= e(number_format((float) ($activeMembership['package_price_snapshot'] ?? 0), 2)) ?></strong>
            </div>
        </div>
    <?php elseif ($latestMembership !== null): ?>
        <div class="alert alert-warning" style="margin-top:18px;margin-bottom:0;">
            Your previous membership (<strong><?= e((string) $latestMembership['package_name']) ?></strong>) ended on <strong><?= e((string) $latestMembership['expiry_date']) ?></strong>. Choose a package below to renew.
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
        <div>
            <h2 style="margin:0;font-size:1.15rem;">Available Membership Packages</h2>
            <p class="muted" style="margin:4px 0 0;font-size:0.86rem;">
                <?= $activeMembership !== null ? 'Renewing before expiry extends your validity automatically from your current expiry date.' : 'Memberships activate after manual admin approval of your payment receipt.' ?>
            </p>
        </div>
    </div>

    <?php if ($packages === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No membership packages are currently open. Please check back later.</p>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($packages as $pkg): ?>
                <div class="card pricing-card" style="box-shadow:none;">
                    <div>
                        <span class="pill pill-indigo"><?= (int) $pkg['duration_days'] ?> Days Validity</span>
                        <h3 style="margin-top:12px;"><?= e((string) $pkg['name']) ?></h3>
                        <div class="price-amount"><?= e((string) $pkg['currency']) ?> <?= e(number_format((float) $pkg['price'])) ?></div>
                        <?php if (!empty($pkg['description'])): ?>
                            <p class="muted" style="font-size:0.88rem;margin:6px 0 0;"><?= e((string) $pkg['description']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($pkg['features'])): ?>
                            <ul class="feature-list">
                                <?php foreach ($pkg['features'] as $feat): ?>
                                    <li><?= e((string) $feat) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <?php if ($hasPendingPayment): ?>
                        <button type="button" class="btn btn-outline" style="width:100%;" disabled>Payment Pending Review</button>
                    <?php elseif ((string) ($pkg['access_status'] ?? 'open') !== 'open'): ?>
                        <button type="button" class="btn btn-outline" style="width:100%;" disabled><?= e(ucwords(str_replace('_', ' ', (string) $pkg['access_status']))) ?></button>
                    <?php else: ?>
                        <a href="<?= url('/creator/membership/pay/' . (int) $pkg['id']) ?>" class="btn btn-primary" style="width:100%;">
                            <?= $activeMembership !== null ? 'Renew with This Package' : 'Submit Manual Payment' ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 16px;font-size:1.15rem;">Payment History (<?= count($payments) ?>)</h2>
    <?php if ($payments === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">You have not submitted any manual payments yet.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Reference</th>
                        <th>Status</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td><?= e((string) $pay['payment_date']) ?></td>
                            <td>
                                <strong><?= e((string) $pay['package_name']) ?></strong>
                                <?php if ((int) ($pay['is_renewal'] ?? 0) === 1): ?>
                                    <span class="pill pill-slate" style="margin-left:4px;">Renewal</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e((string) $pay['currency']) ?> <?= e(number_format((float) $pay['amount'], 2)) ?></td>
                            <td>
                                <div><?= e((string) ($pay['transaction_reference'] ?? '—')) ?></div>
                                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e(ucwords(str_replace('_', ' ', (string) $pay['payment_method']))) ?></div>
                            </td>
                            <td>
                                <span class="pill <?= $statusBadge((string) $pay['status']) ?>"><?= e(ucwords(str_replace('_', ' ', (string) $pay['status']))) ?></span>
                                <?php if (!empty($pay['rejection_reason'])): ?>
                                    <div style="font-size:0.8rem;color:var(--danger);margin-top:4px;"><?= e((string) $pay['rejection_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($pay['proof_file_path'])): ?>
                                    <a href="<?= url('/private/payments/' . (int) $pay['id'] . '/receipt') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">View Receipt</a>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 16px;font-size:1.15rem;">Membership Lifecycle History (<?= count($history) ?>)</h2>
    <?php if ($history === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">Membership activation, renewal, and expiry records will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Package Snapshot</th>
                        <th>Price Snapshot</th>
                        <th>Start Date</th>
                        <th>Expiry Date</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <td><span class="pill <?= $statusBadge((string) $row['event_type']) ?>"><?= e(ucfirst((string) $row['event_type'])) ?></span></td>
                            <td><?= e((string) ($row['package_name'] ?? 'Package')) ?></td>
                            <td>INR <?= e(number_format((float) ($row['price_snapshot'] ?? 0), 2)) ?> (<?= (int) ($row['validity_days_snapshot'] ?? 365) ?>d)</td>
                            <td><?= e((string) ($row['start_date'] ?? '—')) ?></td>
                            <td><?= e((string) ($row['expiry_date'] ?? '—')) ?></td>
                            <td style="font-size:0.84rem;color:var(--text-secondary);"><?= e((string) ($row['notes'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
