<?php
use App\Core\Auth;

$canPublish = Auth::hasPermission('blogs.publish');
$ePost = $editing ?? [];
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Footer Editorial Module</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Blog Management</h1>
            <p class="muted" style="margin:0;">Publish, schedule, or draft SEO articles. Public blogs are accessible exclusively from the website footer.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/blog') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">View Public Blog &rarr;</a>
            <?php if (!empty($ePost)): ?>
                <a href="<?= url('/admin/blogs') ?>" class="btn btn-ghost btn-sm">+ New Article</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;"><?= !empty($ePost) ? 'Edit Blog Article #' . (int) $ePost['id'] : 'Create New Blog Article' ?></h2>
    <form action="<?= url('/admin/blogs/save') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>
        <?php if (!empty($ePost['id'])): ?>
            <input type="hidden" name="id" value="<?= (int) $ePost['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Title <span class="req">*</span></label>
                <input type="text" name="title" class="form-control" maxlength="220" required value="<?= e((string) ($ePost['title'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Slug (Auto-generated if empty)</label>
                <input type="text" name="slug" class="form-control" maxlength="240" value="<?= e((string) ($ePost['slug'] ?? '')) ?>" placeholder="hyperlocal-creator-discovery">
            </div>

            <div class="form-group">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-control">
                    <option value="">Uncategorized</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) ($ePost['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e((string) $cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Author Name</label>
                <input type="text" name="author_name" class="form-control" maxlength="120" value="<?= e((string) ($ePost['author_name'] ?? 'COLLABZA Editorial Team')) ?>">
            </div>

            <div class="form-group full">
                <label class="form-label">Short Description / Excerpt</label>
                <textarea name="excerpt" class="form-control" rows="2" maxlength="500"><?= e((string) ($ePost['excerpt'] ?? '')) ?></textarea>
            </div>

            <div class="form-group full">
                <label class="form-label">Full Rich Text Content <span class="req">*</span> (Sanitized safe HTML)</label>
                <textarea name="content_html" class="form-control" rows="8" required><?= e((string) ($ePost['content_html'] ?? '')) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Featured Image (JPG/PNG/WEBP)</label>
                <input type="file" name="featured_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($ePost['featured_image'])): ?>
                    <span class="field-hint">Current: <code><?= e((string) $ePost['featured_image']) ?></code></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Image Alt Text</label>
                <input type="text" name="image_alt" class="form-control" maxlength="200" value="<?= e((string) ($ePost['image_alt'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Tags (Comma-separated)</label>
                <input type="text" name="tags_csv" class="form-control" maxlength="255" value="<?= e((string) ($ePost['tags_csv'] ?? '')) ?>" placeholder="creators, branding, kyc">
            </div>

            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="draft" <?= ($ePost['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <?php if ($canPublish): ?>
                        <option value="published" <?= ($ePost['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="scheduled" <?= ($ePost['status'] ?? '') === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                    <?php endif; ?>
                    <option value="archived" <?= ($ePost['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Unpublished / Archived</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Publication Date &amp; Time</label>
                <input type="datetime-local" name="published_at" class="form-control" value="<?= !empty($ePost['published_at']) ? e(date('Y-m-d\TH:i', strtotime((string) $ePost['published_at']) ?: time())) : '' ?>">
            </div>

            <div class="form-group" style="justify-content:flex-end;">
                <input type="hidden" name="is_featured" value="0">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_featured" value="1" <?= (int) ($ePost['is_featured'] ?? 0) === 1 ? 'checked' : '' ?>>
                    <span>Mark as Featured Article</span>
                </label>
            </div>

            <div class="form-group">
                <label class="form-label">SEO Title</label>
                <input type="text" name="seo_title" class="form-control" maxlength="220" value="<?= e((string) ($ePost['seo_title'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Canonical URL (Optional)</label>
                <input type="url" name="canonical_url" class="form-control" maxlength="255" value="<?= e((string) ($ePost['canonical_url'] ?? '')) ?>" placeholder="https://...">
            </div>

            <div class="form-group full">
                <label class="form-label">SEO Meta Description</label>
                <textarea name="seo_description" class="form-control" rows="2" maxlength="320"><?= e((string) ($ePost['seo_description'] ?? '')) ?></textarea>
            </div>
        </div>

        <div style="margin-top:16px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving..."><?= !empty($ePost) ? 'Save Blog Changes' : 'Save Blog Post' ?></button>
        </div>
    </form>
</div>

<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
        <h2 style="margin:0;font-size:1.15rem;">All Blog Posts (<?= count($posts) ?>)</h2>
        <form action="<?= url('/admin/blogs') ?>" method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="q" class="form-control" style="max-width:200px;" placeholder="Search..." value="<?= e((string) ($filters['q'] ?? '')) ?>">
            <select name="status" class="form-control" style="max-width:150px;">
                <option value="">All Status</option>
                <?php foreach (['draft', 'published', 'scheduled', 'archived'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Filter</button>
        </form>
    </div>

    <?php if (empty($posts)): ?>
        <p class="muted" style="margin:0;">No blog articles created yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Views</th><th>Updated</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $p['title']) ?></strong>
                                <?php if ((int) ($p['is_featured'] ?? 0) === 1): ?>
                                    <span class="pill pill-indigo">Featured</span>
                                <?php endif; ?>
                                <div class="muted" style="font-size:0.78rem;">/blog/<?= e((string) $p['slug']) ?></div>
                            </td>
                            <td><?= e((string) ($p['category_name'] ?? '—')) ?></td>
                            <td><span class="pill <?= $p['status'] === 'published' ? 'pill-verified' : 'pill-slate' ?>"><?= e(ucfirst((string) $p['status'])) ?></span></td>
                            <td><?= (int) ($p['views_count'] ?? 0) ?></td>
                            <td><?= e((string) ($p['published_at'] ?: $p['updated_at'])) ?></td>
                            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                <a href="<?= url('/admin/blogs?edit=' . (int) $p['id']) ?>" class="btn btn-outline btn-sm">Edit</a>
                                <?php if ($canPublish && $p['status'] !== 'published'): ?>
                                    <form action="<?= url('/admin/blogs/' . (int) $p['id'] . '/status') ?>" method="POST" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="published">
                                        <button type="submit" class="btn btn-primary btn-sm">Publish</button>
                                    </form>
                                <?php elseif ($p['status'] === 'published'): ?>
                                    <form action="<?= url('/admin/blogs/' . (int) $p['id'] . '/status') ?>" method="POST" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="draft">
                                        <button type="submit" class="btn btn-outline btn-sm">Unpublish</button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= url('/admin/blogs/' . (int) $p['id'] . '/delete') ?>" method="POST" style="margin:0;" onsubmit="return confirm('Permanently delete this blog article?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
