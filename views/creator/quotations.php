<div class="card">
    <span class="pill pill-indigo">Proposal Tracker</span>
    <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">My Quotations</h1>
    <p class="muted" style="margin:0;">Track submitted proposals, brand decisions, and initiate collaboration conversations.</p>
</div>

<div class="card">
    <?php if ($quotations === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0 0 12px;">You haven't submitted any quotations yet.</p>
            <a href="<?= url('/creator/leads') ?>" class="btn btn-primary btn-sm">Browse Lead Inbox</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Proposal &amp; Requirement</th>
                        <th>Quoted Price &amp; Timeline</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quotations as $q): ?>
                        <?php $st = (string) $q['status']; ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($q['proposal_title'] ?: 'Proposal')) ?></strong> (v<?= (int) $q['version_no'] ?>)
                                <div class="muted" style="font-size:0.8rem;"><?= e((string) $q['requirement_title']) ?> · <?= e((string) ($q['brand_name'] ?? 'Brand')) ?></div>
                            </td>
                            <td>
                                <strong><?= e((string) $q['currency']) ?> <?= e(number_format((float) $q['proposed_price'], 2)) ?></strong>
                                <div class="muted" style="font-size:0.8rem;"><?= e((string) $q['timeline']) ?></div>
                            </td>
                            <td>
                                <span class="pill <?= $st === 'accepted' ? 'pill-verified' : ($st === 'rejected' || $st === 'withdrawn' ? 'pill-danger' : 'pill-indigo') ?>">
                                    <?= e(ucfirst($st)) ?>
                                </span>
                                <?php if (!empty($q['brand_note'])): ?>
                                    <div class="muted" style="font-size:0.78rem;margin-top:2px;">Note: <?= e((string) $q['brand_note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                <a href="<?= url('/creator/leads/' . (int) $q['requirement_id']) ?>" class="btn btn-outline btn-sm">Brief / Revise</a>
                                <?php if ($st !== 'withdrawn'): ?>
                                    <form action="<?= url('/creator/quotations/' . (int) $q['id'] . '/start-chat') ?>" method="POST" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <?= !empty($q['conversation_id']) ? 'Open Chat' : 'Start Chat' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if (in_array($st, ['submitted', 'viewed', 'shortlisted'], true)): ?>
                                    <form action="<?= url('/creator/quotations/' . (int) $q['id'] . '/withdraw') ?>" method="POST" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Withdraw</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
