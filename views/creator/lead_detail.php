<?php
$q = $quotation ?? null;
$qStatus = $q !== null ? (string) $q['status'] : null;
$canSubmitOrRevise = in_array((string) $lead['requirement_status'], ['open', 'in_progress'], true)
    && ($q === null || in_array($qStatus, ['submitted', 'viewed'], true));
$reqId = (int) $lead['requirement_id'];
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-indigo"><?= e((string) $lead['stage']) ?></span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= e((string) $lead['title']) ?></h1>
            <p class="muted" style="margin:0;">
                Brand: <strong><?= e((string) ($lead['brand_name'] ?? 'COLLABZA Brand')) ?></strong>
                &middot; Received: <?= e((string) $lead['delivered_at']) ?>
            </p>
        </div>
        <a href="<?= url('/creator/leads') ?>" class="btn btn-outline btn-sm">Back to Lead Inbox</a>
    </div>

    <div class="kv-list" style="margin-bottom:20px;">
        <div class="kv-item">
            <span>Category</span>
            <strong><?= e((string) $lead['category_name']) ?><?= !empty($lead['subcategory_name']) ? ' · ' . e((string) $lead['subcategory_name']) : '' ?></strong>
        </div>
        <div class="kv-item">
            <span>Target Location</span>
            <strong><?= e(trim(implode(', ', array_filter([(string) ($lead['locality_name'] ?? ''), (string) ($lead['city_name'] ?? ''), (string) ($lead['state_name'] ?? ''), (string) ($lead['country_name'] ?? '')]))) ?: 'Flexible') ?></strong>
        </div>
        <div class="kv-item">
            <span>Budget Range</span>
            <strong>
                <?php if ($lead['budget_min'] !== null || $lead['budget_max'] !== null): ?>
                    <?= e((string) $lead['currency']) ?> <?= e(number_format((float) ($lead['budget_min'] ?? $lead['budget_max']), 2)) ?>
                    <?php if ($lead['budget_max'] !== null && $lead['budget_min'] !== null && (float) $lead['budget_max'] > (float) $lead['budget_min']): ?>
                        – <?= e(number_format((float) $lead['budget_max'], 2)) ?>
                    <?php endif; ?>
                <?php else: ?>
                    Not specified
                <?php endif; ?>
            </strong>
        </div>
        <div class="kv-item">
            <span>Status &amp; Deadline</span>
            <strong><?= e(ucwords(str_replace('_', ' ', (string) $lead['requirement_status']))) ?><?= !empty($lead['deadline']) ? ' · Due ' . e((string) $lead['deadline']) : '' ?></strong>
        </div>
    </div>

    <div style="margin-bottom:16px;">
        <h2 style="margin:0 0 8px;font-size:1.05rem;">Campaign Description</h2>
        <p style="margin:0;color:var(--text-secondary);white-space:pre-line;"><?= e((string) $lead['description']) ?></p>
    </div>

    <?php if (!empty($lead['deliverables'])): ?>
        <div style="margin-bottom:16px;">
            <h2 style="margin:0 0 8px;font-size:1.05rem;">Deliverables</h2>
            <p style="margin:0;color:var(--text-secondary);white-space:pre-line;"><?= e((string) $lead['deliverables']) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($attachments)): ?>
        <div style="margin-top:14px;">
            <h2 style="margin:0 0 8px;font-size:1.05rem;">Reference Attachments</h2>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <?php foreach ($attachments as $att): ?>
                    <a href="<?= url('/private/requirements/attachments/' . (int) $att['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                        <?= e((string) $att['original_name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($q !== null): ?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill <?= $qStatus === 'accepted' ? 'pill-verified' : ($qStatus === 'rejected' || $qStatus === 'withdrawn' ? 'pill-danger' : 'pill-indigo') ?>">
                Quotation: <?= e(ucfirst((string) $qStatus)) ?> (v<?= (int) $q['version_no'] ?>)
            </span>
            <h2 style="margin:8px 0 4px;font-size:1.2rem;"><?= e((string) ($q['proposal_title'] ?: 'Your Quotation')) ?></h2>
            <p class="muted" style="margin:0;">
                Quoted: <strong><?= e((string) $q['currency']) ?> <?= e(number_format((float) $q['proposed_price'], 2)) ?></strong>
                &middot; Timeline: <strong><?= e((string) $q['timeline']) ?></strong>
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if ($qStatus !== 'withdrawn'): ?>
                <form action="<?= url('/creator/quotations/' . (int) $q['id'] . '/start-chat') ?>" method="POST" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">
                        <?= !empty($q['conversation_id']) ? 'Open Conversation' : 'Message Brand (Start Conversation)' ?>
                    </button>
                </form>
            <?php endif; ?>
            <?php if (in_array($qStatus, ['submitted', 'viewed', 'shortlisted'], true)): ?>
                <form action="<?= url('/creator/quotations/' . (int) $q['id'] . '/withdraw') ?>" method="POST" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline" style="color:var(--danger);border-color:var(--border-danger);">Withdraw</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php if (empty($q['creator_started']) && $qStatus !== 'withdrawn'): ?>
        <div class="alert alert-info" style="margin:14px 0 0;">
            <strong>Contact Privacy Rule:</strong> Open the conversation and send the first message to start collaborating and unlock conversation-specific mobile numbers for both parties.
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($canSubmitOrRevise): ?>
<div class="card">
    <h2 style="margin:0 0 8px;font-size:1.15rem;"><?= $q === null ? 'Submit Your Quotation / Proposal' : 'Revise Your Quotation' ?></h2>
    <p class="muted" style="margin:0 0 16px;font-size:0.88rem;">Submit a clear proposal to the brand. Submitting a quotation does not expose mobile numbers until you send the first message in the conversation.</p>

    <form action="<?= url('/creator/leads/' . $reqId . '/quote') ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group full">
                <label class="form-label" for="qTitle">Proposal Title <span class="req">*</span></label>
                <input id="qTitle" type="text" name="proposal_title" class="form-control <?= isset($errors['proposal_title']) ? 'is-invalid' : '' ?>" value="<?= e(old('proposal_title', (string) ($q['proposal_title'] ?? ''))) ?>" placeholder="e.g. Complete Product Shoot + Retouching Package" required>
                <?= field_error($errors, 'proposal_title') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="qPrice">Quoted Amount (INR) <span class="req">*</span></label>
                <input id="qPrice" type="number" step="0.01" min="1" name="proposed_price" class="form-control <?= isset($errors['proposed_price']) ? 'is-invalid' : '' ?>" value="<?= e(old('proposed_price', (string) ($q['proposed_price'] ?? ''))) ?>" required>
                <?= field_error($errors, 'proposed_price') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="qTimeline">Estimated Completion Timeline <span class="req">*</span></label>
                <input id="qTimeline" type="text" name="timeline" class="form-control <?= isset($errors['timeline']) ? 'is-invalid' : '' ?>" value="<?= e(old('timeline', (string) ($q['timeline'] ?? ''))) ?>" placeholder="e.g. 7 Business Days" required>
                <?= field_error($errors, 'timeline') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="qStart">Proposed Start Date</label>
                <input id="qStart" type="date" name="proposed_start_date" class="form-control" value="<?= e(old('proposed_start_date', (string) ($q['proposed_start_date'] ?? ''))) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="qLinks">Portfolio Reference URLs (Optional)</label>
                <textarea id="qLinks" name="portfolio_links_text" rows="2" class="form-control" placeholder="https://behance.net/..."><?= e(old('portfolio_links_text')) ?></textarea>
            </div>
            <div class="form-group full">
                <label class="form-label" for="qUnd">Project Understanding &amp; Approach <span class="req">*</span></label>
                <textarea id="qUnd" name="project_understanding" rows="3" class="form-control <?= isset($errors['project_understanding']) ? 'is-invalid' : '' ?>" required><?= e(old('project_understanding', (string) ($q['project_understanding'] ?? ''))) ?></textarea>
                <?= field_error($errors, 'project_understanding') ?>
            </div>
            <div class="form-group full">
                <label class="form-label" for="qDel">Proposed Deliverables <span class="req">*</span></label>
                <textarea id="qDel" name="deliverables" rows="2" class="form-control <?= isset($errors['deliverables']) ? 'is-invalid' : '' ?>" required><?= e(old('deliverables', (string) ($q['deliverables'] ?? ''))) ?></textarea>
                <?= field_error($errors, 'deliverables') ?>
            </div>
            <div class="form-group full">
                <label class="form-label" for="qNotes">Additional Notes (Optional)</label>
                <textarea id="qNotes" name="notes" rows="2" class="form-control"><?= e(old('notes', (string) ($q['notes'] ?? ''))) ?></textarea>
            </div>
            <div class="form-group full">
                <label class="checkbox-row">
                    <input type="checkbox" name="terms_accepted" value="1" checked required>
                    <span>I confirm this quotation is accurate and adheres to COLLABZA collaboration guidelines.</span>
                </label>
                <?= field_error($errors, 'terms_accepted') ?>
            </div>
        </div>
        <div style="margin-top:16px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Submitting Proposal..."><?= $q === null ? 'Submit Quotation' : 'Save Revision' ?></button>
        </div>
    </form>
</div>
<?php endif; ?>
