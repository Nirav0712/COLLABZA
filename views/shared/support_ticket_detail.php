<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <code><?= e((string) $ticket['ticket_ref']) ?></code>
                <span class="pill <?= in_array($ticket['status'], ['resolved','closed'], true) ? 'pill-verified' : ($ticket['status'] === 'escalated' ? 'pill-danger' : 'pill-amber') ?>"><?= e($statuses[$ticket['status']] ?? ucfirst((string) $ticket['status'])) ?></span>
                <span class="pill pill-slate"><?= e(ucfirst((string) $ticket['priority'])) ?> Priority</span>
            </div>
            <h1 style="margin:8px 0 4px;font-size:1.35rem;font-weight:800;"><?= e((string) $ticket['subject']) ?></h1>
            <p class="muted" style="margin:0;font-size:0.86rem;">
                Category: <?= e((string) ($ticket['category_name'] ?? '—')) ?> ·
                City: <?= e((string) ($ticket['city_name'] ?? 'Unassigned')) ?> ·
                Assigned Team: <?= e($ticket['assigned_queue'] === 'partner' && !empty($ticket['assigned_partner_name']) ? (string) $ticket['assigned_partner_name'] : 'COLLABZA Central Support') ?> ·
                Opened: <?= e((string) $ticket['created_at']) ?>
            </p>
        </div>
        <a href="<?= url('/dashboard/support') ?>" class="btn btn-outline btn-sm">&larr; All Tickets</a>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.05rem;">Original Request</h2>
    <p style="margin:0 0 12px;white-space:pre-line;line-height:1.6;"><?= e((string) $ticket['description']) ?></p>
    <?php if (!empty($ticket['attachment_path'])): ?>
        <a href="<?= url('/private/support/ticket/' . (int) $ticket['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">View Attached File &rarr;</a>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.05rem;">Conversation (<?= count($messages) ?>)</h2>
    <?php if (empty($messages)): ?>
        <p class="muted" style="margin:0 0 14px;">Our support team has received your ticket and will respond shortly.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;margin-bottom:18px;">
            <?php foreach ($messages as $m): ?>
                <?php $isSelf = (int) ($m['sender_user_id'] ?? 0) === (int) ($user['id'] ?? 0); ?>
                <div class="card" style="padding:12px 14px;box-shadow:none;background:<?= $isSelf ? 'var(--bg-page)' : 'var(--bg-surface)' ?>;">
                    <div style="display:flex;justify-content:space-between;gap:8px;font-size:0.82rem;margin-bottom:6px;">
                        <strong><?= e($isSelf ? 'You' : ((string) $m['sender_name'] . ' (Support)')) ?></strong>
                        <span class="muted"><?= e((string) $m['created_at']) ?></span>
                    </div>
                    <p style="margin:0;white-space:pre-line;"><?= e((string) $m['message']) ?></p>
                    <?php if (!empty($m['attachment_path'])): ?>
                        <div style="margin-top:8px;">
                            <a href="<?= url('/private/support/message/' . (int) $m['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">Attachment &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ((string) $ticket['status'] !== 'closed'): ?>
        <form action="<?= url('/dashboard/support/' . (int) $ticket['id'] . '/reply') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="replyMsg">Add Reply</label>
                <textarea id="replyMsg" name="message" class="form-control" rows="3" maxlength="4000" required placeholder="Type your follow-up details..."></textarea>
            </div>
            <div class="form-group" style="margin-top:10px;">
                <label class="form-label" for="replyAtt">Attachment (Optional — JPG, PNG, PDF)</label>
                <input id="replyAtt" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
            </div>
            <div style="margin-top:12px;">
                <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Sending...">Send Reply</button>
            </div>
        </form>
    <?php else: ?>
        <p class="muted" style="margin:0;">This ticket is closed.</p>
    <?php endif; ?>

    <?php if ((string) $ticket['status'] === 'resolved'): ?>
        <form action="<?= url('/dashboard/support/' . (int) $ticket['id'] . '/reopen') ?>" method="POST" style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border-light);display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <?= csrf_field() ?>
            <input type="text" name="reason" class="form-control" style="max-width:340px;" placeholder="Optional reason to reopen ticket">
            <button type="submit" class="btn btn-outline btn-sm">Issue Not Resolved? Reopen Ticket</button>
        </form>
    <?php endif; ?>
</div>
