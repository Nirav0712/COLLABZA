<section class="page-header">
    <div class="container" style="max-width:920px;">
        <span class="pill pill-indigo">Private Support Ticket Verification</span>
        <h1>Support Ticket <code><?= e($ticketRef) ?></code></h1>
        <p class="muted">For requester security, verify both the email address used at submission and your ticket verification code before viewing details.</p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:920px;">
        <?php if ($ticket === null): ?>
            <div class="card">
                <h2 style="margin:0 0 10px;font-size:1.18rem;">Verify Your Identity to View Ticket</h2>
                <form action="<?= url('/support/ticket/' . rawurlencode($ticketRef) . '/verify') ?>" method="POST" class="form-grid" data-submit-loading>
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="gVerifyEmail">Email Used on Ticket <span class="req">*</span></label>
                        <input id="gVerifyEmail" type="email" name="email" class="form-control" required placeholder="name@example.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="gVerifyCode">Verification Code <span class="req">*</span></label>
                        <input id="gVerifyCode" type="text" name="access_code" class="form-control" required placeholder="8-character verification code">
                    </div>
                    <div class="form-group full" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                        <a href="<?= url('/login') ?>" class="muted" style="font-size:0.86rem;">Registered member? Sign in to Dashboard instead &rarr;</a>
                        <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Verifying...">Unlock Ticket Thread</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="card" style="margin-bottom:18px;">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                    <div>
                        <code><?= e((string) $ticket['ticket_ref']) ?></code>
                        <span class="pill <?= $ticket['status'] === 'escalated' ? 'pill-danger' : 'pill-indigo' ?>" style="margin-left:6px;"><?= e($statuses[$ticket['status']] ?? ucfirst((string) $ticket['status'])) ?></span>
                        <h2 style="margin:8px 0 4px;font-size:1.3rem;"><?= e((string) $ticket['subject']) ?></h2>
                        <p class="muted" style="margin:0;font-size:0.86rem;">
                            Category: <?= e((string) ($ticket['category_name'] ?? 'General')) ?> &middot;
                            Queue: <?= e($ticket['assigned_queue'] === 'partner' && !empty($ticket['assigned_partner_name']) ? (string) $ticket['assigned_partner_name'] : 'COLLABZA Central Support') ?> &middot;
                            Created: <?= e((string) $ticket['created_at']) ?>
                        </p>
                    </div>
                    <a href="<?= url('/support') ?>" class="btn btn-outline btn-sm">&larr; Support Hub</a>
                </div>
                <p style="margin:14px 0 0;white-space:pre-line;line-height:1.65;"><?= e((string) $ticket['description']) ?></p>
                <?php if (!empty($ticket['attachment_path'])): ?>
                    <p style="margin:12px 0 0;"><a href="<?= url('/private/support/ticket/' . (int) $ticket['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">View Submitted Attachment &rarr;</a></p>
                <?php endif; ?>
            </div>

            <div class="card" style="margin-bottom:18px;">
                <h2 style="margin:0 0 12px;font-size:1.12rem;">Support Conversation (<?= count($messages) ?>)</h2>
                <?php if (empty($messages)): ?>
                    <p class="muted" style="margin:0;">Awaiting initial response from the assigned support team.</p>
                <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <?php foreach ($messages as $m): ?>
                            <div style="padding:12px 14px;border-radius:10px;border:1px solid var(--border-light);">
                                <div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;">
                                    <strong><?= e((string) ($m['sender_role'] === 'superadmin' || $m['sender_role'] === 'admin' ? 'COLLABZA Support Team' : ($ticket['user_name'] ?? 'You'))) ?></strong>
                                    <span class="muted"><?= e((string) $m['created_at']) ?></span>
                                </div>
                                <p style="margin:0;white-space:pre-line;"><?= e((string) $m['message']) ?></p>
                                <?php if (!empty($m['attachment_path'])): ?>
                                    <p style="margin:8px 0 0;"><a href="<?= url('/private/support/message/' . (int) $m['id']) ?>" target="_blank" rel="noopener noreferrer" style="font-weight:600;color:var(--brand-primary);">View Attachment &rarr;</a></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ((string) $ticket['status'] !== 'closed'): ?>
                <div class="card">
                    <h2 style="margin:0 0 10px;font-size:1.08rem;">Add a Public Reply</h2>
                    <form action="<?= url('/support/ticket/' . rawurlencode($ticketRef) . '/reply') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="gReplyMsg">Reply Message <span class="req">*</span></label>
                            <textarea id="gReplyMsg" name="message" class="form-control" rows="4" maxlength="4000" required placeholder="Provide any extra details or response..."></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="gReplyFile">Optional Attachment (JPG, PNG, PDF up to 8 MB)</label>
                            <input id="gReplyFile" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Sending...">Send Reply</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
