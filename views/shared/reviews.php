<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Completed Collaborations</span>
            <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">Mutual Reviews &amp; Ratings</h1>
            <p class="muted" style="margin:0;">Only participants of explicitly completed collaborations can submit mutual reviews.</p>
        </div>
        <span class="pill pill-verified">Your Avg: ★ <?= e(number_format((float) ($received['average'] ?? 0), 1)) ?> (<?= (int) ($received['total'] ?? 0) ?>)</span>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Eligible Completed Collaborations (<?= count($collaborations) ?>)</h2>
    <?php if ($collaborations === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No completed collaborations awaiting your review yet.</p></div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:16px;">
            <?php foreach ($collaborations as $cb): ?>
                <?php $otherName = (int) $cb['brand_id'] === (int) $userId ? (string) $cb['creator_name'] : (string) $cb['brand_name']; ?>
                <div class="card" style="padding:16px;box-shadow:none;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;margin-bottom:10px;">
                        <div>
                            <strong><?= e((string) $cb['requirement_title']) ?></strong>
                            <div class="muted" style="font-size:0.84rem;">Collaborator: <strong><?= e($otherName) ?></strong> · Completed: <?= e((string) ($cb['completed_at'] ?? '')) ?></div>
                        </div>
                        <?php if (!empty($cb['my_review_id'])): ?>
                            <span class="pill pill-verified">Review Submitted</span>
                        <?php else: ?>
                            <span class="pill pill-amber">Pending Your Review</span>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($cb['my_review_id'])): ?>
                        <form action="<?= url('/reviews/' . (int) $cb['quotation_id']) ?>" method="POST" class="form-grid" data-submit-loading>
                            <?= csrf_field() ?>
                            <div class="form-group">
                                <label class="form-label">Overall Rating (1–5)</label>
                                <select name="rating" class="form-control" required>
                                    <option value="5" selected>5 Stars — Excellent</option>
                                    <option value="4">4 Stars — Good</option>
                                    <option value="3">3 Stars — Average</option>
                                    <option value="2">2 Stars — Fair</option>
                                    <option value="1">1 Star — Poor</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Headline</label>
                                <input type="text" name="title" class="form-control" placeholder="Great collaboration experience">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Communication (1–5)</label>
                                <input type="number" min="1" max="5" name="communication_rating" class="form-control" value="5" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Professionalism (1–5)</label>
                                <input type="number" min="1" max="5" name="professionalism_rating" class="form-control" value="5" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Quality of Work (1–5)</label>
                                <input type="number" min="1" max="5" name="quality_rating" class="form-control" value="5" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Timeliness (1–5)</label>
                                <input type="number" min="1" max="5" name="timeliness_rating" class="form-control" value="5" required>
                            </div>
                            <div class="form-group full">
                                <label class="form-label">Written Feedback (min 10 chars) <span class="req">*</span></label>
                                <textarea name="comment" rows="2" class="form-control" placeholder="Share honest feedback about this collaboration..." required></textarea>
                            </div>
                            <div class="form-group full">
                                <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Publishing...">Submit Review</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Published Reviews Received (<?= (int) ($received['total'] ?? 0) ?>)</h2>
    <?php if (empty($received['items'])): ?>
        <p class="muted" style="margin:0;">No published reviews received yet.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($received['items'] as $rv): ?>
                <div style="padding:14px;border:1px solid var(--border-light);border-radius:12px;background:var(--bg-page);">
                    <div style="display:flex;justify-content:space-between;gap:8px;">
                        <strong><?= e((string) $rv['reviewer_name']) ?></strong>
                        <span class="pill pill-amber">★ <?= (int) $rv['rating'] ?>/5</span>
                    </div>
                    <p style="margin:6px 0 0;font-size:0.9rem;color:var(--text-secondary);"><?= e((string) $rv['comment']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
