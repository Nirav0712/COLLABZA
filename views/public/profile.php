<?php
use App\Models\PortfolioModel;
use App\Services\LinkValidatorService;
use App\Services\PortfolioConfigService;
use App\Services\SocialIconService;

$name = (string) ($profile['display_name'] ?? 'COLLABZA Member');
$initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'CZ', 0, 2));
$locationParts = array_filter([
    $profile['locality_name'] ?? '',
    $profile['city_name'] ?? '',
    $profile['state_name'] ?? '',
]);
$featuredItems = array_values(array_filter($portfolioItems, static fn (array $it): bool => ((int) ($it['is_featured'] ?? 0)) === 1));
?>
<section class="section" style="padding-top:28px;">
    <div class="container">
        <div class="profile-hero-card">
            <div class="profile-cover">
                <?php if (!empty($profile['cover_path'])): ?>
                    <img src="<?= e((string) $profile['cover_path']) ?>" alt="<?= e($name) ?> Cover">
                <?php endif; ?>
            </div>

            <div class="profile-identity-bar">
                <div style="display:flex;align-items:flex-start;gap:18px;flex-wrap:wrap;min-width:0;">
                    <?php if (!empty($profile['avatar_path'])): ?>
                        <img src="<?= e((string) $profile['avatar_path']) ?>" alt="<?= e($name) ?>" class="profile-avatar-xl">
                    <?php else: ?>
                        <div class="profile-avatar-xl"><?= e($initials) ?></div>
                    <?php endif; ?>

                    <div style="min-width:0;">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <h1 style="margin:0;font-size:clamp(1.45rem,2.5vw,2rem);font-weight:800;"><?= e($name) ?></h1>
                            <?php if ((int) ($profile['is_verified'] ?? 0) === 1): ?>
                                <span class="pill pill-verified">KYC Verified</span>
                            <?php endif; ?>
                            <span class="pill pill-indigo"><?= e(ucwords(str_replace('_', ' ', (string) ($profile['account_type'] ?? $expectedRole)))) ?></span>
                        </div>
                        <?php if ($perm['can_view_about'] && !empty($profile['tagline'])): ?>
                            <p style="margin:6px 0 4px;color:var(--text-secondary);font-size:1rem;font-weight:500;"><?= e((string) $profile['tagline']) ?></p>
                        <?php endif; ?>
                        <div style="font-size:0.88rem;color:var(--text-muted);display:flex;flex-wrap:wrap;gap:12px;">
                            <span>@<?= e((string) $profile['username']) ?></span>
                            <?php if ($locationParts !== []): ?>
                                <span><?= e(implode(', ', $locationParts)) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($profile['starting_price'])): ?>
                                <span>Starting from <strong style="color:var(--text-primary);">INR <?= e(number_format((float) $profile['starting_price'])) ?></strong></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <span class="pill pill-slate"><?= (int) ($followCounts['followers'] ?? 0) ?> Followers</span>
                    <?php if (($profile['privacy_level'] ?? 'public') !== 'hidden'): ?>
                        <?php
                        $shareUrl = ($expectedRole === 'brand' ? '/brands/' : '/creators/') . rawurlencode((string) $profile['username']);
                        $shareTitle = $name . ' on COLLABZA';
                        $shareText = 'Explore ' . $name . ' on COLLABZA';
                        $shareLabel = 'Share Profile';
                        $shareClass = 'btn btn-outline btn-sm';
                        require dirname(__DIR__) . '/partials/share_button.php';
                        ?>
                    <?php endif; ?>
                    <?php if ($perm['is_owner']): ?>
                        <a href="<?= url($expectedRole === 'brand' ? '/brand/profile' : '/creator/profile') ?>" class="btn btn-primary btn-sm">Edit Profile</a>
                        <a href="<?= url($expectedRole === 'brand' ? '/brand/privacy' : '/creator/privacy') ?>" class="btn btn-outline btn-sm">Privacy Settings</a>
                    <?php elseif (!empty($isLoggedIn)): ?>
                        <?php $fs = (string) ($followStatus ?? 'none'); ?>
                        <?php if ($fs === 'accepted'): ?>
                            <form action="<?= url('/unfollow/' . (int) $profile['user_id']) ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Following</button>
                            </form>
                        <?php elseif ($fs === 'pending'): ?>
                            <form action="<?= url('/unfollow/' . (int) $profile['user_id']) ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Requested (Cancel)</button>
                            </form>
                        <?php else: ?>
                            <form action="<?= url('/follow/' . (int) $profile['user_id']) ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?><button type="submit" class="btn btn-primary btn-sm">Follow</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?= url('/login') ?>" class="btn btn-primary btn-sm">Sign In to Follow</a>
                        <a href="<?= url('/register?role=' . ($expectedRole === 'brand' ? 'creator' : 'brand')) ?>" class="btn btn-outline btn-sm">Collaborate</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="profile-layout">
            <div style="display:flex;flex-direction:column;gap:24px;min-width:0;">
                <div class="card">
                    <h2 style="margin:0 0 12px;font-size:1.15rem;">About &amp; Specialties</h2>
                    <?php if ($perm['can_view_about']): ?>
                        <?php if (!empty($profile['bio'])): ?>
                            <p style="margin:0 0 16px;color:var(--text-secondary);white-space:pre-line;"><?= e((string) $profile['bio']) ?></p>
                        <?php else: ?>
                            <p class="muted" style="margin:0 0 16px;">No biography added yet.</p>
                        <?php endif; ?>

                        <?php $tree = $serviceTree ?? []; ?>
                        <?php if ($tree !== []): ?>
                            <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:14px;">
                                <?php foreach ($tree as $grp): ?>
                                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                        <span class="pill <?= !empty($grp['is_primary']) ? 'pill-indigo' : 'pill-slate' ?>" style="font-weight:700;">
                                            <?= e((string) $grp['name']) ?>
                                        </span>
                                        <?php foreach ($grp['subcategories'] ?? [] as $sub): ?>
                                            <span class="pill pill-slate" style="font-size:0.74rem;"><?= e((string) $sub['name']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="tag-list" style="margin-bottom:14px;">
                                <?php if (!empty($profile['category_name'])): ?>
                                    <span class="pill pill-indigo"><?= e((string) $profile['category_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($profile['subcategory_name'])): ?>
                                    <span class="pill pill-slate"><?= e((string) $profile['subcategory_name']) ?></span>
                                <?php endif; ?>
                                <?php foreach ($additionalCategories as $addCat): ?>
                                    <span class="pill pill-slate"><?= e((string) $addCat['name']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($profile['skills']) || !empty($profile['services_offered']) || !empty($profile['languages']) || !empty($profile['experience'])): ?>
                            <div class="kv-list">
                                <?php if (!empty($profile['skills'])): ?>
                                    <div class="kv-item">
                                        <span>Skills</span>
                                        <strong><?= e((string) $profile['skills']) ?></strong>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($profile['services_offered'])): ?>
                                    <div class="kv-item">
                                        <span>Services Offered</span>
                                        <strong><?= e((string) $profile['services_offered']) ?></strong>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($profile['languages'])): ?>
                                    <div class="kv-item">
                                        <span>Languages</span>
                                        <strong><?= e((string) $profile['languages']) ?></strong>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($profile['experience'])): ?>
                                    <div class="kv-item">
                                        <span>Experience</span>
                                        <strong><?= e((string) $profile['experience']) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding:24px;">
                            <p class="muted" style="margin:0;">This section is restricted by the owner's privacy settings.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($featuredItems !== [] && $perm['can_view_portfolio']): ?>
                    <div class="card">
                        <span class="pill pill-amber">Featured Work</span>
                        <h2 style="margin:10px 0 16px;font-size:1.15rem;">Featured Portfolio</h2>
                        <div class="portfolio-grid">
                            <?php foreach ($featuredItems as $item): ?>
                                <?php
                                $embedUrl = LinkValidatorService::videoEmbedUrl($item['video_url'] ?? null);
                                $workLabel = PortfolioModel::WORK_CATEGORIES[$item['work_category']] ?? 'Creative Work';
                                ?>
                                <div class="portfolio-card">
                                    <div class="portfolio-media">
                                        <?php if (!empty($item['image_path'])): ?>
                                            <img src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['title']) ?>">
                                        <?php elseif ($embedUrl !== null): ?>
                                            <span class="pill pill-indigo">Video Preview</span>
                                        <?php else: ?>
                                            <span class="pill pill-slate">Project Link</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="portfolio-body">
                                        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                            <span class="pill pill-slate"><?= e($workLabel) ?></span>
                                            <?php if (!empty($item['category_name'])): ?>
                                                <span class="pill pill-indigo"><?= e((string) $item['category_name']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <h3 style="margin:0;font-size:1rem;"><?= e((string) $item['title']) ?></h3>
                                        <?php if (!empty($item['description'])): ?>
                                            <p class="muted" style="font-size:0.86rem;margin:0;"><?= e((string) $item['description']) ?></p>
                                        <?php endif; ?>
                                        <?php $pubMeta = PortfolioConfigService::formatItemMetadata($item, $portfolioConfigsMap ?? []); ?>
                                        <?php if ($pubMeta !== []): ?>
                                            <div style="font-size:0.78rem;color:var(--text-secondary);display:flex;flex-direction:column;gap:3px;">
                                                <?php foreach ($pubMeta as $pm): ?>
                                                    <div><span class="muted"><?= e($pm['label']) ?>:</span> <strong><?= e($pm['value']) ?></strong></div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;">
                                            <?php if (!empty($item['image_path']) || $embedUrl !== null): ?>
                                                <button type="button" class="btn btn-outline btn-sm" data-lightbox-open data-title="<?= e((string) $item['title']) ?>" data-type="<?= $embedUrl !== null ? 'video' : 'image' ?>" data-src="<?= e($embedUrl ?? (string) ($item['image_path'] ?? '')) ?>" data-desc="<?= e((string) ($item['description'] ?? '')) ?>" data-ext-url="<?= e((string) ($item['project_url'] ?? '')) ?>">Preview</button>
                                            <?php endif; ?>
                                            <?php if (!empty($item['project_url'])): ?>
                                                <a href="<?= e((string) $item['project_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">Open Link</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <h2 style="margin:0 0 16px;font-size:1.15rem;">Portfolio Gallery</h2>
                    <?php if (!$perm['can_view_portfolio']): ?>
                        <div class="empty-state" style="padding:24px;">
                            <p class="muted" style="margin:0;">Portfolio items are restricted by the owner's privacy settings.</p>
                        </div>
                    <?php elseif ($portfolioItems === []): ?>
                        <div class="empty-state" style="padding:28px;">
                            <p class="muted" style="margin:0;">No published portfolio items yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="portfolio-grid">
                            <?php foreach ($portfolioItems as $item): ?>
                                <?php
                                $embedUrl = LinkValidatorService::videoEmbedUrl($item['video_url'] ?? null);
                                $workLabel = PortfolioModel::WORK_CATEGORIES[$item['work_category']] ?? 'Creative Work';
                                ?>
                                <div class="portfolio-card">
                                    <div class="portfolio-media">
                                        <?php if (!empty($item['image_path'])): ?>
                                            <img src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['title']) ?>">
                                        <?php elseif ($embedUrl !== null): ?>
                                            <span class="pill pill-indigo">Video Preview</span>
                                        <?php else: ?>
                                            <span class="pill pill-slate">Project Link</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="portfolio-body">
                                        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                            <span class="pill pill-slate"><?= e($workLabel) ?></span>
                                            <?php if (!empty($item['category_name'])): ?>
                                                <span class="pill pill-indigo"><?= e((string) $item['category_name']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <h3 style="margin:0;font-size:1rem;"><?= e((string) $item['title']) ?></h3>
                                        <?php if (!empty($item['description'])): ?>
                                            <p class="muted" style="font-size:0.86rem;margin:0;"><?= e((string) $item['description']) ?></p>
                                        <?php endif; ?>
                                        <?php $pubMeta = PortfolioConfigService::formatItemMetadata($item, $portfolioConfigsMap ?? []); ?>
                                        <?php if ($pubMeta !== []): ?>
                                            <div style="font-size:0.78rem;color:var(--text-secondary);display:flex;flex-direction:column;gap:3px;">
                                                <?php foreach ($pubMeta as $pm): ?>
                                                    <div><span class="muted"><?= e($pm['label']) ?>:</span> <strong><?= e($pm['value']) ?></strong></div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;">
                                            <?php if (!empty($item['image_path']) || $embedUrl !== null): ?>
                                                <button type="button" class="btn btn-outline btn-sm" data-lightbox-open data-title="<?= e((string) $item['title']) ?>" data-type="<?= $embedUrl !== null ? 'video' : 'image' ?>" data-src="<?= e($embedUrl ?? (string) ($item['image_path'] ?? '')) ?>" data-desc="<?= e((string) ($item['description'] ?? '')) ?>" data-ext-url="<?= e((string) ($item['project_url'] ?? '')) ?>">Preview</button>
                                            <?php endif; ?>
                                            <?php if (!empty($item['project_url'])): ?>
                                                <a href="<?= e((string) $item['project_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">Open Link</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <?php
                    $rvData = $reviewsData ?? ['items' => [], 'total' => 0, 'average' => 0, 'distribution' => []];
                    ?>
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
                        <div>
                            <h2 style="margin:0;font-size:1.15rem;">Collaboration Reviews (<?= (int) ($rvData['total'] ?? 0) ?>)</h2>
                            <div class="muted" style="font-size:0.84rem;">Verified mutual reviews from completed COLLABZA collaborations</div>
                        </div>
                        <span class="pill pill-verified">★ <?= e(number_format((float) ($rvData['average'] ?? 0), 1)) ?> / 5.0</span>
                    </div>

                    <?php if (empty($rvData['items'])): ?>
                        <p class="muted" style="margin:0;">No published collaboration reviews yet.</p>
                    <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:12px;">
                            <?php foreach ($rvData['items'] as $rv): ?>
                                <div style="padding:14px;border:1px solid var(--border-light);border-radius:12px;background:var(--bg-page);">
                                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;">
                                        <strong><?= e((string) $rv['reviewer_name']) ?> <span class="pill pill-slate"><?= e(ucfirst((string) $rv['reviewer_role'])) ?></span></strong>
                                        <span class="pill pill-amber">★ <?= (int) $rv['rating'] ?>/5</span>
                                    </div>
                                    <?php if (!empty($rv['requirement_title'])): ?>
                                        <div class="muted" style="font-size:0.78rem;margin-top:2px;">Project: <?= e((string) $rv['requirement_title']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($rv['title'])): ?>
                                        <div style="font-weight:700;margin-top:6px;font-size:0.92rem;"><?= e((string) $rv['title']) ?></div>
                                    <?php endif; ?>
                                    <p style="margin:6px 0 0;font-size:0.9rem;color:var(--text-secondary);"><?= e((string) $rv['comment']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <aside style="display:flex;flex-direction:column;gap:20px;">
                <div class="card">
                    <h2 style="margin:0 0 14px;font-size:1.1rem;">Links &amp; Social Profiles</h2>
                    <?php
                    $safeProfileWebsite = !empty($profile['website_url'])
                        ? SocialIconService::safeHref((string) $profile['website_url'])
                        : null;
                    $renderableLinks = [];
                    foreach ($socialLinks as $linkItem) {
                        $href = SocialIconService::safeHref((string) ($linkItem['safe_url'] ?? $linkItem['url'] ?? ''));
                        if ($href !== null) {
                            $linkItem['_href'] = $href;
                            $renderableLinks[] = $linkItem;
                        }
                    }
                    ?>
                    <?php if (!$perm['can_view_social_links']): ?>
                        <p class="muted" style="margin:0;">Social links are restricted by privacy settings.</p>
                    <?php elseif ($renderableLinks === [] && $safeProfileWebsite === null): ?>
                        <p class="muted" style="margin:0;">No public links added yet.</p>
                    <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <?php if ($safeProfileWebsite !== null): ?>
                                <a href="<?= e($safeProfileWebsite) ?>" target="_blank" rel="noopener noreferrer" class="social-link-row" aria-label="Official Website (opens in a new tab)">
                                    <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                                        <?= SocialIconService::renderBadge('website', null, 'Official Website') ?>
                                        <span style="font-weight:600;font-size:0.9rem;">Official Website</span>
                                    </div>
                                    <span style="font-size:0.8rem;color:var(--brand-primary);font-weight:700;flex-shrink:0;">Visit &rarr;</span>
                                </a>
                            <?php endif; ?>
                            <?php foreach ($renderableLinks as $link): ?>
                                <?php
                                $plat = LinkValidatorService::normalizePlatformKey((string) ($link['platform'] ?? 'custom')) ?? 'custom';
                                $platLabel = LinkValidatorService::PLATFORMS[$plat]['label'] ?? ucfirst($plat);
                                $displayTitle = !empty($link['title']) ? (string) $link['title'] : $platLabel;
                                $customIcon = isset($link['custom_icon']) ? (string) $link['custom_icon'] : null;
                                ?>
                                <a href="<?= e((string) $link['_href']) ?>" target="_blank" rel="noopener noreferrer" class="social-link-row" aria-label="<?= e($displayTitle . ' — ' . $platLabel) ?> (opens in a new tab)">
                                    <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                                        <?= SocialIconService::renderBadge($plat, $customIcon, $platLabel) ?>
                                        <div style="min-width:0;">
                                            <span style="display:block;font-weight:600;font-size:0.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                <?= e($displayTitle) ?>
                                            </span>
                                            <?php if ($displayTitle !== $platLabel): ?>
                                                <span class="muted" style="display:block;font-size:0.75rem;line-height:1.2;"><?= e($platLabel) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span style="font-size:0.8rem;color:var(--brand-primary);font-weight:700;flex-shrink:0;">Open &rarr;</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2 style="margin:0 0 12px;font-size:1.1rem;">Contact Privacy</h2>
                    <?php if ($perm['can_view_email'] && !empty($profile['account_email'])): ?>
                        <div class="kv-item" style="margin-bottom:10px;">
                            <span>Email Address</span>
                            <strong><?= e((string) $profile['account_email']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($perm['can_view_mobile'] && !empty($profile['mobile_number'])): ?>
                        <div class="kv-item" style="margin-bottom:10px;">
                            <span>Mobile (Owner/Admin Only)</span>
                            <strong><?= e((string) $profile['mobile_number']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <p class="muted" style="margin:0;font-size:0.86rem;">
                        Direct mobile numbers are never exposed on public profiles. Mobile contact unlocks only inside an active collaboration thread after the creator initiates messaging.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</section>

<div id="portfolioLightboxModal" class="cz-modal" role="dialog" aria-modal="true" aria-labelledby="lightboxTitle">
    <div class="cz-modal-dialog">
        <div class="cz-modal-head">
            <h3 id="lightboxTitle" style="margin:0;font-size:1.05rem;">Preview</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-lightbox-close>Close</button>
        </div>
        <div id="lightboxBody" class="cz-modal-body"></div>
    </div>
</div>
