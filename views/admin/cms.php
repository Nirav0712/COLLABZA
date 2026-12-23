<?php
use App\Core\Auth;

$canPublish = Auth::hasPermission('cms.publish') || Auth::hasPermission('legal.manage');
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Superadmin Content Governance</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= e($pageLabels[$pageKey] ?? 'Website CMS') ?></h1>
            <p class="muted" style="margin:0;">Edit page headings, rich text, legal versions, CTAs, images, and footer settings without touching code. Drafts stay hidden until published.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/admin/cms/preview?page=' . rawurlencode($pageKey)) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Preview Draft &rarr;</a>
        </div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;padding-top:14px;border-top:1px solid var(--border-light);">
        <?php foreach ($pageLabels as $pk => $pLabel): ?>
            <a href="<?= url(($currentPath ?? '/admin/cms') . '?page=' . rawurlencode($pk)) ?>" class="btn btn-sm <?= $pk === $pageKey ? 'btn-primary' : 'btn-outline' ?>"><?= e($pLabel) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php foreach ($sections as $sec): ?>
    <?php
    $secKey = (string) $sec['section_key'];
    $secId = (int) ($sec['id'] ?? 0);
    $draft = is_array($sec['draft'] ?? null) ? $sec['draft'] : [];
    $editTitle = $draft !== [] ? (string) ($draft['title'] ?? '') : (string) ($sec['title'] ?? '');
    $editSub = $draft !== [] ? (string) ($draft['subtitle'] ?? '') : (string) ($sec['subtitle'] ?? '');
    $editBody = $draft !== [] ? (string) ($draft['body_html'] ?? '') : (string) ($sec['body_html'] ?? '');
    $editCtaText = $draft !== [] ? (string) ($draft['cta_text'] ?? '') : (string) ($sec['cta_text'] ?? '');
    $editCtaUrl = $draft !== [] ? (string) ($draft['cta_url'] ?? '') : (string) ($sec['cta_url'] ?? '');
    $editOrder = $draft !== [] ? (int) ($draft['display_order'] ?? 0) : (int) ($sec['display_order'] ?? 0);
    $editVisible = $draft !== [] ? ((int) ($draft['is_visible'] ?? 1)) : ((int) ($sec['is_visible'] ?? 1));
    $editImageAlt = $draft !== [] ? (string) ($draft['image_alt'] ?? '') : (string) ($sec['image_alt'] ?? '');
    $extra = is_array($sec['extra'] ?? null) ? $sec['extra'] : [];
    if (!empty($draft['extra_json'])) {
        $decExtra = json_decode((string) $draft['extra_json'], true);
        if (is_array($decExtra)) {
            $extra = array_merge($extra, $decExtra);
        }
    }
    ?>
    <div class="card" id="sec-<?= e($secKey) ?>">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
            <div>
                <h2 style="margin:0;font-size:1.12rem;"><?= e((string) ($sec['label'] ?? $secKey)) ?></h2>
                <span class="muted" style="font-size:0.8rem;">Key: <code><?= e($pageKey . '.' . $secKey) ?></code></span>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                <?php if (!empty($sec['has_draft'])): ?>
                    <span class="pill pill-amber">Unpublished Draft Pending</span>
                <?php else: ?>
                    <span class="pill pill-verified">Published Live</span>
                <?php endif; ?>
                <?php if ($secId > 0): ?>
                    <a href="<?= url(($currentPath ?? '/admin/cms') . '?page=' . rawurlencode($pageKey) . '&amp;rev_section=' . $secId . '#cms-revisions') ?>" class="btn btn-ghost btn-sm">Revisions</a>
                <?php endif; ?>
            </div>
        </div>

        <form action="<?= url('/admin/cms/save') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
            <?= csrf_field() ?>
            <input type="hidden" name="page_key" value="<?= e($pageKey) ?>">
            <input type="hidden" name="section_key" value="<?= e($secKey) ?>">
            <input type="hidden" name="return_path" value="<?= e($currentPath ?? '/admin/cms') ?>">

            <div class="form-grid">
                <div class="form-group full">
                    <label class="form-label">Heading / Title</label>
                    <input type="text" name="title" class="form-control" maxlength="220" value="<?= e($editTitle) ?>">
                </div>

                <div class="form-group full">
                    <label class="form-label">Subtitle / Short Description</label>
                    <textarea name="subtitle" class="form-control" rows="2" maxlength="500"><?= e($editSub) ?></textarea>
                </div>

                <div class="form-group full">
                    <label class="form-label">Rich Text Body (Safe HTML: p, h2, h3, strong, ul, ol, li, a, img — scripts blocked)</label>
                    <textarea name="body_html" class="form-control" rows="<?= str_starts_with($pageKey, 'legal_') ? 12 : 5 ?>"><?= e($editBody) ?></textarea>
                </div>

                <?php if (!str_starts_with($pageKey, 'legal_') && $pageKey !== 'footer'): ?>
                    <div class="form-group">
                        <label class="form-label">CTA Button Text</label>
                        <input type="text" name="cta_text" class="form-control" maxlength="100" value="<?= e($editCtaText) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CTA Destination URL</label>
                        <input type="text" name="cta_url" class="form-control" maxlength="255" value="<?= e($editCtaUrl) ?>" placeholder="/register or https://...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Section Image (Optional JPG/PNG/WEBP)</label>
                        <input type="file" name="section_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <?php if (!empty($sec['image_path'])): ?>
                            <span class="field-hint">Current: <code><?= e((string) $sec['image_path']) ?></code></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Image Alt Text</label>
                        <input type="text" name="image_alt" class="form-control" maxlength="200" value="<?= e($editImageAlt) ?>">
                    </div>
                <?php endif; ?>

                <?php if ($extra !== []): ?>
                    <?php foreach ($extra as $ek => $ev): ?>
                        <div class="form-group">
                            <label class="form-label"><?= e(ucwords(str_replace('_', ' ', (string) $ek))) ?></label>
                            <input type="text" name="extra[<?= e((string) $ek) ?>]" class="form-control" value="<?= e((string) $ev) ?>" placeholder="<?= $ek === 'tdc_url' ? 'Verified official The Digital Connect URL (https://...)' : '' ?>">
                            <?php if ($ek === 'tdc_url'): ?>
                                <span class="field-hint">Leave blank if not yet finalized; only verified HTTPS URLs are rendered as links on TDC.</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Display Order</label>
                    <input type="number" min="0" name="display_order" class="form-control" value="<?= $editOrder ?>">
                </div>

                <div class="form-group" style="justify-content:flex-end;">
                    <input type="hidden" name="is_visible" value="0">
                    <label class="checkbox-row">
                        <input type="checkbox" name="is_visible" value="1" <?= $editVisible === 1 ? 'checked' : '' ?>>
                        <span>Show Section on Website</span>
                    </label>
                </div>

                <div class="form-group full">
                    <label class="form-label">Revision / Audit Note (Optional)</label>
                    <input type="text" name="change_note" class="form-control" maxlength="255" placeholder="Describe this update for revision history">
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:16px;">
                <button type="submit" name="action_mode" value="draft" class="btn btn-outline">Save Draft</button>
                <?php if ($canPublish): ?>
                    <button type="submit" name="action_mode" value="publish" class="btn btn-primary" data-loading-text="Publishing...">Publish Live Changes</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
