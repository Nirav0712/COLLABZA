<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;">
        <div>
            <span class="pill pill-indigo">External Presence</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Social Media &amp; External Links</h1>
            <p class="muted" style="margin:0;">Add Instagram, YouTube, Behance, Dribbble, LinkedIn, Google Drive, Personal Website, or Personal WhatsApp URLs.</p>
        </div>
        <?php if (!empty($profile['username'])): ?>
            <a href="<?= url(((string) ($user['role'] ?? 'creator') === 'brand' ? '/brands/' : '/creators/') . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline btn-sm">Preview Public Page</a>
        <?php endif; ?>
    </div>

    <div class="alert alert-info" style="margin-top:0;">
        <strong>Privacy Note:</strong> Google Drive links open directly using Google's sharing permissions. Personal WhatsApp URLs (<code>wa.me/...</code>) are treated as private contact details and shown only when your Contact Privacy setting permits.
    </div>

    <form action="<?= url($baseRoute . '/store') ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="slPlatform">Platform <span class="req">*</span></label>
                <select id="slPlatform" name="platform" class="form-control <?= isset($errors['platform']) ? 'is-invalid' : '' ?>" required>
                    <?php foreach ($platforms as $pk => $pMeta): ?>
                        <option value="<?= e($pk) ?>" <?= old('platform', 'instagram') === $pk ? 'selected' : '' ?>><?= e($pMeta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'platform') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="slTitle">Label (Optional)</label>
                <input id="slTitle" type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= old('title') ?>" placeholder="Main Portfolio Reel / Drive Folder">
                <?= field_error($errors, 'title') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="slUrl">URL <span class="req">*</span></label>
                <input id="slUrl" type="url" name="url" class="form-control <?= isset($errors['url']) ? 'is-invalid' : '' ?>" value="<?= old('url') ?>" placeholder="https://instagram.com/yourhandle" required>
                <?= field_error($errors, 'url') ?>
            </div>
        </div>

        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving Link...">Add Link</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 16px;font-size:1.15rem;">Saved Links (<?= count($links) ?>)</h2>

    <?php if ($links === []): ?>
        <div class="empty-state">
            <h3 style="margin:0 0 8px;">No external links added yet</h3>
            <p class="muted" style="margin:0;">Connect your portfolio platforms, Google Drive folders, or personal website above.</p>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($links as $link): ?>
                <?php
                $plat = (string) $link['platform'];
                $platLabel = $platforms[$plat]['label'] ?? ucfirst($plat);
                $badgeCode = strtoupper(substr($platLabel, 0, 2));
                ?>
                <div class="card" style="padding:14px 16px;box-shadow:none;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                        <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">
                            <div class="platform-badge"><?= e($badgeCode) ?></div>
                            <div style="min-width:0;">
                                <div style="font-weight:700;font-size:0.95rem;">
                                    <?= e(!empty($link['title']) ? (string) $link['title'] : $platLabel) ?>
                                    <span class="pill pill-slate" style="margin-left:6px;"><?= e($platLabel) ?></span>
                                    <?php if ($plat === 'whatsapp'): ?>
                                        <span class="pill pill-amber">Contact Privacy Gated</span>
                                    <?php endif; ?>
                                </div>
                                <a href="<?= e((string) $link['url']) ?>" target="_blank" rel="noopener noreferrer" style="font-size:0.84rem;color:var(--brand-primary);word-break:break-all;"><?= e((string) $link['url']) ?></a>
                            </div>
                        </div>

                        <form action="<?= url($baseRoute . '/' . (int) $link['id'] . '/delete') ?>" method="POST" style="margin:0;" onsubmit="return confirm('Remove this link?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Delete</button>
                        </form>
                    </div>

                    <details style="margin-top:10px;">
                        <summary style="cursor:pointer;font-size:0.84rem;font-weight:600;color:var(--brand-primary);">Edit Link</summary>
                        <form action="<?= url($baseRoute . '/' . (int) $link['id'] . '/update') ?>" method="POST" class="form-grid" style="margin-top:10px;">
                            <?= csrf_field() ?>
                            <div class="form-group">
                                <select name="platform" class="form-control" required>
                                    <?php foreach ($platforms as $pk => $pMeta): ?>
                                        <option value="<?= e($pk) ?>" <?= $plat === $pk ? 'selected' : '' ?>><?= e($pMeta['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <input type="text" name="title" class="form-control" value="<?= e((string) ($link['title'] ?? '')) ?>" placeholder="Label">
                            </div>
                            <div class="form-group full">
                                <input type="url" name="url" class="form-control" value="<?= e((string) $link['url']) ?>" required>
                            </div>
                            <div class="form-group full" style="display:flex;flex-direction:row;align-items:center;justify-content:space-between;">
                                <label class="checkbox-row">
                                    <input type="checkbox" name="is_active" value="1" <?= (int) ($link['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                                    <span>Active</span>
                                </label>
                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                            </div>
                        </form>
                    </details>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
