<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo">Account Help &amp; City Routing</span>
        <h1>COLLABZA Help &amp; Support Desk</h1>
        <p>Registered Brands and Creators receive city-routed support tickets with automatic 24-hour escalation safeguards.</p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px;">
            <a href="<?= url('/login') ?>" class="btn btn-primary">Sign In to Open a Ticket</a>
            <a href="<?= url('/contact') ?>" class="btn btn-outline">Not Registered? Submit an Inquiry</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 style="margin:0 0 16px;font-size:1.3rem;">Supported Issue Categories</h2>
        <div class="grid-3">
            <?php foreach ($categories as $cat): ?>
                <div class="card">
                    <h3 style="margin:0 0 6px;font-size:1.02rem;"><?= e((string) $cat['name']) ?></h3>
                    <p class="muted" style="margin:0;font-size:0.88rem;"><?= e((string) ($cat['description'] ?? 'Get account-verified support in this category.')) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
