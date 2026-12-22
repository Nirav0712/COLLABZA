<div class="card">
    <span class="pill pill-indigo">Trust &amp; Safety</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Review Moderation</h1>
    <p class="muted" style="margin:0;">Published: <strong><?= (int) $summary['published'] ?></strong> · Hidden: <strong><?= (int) $summary['hidden'] ?></strong> · Platform Avg: <strong>★ <?= e(number_format((float) $summary['avg_rating'], 2)) ?></strong></p>

    <form action="<?= url('/admin/reviews') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:16px;">
        <input type="text" name="search" class="form-control" style="max-width:210px;" placeholder="Search user or feedback..." value="<?= e((string) ($filters['search'] ?? '')) ?>">
        <select name="status" class="form-control" style="max-width:150px;">
            <option value="">All Statuses</option>
            <option value="published" <?= ($filters['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="hidden" <?= ($filters['status'] ?? '') === 'hidden' ? 'selected' : '' ?>>Hidden</option>
            <option value="flagged" <?= ($filters['status'] ?? '') === 'flagged' ? 'selected' : '' ?>>Flagged</option>
        </select>
        <select name="rating" class="form-control" style="max-width:140px;">
            <option value="">Any Rating</option>
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>" <?= (string) ($filters['rating'] ?? '') === (string) $i ? 'selected' : '' ?>><?= $i ?> Stars</option>
            <?php endfor; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="card">
    <?php if ($reviews === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No reviews match your filters.</p></div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($reviews as $rv): ?>
                <?php $st = (string) $rv['status']; ?>
                <div class="card" style="padding:16px;box-shadow:none;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;">
                        <div>
                            <strong><?= e((string) $rv['reviewer_name']) ?> &rarr; <?= e((string) $rv['reviewee_name']) ?></strong>
                            <span class="pill pill-amber">★ <?= (int) $rv['rating'] ?>/5</span>
                            <span class="pill <?= $st === 'published' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst($st)) ?></span>
                        </div>
                        <span class="muted" style="font-size:0.8rem;"><?= e((string) $rv['created_at']) ?></span>
                    </div>
                    <p style="margin:8px 0 10px;font-size:0.9rem;color:var(--text-secondary);"><?= e((string) $rv['comment']) ?></p>

                    <form action="<?= url('/admin/reviews/' . (int) $rv['id'] . '/moderate') ?>" method="POST" style="display:flex;flex-wrap:wrap;gap:8px;margin:0;">
                        <?= csrf_field() ?>
                        <input type="text" name="reason" class="form-control" style="max-width:260px;" placeholder="Mandatory moderation reason" required>
                        <?php if ($st !== 'hidden'): ?>
                            <input type="hidden" name="action" value="hide">
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Hide Review</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="restore">
                            <button type="submit" class="btn btn-primary btn-sm">Restore Review</button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Moderation History (<?= count($logs) ?>)</h2>
    <?php if ($logs === []): ?>
        <p class="muted" style="margin:0;">No moderation events recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Review #</th><th>Admin</th><th>Transition</th><th>Reason</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $lg): ?>
                        <tr>
                            <td><?= e((string) $lg['created_at']) ?></td>
                            <td>#<?= (int) $lg['review_id'] ?></td>
                            <td><?= e((string) $lg['admin_name']) ?></td>
                            <td><?= e((string) $lg['previous_status']) ?> &rarr; <strong><?= e((string) $lg['new_status']) ?></strong></td>
                            <td><?= e((string) ($lg['reason'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
