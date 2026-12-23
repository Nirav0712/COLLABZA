<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo">COLLABZA Editorial</span>
        <h1>Blog, Insights &amp; Platform Guides</h1>
        <p>Stories, campaign playbooks, creator ranking strategies, and platform updates for brands, creators, and agencies.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form action="<?= url('/blog') ?>" method="GET" class="filter-bar" style="margin-bottom:24px;">
            <input type="text" name="q" class="form-control" placeholder="Search articles, topics, or tags..." value="<?= e((string) ($filters['q'] ?? '')) ?>">
            <select name="category" class="form-control">
                <option value="">All Blog Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e((string) $cat['slug']) ?>" <?= ($filters['category'] ?? '') === $cat['slug'] ? 'selected' : '' ?>><?= e((string) $cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filter Posts</button>
            <?php if (!empty($filters['q']) || !empty($filters['category']) || !empty($filters['tag'])): ?>
                <a href="<?= url('/blog') ?>" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </form>

        <?php if (!empty($featured)): ?>
            <div style="margin-bottom:32px;">
                <h2 style="margin:0 0 14px;font-size:1.25rem;">Featured Articles</h2>
                <div class="grid-3">
                    <?php foreach ($featured as $fp): ?>
                        <article class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:12px;">
                            <div>
                                <?php if (!empty($fp['featured_image'])): ?>
                                    <a href="<?= url('/blog/' . rawurlencode((string) $fp['slug'])) ?>" style="display:block;margin-bottom:12px;">
                                        <img src="<?= e((string) $fp['featured_image']) ?>" alt="<?= e((string) ($fp['image_alt'] ?: $fp['title'])) ?>" style="width:100%;height:170px;object-fit:cover;border-radius:10px;">
                                    </a>
                                <?php endif; ?>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
                                    <span class="pill pill-indigo">Featured</span>
                                    <?php if (!empty($fp['category_name'])): ?>
                                        <span class="pill pill-slate"><?= e((string) $fp['category_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3 style="margin:0 0 8px;font-size:1.08rem;">
                                    <a href="<?= url('/blog/' . rawurlencode((string) $fp['slug'])) ?>" style="color:inherit;"><?= e((string) $fp['title']) ?></a>
                                </h3>
                                <?php if (!empty($fp['excerpt'])): ?>
                                    <p class="muted" style="margin:0;font-size:0.9rem;"><?= e((string) $fp['excerpt']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.82rem;padding-top:10px;border-top:1px solid var(--border-light);">
                                <span class="muted"><?= e((string) $fp['author_name']) ?></span>
                                <a href="<?= url('/blog/' . rawurlencode((string) $fp['slug'])) ?>" style="color:var(--brand-primary);font-weight:700;">Read Article &rarr;</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($posts)): ?>
            <div class="empty-state">
                <h2 style="margin:0 0 8px;font-size:1.35rem;">No Published Articles Yet</h2>
                <p class="muted" style="margin:0 auto 16px;max-width:460px;">Check back soon for COLLABZA campaign playbooks, platform announcements, and creator growth guides.</p>
                <a href="<?= url('/creators') ?>" class="btn btn-primary btn-sm">Explore Creators</a>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($posts as $post): ?>
                    <article class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:12px;">
                        <div>
                            <?php if (!empty($post['featured_image'])): ?>
                                <a href="<?= url('/blog/' . rawurlencode((string) $post['slug'])) ?>" style="display:block;margin-bottom:12px;">
                                    <img src="<?= e((string) $post['featured_image']) ?>" alt="<?= e((string) ($post['image_alt'] ?: $post['title'])) ?>" style="width:100%;height:170px;object-fit:cover;border-radius:10px;">
                                </a>
                            <?php endif; ?>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
                                <?php if (!empty($post['category_name'])): ?>
                                    <span class="pill pill-slate"><?= e((string) $post['category_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($post['published_at'])): ?>
                                    <span class="muted" style="font-size:0.78rem;"><?= e(date('M j, Y', strtotime((string) $post['published_at']) ?: time())) ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 style="margin:0 0 8px;font-size:1.06rem;">
                                <a href="<?= url('/blog/' . rawurlencode((string) $post['slug'])) ?>" style="color:inherit;"><?= e((string) $post['title']) ?></a>
                            </h3>
                            <?php if (!empty($post['excerpt'])): ?>
                                <p class="muted" style="margin:0;font-size:0.89rem;"><?= e((string) $post['excerpt']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.82rem;padding-top:10px;border-top:1px solid var(--border-light);">
                            <span class="muted"><?= e((string) $post['author_name']) ?></span>
                            <a href="<?= url('/blog/' . rawurlencode((string) $post['slug'])) ?>" style="color:var(--brand-primary);font-weight:700;">Read &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (($pages ?? 1) > 1): ?>
                <div style="display:flex;gap:8px;justify-content:center;margin-top:28px;flex-wrap:wrap;">
                    <?php for ($p = 1; $p <= (int) $pages; $p++): ?>
                        <?php
                        $qParts = array_filter([
                            'q' => $filters['q'] ?? '',
                            'category' => $filters['category'] ?? '',
                            'tag' => $filters['tag'] ?? '',
                            'page' => $p,
                        ], static fn ($v): bool => $v !== '' && $v !== null);
                        ?>
                        <a href="<?= url('/blog?' . http_build_query($qParts)) ?>" class="btn btn-sm <?= $p === (int) $page ? 'btn-primary' : 'btn-outline' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
