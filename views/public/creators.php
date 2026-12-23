<?php
$cHero = $cms['hero'] ?? [];
$cIntro = $cms['intro'] ?? [];
?>
<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo"><?= e((string) ($cHero['extra']['badge'] ?? 'Creator & Agency Directory')) ?></span>
        <h1><?= e((string) ($cHero['title'] ?? 'Explore Verified Creative Professionals')) ?></h1>
        <p><?= e((string) ($cHero['subtitle'] ?? 'Search by specialty, city, or locality. Locality-level rankings take priority over city-level rankings when searching specific neighborhoods.')) ?></p>
        <?php if (!empty($cIntro['title']) && (int) ($cIntro['is_visible'] ?? 1) === 1): ?>
            <p class="muted" style="font-size:0.88rem;margin-top:8px;"><strong><?= e((string) $cIntro['title']) ?>:</strong> <?= e((string) ($cIntro['subtitle'] ?? '')) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($creators === []): ?>
            <div class="empty-state">
                <h2 style="margin:0 0 10px;font-size:1.5rem;">No Creators Found Yet</h2>
                <p class="muted" style="margin:0 auto 20px;max-width:460px;">Be the first to join the COLLABZA creator community.</p>
                <a href="<?= url('/register/creator') ?>" class="btn btn-primary btn-lg">Join COLLABZA</a>
            </div>
        <?php else: ?>
            <div class="filter-bar">
                <input id="filterQuery" type="text" class="form-control" placeholder="Search name or skill..." value="<?= e($initialQuery ?? '') ?>" data-live-filter>
                <select id="filterCategory" class="form-control" data-live-filter>
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['slug']) ?>" <?= ($initialCategory ?? '') === $cat['slug'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input id="filterCity" type="text" class="form-control" placeholder="City or Locality (e.g. Thaltej)" value="<?= e($initialCity ?? '') ?>" data-live-filter>
                <select id="filterType" class="form-control" data-live-filter>
                    <option value="">All Professional Types</option>
                    <option value="influencer">Influencer</option>
                    <option value="designer">Graphic Designer</option>
                    <option value="photographer">Photographer</option>
                    <option value="videographer">Videographer</option>
                    <option value="production_team">Production Team</option>
                    <option value="agency">Creative Agency</option>
                </select>
                <a href="<?= url('/creators') ?>" class="btn btn-outline">Reset Filters</a>
            </div>

            <div class="grid-3">
                <?php foreach ($creators as $creator): ?>
                    <?php
                    $searchText = strtolower($creator['name'] . ' ' . $creator['handle'] . ' ' . $creator['typeLabel'] . ' ' . $creator['locality'] . ' ' . $creator['city']);
                    $cityText = strtolower($creator['locality'] . ' ' . $creator['city'] . ' ' . $creator['state']);
                    ?>
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;" data-filter-card data-text="<?= e($searchText) ?>" data-category="<?= e($creator['category']) ?>" data-city="<?= e($cityText) ?>" data-type="<?= e($creator['type']) ?>">
                        <div>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;">
                                <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                                    <?php if (!empty($creator['avatar_path'])): ?>
                                        <img src="<?= e((string) $creator['avatar_path']) ?>" alt="<?= e($creator['name']) ?>" class="avatar-circle" style="object-fit:cover;">
                                    <?php else: ?>
                                        <div class="avatar-circle"><?= e($creator['initials']) ?></div>
                                    <?php endif; ?>
                                    <div style="min-width:0;">
                                        <h3 style="margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            <a href="<?= url('/creators/' . rawurlencode((string) $creator['username'])) ?>" style="color:inherit;"><?= e($creator['name']) ?></a>
                                        </h3>
                                        <div style="font-size:0.82rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($creator['handle']) ?> &middot; <?= e($creator['privacy']) ?></div>
                                    </div>
                                </div>
                                <?php if ($creator['verified']): ?>
                                    <span class="pill pill-verified" style="flex-shrink:0;">Verified</span>
                                <?php endif; ?>
                            </div>

                            <p class="muted" style="margin-bottom:12px;">
                                <?= e($creator['categoryLabel']) ?>
                                <?= !empty($creator['city']) ? ' · ' . e(trim(($creator['locality'] !== '' ? $creator['locality'] . ', ' : '') . $creator['city'])) : '' ?>
                            </p>

                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                <span class="pill pill-indigo"><?= e($creator['localityRank']) ?></span>
                                <span class="pill pill-slate"><?= e($creator['cityRank']) ?></span>
                            </div>
                        </div>

                        <div style="padding-top:12px;border-top:1px solid var(--border-light);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                            <span style="font-size:0.9rem;"><?= $creator['startingPrice'] === 'On Request' ? 'Price: <strong>On Request</strong>' : 'From <strong>INR ' . e($creator['startingPrice']) . '</strong>' ?></span>
                            <a href="<?= url('/creators/' . rawurlencode((string) $creator['username'])) ?>" class="btn btn-sm btn-primary">View Profile</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="filterEmptyNotice" class="empty-state" style="display:none;margin-top:20px;">
                <h3 style="margin:0 0 8px;">No Creators Found Yet</h3>
                <p class="muted" style="margin:0 0 16px;">No profiles match your current filter. Try clearing filters or join the COLLABZA creator community.</p>
                <a href="<?= url('/creators') ?>" class="btn btn-outline">Show All Creators</a>
            </div>
        <?php endif; ?>
    </div>
</section>
