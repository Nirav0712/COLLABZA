<?php
use App\Core\Auth;
?>
<div class="card">
    <span class="pill pill-indigo">Privacy-First Messaging Oversight</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Conversations Metadata &amp; Abuse Reports</h1>
    <p class="muted" style="margin:0;">Only conversation metadata and submitted abuse reports are visible here. Private message bodies and participant mobile numbers are never exposed.</p>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Conversation Threads Metadata (<?= count($conversations) ?>)</h2>
    <?php if (empty($conversations)): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No active conversations yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>ID</th><th>Requirement</th><th>Participants (IDs)</th><th>Status</th><th>Messages / Unread</th><th>Last Activity</th></tr></thead>
                <tbody>
                    <?php foreach ($conversations as $c): ?>
                        <tr>
                            <td>#<?= (int) $c['id'] ?></td>
                            <td><?= e((string) $c['requirement_title']) ?></td>
                            <td><?= e((string) $c['brand_name']) ?> (#<?= (int) $c['brand_id'] ?>) &harr; <?= e((string) $c['creator_name']) ?> (#<?= (int) $c['creator_id'] ?>)</td>
                            <td><span class="pill pill-slate"><?= e((string) $c['status']) ?></span></td>
                            <td><?= (int) $c['message_count'] ?> msgs · <?= (int) $c['unread_count'] ?> unread</td>
                            <td><?= e((string) ($c['last_message_at'] ?: $c['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Conversation Abuse Reports (<?= count($reports) ?>)</h2>
    <?php if (empty($reports)): ?>
        <p class="muted" style="margin:0;">No conversation reports submitted.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($reports as $rp): ?>
                <div style="padding:14px;border:1px solid var(--border-light);border-radius:12px;">
                    <div style="display:flex;justify-content:space-between;gap:8px;">
                        <strong>Report #<?= (int) $rp['id'] ?> (Thread #<?= (int) $rp['conversation_id'] ?>)</strong>
                        <span class="pill pill-amber"><?= e(ucfirst((string) $rp['status'])) ?></span>
                    </div>
                    <p style="margin:6px 0;font-size:0.88rem;"><strong>Reporter:</strong> <?= e((string) $rp['reporter_name']) ?> · <strong>Reason:</strong> <?= e((string) $rp['reason']) ?></p>
                    <?php if (!empty($rp['details'])): ?><p class="muted" style="margin:0 0 8px;font-size:0.84rem;"><?= e((string) $rp['details']) ?></p><?php endif; ?>
                    <?php if (Auth::hasPermission('conversations.manage_reports')): ?>
                        <form action="<?= url('/admin/conversations/reports/' . (int) $rp['id'] . '/resolve') ?>" method="POST" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                            <?= csrf_field() ?>
                            <select name="status" class="form-control" style="max-width:150px;">
                                <option value="under_review" <?= $rp['status'] === 'under_review' ? 'selected' : '' ?>>Under Review</option>
                                <option value="resolved" <?= $rp['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                <option value="dismissed" <?= $rp['status'] === 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                            </select>
                            <input type="text" name="admin_notes" class="form-control" style="max-width:260px;" placeholder="Moderation resolution notes" required>
                            <button type="submit" class="btn btn-primary btn-sm">Update Report</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
