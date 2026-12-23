<?php
$pHero = $cms['hero'] ?? [];
$pIntro = $cms['intro'] ?? [];
$pFaq = $cms['faq'] ?? [];
?>
<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo"><?= e((string) ($pHero['extra']['badge'] ?? 'Creator Memberships')) ?></span>
        <h1><?= e((string) ($pHero['title'] ?? 'Annual Membership & Ranking Slabs')) ?></h1>
        <p><?= e((string) ($pHero['subtitle'] ?? 'All creator memberships are annual (365 days) with manual offline payment approval. Brands always register and post requirements for free.')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($packages === []): ?>
            <div class="empty-state">
                <h2 style="margin:0 0 10px;font-size:1.5rem;">No Membership Packages Available Yet</h2>
                <p class="muted" style="margin:0 auto 20px;max-width:460px;">Creator membership packages will appear here once configured by an administrator.</p>
                <a href="<?= url('/register/creator') ?>" class="btn btn-primary">Join COLLABZA</a>
            </div>
        <?php else: ?>
            <div class="grid-4">
                <?php foreach ($packages as $pkg): ?>
                    <div class="card pricing-card <?= $pkg['featured'] ? 'featured' : '' ?>">
                        <div>
                            <span class="pill <?= $pkg['featured'] ? 'pill-indigo' : 'pill-slate' ?>"><?= e($pkg['slab']) ?></span>
                            <h3 style="margin-top:12px;"><?= e($pkg['name']) ?></h3>
                            <div class="price-amount">INR <?= e($pkg['price']) ?></div>
                            <div class="price-period">Annual validity &middot; <?= e($pkg['leadAccess']) ?></div>
                            <ul class="feature-list">
                                <?php foreach ($pkg['features'] as $feat): ?>
                                    <li><?= e($feat) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <a href="<?= url('/register?role=creator') ?>" class="btn <?= $pkg['featured'] ? 'btn-primary' : 'btn-outline' ?>" style="width:100%;"><?= e((string) ($pHero['cta_text'] ?? 'Apply for Membership')) ?></a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($pFaq['body_html']) && (int) ($pFaq['is_visible'] ?? 1) === 1): ?>
            <div class="card" style="margin-top:28px;">
                <h2 style="margin:0 0 8px;font-size:1.25rem;"><?= e((string) ($pFaq['title'] ?? 'Frequently Asked Questions')) ?></h2>
                <?php if (!empty($pFaq['subtitle'])): ?>
                    <p class="muted" style="margin:0 0 14px;"><?= e((string) $pFaq['subtitle']) ?></p>
                <?php endif; ?>
                <div class="rich-content"><?= (string) $pFaq['body_html'] ?></div>
            </div>
        <?php endif; ?>

        <div id="ranking" class="card" style="margin-top:32px;">
            <span class="pill pill-amber">Independent Multi-Level Ranking</span>
            <h3 style="margin-top:10px;">How Location Ranking Works</h3>
            <p class="muted" style="margin-top:6px;">
                Rankings are managed independently for <strong>Country</strong>, <strong>State</strong>, <strong>City</strong>, and <strong>Area/Locality</strong>. For example, a creator can hold <strong>#8 in Ahmedabad</strong> and <strong>#1 in Thaltej</strong> simultaneously. Searching for Thaltej prioritizes the Thaltej locality ranking instead of inheriting the city rank.
            </p>
        </div>
    </div>
</section>
