<div class="card">
    <span class="pill pill-indigo">Partner Subscriptions</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Partner-Attributed Memberships (<?= count($memberships) ?>)</h1>
    <p class="muted" style="margin:0;">Historical partner attribution is preserved across future territory transfers.</p>
</div>
<div class="card">
    <?php if (empty($memberships)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No partner-attributed memberships recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Creator</th><th>Partner</th><th>Package</th><th>Status</th><th>Expiry</th></tr></thead>
                <tbody>
                    <?php foreach ($memberships as $m): ?>
                        <tr>
                            <td><strong><?= e((string) $m['full_name']) ?></strong><div class="muted" style="font-size:0.78rem;"><?= e((string) $m['email']) ?></div></td>
                            <td><?= e((string) ($m['partner_name'] ?? '—')) ?></td>
                            <td><?= e((string) $m['package_name_snapshot']) ?></td>
                            <td><span class="pill pill-indigo"><?= e((string) $m['status']) ?></span></td>
                            <td><?= e((string) $m['expiry_date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
