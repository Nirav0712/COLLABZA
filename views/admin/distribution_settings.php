<div class="card">
    <span class="pill pill-indigo">Staged Lead Engine</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Lead Distribution Settings &amp; Preview</h1>
    <p class="muted" style="margin:0;">Configure stage delays, batch sizes, geographic fallback, and preview requirement eligibility without sending leads.</p>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Stage Delays, Batches &amp; Matching Rules</h2>
    <form action="<?= url('/admin/distribution-settings') ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="ds1Delay">Stage 1 Delay (Minutes · 0 = Immediate)</label>
                <input id="ds1Delay" type="number" min="0" name="lead_stage_1_delay_minutes" class="form-control" value="<?= e($settings['lead_stage_1_delay_minutes'] ?? '0') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ds1Batch">Stage 1 Batch Size (Top Paid)</label>
                <input id="ds1Batch" type="number" min="1" name="lead_stage_1_batch_size" class="form-control" value="<?= e($settings['lead_stage_1_batch_size'] ?? '5') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ds2Delay">Stage 2 Delay (Minutes · 240 = 4 hrs)</label>
                <input id="ds2Delay" type="number" min="0" name="lead_stage_2_delay_minutes" class="form-control" value="<?= e($settings['lead_stage_2_delay_minutes'] ?? '240') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ds2Batch">Stage 2 Batch Size (Next Paid)</label>
                <input id="ds2Batch" type="number" min="1" name="lead_stage_2_batch_size" class="form-control" value="<?= e($settings['lead_stage_2_batch_size'] ?? '5') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ds3Delay">Stage 3 Delay (Minutes · Remaining Paid)</label>
                <input id="ds3Delay" type="number" min="0" name="lead_stage_3_delay_minutes" class="form-control" value="<?= e($settings['lead_stage_3_delay_minutes'] ?? '360') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ds3Mode">Stage 3 Batch Behavior</label>
                <select id="ds3Mode" name="lead_stage_3_mode" class="form-control">
                    <option value="all_remaining" <?= ($settings['lead_stage_3_mode'] ?? 'all_remaining') === 'all_remaining' ? 'selected' : '' ?>>All Remaining Paid Creators</option>
                    <option value="batch" <?= ($settings['lead_stage_3_mode'] ?? '') === 'batch' ? 'selected' : '' ?>>Capped Batch</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ds4Delay">Stage 4 Delay (Minutes · 1440 = 24 hrs Free)</label>
                <input id="ds4Delay" type="number" min="0" name="lead_stage_4_delay_minutes" class="form-control" value="<?= e($settings['lead_stage_4_delay_minutes'] ?? '1440') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ds4Mode">Stage 4 Batch Behavior</label>
                <select id="ds4Mode" name="lead_stage_4_mode" class="form-control">
                    <option value="all_remaining" <?= ($settings['lead_stage_4_mode'] ?? 'all_remaining') === 'all_remaining' ? 'selected' : '' ?>>All Remaining Free Creators</option>
                    <option value="batch" <?= ($settings['lead_stage_4_mode'] ?? '') === 'batch' ? 'selected' : '' ?>>Capped Batch</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="dsMin">Minimum Eligible Creators (Before Fallback)</label>
                <input id="dsMin" type="number" min="1" name="lead_geo_fallback_min_creators" class="form-control" value="<?= e($settings['lead_geo_fallback_min_creators'] ?? '3') ?>" required>
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="lead_geo_fallback_enabled" value="1" <?= ($settings['lead_geo_fallback_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Enable Geographic Fallback (Locality &rarr; City &rarr; State &rarr; Country)</span>
                </label>
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="lead_category_strict_subcategory" value="1" <?= ($settings['lead_category_strict_subcategory'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Strict Subcategory Match (when specified)</span>
                </label>
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="lead_allow_manual_distribution" value="1" <?= ($settings['lead_allow_manual_distribution'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <span>Allow Admin Manual Stage Trigger</span>
                </label>
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="lead_auto_close_expired_requirements" value="1" <?= ($settings['lead_auto_close_expired_requirements'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <span>Auto-close Expired Requirements Before Distribution</span>
                </label>
            </div>
        </div>
        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving Settings...">Save Distribution Settings</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.15rem;">Eligibility Preview (Read-Only Dry Run)</h2>
    <p class="muted" style="margin:0 0 14px;font-size:0.86rem;">Select a requirement to inspect how many creators qualify per stage before running distribution.</p>

    <form action="<?= url('/admin/distribution-settings') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
        <select name="preview_req_id" class="form-control" style="max-width:360px;">
            <option value="">-- Select Requirement to Preview --</option>
            <?php foreach ($requirements as $rq): ?>
                <option value="<?= (int) $rq['id'] ?>" <?= (int) $previewReqId === (int) $rq['id'] ? 'selected' : '' ?>>
                    #<?= (int) $rq['id'] ?> · <?= e((string) $rq['title']) ?> (<?= e((string) $rq['status']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline">Preview Eligibility</button>
    </form>

    <?php if ($preview !== null && isset($preview['requirement'])): ?>
        <div class="kpi-grid">
            <div class="kpi-card"><span class="pill pill-indigo">Stage 1</span><div class="kpi-val"><?= (int) $preview['stage_1_count'] ?></div><div class="muted" style="font-size:0.82rem;">Immediate top paid</div></div>
            <div class="kpi-card"><span class="pill pill-slate">Stage 2</span><div class="kpi-val"><?= (int) $preview['stage_2_count'] ?></div><div class="muted" style="font-size:0.82rem;">Next paid batch</div></div>
            <div class="kpi-card"><span class="pill pill-slate">Stage 3</span><div class="kpi-val"><?= (int) $preview['stage_3_count'] ?></div><div class="muted" style="font-size:0.82rem;">Remaining paid</div></div>
            <div class="kpi-card"><span class="pill pill-amber">Stage 4</span><div class="kpi-val"><?= (int) $preview['stage_4_count'] ?></div><div class="muted" style="font-size:0.82rem;">Free creators (24h)</div></div>
        </div>
        <p class="muted" style="margin:12px 0;font-size:0.86rem;">
            Total Paid Eligible: <strong><?= (int) $preview['paid_eligible_total'] ?></strong> ·
            Total Free Eligible: <strong><?= (int) $preview['free_eligible_total'] ?></strong> ·
            Already Distributed: <strong><?= (int) $preview['already_distributed'] ?></strong>
        </p>

        <?php if (($settings['lead_allow_manual_distribution'] ?? '1') === '1'): ?>
            <form action="<?= url('/admin/distribution/trigger') ?>" method="POST" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="requirement_id" value="<?= (int) $previewReqId ?>">
                <select name="stage" class="form-control" style="max-width:220px;">
                    <option value="stage_1_top5">Trigger Stage 1 (Top Paid)</option>
                    <option value="stage_2_6_10">Trigger Stage 2 (Next Paid)</option>
                    <option value="stage_3_paid">Trigger Stage 3 (Remaining Paid)</option>
                    <option value="stage_4_free">Trigger Stage 4 (Free Creators)</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Run Selected Stage Now</button>
            </form>
        <?php endif; ?>
    <?php elseif ($preview !== null && isset($preview['error'])): ?>
        <div class="alert alert-warning"><?= e((string) $preview['error']) ?></div>
    <?php endif; ?>
</div>
