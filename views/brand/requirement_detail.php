<?php $st = (string) $requirement['status']; ?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;">
        <div>
            <span class="pill <?= $st === 'open' ? 'pill-verified' : (in_array($st, ['rejected', 'cancelled'], true) ? 'pill-danger' : 'pill-amber') ?>">
                <?= e(ucwords(str_replace('_', ' ', $st))) ?>
            </span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= e((string) $requirement['title']) ?></h1>
            <p class="muted" style="margin:0;">
                <?= e((string) $requirement['category_name']) ?>
                <?php if (!empty($requirement['service_groups']) && count((array) $requirement['service_groups']) > 1): ?>
                    (+<?= count((array) $requirement['service_groups']) - 1 ?> more)
                <?php endif; ?>
                &middot; Distribution: <strong><?= e(ucwords(str_replace('_', ' ', (string) ($requirement['distribution_status'] ?? 'pending')))) ?></strong>
            </p>
            <?php if (!empty($requirement['service_groups'])): ?>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                    <?php foreach ($requirement['service_groups'] as $grp): ?>
                        <span class="pill <?= !empty($grp['is_primary']) ? 'pill-indigo' : 'pill-slate' ?>" style="font-size:0.76rem;"><?= e((string) $grp['name']) ?></span>
                        <?php foreach ($grp['subcategories'] ?? [] as $sc): ?>
                            <span class="pill pill-slate" style="font-size:0.72rem;"><?= e((string) $sc['name']) ?></span>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if (in_array($st, ['draft', 'rejected'], true)): ?>
                <a href="<?= url('/brand/requirements/' . (int) $requirement['id'] . '/edit') ?>" class="btn btn-primary btn-sm">Edit Requirement</a>
            <?php endif; ?>
            <a href="<?= url('/brand/requirements') ?>" class="btn btn-outline btn-sm">All Requirements</a>
        </div>
    </div>

    <?php if ($st === 'rejected' && !empty($requirement['moderation_reason'])): ?>
        <div class="alert alert-warning"><strong>Admin Feedback:</strong> <?= e((string) $requirement['moderation_reason']) ?></div>
    <?php endif; ?>

    <div class="kpi-grid" style="margin-bottom:18px;">
        <div class="kpi-card"><span class="pill pill-slate">Distributed</span><div class="kpi-val"><?= (int) ($preview['already_distributed'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Creators reached</div></div>
        <div class="kpi-card"><span class="pill pill-indigo">Eligible Pool</span><div class="kpi-val"><?= (int) ($preview['paid_eligible_total'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Verified paid matches</div></div>
        <div class="kpi-card"><span class="pill pill-verified">Quotations</span><div class="kpi-val"><?= count($quotations) ?></div><div class="muted" style="font-size:0.8rem;">Proposals received</div></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;">
        <?php if ($st === 'open'): ?>
            <form action="<?= url('/brand/requirements/' . (int) $requirement['id'] . '/status') ?>" method="POST" style="margin:0;">
                <?= csrf_field() ?><input type="hidden" name="action" value="pause">
                <button type="submit" class="btn btn-outline btn-sm">Pause</button>
            </form>
        <?php elseif ($st === 'paused'): ?>
            <form action="<?= url('/brand/requirements/' . (int) $requirement['id'] . '/status') ?>" method="POST" style="margin:0;">
                <?= csrf_field() ?><input type="hidden" name="action" value="resume">
                <button type="submit" class="btn btn-outline btn-sm">Resume</button>
            </form>
        <?php endif; ?>
        <?php if (in_array($st, ['open', 'in_progress', 'paused'], true)): ?>
            <form action="<?= url('/brand/requirements/' . (int) $requirement['id'] . '/status') ?>" method="POST" style="margin:0;">
                <?= csrf_field() ?><input type="hidden" name="action" value="close">
                <button type="submit" class="btn btn-outline btn-sm">Close Requirement</button>
            </form>
        <?php endif; ?>
        <?php if (in_array($st, ['draft', 'pending_review', 'rejected', 'open', 'paused'], true)): ?>
            <form action="<?= url('/brand/requirements/' . (int) $requirement['id'] . '/status') ?>" method="POST" style="margin:0;">
                <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Cancel</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Received Creator Quotations (<?= count($quotations) ?>)</h2>
    <?php if ($quotations === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No creator quotations received yet.</p></div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($quotations as $q): ?>
                <?php $qs = (string) $q['status']; ?>
                <div class="card" style="padding:16px;box-shadow:none;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:10px;">
                        <div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                <strong><?= e((string) ($q['proposal_title'] ?: 'Creator Proposal')) ?></strong>
                                <span class="pill <?= $qs === 'accepted' ? 'pill-verified' : ($qs === 'rejected' ? 'pill-danger' : 'pill-indigo') ?>"><?= e(ucfirst($qs)) ?></span>
                                <span class="pill pill-slate">v<?= (int) $q['version_no'] ?></span>
                            </div>
                            <div class="muted" style="font-size:0.86rem;margin-top:4px;">
                                Creator: <a href="<?= url('/creators/' . rawurlencode((string) $q['creator_username'])) ?>" style="color:var(--brand-primary);font-weight:600;"><?= e((string) $q['creator_name']) ?></a>
                                <?php if ((int) ($q['creator_verified'] ?? 0) === 1): ?><span class="pill pill-verified">KYC Verified</span><?php endif; ?>
                                &middot; Quoted: <strong><?= e((string) $q['currency']) ?> <?= e(number_format((float) $q['proposed_price'], 2)) ?></strong>
                                &middot; Timeline: <strong><?= e((string) $q['timeline']) ?></strong>
                            </div>
                        </div>
                        <?php if (!empty($q['conversation_id'])): ?>
                            <a href="<?= url('/conversations/' . (int) $q['conversation_id']) ?>" class="btn btn-primary btn-sm">
                                <?= (int) ($q['creator_started'] ?? 0) === 1 ? 'Open Conversation' : 'Chat (Awaiting Creator 1st Msg)' ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <p style="margin:10px 0 6px;font-size:0.9rem;color:var(--text-secondary);"><?= e((string) $q['project_understanding']) ?></p>
                    <div class="muted" style="font-size:0.84rem;"><strong>Deliverables:</strong> <?= e((string) $q['deliverables']) ?></div>

                    <?php if (in_array($qs, ['submitted', 'viewed', 'shortlisted'], true)): ?>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
                            <?php if ($qs === 'submitted'): ?>
                                <form action="<?= url('/brand/quotations/' . (int) $q['id'] . '/viewed') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Mark Viewed</button>
                                </form>
                            <?php endif; ?>
                            <?php if (in_array($qs, ['submitted', 'viewed'], true)): ?>
                                <form action="<?= url('/brand/quotations/' . (int) $q['id'] . '/shortlisted') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Shortlist</button>
                                </form>
                            <?php endif; ?>
                            <form action="<?= url('/brand/quotations/' . (int) $q['id'] . '/accepted') ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?><button type="submit" class="btn btn-primary btn-sm">Accept Proposal</button>
                            </form>
                            <form action="<?= url('/brand/quotations/' . (int) $q['id'] . '/rejected') ?>" method="POST" style="display:flex;gap:6px;margin:0;">
                                <?= csrf_field() ?>
                                <input type="text" name="brand_note" class="form-control" style="max-width:190px;padding:6px 10px;font-size:0.82rem;" placeholder="Optional note">
                                <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Reject</button>
                            </form>
                        </div>
                    <?php elseif ($qs === 'accepted'): ?>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
                            <form action="<?= url('/collaborations/' . (int) $q['id'] . '/complete') ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-primary btn-sm">Mark Collaboration Complete</button>
                            </form>
                        </div>
                    <?php elseif ($qs === 'completed'): ?>
                        <div style="margin-top:12px;">
                            <a href="<?= url('/reviews') ?>" class="btn btn-outline btn-sm">Leave / View Mutual Review &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
