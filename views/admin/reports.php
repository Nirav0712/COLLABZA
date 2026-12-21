<?php
use App\Core\Auth;
?>
<div class="card">
    <span class="pill pill-indigo">Exports &amp; Compliance</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Platform Reports &amp; CSV Exports</h1>
    <p class="muted" style="margin:0;">Every CSV export is permission-checked, formula-injection-escaped, excludes private passwords/KYC files/raw contacts, and is recorded in Audit Logs.</p>
</div>

<div class="kpi-grid">
    <?php foreach ($modules as $key => $label): ?>
        <div class="card" style="margin:0;display:flex;flex-direction:column;justify-content:space-between;gap:12px;">
            <div>
                <span class="pill pill-slate"><?= e($key) ?></span>
                <h2 style="margin:8px 0 4px;font-size:1.05rem;"><?= e($label) ?></h2>
                <div class="muted" style="font-size:0.85rem;">Records: <strong><?= (int) ($counts[$key] ?? 0) ?></strong></div>
            </div>
            <?php if (Auth::hasPermission('reports.export')): ?>
                <a href="<?= url('/admin/reports/export?module=' . urlencode($key)) ?>" class="btn btn-primary btn-sm">Export CSV</a>
            <?php else: ?>
                <span class="muted" style="font-size:0.8rem;">Export permission required</span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
