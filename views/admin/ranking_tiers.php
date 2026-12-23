<div class="card">
    <span class="pill pill-indigo">Ranking &amp; Scoring Engine</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Ranking Tiers &amp; Scoring Rules</h1>
    <p class="muted" style="margin:0;">Configure position ranges, package slab mappings, and deterministic scoring weights.</p>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Scoring Weights &amp; Eligibility Rules</h2>
    <form action="<?= url('/admin/ranking-settings') ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="rwTier">Membership Tier Priority Weight (0–100)</label>
                <input id="rwTier" type="number" min="0" max="100" name="ranking_weight_tier" class="form-control" value="<?= e($settings['ranking_weight_tier'] ?? '50') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="rwVal">Remaining Validity Weight (0–100)</label>
                <input id="rwVal" type="number" min="0" max="100" name="ranking_weight_validity" class="form-control" value="<?= e($settings['ranking_weight_validity'] ?? '20') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="rwProf">Profile Completeness Weight (0–100)</label>
                <input id="rwProf" type="number" min="0" max="100" name="ranking_weight_profile" class="form-control" value="<?= e($settings['ranking_weight_profile'] ?? '15') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="rwPort">Portfolio Quality / Count Weight (0–100)</label>
                <input id="rwPort" type="number" min="0" max="100" name="ranking_weight_portfolio" class="form-control" value="<?= e($settings['ranking_weight_portfolio'] ?? '15') ?>" required>
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="ranking_allow_free_general" value="1" <?= ($settings['ranking_allow_free_general'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <span>Allow eligible free creators in General (21+) tier</span>
                </label>
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="ranking_use_reg_order_tiebreak" value="1" <?= ($settings['ranking_use_reg_order_tiebreak'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Use registration timestamp as secondary tie-breaker</span>
                </label>
            </div>
        </div>
        <div style="margin-top:16px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving Rules...">Save Scoring Configuration</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Create Ranking Tier</h2>
    <form action="<?= url('/admin/ranking-tiers/store') ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="rtName">Tier Name <span class="req">*</span></label>
                <input id="rtName" type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" placeholder="VIP Spotlight (1-3)" required>
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="rtPrio">Priority Order <span class="req">*</span></label>
                <input id="rtPrio" type="number" min="1" name="priority_order" class="form-control" value="6" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="rtMin">Position Min <span class="req">*</span></label>
                <input id="rtMin" type="number" min="1" name="position_min" class="form-control" value="21" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="rtMax">Position Max (blank = open-ended)</label>
                <input id="rtMax" type="number" min="1" name="position_max" class="form-control" placeholder="e.g. 25">
            </div>
            <div class="form-group full">
                <label class="form-label">Eligible Package Slabs</label>
                <div style="display:flex;flex-wrap:wrap;gap:12px;">
                    <?php foreach ($rankSlabs as $sk => $sLabel): ?>
                        <label class="checkbox-row">
                            <input type="checkbox" name="eligible_slabs[]" value="<?= e($sk) ?>">
                            <span><?= e($sLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-group full">
                <label class="form-label" for="rtDesc">Description</label>
                <input id="rtDesc" type="text" name="description" class="form-control" placeholder="Describe visibility & eligibility">
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span>Tier Active</span>
                </label>
            </div>
        </div>
        <div style="margin-top:16px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Creating Tier...">Create Ranking Tier</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 16px;font-size:1.15rem;">Configured Tiers (<?= count($tiers) ?>)</h2>
    <div style="display:flex;flex-direction:column;gap:12px;">
        <?php
        $countMap = [];
        foreach ($tierCounts as $tc) {
            $countMap[(int) $tc['id']] = (int) $tc['creator_count'];
        }
        ?>
        <?php foreach ($tiers as $t): ?>
            <div class="card" style="padding:16px;box-shadow:none;">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                    <div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                            <strong><?= e((string) $t['name']) ?></strong>
                            <span class="pill <?= (int) $t['is_active'] === 1 ? 'pill-verified' : 'pill-danger' ?>"><?= (int) $t['is_active'] === 1 ? 'Active' : 'Disabled' ?></span>
                            <span class="pill pill-indigo">Positions <?= (int) $t['position_min'] ?>–<?= $t['position_max'] !== null ? (int) $t['position_max'] : '∞' ?></span>
                            <span class="pill pill-slate">Priority #<?= (int) $t['priority_order'] ?></span>
                            <span class="pill pill-amber"><?= $countMap[(int) $t['id']] ?? 0 ?> Creators</span>
                        </div>
                        <?php if (!empty($t['description'])): ?>
                            <div class="muted" style="font-size:0.86rem;margin-top:4px;"><?= e((string) $t['description']) ?></div>
                        <?php endif; ?>
                    </div>
                    <form action="<?= url('/admin/ranking-tiers/' . (int) $t['id'] . '/toggle') ?>" method="POST" style="margin:0;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline btn-sm"><?= (int) $t['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
                    </form>
                </div>

                <details style="margin-top:10px;">
                    <summary style="cursor:pointer;font-size:0.84rem;font-weight:600;color:var(--brand-primary);">Edit Tier Settings</summary>
                    <form action="<?= url('/admin/ranking-tiers/' . (int) $t['id'] . '/update') ?>" method="POST" class="form-grid" style="margin-top:10px;">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label">Tier Name</label>
                            <input type="text" name="name" class="form-control" value="<?= e((string) $t['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Priority Order</label>
                            <input type="number" min="1" name="priority_order" class="form-control" value="<?= (int) $t['priority_order'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Position Min</label>
                            <input type="number" min="1" name="position_min" class="form-control" value="<?= (int) $t['position_min'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Position Max</label>
                            <input type="number" min="1" name="position_max" class="form-control" value="<?= e((string) ($t['position_max'] ?? '')) ?>">
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Eligible Slabs</label>
                            <div style="display:flex;flex-wrap:wrap;gap:10px;">
                                <?php foreach ($rankSlabs as $sk => $sLabel): ?>
                                    <label class="checkbox-row">
                                        <input type="checkbox" name="eligible_slabs[]" value="<?= e($sk) ?>" <?= in_array($sk, $t['eligible_slabs'], true) ? 'checked' : '' ?>>
                                        <span><?= e($sLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Description</label>
                            <input type="text" name="description" class="form-control" value="<?= e((string) ($t['description'] ?? '')) ?>">
                        </div>
                        <div class="form-group">
                            <label class="checkbox-row">
                                <input type="checkbox" name="is_active" value="1" <?= (int) $t['is_active'] === 1 ? 'checked' : '' ?>>
                                <span>Active</span>
                            </label>
                        </div>
                        <div class="form-group" style="display:flex;align-items:flex-end;">
                            <button type="submit" class="btn btn-primary btn-sm">Save Tier</button>
                        </div>
                    </form>
                </details>
            </div>
        <?php endforeach; ?>
    </div>
</div>
