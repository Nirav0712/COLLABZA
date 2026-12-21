<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Location &amp; Category Placement</span>
            <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">My Creator Rankings</h1>
            <p class="muted" style="margin:0;">Independent rankings across Country, State, City, and Locality scopes for your categories.</p>
        </div>
        <a href="<?= url('/creator/membership') ?>" class="btn btn-outline btn-sm">Membership &amp; Slabs</a>
    </div>

    <div style="margin-top:16px;">
        <?php if ($eligibility['eligible_paid']): ?>
            <div class="alert alert-success" style="margin:0;">
                <strong>Paid Ranking Eligible:</strong> Your membership and KYC are active &amp; approved.
            </div>
        <?php elseif ($eligibility['eligible_general']): ?>
            <div class="alert alert-info" style="margin:0;">
                <strong>General Listing Eligible:</strong>
                <?= e(implode(' ', $eligibility['reasons'])) ?>
                Complete membership and KYC verification to unlock Top 1–20 paid ranking positions.
            </div>
        <?php else: ?>
            <div class="alert alert-warning" style="margin:0;">
                <strong>Ranking Unavailable:</strong> <?= e(implode(' ', $eligibility['reasons'])) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Active Geographic &amp; Category Rankings (<?= count($rankings) ?>)</h2>
    <?php if ($rankings === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No active ranking placements yet. Once eligible and calculated by the ranking engine, your Country, State, City, and Locality positions will appear here.</p>
        </div>
    <?php else: ?>
        <div class="kpi-grid">
            <?php foreach ($rankings as $rk): ?>
                <div class="kpi-card">
                    <span class="pill pill-indigo"><?= e(ucfirst((string) $rk['location_type'])) ?></span>
                    <div class="kpi-val">#<?= (int) $rk['rank_position'] ?></div>
                    <div style="font-weight:700;font-size:0.95rem;"><?= e((string) $rk['location_name']) ?></div>
                    <div class="muted" style="font-size:0.82rem;margin-top:2px;">
                        <?= e((string) ($rk['category_name'] ?? 'General')) ?> &middot; <?= e((string) ($rk['tier_name'] ?? $rk['slab'])) ?>
                    </div>
                    <?php if (!empty($rk['calculated_at'])): ?>
                        <div class="muted" style="font-size:0.75rem;margin-top:4px;">Updated: <?= e((string) $rk['calculated_at']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Ranking History (<?= count($history) ?>)</h2>
    <?php if ($history === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No ranking changes recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Scope</th>
                        <th>Category</th>
                        <th>Change</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $hr): ?>
                        <tr>
                            <td><?= e((string) $hr['created_at']) ?></td>
                            <td><?= e(ucfirst((string) $hr['location_type']) . ': ' . (string) $hr['location_name']) ?></td>
                            <td><?= e((string) ($hr['category_name'] ?? 'All')) ?></td>
                            <td><?= $hr['previous_rank'] !== null ? '#' . (int) $hr['previous_rank'] : '—' ?> &rarr; <strong><?= $hr['new_rank'] !== null ? '#' . (int) $hr['new_rank'] : 'Removed' ?></strong></td>
                            <td><?= e((string) ($hr['reason'] ?? $hr['change_type'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
