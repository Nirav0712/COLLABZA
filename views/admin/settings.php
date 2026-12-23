<?php
use App\Core\Auth;
$canSave = Auth::hasPermission('settings.manage');
?>
<div class="card">
    <span class="pill pill-indigo">Platform Configuration</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Platform Settings</h1>
    <p class="muted" style="margin:0;">Manage General, Notifications, Security, and SEO settings. Environment secrets remain protected outside this panel.</p>
</div>

<form action="<?= url('/admin/settings') ?>" method="POST">
    <?= csrf_field() ?>
    <?php foreach ($grouped as $groupName => $rows): ?>
        <?php if (empty($rows)) continue; ?>
        <div class="card">
            <h2 style="margin:0 0 12px;font-size:1.1rem;text-transform:capitalize;"><?= e($groupName) ?> Settings</h2>
            <div class="form-grid">
                <?php foreach ($rows as $r): ?>
                    <div class="form-group">
                        <label class="form-label"><?= e((string) $r['setting_key']) ?></label>
                        <?php if ($r['setting_type'] === 'boolean'): ?>
                            <select name="<?= e((string) $r['setting_key']) ?>" class="form-control" <?= $canSave ? '' : 'disabled' ?>>
                                <option value="1" <?= (string) $r['setting_value'] === '1' ? 'selected' : '' ?>>Enabled (1)</option>
                                <option value="0" <?= (string) $r['setting_value'] !== '1' ? 'selected' : '' ?>>Disabled (0)</option>
                            </select>
                        <?php else: ?>
                            <input type="text" name="<?= e((string) $r['setting_key']) ?>" class="form-control" value="<?= e((string) ($r['setting_value'] ?? '')) ?>" <?= $canSave ? '' : 'readonly' ?>>
                        <?php endif; ?>
                        <?php if (!empty($r['description'])): ?>
                            <span class="muted" style="font-size:0.76rem;"><?= e((string) $r['description']) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($canSave): ?>
        <button type="submit" class="btn btn-primary">Save Platform Settings</button>
    <?php endif; ?>
</form>

<?php $envStatus = $envStatus ?? []; ?>
<div class="grid-3" style="margin-top:20px;">
    <div id="email" class="card" style="margin:0;">
        <span class="pill <?= !empty($envStatus['mail_configured']) ? 'pill-verified' : 'pill-amber' ?>">Email Settings</span>
        <h3 style="margin:8px 0 6px;font-size:1rem;">Mail Delivery Status</h3>
        <p class="muted" style="font-size:0.84rem;margin:0;">
            Status: <strong><?= !empty($envStatus['mail_configured']) ? 'Configured in Environment' : 'Check .env Mail Config' ?></strong><br>
            SMTP credentials stay server-side in environment configuration.
        </p>
    </div>
    <div id="maps" class="card" style="margin:0;">
        <span class="pill <?= !empty($envStatus['maps_configured']) ? 'pill-verified' : 'pill-amber' ?>">Google Maps Settings</span>
        <h3 style="margin:8px 0 6px;font-size:1rem;">Places &amp; Geocoding</h3>
        <p class="muted" style="font-size:0.84rem;margin:0;">
            Status: <strong><?= !empty($envStatus['maps_configured']) ? 'API Keys Configured' : 'Fallback Manual / GPS Mode' ?></strong><br>
            Keys are managed safely outside database exports.
        </p>
    </div>
    <div id="storage" class="card" style="margin:0;">
        <span class="pill <?= !empty($envStatus['storage_writable']) && !empty($envStatus['uploads_writable']) ? 'pill-verified' : 'pill-danger' ?>">Storage / Upload Settings</span>
        <h3 style="margin:8px 0 6px;font-size:1rem;">Upload &amp; Private Storage</h3>
        <p class="muted" style="font-size:0.84rem;margin:0;">
            Private Storage: <strong><?= !empty($envStatus['storage_writable']) ? 'Writable' : 'Check Permissions' ?></strong><br>
            Public Uploads: <strong><?= !empty($envStatus['uploads_writable']) ? 'Writable' : 'Check Permissions' ?></strong><br>
            Limits: <?= e((string) ($envStatus['max_image_mb'] ?? '5')) ?> MB images / <?= e((string) ($envStatus['max_kyc_mb'] ?? '8')) ?> MB docs
        </p>
    </div>
</div>
