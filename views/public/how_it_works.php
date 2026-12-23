<?php
$hHero = $cms['hero'] ?? [];
$hSteps = $cms['steps'] ?? [];
?>
<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo"><?= e((string) ($hHero['extra']['badge'] ?? 'Platform Architecture & Trust')) ?></span>
        <h1><?= e((string) ($hHero['title'] ?? 'How COLLABZA Works')) ?></h1>
        <p><?= e((string) ($hHero['subtitle'] ?? 'Designed around strict privacy protection, mandatory creator KYC, independent local ranking, and fair staged lead access.')) ?></p>
    </div>
</section>

<section class="section">
    <?php if (!empty($hSteps['body_html']) && (int) ($hSteps['is_visible'] ?? 1) === 1): ?>
        <div class="container" style="margin-bottom:20px;">
            <div class="card">
                <h2 style="margin:0 0 8px;"><?= e((string) ($hSteps['title'] ?? '')) ?></h2>
                <div class="rich-content"><?= (string) $hSteps['body_html'] ?></div>
            </div>
        </div>
    <?php endif; ?>
    <div class="container grid-3">
        <div id="privacy" class="card">
            <div class="icon-box">01</div>
            <h3>Instagram-Style Privacy &amp; Mobile Unlock</h3>
            <p class="muted">
                Profiles support Public, Followers, and Private modes. Built-in privacy safeguards block phone numbers, emails, and obfuscated contact leaks in public text. Mobile numbers unlock inside a specific conversation only after the creator sends the first message.
            </p>
        </div>

        <div id="kyc" class="card">
            <div class="icon-box">02</div>
            <h3>Mandatory KYC &amp; Separate Payment Review</h3>
            <p class="muted">
                Paid creators upload separate front and back ID documents into protected private storage. Payment approval and identity verification remain strictly separate; the Verified badge appears only after ID approval.
            </p>
        </div>

        <div id="staged-leads" class="card">
            <div class="icon-box">03</div>
            <h3>Configurable Staged Lead Distribution</h3>
            <p class="muted">
                Top 5 paid creators receive leads immediately, Positions 6–10 after ~3–4 hours, remaining paid creators in Stage 3, and free members after 24 hours—with all timings managed from the Admin Console on a configurable schedule.
            </p>
        </div>
    </div>
</section>
