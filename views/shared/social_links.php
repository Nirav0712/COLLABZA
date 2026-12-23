<?php
use App\Services\LinkValidatorService;
use App\Services\SocialIconService;

$customIcons = $customIcons ?? LinkValidatorService::CUSTOM_ICONS;
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;">
        <div>
            <span class="pill pill-indigo">External Presence</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Social Media &amp; External Links</h1>
            <p class="muted" style="margin:0;">Connect Instagram, LinkedIn, YouTube, X, TikTok, Behance, Google Business Profile, WhatsApp, Official Website, or Custom URLs.</p>
        </div>
        <?php if (!empty($profile['username'])): ?>
            <a href="<?= url(((string) ($user['role'] ?? 'creator') === 'brand' ? '/brands/' : '/creators/') . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline btn-sm">Preview Public Page</a>
        <?php endif; ?>
    </div>

    <div class="alert alert-info" style="margin-top:0;">
        <strong>Privacy Note:</strong> Google Drive links open directly using Google's sharing permissions. WhatsApp URLs (<code>wa.me/...</code>) are treated as private contact details and shown only when your Contact Privacy setting permits.
    </div>

    <form action="<?= url($baseRoute . '/store') ?>" method="POST" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="slPlatform">Platform <span class="req">*</span></label>
                <select id="slPlatform" name="platform" class="form-control <?= isset($errors['platform']) ? 'is-invalid' : '' ?>" required data-platform-select>
                    <?php foreach ($platforms as $pk => $pMeta): ?>
                        <option value="<?= e($pk) ?>" <?= old('platform', 'instagram') === $pk ? 'selected' : '' ?>><?= e($pMeta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'platform') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="slTitle">Display Name / Label (Optional)</label>
                <input id="slTitle" type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= old('title') ?>" placeholder="Main Portfolio / Official Channel">
                <?= field_error($errors, 'title') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="slUrl">URL <span class="req">*</span></label>
                <input id="slUrl" type="url" name="url" class="form-control <?= isset($errors['url']) ? 'is-invalid' : '' ?>" value="<?= old('url') ?>" placeholder="https://instagram.com/yourhandle" required>
                <?= field_error($errors, 'url') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="slOrder">Display Order (Optional)</label>
                <input id="slOrder" type="number" min="0" name="sort_order" class="form-control" value="<?= old('sort_order') ?>" placeholder="Auto">
            </div>

            <div class="form-group" data-custom-icon-group style="<?= old('platform', 'instagram') === 'custom' ? '' : 'display:none;' ?>">
                <label class="form-label" for="slCustomIcon">Custom URL Icon (Other / Custom URL)</label>
                <select id="slCustomIcon" name="custom_icon" class="form-control">
                    <?php foreach ($customIcons as $ik => $iLabel): ?>
                        <option value="<?= e($ik) ?>" <?= old('custom_icon', 'link') === $ik ? 'selected' : '' ?>><?= e($iLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="justify-content:flex-end;">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-row" style="margin-top:8px;">
                    <input type="checkbox" name="is_active" value="1" <?= old('is_active', '1') === '1' ? 'checked' : '' ?>>
                    <span>Active on Public Profile</span>
                </label>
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
            <p class="muted" style="margin:0;">Connect your social channels, portfolio platforms, Google Drive folders, or website above.</p>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($links as $link): ?>
                <?php
                $plat = LinkValidatorService::normalizePlatformKey((string) ($link['platform'] ?? 'custom')) ?? 'custom';
                $platLabel = $platforms[$plat]['label'] ?? ucfirst($plat);
                $customIcon = isset($link['custom_icon']) ? (string) $link['custom_icon'] : null;
                $safeHref = SocialIconService::safeHref((string) ($link['safe_url'] ?? $link['url'] ?? ''));
                $isActive = (int) ($link['is_active'] ?? 1) === 1;
                ?>
                <div class="card" style="padding:14px 16px;box-shadow:none;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                        <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">
                            <?= SocialIconService::renderBadge($plat, $customIcon, $platLabel) ?>
                            <div style="min-width:0;">
                                <div style="font-weight:700;font-size:0.95rem;display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                    <span><?= e(!empty($link['title']) ? (string) $link['title'] : $platLabel) ?></span>
                                    <span class="pill pill-slate"><?= e($platLabel) ?></span>
                                    <span class="pill <?= $isActive ? 'pill-verified' : 'pill-danger' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span>
                                    <span class="pill pill-slate">Order #<?= (int) ($link['sort_order'] ?? 0) ?></span>
                                    <?php if ($plat === 'whatsapp'): ?>
                                        <span class="pill pill-amber">Contact Privacy Gated</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($safeHref !== null): ?>
                                    <a href="<?= e($safeHref) ?>" target="_blank" rel="noopener noreferrer" style="font-size:0.84rem;color:var(--brand-primary);word-break:break-all;"><?= e($safeHref) ?></a>
                                <?php else: ?>
                                    <span class="muted" style="font-size:0.82rem;">Invalid URL blocked for safety</span>
                                <?php endif; ?>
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
                                <label class="form-label">Platform</label>
                                <select name="platform" class="form-control" required data-platform-select>
                                    <?php foreach ($platforms as $pk => $pMeta): ?>
                                        <option value="<?= e($pk) ?>" <?= $plat === $pk ? 'selected' : '' ?>><?= e($pMeta['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Display Name</label>
                                <input type="text" name="title" class="form-control" value="<?= e((string) ($link['title'] ?? '')) ?>" placeholder="Label">
                            </div>
                            <div class="form-group">
                                <label class="form-label">URL</label>
                                <input type="url" name="url" class="form-control" value="<?= e((string) $link['url']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Display Order</label>
                                <input type="number" min="0" name="sort_order" class="form-control" value="<?= (int) ($link['sort_order'] ?? 0) ?>">
                            </div>
                            <div class="form-group" data-custom-icon-group style="<?= $plat === 'custom' ? '' : 'display:none;' ?>">
                                <label class="form-label">Custom Icon</label>
                                <select name="custom_icon" class="form-control">
                                    <?php foreach ($customIcons as $ik => $iLabel): ?>
                                        <option value="<?= e($ik) ?>" <?= ($customIcon ?: 'link') === $ik ? 'selected' : '' ?>><?= e($iLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group full" style="display:flex;flex-direction:row;align-items:center;justify-content:space-between;">
                                <div>
                                    <input type="hidden" name="is_active" value="0">
                                    <label class="checkbox-row">
                                        <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                                        <span>Active</span>
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                            </div>
                        </form>
                    </details>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('change', function (ev) {
    var sel = ev.target && ev.target.closest ? ev.target.closest('[data-platform-select]') : null;
    if (!sel) return;
    var form = sel.closest('form');
    if (!form) return;
    var iconWrap = form.querySelector('[data-custom-icon-group]');
    if (iconWrap) {
        iconWrap.style.display = sel.value === 'custom' ? '' : 'none';
    }
});
</script>
