<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-indigo">Package Administration</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Membership Packages</h1>
            <p class="muted" style="margin:0;">Create and configure annual or custom-validity packages. Price edits never alter historical payment records.</p>
        </div>
    </div>

    <form action="<?= url('/admin/packages/store') ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="pkgName">Package Name <span class="req">*</span></label>
                <input id="pkgName" type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= old('name') ?>" placeholder="Elite Top 5 Spotlight" required>
                <?= field_error($errors, 'name') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pkgSlab">Ranking Slab <span class="req">*</span></label>
                <select id="pkgSlab" name="rank_slab" class="form-control" required>
                    <?php foreach ($rankSlabs as $sk => $sLabel): ?>
                        <option value="<?= e($sk) ?>" <?= old('rank_slab', 'general') === $sk ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="pkgPrice">Price (INR) <span class="req">*</span></label>
                <input id="pkgPrice" type="number" step="0.01" min="0" name="price" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" value="<?= old('price', '2999.00') ?>" required>
                <?= field_error($errors, 'price') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pkgDays">Validity Duration (Days) <span class="req">*</span></label>
                <input id="pkgDays" type="number" min="1" name="duration_days" class="form-control <?= isset($errors['duration_days']) ? 'is-invalid' : '' ?>" value="<?= old('duration_days', '365') ?>" required>
                <?= field_error($errors, 'duration_days') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pkgAccess">Access Status</label>
                <select id="pkgAccess" name="access_status" class="form-control">
                    <?php foreach ($accessStatuses as $ak => $aLabel): ?>
                        <option value="<?= e($ak) ?>" <?= old('access_status', 'open') === $ak ? 'selected' : '' ?>><?= e($aLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="pkgOrder">Display Order</label>
                <input id="pkgOrder" type="number" name="sort_order" class="form-control" value="<?= old('sort_order', '10') ?>">
            </div>

            <div class="form-group full">
                <label class="form-label" for="pkgDesc">Description</label>
                <input id="pkgDesc" type="text" name="description" class="form-control" value="<?= old('description') ?>" placeholder="Priority ranking visibility and lead access">
            </div>

            <div class="form-group full">
                <label class="form-label" for="pkgFeatures">Benefits (One per line)</label>
                <textarea id="pkgFeatures" name="features_text" rows="3" class="form-control" placeholder="Verified badge upon KYC approval&#10;Priority lead distribution"><?= old('features_text') ?></textarea>
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span>Active (available for new purchases)</span>
                </label>
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_visible" value="1" checked>
                    <span>Visible on public pricing &amp; creator catalog</span>
                </label>
            </div>
        </div>

        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Creating Package...">Create Package</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 16px;font-size:1.15rem;">Configured Packages (<?= count($packages) ?>)</h2>
    <div style="display:flex;flex-direction:column;gap:14px;">
        <?php foreach ($packages as $pkg): ?>
            <div class="card" style="padding:16px;box-shadow:none;">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                    <div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                            <strong style="font-size:1.02rem;"><?= e((string) $pkg['name']) ?></strong>
                            <span class="pill <?= (int) $pkg['is_active'] === 1 ? 'pill-verified' : 'pill-danger' ?>">
                                <?= (int) $pkg['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                            </span>
                            <span class="pill pill-slate"><?= e($rankSlabs[$pkg['rank_slab']] ?? (string) $pkg['rank_slab']) ?></span>
                            <span class="pill pill-indigo"><?= e($accessStatuses[$pkg['access_status'] ?? 'open'] ?? 'Open') ?></span>
                            <?php if ((int) ($pkg['is_visible'] ?? 1) === 0): ?>
                                <span class="pill pill-amber">Hidden</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:0.88rem;color:var(--text-secondary);margin-top:4px;">
                            <strong><?= e((string) $pkg['currency']) ?> <?= e(number_format((float) $pkg['price'], 2)) ?></strong>
                            &middot; <?= (int) $pkg['duration_days'] ?> days &middot; Sort #<?= (int) $pkg['sort_order'] ?>
                        </div>
                    </div>

                    <form action="<?= url('/admin/packages/' . (int) $pkg['id'] . '/toggle') ?>" method="POST" style="margin:0;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline btn-sm">
                            <?= (int) $pkg['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                        </button>
                    </form>
                </div>

                <details style="margin-top:12px;">
                    <summary style="cursor:pointer;font-size:0.84rem;font-weight:600;color:var(--brand-primary);">Edit Package Details</summary>
                    <form action="<?= url('/admin/packages/' . (int) $pkg['id'] . '/update') ?>" method="POST" class="form-grid" style="margin-top:12px;">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" value="<?= e((string) $pkg['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Slab</label>
                            <select name="rank_slab" class="form-control">
                                <?php foreach ($rankSlabs as $sk => $sLabel): ?>
                                    <option value="<?= e($sk) ?>" <?= (string) $pkg['rank_slab'] === $sk ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Price (INR)</label>
                            <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= e((string) $pkg['price']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Duration (Days)</label>
                            <input type="number" min="1" name="duration_days" class="form-control" value="<?= (int) $pkg['duration_days'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Access Status</label>
                            <select name="access_status" class="form-control">
                                <?php foreach ($accessStatuses as $ak => $aLabel): ?>
                                    <option value="<?= e($ak) ?>" <?= (string) ($pkg['access_status'] ?? 'open') === $ak ? 'selected' : '' ?>><?= e($aLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Display Order</label>
                            <input type="number" name="sort_order" class="form-control" value="<?= (int) $pkg['sort_order'] ?>">
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Description</label>
                            <input type="text" name="description" class="form-control" value="<?= e((string) ($pkg['description'] ?? '')) ?>">
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Benefits (One per line)</label>
                            <textarea name="features_text" rows="3" class="form-control"><?= e(implode("\n", (array) ($pkg['features'] ?? []))) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-row">
                                <input type="checkbox" name="is_active" value="1" <?= (int) $pkg['is_active'] === 1 ? 'checked' : '' ?>>
                                <span>Active</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-row">
                                <input type="checkbox" name="is_visible" value="1" <?= (int) ($pkg['is_visible'] ?? 1) === 1 ? 'checked' : '' ?>>
                                <span>Visible</span>
                            </label>
                        </div>
                        <div class="form-group full">
                            <button type="submit" class="btn btn-primary btn-sm">Save Package Changes</button>
                        </div>
                    </form>
                </details>
            </div>
        <?php endforeach; ?>
    </div>
</div>
