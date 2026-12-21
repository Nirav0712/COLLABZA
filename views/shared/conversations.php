<div class="card">
    <span class="pill pill-indigo">Collaboration Messaging</span>
    <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">Conversations</h1>
    <p class="muted" style="margin:0;">Active brand-creator threads linked to submitted quotations. Mobile numbers unlock inside a thread only after the creator sends the first message.</p>
</div>

<div class="card">
    <?php if ($conversations === []): ?>
        <div class="empty-state">
            <p class="muted" style="margin:0;">No collaboration conversations yet. Creators initiate conversations after submitting a quotation on a distributed requirement.</p>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($conversations as $c): ?>
                <?php
                $isCreator = (int) $userId === (int) $c['creator_id'];
                $otherName = $isCreator ? (string) ($c['brand_name'] ?? 'Brand') : (string) ($c['creator_name'] ?? 'Creator');
                ?>
                <div class="card" style="padding:16px;box-shadow:none;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                    <div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                            <strong><?= e($otherName) ?></strong>
                            <span class="pill pill-slate"><?= e((string) ($c['requirement_title'] ?? 'Requirement')) ?></span>
                            <?php if ((int) $c['unread_count'] > 0): ?>
                                <span class="pill pill-indigo"><?= (int) $c['unread_count'] ?> Unread</span>
                            <?php endif; ?>
                            <span class="pill <?= (int) $c['creator_started'] === 1 ? 'pill-verified' : 'pill-amber' ?>">
                                <?= (int) $c['creator_started'] === 1 ? 'Contact Unlocked' : 'Awaiting Creator 1st Msg' ?>
                            </span>
                        </div>
                        <div class="muted" style="font-size:0.84rem;margin-top:4px;">
                            <?= !empty($c['last_message']) ? e(mb_substr((string) $c['last_message'], 0, 90)) : 'No messages yet.' ?>
                        </div>
                    </div>
                    <a href="<?= url('/conversations/' . (int) $c['id']) ?>" class="btn btn-primary btn-sm">Open Thread</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
