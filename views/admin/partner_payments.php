<div class="card">
    <span class="pill pill-indigo">Partner Revenue</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Partner-Attributed Payments (<?= count($payments) ?>)</h1>
</div>
<div class="card">
    <?php if (empty($payments)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No partner-attributed payments recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Creator</th><th>Partner</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td><strong><?= e((string) $pay['full_name']) ?></strong></td>
                            <td><?= e((string) ($pay['partner_name'] ?? '—')) ?></td>
                            <td>₹<?= e(number_format((float) $pay['amount'], 2)) ?></td>
                            <td><?= e((string) $pay['payment_method']) ?></td>
                            <td><span class="pill pill-slate"><?= e((string) $pay['status']) ?></span></td>
                            <td><?= e(substr((string) $pay['created_at'], 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
