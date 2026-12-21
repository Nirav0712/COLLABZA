<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Brand Campaign Briefs</span>
            <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">My Requirements</h1>
            <p class="muted" style="margin:0;">Create requirements, track admin approval &amp; lead distribution, and review creator quotations.</p>
        </div>
        <a href="<?= url('/brand/requirements/create') ?>" class="btn btn-primary">+ Post Requirement</a>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:16px;">
        <?php foreach (['all' => 'All', 'draft' => 'Drafts', 'pending_review' => 'Pending Review', 'open' => 'Active', 'paused' => 'Paused', 'rejected' => 'Rejected', 'closed' => 'Closed'] as $sk => $sLabel): ?>
            <a href="<?= url('/brand/requirements?status=' . e($sk)) ?>" class="btn btn-sm <?= ($statusFilter ?? 'all') === $sk ? 'btn-primary' : 'btn-outline' ?>"><?= e($sLabel) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <?php if ($requirements === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0 0 12px;">No requirements found for this filter.</p>
            <a href="<?= url('/brand/requirements/create') ?>" class="btn btn-primary btn-sm">Create Your First Requirement</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title &amp; Category</th>
                        <th>Location &amp; Budget</th>
                        <th>Status</th>
                        <th>Leads / Quotes</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requirements as $rq): ?>
                        <?php $st = (string) $rq['status']; ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $rq['title']) ?></strong>
                                <div class="muted" style="font-size:0.8rem;"><?= e((string) $rq['category_name']) ?></div>
                            </td>
                            <td>
                                <div><?= e(trim(implode(', ', array_filter([(string) ($rq['locality_name'] ?? ''), (string) ($rq['city_name'] ?? '')]))) ?: ((int) $rq['is_remote'] === 1 ? 'Remote' : 'India')) ?></div>
                                <div class="muted" style="font-size:0.8rem;">
                                    <?= $rq['budget_min'] !== null ? 'INR ' . e(number_format((float) $rq['budget_min'], 0)) : 'Negotiable' ?>
                                </div>
                            </td>
                            <td>
                                <span class="pill <?= $st === 'open' ? 'pill-verified' : (in_array($st, ['rejected', 'cancelled'], true) ? 'pill-danger' : 'pill-amber') ?>">
                                    <?= e(ucwords(str_replace('_', ' ', $st))) ?>
                                </span>
                            </td>
                            <td>
                                <div>Leads: <strong><?= (int) $rq['distributed_count'] ?></strong></div>
                                <div class="muted" style="font-size:0.8rem;">Quotes: <?= (int) $rq['quotation_count'] ?> · Chats: <?= (int) $rq['conversation_count'] ?></div>
                            </td>
                            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                <a href="<?= url('/brand/requirements/' . (int) $rq['id']) ?>" class="btn btn-outline btn-sm">Manage</a>
                                <?php if (in_array($st, ['draft', 'rejected'], true)): ?>
                                    <a href="<?= url('/brand/requirements/' . (int) $rq['id'] . '/edit') ?>" class="btn btn-outline btn-sm">Edit</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
