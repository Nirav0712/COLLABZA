<div class="dashboard-header">
    <div>
        <h1>Creator Recommendations Oversight</h1>
        <p class="muted" style="margin:4px 0 0;">Review peer recommendations linked to brand briefs and moderate spam if needed.</p>
    </div>
</div>

<div class="card" style="margin-bottom:18px;display:flex;gap:8px;flex-wrap:wrap;">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'viewed' => 'Viewed', 'dismissed' => 'Archived', 'flagged' => 'Flagged'] as $k => $lbl): ?>
        <a href="<?= url('/admin/recommendations' . ($k !== '' ? '?status=' . rawurlencode($k) : '')) ?>" class="pill <?= ($statusFilter ?? '') === $k ? 'pill-indigo' : 'pill-slate' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if ($recommendations === []): ?>
        <p class="muted" style="margin:0;">No creator recommendations found for the selected filter.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Brief</th>
                        <th>Recommended Creator</th>
                        <th>Recommended By</th>
                        <th>Note</th>
                        <th>Status</th>
                        <th>Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recommendations as $rec): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/briefs/' . rawurlencode((string) $rec['brief_slug'])) ?>" style="font-weight:600;"><?= e((string) $rec['brief_title']) ?></a>
                                <div class="muted" style="font-size:0.78rem;">Brief: <?= e((string) $rec['brief_status']) ?></div>
                            </td>
                            <td>
                                <strong><?= e((string) $rec['creator_name']) ?></strong>
                                <div class="muted" style="font-size:0.78rem;">@<?= e((string) ($rec['creator_username'] ?? '')) ?> &middot; <?= e((string) ($rec['creator_type_label'] ?? '')) ?></div>
                            </td>
                            <td>
                                <?= e((string) $rec['recommender_name']) ?>
                                <div class="muted" style="font-size:0.78rem;"><?= e(ucfirst((string) $rec['recommender_role'])) ?></div>
                            </td>
                            <td style="max-width:260px;">
                                <?= !empty($rec['message']) ? e((string) $rec['message']) : '<span class="muted">—</span>' ?>
                            </td>
                            <td>
                                <span class="pill <?= $rec['status'] === 'flagged' ? 'pill-danger' : ($rec['status'] === 'pending' ? 'pill-amber' : 'pill-slate') ?>"><?= e(ucfirst((string) $rec['status'])) ?></span>
                            </td>
                            <td>
                                <form action="<?= url('/admin/recommendations/' . (int) $rec['id'] . '/moderate') ?>" method="POST" style="display:flex;gap:6px;align-items:center;">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-control" style="padding:4px 8px;font-size:0.8rem;min-width:110px;">
                                        <?php foreach (['pending', 'viewed', 'dismissed', 'flagged'] as $opt): ?>
                                            <option value="<?= e($opt) ?>" <?= $rec['status'] === $opt ? 'selected' : '' ?>><?= e(ucfirst($opt)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
