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
