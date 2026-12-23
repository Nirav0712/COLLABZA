<?php
use App\Core\Auth;
use App\Services\LinkValidatorService;
use App\Services\SocialIconService;

$platforms = $platforms ?? LinkValidatorService::PLATFORMS;
$customIcons = $customIcons ?? LinkValidatorService::CUSTOM_ICONS;
$socialLinks = $target['social_links'] ?? [];
$canManageLinks = Auth::hasPermission('users.edit') || Auth::hasPermission('users.manage');
$targetRole = (string) ($target['role'] ?? 'creator');
$publicSlug = (string) ($target['username'] ?? '');
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo"><?= e(ucfirst($targetRole)) ?> Account</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= e((string) ($target['display_name'] ?: $target['full_name'])) ?></h1>
            <p class="muted" style="margin:0;">Email: <?= e((string) $target['email']) ?> · Mobile: <?= e((string) ($target['masked_mobile'] ?? 'Not set')) ?> · Joined: <?= e((string) $target['created_at']) ?></p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <?php if ($publicSlug !== '' && in_array($targetRole, ['creator', 'brand'], true)): ?>
                <a href="<?= url(($targetRole === 'brand' ? '/brands/' : '/creators/') . rawurlencode($publicSlug)) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">View Public Profile &rarr;</a>
            <?php endif; ?>
            <span class="pill <?= $target['status'] === 'active' ? 'pill-verified' : 'pill-danger' ?>"><?= e(ucfirst((string) $target['status'])) ?></span>
        </div>
    </div>
</div>

