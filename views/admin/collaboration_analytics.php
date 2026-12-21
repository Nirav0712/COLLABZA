<div class="card">
    <span class="pill pill-indigo">Live Database Metrics</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Collaboration &amp; Quotation Analytics</h1>
    <p class="muted" style="margin:0;">Real-time metrics across requirements moderation, creator quotations, and active conversations.</p>
</div>

<div class="kpi-grid" style="margin-bottom:18px;">
    <div class="kpi-card"><span class="pill pill-slate">Total Requirements</span><div class="kpi-val"><?= (int) $metrics['req_total'] ?></div><div class="muted" style="font-size:0.8rem;">Pending Review: <?= (int) $metrics['req_pending'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-verified">Active / Closed</span><div class="kpi-val"><?= (int) $metrics['req_active'] ?></div><div class="muted" style="font-size:0.8rem;">Closed/Expired: <?= (int) $metrics['req_closed'] ?></div></div>
    <div class="kpi-card"><span class="pill pill-indigo">Total Quotations</span><div class="kpi-val"><?= (int) $metrics['quote_total'] ?></div><div class="muted" style="font-size:0.8rem;">Conversion: <?= e((string) $metrics['conversion_rate']) ?>%</div></div>
    <div class="kpi-card"><span class="pill pill-amber">Conversations</span><div class="kpi-val"><?= (int) $metrics['conv_total'] ?></div><div class="muted" style="font-size:0.8rem;">Active Unlocked: <?= (int) $metrics['conv_active'] ?> · Unread: <?= (int) $metrics['messages_unread'] ?></div></div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Quotation Funnel Breakdown</h2>
    <div class="kv-list">
        <div class="kv-item"><span>Total Submitted Quotations</span><strong><?= (int) $metrics['quote_total'] ?></strong></div>
        <div class="kv-item"><span>Shortlisted Proposals</span><strong><?= (int) $metrics['quote_shortlisted'] ?></strong></div>
        <div class="kv-item"><span>Accepted Proposals</span><strong><?= (int) $metrics['quote_accepted'] ?></strong></div>
        <div class="kv-item"><span>Rejected Proposals</span><strong><?= (int) $metrics['quote_rejected'] ?></strong></div>
    </div>
</div>
