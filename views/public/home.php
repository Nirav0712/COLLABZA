<?php
$cms = $cms ?? [];
$hero = $cms['hero'] ?? [];
$intro = $cms['intro'] ?? [];
$how = $cms['how_it_works'] ?? [];
$features = $cms['features'] ?? [];
$trust = $cms['trust'] ?? [];
$statsCms = $cms['stats'] ?? [];
$statsExtra = is_array($statsCms['extra'] ?? null) ? $statsCms['extra'] : [];
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="pill pill-indigo"><?= e((string) ($hero['extra']['badge'] ?? 'Where Brands Meet Creators')) ?></span>
            <h1><?= e((string) ($hero['title'] ?? 'Hire KYC-verified creators ranked right in your city & locality.')) ?></h1>
            <div class="brand-accent-bar" style="margin:0 0 18px;"></div>
            <p class="lead">
                <?= e((string) ($hero['subtitle'] ?? 'Publish brand campaign requirements for free, receive structured quotations from vetted talent, and collaborate with built-in privacy protection.')) ?>
            </p>
            <?php if (!empty($hero['body_html'])): ?>
                <div class="rich-content" style="margin-bottom:14px;"><?= (string) $hero['body_html'] ?></div>
            <?php endif; ?>

            <form action="<?= url('/creators') ?>" method="GET" class="hero-search-card">
                <div class="search-field">
                    <label for="heroQuery">What do you need?</label>
                    <input id="heroQuery" type="text" name="q" placeholder="Reels, design, photo...">
                </div>
                <div class="search-field">
                    <label for="heroCategory">Category</label>
                    <select id="heroCategory" name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="search-field">
                    <label for="heroCity">City / Locality</label>
                    <input id="heroCity" type="text" name="city" placeholder="Mumbai, Ahmedabad, Delhi">
                </div>
                <button type="submit" class="btn btn-primary">Search Talent</button>
            </form>

            <div class="hero-cta-row">
                <a href="<?= url((string) ($hero['cta_url'] ?? '/register?role=brand')) ?>" class="btn btn-dark btn-lg"><?= e((string) ($hero['cta_text'] ?? 'Post a Requirement Free')) ?></a>
                <a href="<?= url((string) ($hero['extra']['secondary_cta_url'] ?? '/register?role=creator')) ?>" class="btn btn-outline btn-lg"><?= e((string) ($hero['extra']['secondary_cta_text'] ?? 'Join as a Creator')) ?></a>
            </div>
            <?php if (!empty($hero['image_path'])): ?>
                <div style="margin-top:18px;">
                    <img src="<?= e((string) $hero['image_path']) ?>" alt="<?= e((string) ($hero['image_alt'] ?? 'COLLABZA Showcase')) ?>" style="max-width:100%;max-height:220px;border-radius:12px;object-fit:cover;">
                </div>
            <?php endif; ?>
        </div>

        <div class="hero-visual-panel" aria-label="Hyperlocal Ranking Preview">
            <div class="panel-header">
                <div>
                    <div style="font-weight:800;font-size:1rem;">Hyperlocal Ranking Spotlight</div>
                    <div style="font-size:0.82rem;color:var(--text-muted);">Locality rank takes priority over city rank</div>
                </div>
                <span class="pill pill-verified">KYC Verified Only</span>
            </div>

            <?php if ($featuredCreators === []): ?>
                <div class="empty-state" style="padding:28px 18px;">
                    <h3 style="margin:0 0 8px;">No Featured Creators Yet</h3>
                    <p class="muted" style="margin:0 0 16px;">Be the first to join the COLLABZA creator community and earn your local ranking.</p>
                    <a href="<?= url('/register/creator') ?>" class="btn btn-primary btn-sm">Join COLLABZA</a>
                </div>
            <?php else: ?>
                <?php foreach (array_slice($featuredCreators, 0, 3) as $creator): ?>
                    <div class="mini-creator-row">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="avatar-circle"><?= e($creator['initials']) ?></div>
                            <div>
                                <div style="font-weight:700;font-size:0.95rem;">
                                    <a href="<?= url('/creators/' . rawurlencode((string) $creator['username'])) ?>" style="color:inherit;"><?= e($creator['name']) ?></a>
                                    <?php if ($creator['verified']): ?>
                                        <span class="pill pill-verified" style="padding:2px 8px;margin-left:4px;">Verified</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:0.82rem;color:var(--text-secondary);">
                                    <?= e($creator['typeLabel']) ?><?= $creator['city'] !== '' ? ' &middot; ' . e(trim(($creator['locality'] !== '' ? $creator['locality'] . ', ' : '') . $creator['city'])) : '' ?>
                                </div>
                            </div>
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            <span class="pill pill-indigo"><?= e($creator['localityRank']) ?></span>
                            <div style="font-size:0.76rem;color:var(--text-muted);margin-top:4px;white-space:nowrap;"><?= e($creator['cityRank']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ((int) ($statsCms['is_visible'] ?? 1) === 1): ?>
    <div class="container">
        <div class="stats-strip">
            <div class="stat-item">
                <strong><?= (int) ($stats['creators'] ?? 0) ?> Creators</strong>
                <span><?= e((string) ($statsExtra['creators_label'] ?? 'Registered on COLLABZA')) ?></span>
            </div>
            <div class="stat-item">
                <strong><?= (int) ($stats['brands'] ?? 0) ?> Brands</strong>
                <span><?= e((string) ($statsExtra['brands_label'] ?? 'Active brand accounts')) ?></span>
            </div>
            <div class="stat-item">
                <strong><?= (int) ($stats['verified_creators'] ?? 0) ?> KYC Verified</strong>
                <span><?= e((string) ($statsExtra['verified_label'] ?? 'Admin-verified professionals')) ?></span>
            </div>
            <div class="stat-item">
                <strong><?= (int) ($stats['open_requirements'] ?? 0) ?> Open Briefs</strong>
                <span><?= e((string) ($statsExtra['requirements_label'] ?? 'Live brand requirements')) ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</section>

<?php if ((int) ($intro['is_visible'] ?? 1) === 1): ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="pill pill-indigo"><?= e((string) ($intro['extra']['badge'] ?? 'Creative Categories')) ?></span>
                <h2><?= e((string) ($intro['title'] ?? 'Every creative discipline in one marketplace')) ?></h2>
                <p><?= e((string) ($intro['subtitle'] ?? 'Browse specialists across content creation, design, photography, video production, and full-service agencies.')) ?></p>
            </div>
            <a href="<?= url((string) ($intro['cta_url'] ?? '/creators')) ?>" class="btn btn-outline"><?= e((string) ($intro['cta_text'] ?? 'Browse All Categories')) ?></a>
        </div>

        <?php if ($categories === []): ?>
            <div class="empty-state">
                <h3 style="margin:0 0 8px;">Categories Coming Soon</h3>
                <p class="muted" style="margin:0;">Marketplace categories will appear once configured by an administrator.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($categories as $index => $cat): ?>
                    <a href="<?= url('/creators?category=' . urlencode((string) $cat['slug'])) ?>" class="card">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                            <div class="icon-box" style="margin-bottom:0;">0<?= $index + 1 ?></div>
                            <span class="pill pill-slate">Explore</span>
                        </div>
                        <h3><?= e((string) $cat['name']) ?></h3>
                        <p class="muted"><?= e((string) ($cat['description'] ?? ($cat['tag'] ?? 'Browse specialists in this discipline.'))) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ((int) ($how['is_visible'] ?? 1) === 1): ?>
<section class="section section-surface">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="pill pill-amber"><?= e((string) ($how['extra']['badge'] ?? 'Workflow')) ?></span>
                <h2><?= e((string) ($how['title'] ?? 'Built for transparent brand-creator collaboration')) ?></h2>
                <p><?= e((string) ($how['subtitle'] ?? 'Switch roles to see how COLLABZA protects privacy while accelerating qualified quotations.')) ?></p>
            </div>

            <div class="tab-bar" role="tablist" aria-label="Workflow Tabs">
                <button type="button" class="tab-btn is-active" data-tab-group="workflow" data-tab-target="panel-brands" role="tab" aria-selected="true">For Brands (Free)</button>
                <button type="button" class="tab-btn" data-tab-group="workflow" data-tab-target="panel-creators" role="tab" aria-selected="false">For Creators</button>
            </div>
        </div>

        <div id="panel-brands" class="grid-3 tab-panel is-active" data-tab-panel="workflow">
            <div class="card">
                <div class="icon-box">1</div>
                <h3>Publish Briefs Free</h3>
                <p class="muted">Specify category, city, locality, deliverables, budget, and creator count at zero cost.</p>
            </div>
            <div class="card">
                <div class="icon-box">2</div>
                <h3>Compare Quotations</h3>
                <p class="muted">Review structured proposals, timelines, and verified portfolios side by side to shortlist talent.</p>
            </div>
            <div class="card">
                <div class="icon-box">3</div>
                <h3>Protected Messaging</h3>
                <p class="muted">Once a creator sends the first message, both sides unlock mobile numbers inside that thread only.</p>
            </div>
        </div>

        <div id="panel-creators" class="grid-3 tab-panel" data-tab-panel="workflow">
            <div class="card">
                <div class="icon-box">1</div>
                <h3>Annual Slab &amp; KYC</h3>
                <p class="muted">Pick a ranking slab with offline payment approval and complete mandatory front/back ID verification.</p>
            </div>
            <div class="card">
                <div class="icon-box">2</div>
                <h3>Priority Lead Stages</h3>
                <p class="muted">Top 5 ranked paid creators get immediate lead access before Stage 2, Stage 3, and 24-hour free tiers.</p>
            </div>
            <div class="card">
                <div class="icon-box">3</div>
                <h3>Send First Message</h3>
                <p class="muted">Submit tailored quotations and initiate conversation when ready, keeping public contact info private.</p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ((int) ($features['is_visible'] ?? 1) === 1 && (!empty($features['title']) || !empty($features['body_html']))): ?>
<section class="section">
    <div class="container">
        <div class="card" style="padding:26px;">
            <span class="pill pill-indigo"><?= e((string) ($features['extra']['badge'] ?? 'Platform Highlights')) ?></span>
            <h2 style="margin:10px 0 8px;"><?= e((string) ($features['title'] ?? 'Engineered for high-trust collaboration')) ?></h2>
            <?php if (!empty($features['subtitle'])): ?>
                <p class="muted" style="margin:0 0 12px;"><?= e((string) $features['subtitle']) ?></p>
            <?php endif; ?>
            <?php if (!empty($features['body_html'])): ?>
                <div class="rich-content"><?= (string) $features['body_html'] ?></div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="pill pill-indigo">Featured Professionals</span>
                <h2>Creators by locality &amp; city</h2>
                <p>Live directory profiles showing independent locality and city metadata with creator-controlled privacy.</p>
            </div>
            <a href="<?= url('/creators') ?>" class="btn btn-outline">Open Directory</a>
        </div>

        <?php if ($featuredCreators === []): ?>
            <div class="empty-state">
                <h3 style="margin:0 0 8px;">No Creators Found Yet</h3>
                <p class="muted" style="margin:0 0 18px;">Be the first to join the COLLABZA creator community.</p>
                <a href="<?= url('/register/creator') ?>" class="btn btn-primary">Join COLLABZA</a>
            </div>
        <?php else: ?>
            <div class="grid-4">
                <?php foreach ($featuredCreators as $creator): ?>
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;">
                        <div>
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                                <div class="avatar-circle"><?= e($creator['initials']) ?></div>
                                <?php if (!empty($creator['verified'])): ?>
                                    <span class="pill pill-verified">KYC Verified</span>
                                <?php endif; ?>
                            </div>
                            <h3>
                                <a href="<?= url('/creators/' . rawurlencode((string) $creator['username'])) ?>" style="color:inherit;"><?= e($creator['name']) ?></a>
                            </h3>
                            <p class="muted" style="margin-bottom:10px;">
                                <?= e($creator['typeLabel']) ?><?= $creator['city'] !== '' ? ' &middot; ' . e(trim(($creator['locality'] !== '' ? $creator['locality'] . ', ' : '') . $creator['city'])) : '' ?>
                            </p>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                <span class="pill pill-indigo"><?= e($creator['localityRank']) ?></span>
                                <span class="pill pill-slate"><?= e($creator['cityRank']) ?></span>
                            </div>
                        </div>
                        <div style="padding-top:12px;border-top:1px solid var(--border-light);display:flex;justify-content:space-between;align-items:center;font-size:0.86rem;">
                            <span><?= $creator['startingPrice'] === 'On Request' ? 'Price: <strong>On Request</strong>' : 'From <strong>INR ' . e($creator['startingPrice']) . '</strong>' ?></span>
                            <span style="color:var(--text-muted);">&#9733; <?= e($creator['rating']) ?> (<?= (int) $creator['reviews'] ?>)</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-surface">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="pill pill-indigo">Annual Memberships</span>
                <h2>Transparent annual ranking slabs</h2>
                <p>Manual offline payment approval with admin-configured pricing across Country, State, City, and Area levels.</p>
            </div>
            <a href="<?= url('/pricing') ?>" class="btn btn-outline">Compare All Slabs</a>
        </div>

        <div class="grid-4">
            <?php foreach ($packages as $pkg): ?>
                <div class="card pricing-card <?= $pkg['featured'] ? 'featured' : '' ?>">
                    <div>
                        <span class="pill <?= $pkg['featured'] ? 'pill-indigo' : 'pill-slate' ?>"><?= e($pkg['slab']) ?></span>
                        <h3 style="margin-top:12px;"><?= e($pkg['name']) ?></h3>
                        <div class="price-amount">INR <?= e($pkg['price']) ?></div>
                        <div class="price-period">Per year &middot; <?= e($pkg['leadAccess']) ?></div>
                        <ul class="feature-list">
                            <?php foreach ($pkg['features'] as $feat): ?>
                                <li><?= e($feat) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <a href="<?= url('/pricing') ?>" class="btn <?= $pkg['featured'] ? 'btn-primary' : 'btn-outline' ?>" style="width:100%;">View Plan Details</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ((int) ($trust['is_visible'] ?? 1) === 1): ?>
<section class="section">
    <div class="container">
        <div class="cta-banner">
            <div>
                <span class="pill pill-indigo" style="background:rgba(40,103,232,0.22);color:#FFFFFF;border:1px solid rgba(255,255,255,0.18);"><?= e((string) ($trust['extra']['badge'] ?? 'Get Started')) ?></span>
                <h2 style="margin:10px 0 0;font-size:clamp(1.5rem,2.6vw,2rem);"><?= e((string) ($trust['title'] ?? 'Launch your next campaign or claim your locality rank.')) ?></h2>
                <p><?= e((string) ($trust['subtitle'] ?? 'Brands publish requirements for free. Verified creators win qualified leads without cold-calling spam.')) ?></p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:12px;">
                <a href="<?= url((string) ($trust['cta_url'] ?? '/register?role=brand')) ?>" class="btn btn-primary btn-lg"><?= e((string) ($trust['cta_text'] ?? 'Register Brand Free')) ?></a>
                <a href="<?= url((string) ($trust['extra']['secondary_cta_url'] ?? '/register?role=creator')) ?>" class="btn btn-outline btn-lg" style="background:rgba(255,255,255,0.08);color:#fff;border-color:rgba(255,255,255,0.24);"><?= e((string) ($trust['extra']['secondary_cta_text'] ?? 'Join as Creator')) ?></a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
