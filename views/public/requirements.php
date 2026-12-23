<?php
$rHero = $cms['hero'] ?? [];
$rIntro = $cms['intro'] ?? [];
?>
<section class="page-header">
    <div class="container">
        <span class="pill pill-amber"><?= e((string) ($rHero['extra']['badge'] ?? 'Staged Lead Marketplace')) ?></span>
        <h1><?= e((string) ($rHero['title'] ?? 'Active Brand Requirements')) ?></h1>
        <p><?= e((string) ($rHero['subtitle'] ?? 'Requirements are distributed in configurable stages: Top 5 paid members receive immediate access, followed by Positions 6–10, remaining paid members, and free members after 24 hours.')) ?></p>
        <?php if (!empty($rIntro['title']) && (int) ($rIntro['is_visible'] ?? 1) === 1): ?>
            <p class="muted" style="font-size:0.88rem;margin-top:8px;"><strong><?= e((string) $rIntro['title']) ?>:</strong> <?= e((string) ($rIntro['subtitle'] ?? '')) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($requirements === []): ?>
            <div class="empty-state">
                <h2 style="margin:0 0 10px;font-size:1.5rem;">No Active Brand Requirements Yet</h2>
                <p class="muted" style="margin:0 auto 20px;max-width:480px;">Brands register for free and publish creative requirements verified by our moderation team.</p>
                <a href="<?= url('/register/brand') ?>" class="btn btn-primary btn-lg">Post a Requirement Free</a>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($requirements as $req): ?>
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:16px;">
                        <div>
                            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
                                <span class="pill pill-indigo"><?= e($req['categoryLabel']) ?></span>
                                <span class="pill pill-amber"><?= e($req['stageLabel']) ?></span>
                            </div>
                            <h3>
                                <?php if (!empty($req['slug'])): ?>
                                    <a href="<?= url('/briefs/' . rawurlencode((string) $req['slug'])) ?>" style="color:inherit;"><?= e($req['title']) ?></a>
                                <?php else: ?>
                                    <?= e($req['title']) ?>
                                <?php endif; ?>
                            </h3>
                            <?php if (!empty($req['excerpt'])): ?>
                                <p class="muted" style="margin:0 0 10px;font-size:0.88rem;line-height:1.5;"><?= e($req['excerpt']) ?></p>
                            <?php endif; ?>
                            <p class="muted" style="margin-bottom:12px;">
                                Posted by <strong><?= e($req['brand']) ?></strong> &middot; <?= e(trim(($req['locality'] !== '' ? $req['locality'] . ', ' : '') . $req['city'])) ?>
                            </p>
                            <div style="font-size:0.88rem;color:var(--text-secondary);display:flex;flex-direction:column;gap:4px;">
                                <span>Budget: <strong><?= e($req['budget']) ?></strong></span>
                                <span>Creators Needed: <strong><?= (int) $req['creatorsNeeded'] ?></strong> &middot; Deadline: <strong><?= e($req['deadline']) ?></strong></span>
                            </div>
                        </div>

                        <div style="padding-top:12px;border-top:1px solid var(--border-light);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <?php if (!empty($req['slug'])): ?>
                                    <a href="<?= url('/briefs/' . rawurlencode((string) $req['slug'])) ?>" class="btn btn-sm btn-outline">View Brief</a>
                                    <?php
                                    $shareUrl = '/briefs/' . rawurlencode((string) $req['slug']);
                                    $shareTitle = $req['title'] . ' — COLLABZA Brief';
                                    $shareText = 'Brand brief on COLLABZA: ' . $req['title'];
                                    $shareLabel = 'Share';
                                    $shareClass = 'btn btn-secondary btn-sm';
                                    require dirname(__DIR__) . '/partials/share_button.php';
                                    ?>
                                <?php endif; ?>
                            </div>
                            <a href="<?= url('/register/creator') ?>" class="btn btn-sm btn-primary">Submit Quotation</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
