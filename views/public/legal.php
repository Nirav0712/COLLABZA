<section class="page-header">
    <div class="container">
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">
            <span class="pill pill-indigo">Legal Documentation</span>
            <span class="pill pill-slate">Version <?= e($version ?? 'v1.0') ?></span>
            <span class="pill pill-slate">Effective: <?= e($effectiveDate ?? 'Pending Owner Review') ?></span>
        </div>
        <h1><?= e((string) ($doc['title'] ?? 'Legal Policy')) ?></h1>
        <?php if (!empty($doc['subtitle'])): ?>
            <p><?= e((string) $doc['subtitle']) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:920px;">
        <div class="card legal-doc-body">
            <?php if (!empty($doc['published_at'])): ?>
                <p class="muted" style="font-size:0.84rem;margin-top:0;">Last published: <?= e((string) $doc['published_at']) ?></p>
            <?php endif; ?>
            <div class="rich-content">
                <?= (string) ($doc['body_html'] ?? '') ?>
            </div>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:20px;justify-content:space-between;align-items:center;">
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
                <a href="<?= url('/terms') ?>" class="btn btn-outline btn-sm">Terms &amp; Conditions</a>
                <a href="<?= url('/privacy') ?>" class="btn btn-outline btn-sm">Privacy Policy</a>
                <a href="<?= url('/cookie-policy') ?>" class="btn btn-outline btn-sm">Cookie Policy</a>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
                <a href="<?= url('/contact') ?>" class="btn btn-ghost btn-sm">Submit Legal Inquiry</a>
                <a href="<?= url('/register') ?>" class="btn btn-primary btn-sm">Create Free Account</a>
            </div>
        </div>
    </div>
</section>
