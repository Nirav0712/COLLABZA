<?php
/**
 * Custom Service Request Box (renders outside primary profile/requirement forms).
 *
 * Expected optional variables:
 *   $csrCategories (array<int, array<string, mixed>>)
 *   $csrReturnTo (string)
 *   $csrMyRequests (array<int, array<string, mixed>>)
 */
$csrCategories = $csrCategories ?? [];
$csrReturnTo = $csrReturnTo ?? '/creator/profile';
$csrMyRequests = $csrMyRequests ?? [];
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:12px;">
        <div>
            <span class="pill pill-slate">Missing a Service?</span>
            <h2 style="margin:6px 0 4px;font-size:1.08rem;font-weight:700;">Request a Custom Service / Subcategory</h2>
            <p class="muted" style="margin:0;font-size:0.84rem;">
                Propose a service not listed above. Pending requests are reviewed by Superadmin before appearing in marketplace matching.
            </p>
        </div>
    </div>

    <form action="<?= url('/services/custom-requests/store') ?>" method="POST" class="form-grid" data-submit-loading="Submitting...">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e($csrReturnTo) ?>">
        <div class="form-group">
            <label class="form-label" for="csrParentCat">Parent Category <span class="req">*</span></label>
            <select id="csrParentCat" name="parent_category_id" class="form-control" required>
                <option value="">Select category...</option>
                <?php foreach ($csrCategories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"><?= e((string) $cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="csrReqName">Proposed Service Name <span class="req">*</span></label>
            <input id="csrReqName" type="text" name="requested_name" class="form-control" maxlength="120" minlength="2" placeholder="e.g. 3D Anamorphic Billboard CGI" required>
        </div>
        <div class="form-group full">
            <label class="form-label" for="csrDesc">Notes for Reviewer (Optional)</label>
            <input id="csrDesc" type="text" name="description" class="form-control" maxlength="400" placeholder="Short explanation of the service (do not include contact details)">
        </div>
        <div class="form-group full">
            <button type="submit" class="btn btn-outline btn-sm">Submit Service Request for Review</button>
        </div>
    </form>

    <?php if ($csrMyRequests !== []): ?>
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border-light);">
            <strong style="font-size:0.86rem;">Your Recent Service Requests</strong>
            <div style="display:flex;flex-direction:column;gap:8px;margin-top:8px;">
                <?php foreach ($csrMyRequests as $reqRow): ?>
                    <?php
                    $st = (string) ($reqRow['status'] ?? 'pending');
                    $pillCls = $st === 'approved' ? 'pill-verified' : ($st === 'rejected' ? 'pill-danger' : 'pill-amber');
                    ?>
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:8px 12px;border:1px solid var(--border-light);border-radius:10px;background:var(--bg-page);font-size:0.84rem;">
                        <div>
                            <strong><?= e((string) $reqRow['requested_name']) ?></strong>
                            <span class="muted">under <?= e((string) ($reqRow['parent_category_name'] ?? '')) ?></span>
                            <?php if ($st === 'rejected' && !empty($reqRow['review_notes'])): ?>
                                <div class="muted" style="font-size:0.78rem;">Reason: <?= e((string) $reqRow['review_notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="pill <?= $pillCls ?>"><?= e(ucfirst($st)) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
