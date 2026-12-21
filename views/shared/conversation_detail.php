<?php
$otherName = $isCreator ? (string) ($conversation['brand_name'] ?? 'Brand') : (string) ($conversation['creator_name'] ?? 'Creator');
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;">
        <div>
            <span class="pill pill-indigo">Collaboration Thread #<?= (int) $conversation['id'] ?></span>
            <h1 style="margin:8px 0 4px;font-size:1.45rem;font-weight:800;"><?= e($otherName) ?></h1>
            <p class="muted" style="margin:0;">
                Requirement: <strong><?= e((string) ($conversation['requirement_title'] ?? 'Brief')) ?></strong>
                <?php if (!empty($conversation['proposed_price'])): ?>
                    &middot; Proposal: <strong>INR <?= e(number_format((float) $conversation['proposed_price'], 2)) ?></strong> (<?= e(ucfirst((string) ($conversation['quotation_status'] ?? 'submitted'))) ?>)
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= url('/conversations') ?>" class="btn btn-outline btn-sm">All Conversations</a>
    </div>

    <?php if (!empty($unlock['unlocked'])): ?>
        <div class="alert alert-success" style="margin:0;">
            <strong>Conversation Contact Unlocked:</strong>
            <?= e((string) ($unlock['other_name'] ?? $otherName)) ?> Mobile:
            <strong><?= e((string) $unlock['other_mobile']) ?></strong>
            <span class="muted" style="font-size:0.82rem;">(Visible strictly inside this collaboration thread.)</span>
        </div>
    <?php else: ?>
        <div class="alert alert-info" style="margin:0;">
            <strong>Contact Locked:</strong> <?= e((string) ($unlock['reason'] ?? 'Creator must send the first message before mobile numbers unlock in this conversation.')) ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.1rem;">Messages (<?= (int) $messagesData['total'] ?>)</h2>

    <?php if ($messagesData['items'] === []): ?>
        <div class="empty-state" style="margin-bottom:16px;">
            <p class="muted" style="margin:0;">
                <?= $isCreator
                    ? 'Send the first message below to initiate collaboration and unlock mobile numbers for this requirement.'
                    : 'Waiting for the creator to send the first message.' ?>
            </p>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:18px;">
            <?php foreach ($messagesData['items'] as $m): ?>
                <?php $mine = (int) $m['sender_id'] === (int) $userId; ?>
                <div style="padding:12px 14px;border-radius:12px;border:1px solid var(--border-light);background:<?= $mine ? 'var(--brand-primary-soft)' : 'var(--bg-page)' ?>;align-self:<?= $mine ? 'flex-end' : 'flex-start' ?>;max-width:85%;min-width:220px;">
                    <div style="font-size:0.78rem;font-weight:700;color:var(--text-muted);margin-bottom:4px;">
                        <?= e($mine ? 'You' : (string) ($m['sender_name'] ?? $otherName)) ?> &middot; <?= e((string) $m['created_at']) ?>
                    </div>
                    <div style="font-size:0.93rem;white-space:pre-line;color:var(--text-primary);"><?= e((string) $m['body']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($canSend): ?>
        <form action="<?= url('/conversations/' . (int) $conversation['id'] . '/messages') ?>" method="POST" data-submit-loading>
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="msgBody"><?= $isCreator && (int) $conversation['creator_started'] === 0 ? 'Send First Message (Unlocks Collaboration Contact)' : 'Write a Message' ?></label>
                <textarea id="msgBody" name="body" rows="3" maxlength="2000" class="form-control" placeholder="Type your message clearly..." required></textarea>
            </div>
            <div style="margin-top:12px;">
                <button type="submit" class="btn btn-primary" data-loading-text="Sending...">Send Message</button>
            </div>
        </form>
    <?php elseif (!$isCreator && (int) $conversation['creator_started'] === 0): ?>
        <div class="alert alert-warning" style="margin:0;">
            <strong>Creator-First Rule:</strong> The creator must send the first message in this conversation before the brand can reply.
        </div>
    <?php else: ?>
        <div class="alert alert-warning" style="margin:0;">This conversation is currently closed to new messages.</div>
    <?php endif; ?>
</div>