<?php endforeach; ?>

<div class="card" id="cms-revisions">
    <h2 style="margin:0 0 12px;font-size:1.12rem;">Revision History</h2>
    <?php if (empty($revisions)): ?>
        <p class="muted" style="margin:0;">No saved revisions yet for this section. Revisions record automatically whenever you save a draft or publish.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Rev #</th><th>Action</th><th>Actor</th><th>Note</th><th>Created</th><th>Restore</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($revisions as $rev): ?>
                        <tr>
                            <td>#<?= (int) $rev['revision_no'] ?></td>
                            <td><span class="pill <?= $rev['action_type'] === 'publish' ? 'pill-verified' : 'pill-slate' ?>"><?= e(ucfirst((string) $rev['action_type'])) ?></span></td>
                            <td><?= e((string) ($rev['actor_name'] ?? 'Admin')) ?></td>
                            <td><?= e((string) ($rev['change_note'] ?? '—')) ?></td>
                            <td><?= e((string) $rev['created_at']) ?></td>
                            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                <form action="<?= url('/admin/cms/revisions/' . (int) $rev['id'] . '/restore') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="page_key" value="<?= e($pageKey) ?>">
                                    <input type="hidden" name="return_path" value="<?= e($currentPath ?? '/admin/cms') ?>">
                                    <input type="hidden" name="publish_now" value="0">
                                    <button type="submit" class="btn btn-outline btn-sm">Restore Draft</button>
                                </form>
                                <?php if ($canPublish): ?>
                                    <form action="<?= url('/admin/cms/revisions/' . (int) $rev['id'] . '/restore') ?>" method="POST" style="margin:0;" onsubmit="return confirm('Restore this snapshot directly to live?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="page_key" value="<?= e($pageKey) ?>">
                                        <input type="hidden" name="return_path" value="<?= e($currentPath ?? '/admin/cms') ?>">
                                        <input type="hidden" name="publish_now" value="1">
                                        <button type="submit" class="btn btn-primary btn-sm">Restore &amp; Publish</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