<?php if (Auth::hasPermission('users.suspend') || Auth::hasPermission('users.activate')): ?>
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.1rem;">Account Status Governance</h2>
        <form action="<?= url('/admin/users/' . (int) $target['id'] . '/status') ?>" method="POST" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
            <?= csrf_field() ?>
            <select name="status" class="form-control" style="max-width:170px;">
                <?php foreach (['active', 'suspended', 'pending', 'deactivated'] as $st): ?>
                    <option value="<?= $st ?>" <?= $target['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="reason" class="form-control" style="max-width:320px;" placeholder="Mandatory audit reason (min 3 chars)" required>
            <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
        <div>
            <h2 style="margin:0;font-size:1.1rem;">Social &amp; External Profile Links (<?= count($socialLinks) ?>)</h2>
            <p class="muted" style="margin:4px 0 0;font-size:0.86rem;">Platform icons automatically sync to the public &ldquo;Links &amp; Social Profiles&rdquo; card based on the selected platform or custom icon.</p>
        </div>
    </div>

    <?php if ($canManageLinks): ?>
        <form action="<?= url('/admin/users/' . (int) $target['id'] . '/links/store') ?>" method="POST" class="card" style="padding:14px 16px;box-shadow:none;background:var(--bg-page);margin-bottom:16px;" data-submit-loading>
            <?= csrf_field() ?>
            <h3 style="margin:0 0 12px;font-size:0.96rem;font-weight:700;">Add Social or External Link</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="adminSlPlatform">Platform <span class="req">*</span></label>
                    <select id="adminSlPlatform" name="platform" class="form-control" required data-platform-select>
                        <?php foreach ($platforms as $pk => $pMeta): ?>
                            <option value="<?= e($pk) ?>"><?= e($pMeta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="adminSlTitle">Display Name (Optional)</label>
                    <input id="adminSlTitle" type="text" name="title" class="form-control" maxlength="120" placeholder="e.g. Official Instagram">
                </div>
                <div class="form-group">
                    <label class="form-label" for="adminSlUrl">URL <span class="req">*</span></label>
                    <input id="adminSlUrl" type="url" name="url" class="form-control" maxlength="500" placeholder="https://..." required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="adminSlOrder">Display Order</label>
                    <input id="adminSlOrder" type="number" min="0" name="sort_order" class="form-control" placeholder="Auto">
                </div>
                <div class="form-group" data-custom-icon-group style="display:none;">
                    <label class="form-label" for="adminSlCustomIcon">Custom URL Icon</label>
                    <select id="adminSlCustomIcon" name="custom_icon" class="form-control">
                        <?php foreach ($customIcons as $ik => $iLabel): ?>
                            <option value="<?= e($ik) ?>"><?= e($iLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="justify-content:flex-end;">
                    <input type="hidden" name="is_active" value="0">
                    <label class="checkbox-row" style="margin-top:8px;">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Active on Public Profile</span>
                    </label>
                </div>
            </div>
            <div style="margin-top:12px;">
                <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Adding Link...">Add Social Link</button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($socialLinks === []): ?>
        <p class="muted" style="margin:0;">No social or external links recorded for this account yet.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($socialLinks as $sLink): ?>
                <?php
                $plat = LinkValidatorService::normalizePlatformKey((string) ($sLink['platform'] ?? 'custom')) ?? 'custom';
                $platLabel = $platforms[$plat]['label'] ?? ucfirst($plat);
                $customIcon = isset($sLink['custom_icon']) ? (string) $sLink['custom_icon'] : null;
                $safeHref = SocialIconService::safeHref((string) ($sLink['safe_url'] ?? $sLink['url'] ?? ''));
                $isActive = (int) ($sLink['is_active'] ?? 1) === 1;
                ?>
                <div class="card" style="padding:12px 14px;box-shadow:none;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                        <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">
                            <?= SocialIconService::renderBadge($plat, $customIcon, $platLabel) ?>
                            <div style="min-width:0;">
                                <div style="font-weight:700;font-size:0.93rem;display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                    <span><?= e(!empty($sLink['title']) ? (string) $sLink['title'] : $platLabel) ?></span>
                                    <span class="pill pill-slate"><?= e($platLabel) ?></span>
                                    <span class="pill <?= $isActive ? 'pill-verified' : 'pill-danger' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span>
                                    <span class="pill pill-slate">Order #<?= (int) ($sLink['sort_order'] ?? 0) ?></span>
                                </div>
                                <?php if ($safeHref !== null): ?>
                                    <a href="<?= e($safeHref) ?>" target="_blank" rel="noopener noreferrer" style="font-size:0.82rem;color:var(--brand-primary);word-break:break-all;"><?= e($safeHref) ?></a>
                                <?php else: ?>
                                    <span class="muted" style="font-size:0.82rem;">Unsafe URL blocked</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($canManageLinks): ?>
                            <form action="<?= url('/admin/users/' . (int) $target['id'] . '/links/' . (int) $sLink['id'] . '/delete') ?>" method="POST" style="margin:0;" onsubmit="return confirm('Delete this social link?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if ($canManageLinks): ?>
                        <details style="margin-top:10px;">
                            <summary style="cursor:pointer;font-size:0.83rem;font-weight:600;color:var(--brand-primary);">Edit Link</summary>
                            <form action="<?= url('/admin/users/' . (int) $target['id'] . '/links/' . (int) $sLink['id'] . '/update') ?>" method="POST" class="form-grid" style="margin-top:10px;">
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
                                    <input type="text" name="title" class="form-control" value="<?= e((string) ($sLink['title'] ?? '')) ?>" maxlength="120" placeholder="Display Name">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">URL</label>
                                    <input type="url" name="url" class="form-control" value="<?= e((string) $sLink['url']) ?>" maxlength="500" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Display Order</label>
                                    <input type="number" min="0" name="sort_order" class="form-control" value="<?= (int) ($sLink['sort_order'] ?? 0) ?>">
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
                    <?php endif; ?>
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

<div class="grid-2">
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.05rem;">Membership History (<?= count($target['memberships'] ?? []) ?>)</h2>
        <?php if (empty($target['memberships'])): ?>
            <p class="muted" style="margin:0;">No membership records.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Package</th><th>Status</th><th>Validity</th></tr></thead>
                    <tbody>
                        <?php foreach ($target['memberships'] as $m): ?>
                            <tr>
                                <td><?= e((string) $m['package_name_snapshot']) ?></td>
                                <td><span class="pill pill-slate"><?= e((string) $m['status']) ?></span></td>
                                <td><?= e((string) $m['start_date']) ?> &rarr; <?= e((string) $m['expiry_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.05rem;">KYC Verification History (<?= count($target['kyc_records'] ?? []) ?>)</h2>
        <?php if (empty($target['kyc_records'])): ?>
            <p class="muted" style="margin:0;">No KYC submissions.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Document</th><th>Status</th><th>Submitted</th></tr></thead>
                    <tbody>
                        <?php foreach ($target['kyc_records'] as $k): ?>
                            <tr>
                                <td><?= e(strtoupper((string) $k['document_type'])) ?></td>
                                <td><span class="pill pill-slate"><?= e((string) $k['status']) ?></span></td>
                                <td><?= e((string) $k['submitted_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
