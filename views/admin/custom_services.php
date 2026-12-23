<?php
use App\Core\Auth;

$canManage = Auth::hasPermission('categories.manage');
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;">
        <div>
            <span class="pill pill-indigo">Moderation Queue</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Custom Service Requests</h1>
            <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">
                Creators and Brands can propose missing services. Approved requests are converted into standard subcategories cleanly under their parent category without breaking matching.
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/admin/categories') ?>" class="btn btn-outline btn-sm">Categories &amp; Subcategories</a>
            <a href="<?= url('/admin/portfolio-config') ?>" class="btn btn-outline btn-sm">Portfolio Config</a>
        </div>
    </div>

    <form action="<?= url('/admin/custom-services') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;">
        <input type="text" name="search" class="form-control" style="max-width:240px;" placeholder="Search service, category, user..." value="<?= e($search ?? '') ?>">
        <select name="status" class="form-control" style="max-width:170px;">
            <option value="pending" <?= ($status ?? 'pending') === 'pending' ? 'selected' : '' ?>>Pending Review (<?= (int) ($pendingCount ?? 0) ?>)</option>
            <option value="approved" <?= ($status ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= ($status ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            <option value="all" <?= ($status ?? '') === 'all' ? 'selected' : '' ?>>All Requests</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="card">
    <?php if (empty($requests)): ?>
        <div class="alert alert-info" style="margin:0;">No custom service requests matching this filter.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Requested Service</th>
                        <th>Parent Category</th>
                        <th>Requested By</th>
                        <th>Status</th>
                        <th>Review Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <?php
                        $rid = (int) $r['id'];
                        $st = (string) $r['status'];
                        $pillClass = $st === 'approved' ? 'pill-verified' : ($st === 'rejected' ? 'pill-danger' : 'pill-amber');
                        ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $r['requested_name']) ?></strong>
                                <div style="font-size:0.75rem;color:var(--text-muted);">Slug: <code><?= e((string) $r['normalized_slug']) ?></code></div>
                                <?php if (!empty($r['description'])): ?>
                                    <div style="font-size:0.82rem;color:var(--text-secondary);margin-top:4px;"><?= e((string) $r['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="pill pill-indigo"><?= e((string) $r['parent_category_name']) ?></span></td>
                            <td>
                                <strong><?= e((string) ($r['requester_name'] ?? 'Member')) ?></strong>
                                <div style="font-size:0.76rem;color:var(--text-muted);"><?= e(ucfirst((string) $r['requester_role'])) ?> &middot; <?= e(date('d M Y', strtotime((string) $r['created_at']))) ?></div>
                            </td>
                            <td>
                                <span class="pill <?= $pillClass ?>"><?= e(ucfirst($st)) ?></span>
                                <?php if ($st === 'approved' && !empty($r['approved_subcategory_name'])): ?>
                                    <div style="font-size:0.76rem;color:var(--text-muted);margin-top:4px;">Converted &rarr; <strong><?= e((string) $r['approved_subcategory_name']) ?></strong></div>
                                <?php endif; ?>
                                <?php if (!empty($r['review_notes'])): ?>
                                    <div style="font-size:0.76rem;color:var(--text-muted);margin-top:4px;"><?= e((string) $r['review_notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($st === 'pending' && $canManage): ?>
                                    <div style="display:flex;flex-direction:column;gap:8px;min-width:260px;">
                                        <form action="<?= url('/admin/custom-services/' . $rid . '/approve') ?>" method="POST" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0;" data-submit-loading="Approving...">
                                            <?= csrf_field() ?>
                                            <input type="text" name="final_name" class="form-control" style="flex:1;min-width:140px;padding:6px 10px;font-size:0.84rem;" value="<?= e((string) $r['requested_name']) ?>" required title="Final standardized subcategory name">
                                            <select name="parent_category_id" class="form-control" style="max-width:170px;padding:6px 8px;font-size:0.82rem;">
                                                <?php foreach ($categories as $cat): ?>
                                                    <option value="<?= (int) $cat['id'] ?>" <?= (int) $cat['id'] === (int) $r['parent_category_id'] ? 'selected' : '' ?>><?= e((string) $cat['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm">Approve &amp; Add</button>
                                        </form>
                                        <form action="<?= url('/admin/custom-services/' . $rid . '/reject') ?>" method="POST" style="display:flex;gap:6px;align-items:center;margin:0;" data-submit-loading="Rejecting...">
                                            <?= csrf_field() ?>
                                            <input type="text" name="reason" class="form-control" style="flex:1;min-width:150px;padding:6px 10px;font-size:0.84rem;" placeholder="Rejection reason (min 4 chars)..." required minlength="4">
                                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                <?php elseif (!empty($r['reviewer_name'])): ?>
                                    <span style="font-size:0.8rem;color:var(--text-muted);">Reviewed by <?= e((string) $r['reviewer_name']) ?></span>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
