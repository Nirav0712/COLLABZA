<?php
use App\Core\Auth;

$canManage = Auth::hasPermission('categories.manage');
$fieldTypes = \App\Services\PortfolioConfigService::ALLOWED_FIELD_TYPES;
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;">
        <div>
            <span class="pill pill-indigo">Category-Specific Portfolios</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Portfolio Configuration Manager</h1>
            <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">
                Define custom showcase fields and allowed media formats per category. Creators and brands see category-tailored inputs automatically without altering existing portfolio items.
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/admin/categories') ?>" class="btn btn-outline btn-sm">Categories</a>
            <a href="<?= url('/admin/custom-services') ?>" class="btn btn-outline btn-sm">Custom Service Requests</a>
        </div>
    </div>
</div>

<?php foreach ($configs as $cfg): ?>
    <?php
    $cid = (int) $cfg['category_id'];
    $allowedMedia = array_values(array_filter(explode(',', (string) $cfg['allowed_media_types'])));
    $fields = is_array($cfg['fields'] ?? null) ? $cfg['fields'] : [];
    ?>
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
            <div>
                <h2 style="margin:0;font-size:1.1rem;"><?= e((string) $cfg['category_name']) ?></h2>
                <span style="font-size:0.78rem;color:var(--text-muted);">Slug: <code><?= e((string) $cfg['category_slug']) ?></code></span>
            </div>
            <span class="pill <?= (int) $cfg['config_active'] === 1 ? 'pill-verified' : 'pill-slate' ?>">
                <?= (int) $cfg['config_active'] === 1 ? 'Active Template' : 'Default Only' ?>
            </span>
        </div>

        <form action="<?= url('/admin/portfolio-config/' . $cid . '/save') ?>" method="POST" data-portfolio-config-form>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Template Display Title</label>
                    <input type="text" name="config_label" class="form-control" value="<?= e((string) $cfg['config_label']) ?>" maxlength="120" <?= $canManage ? '' : 'readonly' ?>>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="is_active" class="form-control" <?= $canManage ? '' : 'disabled' ?>>
                        <option value="1" <?= (int) $cfg['config_active'] === 1 ? 'selected' : '' ?>>Active</option>
                        <option value="0" <?= (int) $cfg['config_active'] === 0 ? 'selected' : '' ?>>Disabled (standard fields only)</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label class="form-label">Allowed Media Types</label>
                    <div style="display:flex;flex-wrap:wrap;gap:14px;">
                        <?php foreach (['image' => 'Image Upload', 'video' => 'Video URL (YouTube/Vimeo)', 'link' => 'External Link / Audio / Case Study'] as $mk => $ml): ?>
                            <label class="checkbox-row">
                                <input type="checkbox" name="allowed_media_types[]" value="<?= $mk ?>" <?= in_array($mk, $allowedMedia, true) ? 'checked' : '' ?> <?= $canManage ? '' : 'disabled' ?>>
                                <span><?= e($ml) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div style="margin-top:14px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <strong style="font-size:0.9rem;">Configured Category Fields (<?= count($fields) ?>)</strong>
                    <?php if ($canManage): ?>
                        <button type="button" class="btn btn-outline btn-sm" data-add-cfg-field="<?= $cid ?>">+ Add Field</button>
                    <?php endif; ?>
                </div>
                <div data-cfg-fields-container="<?= $cid ?>" style="display:flex;flex-direction:column;gap:8px;">
                    <?php foreach ($fields as $idx => $f): ?>
                        <div class="cfg-field-row" style="display:grid;grid-template-columns:1.1fr 1.2fr 0.8fr 1.3fr auto;gap:8px;align-items:center;padding:8px;border:1px solid var(--border-light);border-radius:10px;background:var(--bg-page);">
                            <input type="text" name="field_label[]" class="form-control" placeholder="Field Label" value="<?= e((string) ($f['label'] ?? '')) ?>" <?= $canManage ? '' : 'readonly' ?>>
                            <input type="text" name="field_key[]" class="form-control" placeholder="field_key" value="<?= e((string) ($f['key'] ?? '')) ?>" <?= $canManage ? '' : 'readonly' ?>>
                            <select name="field_type[]" class="form-control" <?= $canManage ? '' : 'disabled' ?>>
                                <?php foreach ($fieldTypes as $ft): ?>
                                    <option value="<?= $ft ?>" <?= ($f['type'] ?? 'text') === $ft ? 'selected' : '' ?>><?= ucfirst($ft) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="field_placeholder[]" class="form-control" placeholder="Placeholder or Select options (comma-sep)" value="<?= e(!empty($f['options']) && is_array($f['options']) ? implode(', ', $f['options']) : (string) ($f['placeholder'] ?? '')) ?>" <?= $canManage ? '' : 'readonly' ?>>
                            <input type="hidden" name="field_options[]" value="<?= e(!empty($f['options']) && is_array($f['options']) ? implode(', ', $f['options']) : '') ?>">
                            <?php if ($canManage): ?>
                                <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.cfg-field-row').remove()">Remove</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($canManage): ?>
                <div style="margin-top:14px;">
                    <button type="submit" class="btn btn-primary btn-sm">Save <?= e((string) $cfg['category_name']) ?> Schema</button>
                </div>
            <?php endif; ?>
        </form>
    </div>
<?php endforeach; ?>
