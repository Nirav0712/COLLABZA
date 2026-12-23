<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo">Account Help &amp; City Routing</span>
        <h1>COLLABZA Help &amp; Support Desk</h1>
        <p>Registered Brands and Creators receive city-routed support tickets with automatic 24-hour SLA escalation safeguards.</p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px;">
            <a href="<?= url('/login') ?>" class="btn btn-primary">Sign In for Account Tickets</a>
            <a href="<?= url('/contact#support-ticket') ?>" class="btn btn-outline">Open a Support Ticket</a>
            <a href="<?= url('/contact#general-inquiry') ?>" class="btn btn-ghost">Submit a General Inquiry</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="card" style="margin-bottom:24px;">
            <h2 style="margin:0 0 8px;font-size:1.2rem;">Track a Guest Support Ticket</h2>
            <p class="muted" style="margin:0 0 14px;font-size:0.9rem;">Submitted a support ticket via the Contact page while signed out? Verify your email and one-time verification code to inspect status and public support replies privately.</p>
            <form action="<?= url('/support/ticket/verify') ?>" method="POST" class="form-grid" data-submit-loading>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label" for="trkRef">Ticket Reference <span class="req">*</span></label>
                    <input id="trkRef" type="text" name="ticket_ref" class="form-control" required placeholder="CZT-20261223-XXXXXX">
                </div>
                <div class="form-group">
                    <label class="form-label" for="trkEmail">Email Address <span class="req">*</span></label>
                    <input id="trkEmail" type="email" name="email" class="form-control" required placeholder="name@example.com">
                </div>
                <div class="form-group">
                    <label class="form-label" for="trkCode">Verification Code <span class="req">*</span></label>
                    <input id="trkCode" type="text" name="access_code" class="form-control" required placeholder="8-character code">
                </div>
                <div class="form-group" style="display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Verifying...">Verify &amp; View Ticket</button>
                </div>
            </form>
        </div>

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
