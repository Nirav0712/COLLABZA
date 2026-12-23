<?php $st = (string) $requirement['status']; ?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;">
        <div>
            <span class="pill <?= $st === 'open' ? 'pill-verified' : ($st === 'rejected' ? 'pill-danger' : 'pill-amber') ?>"><?= e(ucwords(str_replace('_', ' ', $st))) ?></span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Requirement #<?= (int) $requirement['id'] ?>: <?= e((string) $requirement['title']) ?></h1>
            <p class="muted" style="margin:0;">Brand: <strong><?= e((string) ($requirement['brand_name'] ?? 'Brand')) ?></strong> · Quotations: <?= (int) $quotationCount ?></p>
        </div>
        <a href="<?= url('/admin/requirements') ?>" class="btn btn-outline btn-sm">Back to Queue</a>
    </div>

    <div class="kv-list" style="margin-bottom:18px;">
        <div class="kv-item">
            <span>Services &amp; Categories</span>
            <strong>
                <?php if (!empty($requirement['service_groups'])): ?>
                    <?php
                    $grpParts = [];
                    foreach ($requirement['service_groups'] as $grp) {
                        $subNames = array_map(static fn (array $s): string => (string) $s['name'], $grp['subcategories'] ?? []);
                        $grpParts[] = (string) $grp['name'] . ($subNames !== [] ? ' (' . implode(', ', $subNames) . ')' : '');
                    }
                    echo e(implode(' · ', $grpParts));
                    ?>
                <?php else: ?>
                    <?= e((string) $requirement['category_name']) ?>
                <?php endif; ?>
            </strong>
        </div>
        <div class="kv-item"><span>Location</span><strong><?= e(trim(implode(', ', array_filter([(string) ($requirement['locality_name'] ?? ''), (string) ($requirement['city_name'] ?? ''), (string) ($requirement['state_name'] ?? '')]))) ?: 'Remote') ?></strong></div>
        <div class="kv-item"><span>Matching Paid Pool</span><strong><?= (int) ($preview['paid_eligible_total'] ?? 0) ?> creator(s)</strong></div>
        <div class="kv-item"><span>Distributed Count</span><strong><?= (int) ($preview['already_distributed'] ?? 0) ?> creator(s)</strong></div>
    </div>

    <p style="margin:0 0 18px;color:var(--text-secondary);white-space:pre-line;"><?= e((string) $requirement['description']) ?></p>

    <div class="grid-3">
        <div class="card" style="box-shadow:none;border-color:var(--border-success);">
            <h3 style="margin:0 0 8px;color:var(--success);">Approve &amp; Distribute</h3>
            <form action="<?= url('/admin/requirements/' . (int) $requirement['id'] . '/moderate') ?>" method="POST">
                <?= csrf_field() ?><input type="hidden" name="decision" value="approve">
                <input type="text" name="reason" class="form-control" style="margin-bottom:10px;" placeholder="Optional note">
                <button type="submit" class="btn btn-primary" style="width:100%;">Approve Requirement</button>
            </form>
        </div>
        <div class="card" style="box-shadow:none;border-color:var(--border-warning);">
            <h3 style="margin:0 0 8px;color:var(--warning);">Request Edits</h3>
            <form action="<?= url('/admin/requirements/' . (int) $requirement['id'] . '/moderate') ?>" method="POST">
                <?= csrf_field() ?><input type="hidden" name="decision" value="request_edits">
                <input type="text" name="reason" class="form-control" style="margin-bottom:10px;" placeholder="Mandatory edit instructions" required>
                <button type="submit" class="btn btn-outline" style="width:100%;">Request Edits</button>
            </form>
        </div>
        <div class="card" style="box-shadow:none;border-color:var(--border-danger);">
            <h3 style="margin:0 0 8px;color:var(--danger);">Reject / Close</h3>
            <form action="<?= url('/admin/requirements/' . (int) $requirement['id'] . '/moderate') ?>" method="POST">
                <?= csrf_field() ?><input type="hidden" name="decision" value="reject">
                <input type="text" name="reason" class="form-control" style="margin-bottom:10px;" placeholder="Mandatory rejection reason" required>
                <button type="submit" class="btn btn-outline" style="width:100%;color:var(--danger);border-color:var(--border-danger);">Reject Requirement</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Moderation Audit History (<?= count($moderationLogs) ?>)</h2>
    <?php if ($moderationLogs === []): ?>
        <p class="muted" style="margin:0;">No moderation actions recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Admin</th><th>Transition</th><th>Action</th><th>Reason</th></tr></thead>
                <tbody>
                    <?php foreach ($moderationLogs as $ml): ?>
                        <tr>
                            <td><?= e((string) $ml['created_at']) ?></td>
                            <td><?= e((string) $ml['admin_name']) ?></td>
                            <td><?= e((string) $ml['previous_status']) ?> &rarr; <strong><?= e((string) $ml['new_status']) ?></strong></td>
                            <td><span class="pill pill-slate"><?= e((string) $ml['action']) ?></span></td>
                            <td><?= e((string) ($ml['reason'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
