<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Staged Lead Delivery</span>
            <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">Creator Lead Inbox</h1>
            <p class="muted" style="margin:0;">Brand requirement briefs distributed to you based on your category, location, and ranking eligibility.</p>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:16px;">
        <?php foreach (['all' => 'All Received', 'new' => 'New / Unread', 'active' => 'Active Briefs', 'closed' => 'Closed'] as $fk => $fLabel): ?>
            <a href="<?= url('/creator/leads?filter=' . e($fk)) ?>" class="btn btn-sm <?= $filter === $fk ? 'btn-primary' : 'btn-outline' ?>"><?= e($fLabel) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <?php if (!empty($eligibility) && empty($eligibility['eligible_paid'])): ?>
        <div class="alert alert-warning" style="margin-bottom:14px;">
            <strong>Paid Priority Leads Locked:</strong>
            <?= e(implode(' ', $eligibility['reasons'] ?? ['Complete active membership and KYC verification for priority Stage 1–3 leads.'])) ?>
            <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
                <a href="<?= url('/creator/membership') ?>" class="btn btn-outline btn-sm">Membership Plans</a>
                <a href="<?= url('/creator/kyc') ?>" class="btn btn-outline btn-sm">KYC Verification</a>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($leads === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No leads available yet. Keep your profile, KYC verification, and location updated to receive matching requirements.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Requirement</th>
                        <th>Category &amp; Location</th>
                        <th>Budget Range</th>
                        <th>Stage &amp; Received</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leads as $ld): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $ld['title']) ?></strong>
                                <?php if ($ld['viewed_at'] === null): ?>
                                    <span class="pill pill-indigo">New</span>
                                <?php endif; ?>
                                <div class="muted" style="font-size:0.8rem;">Brand: <?= e((string) ($ld['brand_name'] ?? 'Verified Brand')) ?></div>
                            </td>
                            <td>
                                <div><?= e((string) $ld['category_name']) ?></div>
                                <div class="muted" style="font-size:0.8rem;">
                                    <?= e(trim(implode(', ', array_filter([(string) ($ld['locality_name'] ?? ''), (string) ($ld['city_name'] ?? '')])))) ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($ld['budget_min'] !== null || $ld['budget_max'] !== null): ?>
                                    <?= e((string) $ld['currency']) ?> <?= e(number_format((float) ($ld['budget_min'] ?? $ld['budget_max']), 0)) ?>
                                    <?php if ($ld['budget_max'] !== null && $ld['budget_min'] !== null && (float) $ld['budget_max'] > (float) $ld['budget_min']): ?>
                                        – <?= e(number_format((float) $ld['budget_max'], 0)) ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">Discuss</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="pill pill-slate"><?= e((string) $ld['stage']) ?></span>
                                <div class="muted" style="font-size:0.78rem;margin-top:2px;"><?= e((string) $ld['delivered_at']) ?></div>
                            </td>
                            <td>
                                <span class="pill <?= $ld['requirement_status'] === 'open' ? 'pill-verified' : 'pill-slate' ?>">
                                    <?= e(ucwords(str_replace('_', ' ', (string) $ld['requirement_status']))) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= url('/creator/leads/' . (int) $ld['requirement_id']) ?>" class="btn btn-outline btn-sm">View Brief</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
