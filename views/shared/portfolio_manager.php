<?php
use App\Services\LinkValidatorService;
use App\Services\PortfolioConfigService;

$categoryConfigs = $categoryConfigs ?? [];
$subcategories = $subcategories ?? [];
$oldInput = \App\Core\Session::get('_old_input', []);
$oldMeta = is_array($oldInput) && isset($oldInput['meta']) && is_array($oldInput['meta']) ? $oldInput['meta'] : [];
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;">
        <div>
            <span class="pill pill-indigo">Portfolio Gallery</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Add Portfolio Item</h1>
            <p class="muted" style="margin:0;">Upload project images, link YouTube/Vimeo reels, or attach verified project URLs.</p>
        </div>
        <?php if (!empty($profile['username'])): ?>
            <a href="<?= url(((string) ($user['role'] ?? 'creator') === 'brand' ? '/brands/' : '/creators/') . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline btn-sm">Preview Public Page</a>
        <?php endif; ?>
    </div>

    <form action="<?= url($baseRoute . '/store') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="pfTitle">Project Title <span class="req">*</span></label>
                <input id="pfTitle" type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= old('title') ?>" placeholder="Summer Skincare Launch Film" required>
                <?= field_error($errors, 'title') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pfWorkCat">Creative Work Type <span class="req">*</span></label>
                <select id="pfWorkCat" name="work_category" class="form-control <?= isset($errors['work_category']) ? 'is-invalid' : '' ?>" required>
                    <?php foreach ($workCategories as $wk => $wLabel): ?>
                        <option value="<?= e($wk) ?>" <?= old('work_category', 'photography') === $wk ? 'selected' : '' ?>><?= e($wLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'work_category') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pfCategory">Marketplace Category</label>
                <select id="pfCategory" name="category_id" class="form-control <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" data-dependent-target="pfSubcategory" data-portfolio-cat-select>
                    <option value="">Optional category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= old('category_id') === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category_id') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pfSubcategory">Specific Service / Subcategory</label>
                <select id="pfSubcategory" name="subcategory_id" class="form-control <?= isset($errors['subcategory_id']) ? 'is-invalid' : '' ?>">
                    <option value="">Optional subcategory...</option>
                    <?php foreach ($subcategories as $sc): ?>
                        <option value="<?= (int) $sc['id'] ?>" data-parent="<?= (int) $sc['category_id'] ?>" <?= old('subcategory_id') === (string) $sc['id'] ? 'selected' : '' ?>><?= e((string) $sc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'subcategory_id') ?>
            </div>

            <div class="form-group full" id="pfDynamicSchemaWrap" style="display:none;padding:14px;border:1px solid var(--border-light);border-radius:12px;background:var(--bg-page);"
                 data-portfolio-schemas="<?= e((string) json_encode($categoryConfigs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>"
                 data-portfolio-old-meta="<?= e((string) json_encode($oldMeta, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <strong id="pfDynamicSchemaTitle" style="font-size:0.95rem;">Category-Specific Portfolio Details</strong>
                    <span class="pill pill-indigo" id="pfDynamicMediaHint" style="font-size:0.74rem;"></span>
                </div>
                <div id="pfDynamicFieldsGrid" class="form-grid"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="pfMediaType">Media Type <span class="req">*</span></label>
                <select id="pfMediaType" name="media_type" class="form-control <?= isset($errors['media_type']) ? 'is-invalid' : '' ?>" required>
                    <option value="image" <?= old('media_type', 'image') === 'image' ? 'selected' : '' ?>>Image Upload</option>
                    <option value="video" <?= old('media_type') === 'video' ? 'selected' : '' ?>>YouTube / Vimeo Video</option>
                    <option value="link" <?= old('media_type') === 'link' ? 'selected' : '' ?>>External Project Link</option>
                </select>
                <?= field_error($errors, 'media_type') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pfImage">Portfolio Image (JPG, PNG, WEBP &middot; Max 5 MB)</label>
                <input id="pfImage" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" data-preview-target="pfNewPreview">
                <div class="image-preview-box">
                    <img id="pfNewPreview" src="" alt="Portfolio Upload Preview" class="image-preview-cover" style="display:none;">
                </div>
                <?= field_error($errors, 'image') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="pfVideoUrl">Video URL (YouTube or Vimeo)</label>
                <input id="pfVideoUrl" type="url" name="video_url" class="form-control <?= isset($errors['video_url']) ? 'is-invalid' : '' ?>" value="<?= old('video_url') ?>" placeholder="https://www.youtube.com/watch?v=...">
                <?= field_error($errors, 'video_url') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="pfProjectUrl">External Project URL (Optional)</label>
                <input id="pfProjectUrl" type="url" name="project_url" class="form-control <?= isset($errors['project_url']) ? 'is-invalid' : '' ?>" value="<?= old('project_url') ?>" placeholder="https://www.behance.net/gallery/...">
                <?= field_error($errors, 'project_url') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="pfDesc">Project Description</label>
                <textarea id="pfDesc" name="description" rows="3" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" placeholder="Describe your role, deliverables, and campaign impact (no contact details)..."><?= old('description') ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_featured" value="1" <?= old('is_featured') === '1' ? 'checked' : '' ?>>
                    <span>Mark as Featured work</span>
                </label>
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_published" value="1" <?= old('is_published', '1') === '1' ? 'checked' : '' ?>>
                    <span>Published (visible per privacy rules)</span>
                </label>
            </div>
        </div>

        <div style="margin-top:20px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Adding Item...">Add Portfolio Item</button>
        </div>
    </form>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
        <h2 style="margin:0;font-size:1.15rem;">Your Portfolio Items (<?= count($items) ?>)</h2>
    </div>

    <?php if ($items === []): ?>
        <div class="empty-state">
            <h3 style="margin:0 0 8px;">No portfolio items yet</h3>
            <p class="muted" style="margin:0;">Add your best photography, design, video, or campaign work above to stand out to brands.</p>
        </div>
    <?php else: ?>
        <div class="portfolio-grid">
            <?php foreach ($items as $item): ?>
                <?php
                $embedUrl = LinkValidatorService::videoEmbedUrl($item['video_url'] ?? null);
                $workLabel = $workCategories[$item['work_category']] ?? 'Creative Work';
                ?>
                <div class="portfolio-card">
                    <div>
                        <div class="portfolio-media">
                            <?php if (!empty($item['image_path'])): ?>
                                <img src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['title']) ?>">
                            <?php elseif ($embedUrl !== null): ?>
                                <span class="pill pill-indigo">Video Preview Available</span>
                            <?php else: ?>
                                <span class="pill pill-slate">External Project Link</span>
                            <?php endif; ?>
                        </div>

                        <div class="portfolio-body">
                            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                <span class="pill pill-slate"><?= e($workLabel) ?></span>
                                <?php if (!empty($item['category_name'])): ?>
                                    <span class="pill pill-indigo"><?= e((string) $item['category_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($item['subcategory_name'])): ?>
                                    <span class="pill pill-slate"><?= e((string) $item['subcategory_name']) ?></span>
                                <?php endif; ?>
                                <?php if ((int) ($item['is_featured'] ?? 0) === 1): ?>
                                    <span class="pill pill-amber">Featured</span>
                                <?php endif; ?>
                                <?php if ((int) ($item['is_published'] ?? 1) === 0): ?>
                                    <span class="pill pill-slate">Draft</span>
                                <?php endif; ?>
                            </div>

                            <h3 style="margin:0;font-size:1.05rem;"><?= e((string) $item['title']) ?></h3>
                            <?php if (!empty($item['description'])): ?>
                                <p class="muted" style="font-size:0.88rem;margin:0;"><?= e((string) $item['description']) ?></p>
                            <?php endif; ?>
                            <?php $metaPairs = PortfolioConfigService::formatItemMetadata($item, $categoryConfigs); ?>
                            <?php if ($metaPairs !== []): ?>
                                <div style="display:flex;flex-direction:column;gap:4px;font-size:0.8rem;padding:8px 10px;border-radius:8px;background:var(--bg-page);border:1px solid var(--border-light);">
                                    <?php foreach ($metaPairs as $mp): ?>
                                        <div>
                                            <span class="muted"><?= e($mp['label']) ?>:</span>
                                            <?php if ($mp['is_url']): ?>
                                                <a href="<?= e($mp['value']) ?>" target="_blank" rel="noopener noreferrer">Open Link</a>
                                            <?php else: ?>
                                                <strong><?= e($mp['value']) ?></strong>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px;">
                                <?php if (!empty($item['image_path']) || $embedUrl !== null): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm"
                                        data-lightbox-open
                                        data-title="<?= e((string) $item['title']) ?>"
                                        data-type="<?= $embedUrl !== null ? 'video' : 'image' ?>"
                                        data-src="<?= e($embedUrl ?? (string) ($item['image_path'] ?? '')) ?>"
                                        data-desc="<?= e((string) ($item['description'] ?? '')) ?>"
                                        data-ext-url="<?= e((string) ($item['project_url'] ?? '')) ?>"
                                    >Preview</button>
                                <?php endif; ?>
                                <?php if (!empty($item['project_url'])): ?>
                                    <a href="<?= e((string) $item['project_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">Open URL</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div style="padding:12px 16px;border-top:1px solid var(--border-light);background:var(--bg-page);">
                        <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:space-between;align-items:center;">
                            <div style="display:flex;gap:6px;">
                                <form action="<?= url($baseRoute . '/' . (int) $item['id'] . '/move') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="btn btn-outline btn-sm" title="Move Up">&uarr;</button>
                                </form>
                                <form action="<?= url($baseRoute . '/' . (int) $item['id'] . '/move') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="btn btn-outline btn-sm" title="Move Down">&darr;</button>
                                </form>
                            </div>

                            <form action="<?= url($baseRoute . '/' . (int) $item['id'] . '/delete') ?>" method="POST" style="margin:0;" onsubmit="return confirm('Delete this portfolio item permanently?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Delete</button>
                            </form>
                        </div>

                        <details style="margin-top:10px;">
                            <summary style="cursor:pointer;font-size:0.84rem;font-weight:600;color:var(--brand-primary);">Edit Item</summary>
                            <form action="<?= url($baseRoute . '/' . (int) $item['id'] . '/update') ?>" method="POST" enctype="multipart/form-data" style="margin-top:12px;display:flex;flex-direction:column;gap:10px;">
                                <?= csrf_field() ?>
                                <input type="text" name="title" class="form-control" value="<?= e((string) $item['title']) ?>" required>
                                <select name="work_category" class="form-control" required>
                                    <?php foreach ($workCategories as $wk => $wLabel): ?>
                                        <option value="<?= e($wk) ?>" <?= (string) $item['work_category'] === $wk ? 'selected' : '' ?>><?= e($wLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="media_type" class="form-control">
                                    <option value="image" <?= (string) $item['media_type'] === 'image' ? 'selected' : '' ?>>Image</option>
                                    <option value="video" <?= (string) $item['media_type'] === 'video' ? 'selected' : '' ?>>Video</option>
                                    <option value="link" <?= (string) $item['media_type'] === 'link' ? 'selected' : '' ?>>Link</option>
                                </select>
                                <input type="url" name="video_url" class="form-control" value="<?= e((string) ($item['video_url'] ?? '')) ?>" placeholder="YouTube/Vimeo URL">
                                <input type="url" name="project_url" class="form-control" value="<?= e((string) ($item['project_url'] ?? '')) ?>" placeholder="Project URL">
                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">
                                <textarea name="description" rows="2" class="form-control"><?= e((string) ($item['description'] ?? '')) ?></textarea>
                                <label class="checkbox-row">
                                    <input type="checkbox" name="is_featured" value="1" <?= (int) ($item['is_featured'] ?? 0) === 1 ? 'checked' : '' ?>>
                                    <span>Featured</span>
                                </label>
                                <label class="checkbox-row">
                                    <input type="checkbox" name="is_published" value="1" <?= (int) ($item['is_published'] ?? 1) === 1 ? 'checked' : '' ?>>
                                    <span>Published</span>
                                </label>
                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                            </form>
                        </details>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div id="portfolioLightboxModal" class="cz-modal" role="dialog" aria-modal="true" aria-labelledby="lightboxTitle">
    <div class="cz-modal-dialog">
        <div class="cz-modal-head">
            <h3 id="lightboxTitle" style="margin:0;font-size:1.05rem;">Preview</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-lightbox-close>Close</button>
        </div>
        <div id="lightboxBody" class="cz-modal-body"></div>
    </div>
</div>
