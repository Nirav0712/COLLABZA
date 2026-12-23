<?php
$tags = array_values(array_filter(array_map('trim', explode(',', (string) ($post['tags_csv'] ?? '')))));
$shareUrl = rawurlencode((string) ($articleUrl ?? ''));
$shareTitle = rawurlencode((string) ($post['title'] ?? 'COLLABZA Article'));
?>
<section class="page-header">
    <div class="container" style="max-width:920px;">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
            <a href="<?= url('/blog') ?>" class="pill pill-slate">&larr; All Articles</a>
            <?php if (!empty($post['category_name'])): ?>
                <a href="<?= url('/blog?category=' . rawurlencode((string) $post['category_slug'])) ?>" class="pill pill-indigo"><?= e((string) $post['category_name']) ?></a>
            <?php endif; ?>
            <?php if (!empty($post['published_at'])): ?>
                <span class="pill pill-slate"><?= e(date('M j, Y', strtotime((string) $post['published_at']) ?: time())) ?></span>
            <?php endif; ?>
        </div>
        <h1><?= e((string) $post['title']) ?></h1>
        <p style="margin-bottom:0;">By <strong><?= e((string) $post['author_name']) ?></strong></p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:920px;">
        <article class="card">
            <?php if (!empty($post['featured_image'])): ?>
                <img src="<?= e((string) $post['featured_image']) ?>" alt="<?= e((string) ($post['image_alt'] ?: $post['title'])) ?>" style="width:100%;max-height:420px;object-fit:cover;border-radius:12px;margin-bottom:20px;">
            <?php endif; ?>

            <div class="rich-content">
                <?= (string) ($post['content_html'] ?? '') ?>
            </div>

            <?php if ($tags !== []): ?>
                <div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--border-light);display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <span class="muted" style="font-size:0.84rem;font-weight:600;">Tags:</span>
                    <?php foreach ($tags as $tag): ?>
                        <a href="<?= url('/blog?tag=' . rawurlencode($tag)) ?>" class="pill pill-slate"><?= e($tag) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border-light);display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center;">
                <span class="muted" style="font-size:0.86rem;font-weight:600;">Share this article</span>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">LinkedIn</a>
                    <a href="https://x.com/intent/tweet?url=<?= $shareUrl ?>&amp;text=<?= $shareTitle ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">X</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Facebook</a>
                    <a href="https://wa.me/?text=<?= $shareTitle . '%20' . $shareUrl ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">WhatsApp</a>
                </div>
            </div>
        </article>

        <?php if (!empty($related)): ?>
            <div style="margin-top:32px;">
                <h2 style="margin:0 0 14px;font-size:1.25rem;">Related Articles</h2>
                <div class="grid-3">
                    <?php foreach ($related as $rel): ?>
                        <div class="card">
                            <h3 style="margin:0 0 8px;font-size:1rem;">
                                <a href="<?= url('/blog/' . rawurlencode((string) $rel['slug'])) ?>" style="color:inherit;"><?= e((string) $rel['title']) ?></a>
                            </h3>
                            <?php if (!empty($rel['excerpt'])): ?>
                                <p class="muted" style="margin:0 0 10px;font-size:0.86rem;"><?= e((string) $rel['excerpt']) ?></p>
                            <?php endif; ?>
                            <a href="<?= url('/blog/' . rawurlencode((string) $rel['slug'])) ?>" style="font-size:0.84rem;color:var(--brand-primary);font-weight:700;">Read &rarr;</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
