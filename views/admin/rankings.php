<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Location &amp; Category Scopes</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Creator Rankings &amp; Overrides</h1>
            <p class="muted" style="margin:0;">Inspect active Country/State/City/Locality rankings, trigger recalculations, or apply audited manual overrides.</p>
        </div>
        <a href="<?= url('/admin/ranking-tiers') ?>" class="btn btn-outline btn-sm">Configure Tiers &amp; Weights</a>
    </div>

    <div class="kpi-grid" style="margin-top:18px;">
        <?php foreach ($tierCounts as $tc): ?>
            <div class="kpi-card">
                <span class="pill pill-slate"><?= e((string) $tc['name']) ?></span>
                <div class="kpi-val"><?= (int) $tc['creator_count'] ?></div>
                <div class="muted" style="font-size:0.82rem;"><?= (int) $tc['slot_count'] ?> scope slot(s)</div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Recalculate Rankings</h2>
        <form action="<?= url('/admin/rankings/recalculate') ?>" method="POST" class="form-grid" data-submit-loading>
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="recalcScope">Scope</label>
                <select id="recalcScope" name="scope" class="form-control">
                    <option value="all">Entire Platform</option>
                    <option value="creator">Single Creator</option>
                    <option value="category">Single Category</option>
                    <option value="location">Single Location / Level</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="recalcUser">Creator (if Creator scope)</label>
                <select id="recalcUser" name="user_id" class="form-control">
                    <option value="">-- Optional --</option>
                    <?php foreach ($creators as $cr): ?>
                        <option value="<?= (int) $cr['id'] ?>"><?= e((string) ($cr['display_name'] ?: $cr['email'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="recalcCat">Category (if Category scope)</label>
                <select id="recalcCat" name="category_id" class="form-control">
                    <option value="">-- Optional --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= e((string) $cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="recalcLoc">Location (if Location scope)</label>
                <select id="recalcLoc" name="location_id" class="form-control">
                    <option value="">-- Optional --</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= (int) $loc['id'] ?>"><?= e(ucfirst((string) $loc['type']) . ': ' . (string) $loc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full">
                <button type="submit" class="btn btn-primary" data-loading-text="Recalculating...">Run Ranking Recalculation</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Manual Rank Override</h2>
        <p class="muted" style="font-size:0.84rem;margin:0 0 12px;">Overrides require a reason and never bypass KYC or active membership eligibility for paid slots (1–20).</p>
        <form action="<?= url('/admin/rankings/override') ?>" method="POST" class="form-grid" data-submit-loading>
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="ovCreator">Creator <span class="req">*</span></label>
                <select id="ovCreator" name="user_id" class="form-control" required>
                    <option value="">Select Creator</option>
                    <?php foreach ($creators as $cr): ?>
                        <option value="<?= (int) $cr['id'] ?>"><?= e((string) ($cr['display_name'] ?: $cr['email'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ovLoc">Location <span class="req">*</span></label>
                <select id="ovLoc" name="location_id" class="form-control" required>
                    <option value="">Select Location</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= (int) $loc['id'] ?>"><?= e(ucfirst((string) $loc['type']) . ': ' . (string) $loc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ovType">Level <span class="req">*</span></label>
                <select id="ovType" name="location_type" class="form-control" required>
                    <option value="locality">Locality</option>
                    <option value="city" selected>City</option>
                    <option value="state">State</option>
                    <option value="country">Country</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ovCat">Category</label>
                <select id="ovCat" name="category_id" class="form-control">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= e((string) $cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ovRank">Target Rank # <span class="req">*</span></label>
                <input id="ovRank" type="number" min="1" name="target_rank" class="form-control" value="1" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ovReason">Mandatory Reason <span class="req">*</span></label>
                <input id="ovReason" type="text" name="reason" class="form-control" placeholder="Featured campaign spotlight" required>
            </div>
            <div class="form-group full">
                <button type="submit" class="btn btn-outline">Apply Manual Override</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.15rem;">Active Ranked Creators (<?= count($rankings) ?>)</h2>
    <form action="<?= url('/admin/rankings') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
        <input type="text" name="search" class="form-control" style="max-width:200px;" placeholder="Search creator..." value="<?= e((string) ($filters['search'] ?? '')) ?>">
        <select name="tier_id" class="form-control" style="max-width:170px;">
            <option value="">All Tiers</option>
            <?php foreach ($tiers as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= (string) ($filters['tier_id'] ?? '') === (string) $t['id'] ? 'selected' : '' ?>><?= e((string) $t['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="location_type" class="form-control" style="max-width:140px;">
            <option value="">All Levels</option>
            <?php foreach (['country', 'state', 'city', 'locality'] as $lt): ?>
                <option value="<?= e($lt) ?>" <?= ($filters['location_type'] ?? '') === $lt ? 'selected' : '' ?>><?= e(ucfirst($lt)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category_id" class="form-control" style="max-width:180px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>><?= e((string) $cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="membership_status" class="form-control" style="max-width:130px;">
            <option value="">Paid &amp; Free</option>
            <option value="paid" <?= ($filters['membership_status'] ?? '') === 'paid' ? 'selected' : '' ?>>Paid Active</option>
            <option value="free" <?= ($filters['membership_status'] ?? '') === 'free' ? 'selected' : '' ?>>Free General</option>
        </select>
        <select name="kyc_status" class="form-control" style="max-width:130px;">
            <option value="">Any KYC</option>
            <option value="verified" <?= ($filters['kyc_status'] ?? '') === 'verified' ? 'selected' : '' ?>>KYC Approved</option>
            <option value="unverified" <?= ($filters['kyc_status'] ?? '') === 'unverified' ? 'selected' : '' ?>>Unverified</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>

    <?php if ($rankings === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No active ranking allocations match your filters. Run a recalculation above.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Creator</th>
                        <th>Scope (Level / Location / Category)</th>
                        <th>Tier &amp; Score</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rankings as $r): ?>
                        <tr>
                            <td>
                                <strong>#<?= (int) $r['rank_position'] ?></strong>
                                <?php if (!empty($r['previous_rank'])): ?>
                                    <div class="muted" style="font-size:0.75rem;">Prev: #<?= (int) $r['previous_rank'] ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e((string) ($r['display_name'] ?: $r['full_name'])) ?></strong>
                                <div class="muted" style="font-size:0.78rem;"><?= e((string) $r['email']) ?></div>
                            </td>
                            <td>
                                <span class="pill pill-slate"><?= e(ucfirst((string) $r['location_type'])) ?></span>
                                <strong><?= e((string) $r['location_name']) ?></strong>
                                <div class="muted" style="font-size:0.78rem;"><?= e((string) ($r['category_name'] ?? 'All Categories')) ?></div>
                            </td>
                            <td>
                                <div><?= e((string) ($r['tier_name'] ?? $r['slab'])) ?></div>
                                <div class="muted" style="font-size:0.78rem;">Score: <?= e(number_format((float) $r['ranking_score'], 2)) ?></div>
                            </td>
                            <td>
                                <?php if ((int) $r['is_manual_override'] === 1): ?>
                                    <span class="pill pill-amber">Override</span>
                                <?php elseif ($r['membership_id'] !== null): ?>
                                    <span class="pill pill-verified">Paid</span>
                                <?php else: ?>
                                    <span class="pill pill-slate">Free</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int) $r['is_manual_override'] === 1): ?>
                                    <form action="<?= url('/admin/rankings/' . (int) $r['id'] . '/reset') ?>" method="POST" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm">Reset Override</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted" style="font-size:0.8rem;">Auto</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;">Recent Ranking History (<?= count($history) ?>)</h2>
    <?php if ($history === []): ?>
        <p class="muted" style="margin:0;">No ranking changes recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Creator</th>
                        <th>Scope</th>
                        <th>Transition</th>
                        <th>Type &amp; Reason</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $hr): ?>
                        <tr>
                            <td><?= e((string) $hr['created_at']) ?></td>
                            <td><?= e((string) ($hr['display_name'] ?: $hr['email'])) ?></td>
                            <td><?= e(ucfirst((string) $hr['location_type']) . ': ' . (string) $hr['location_name']) ?> (<?= e((string) ($hr['category_name'] ?? 'All')) ?>)</td>
                            <td><?= $hr['previous_rank'] !== null ? '#' . (int) $hr['previous_rank'] : '—' ?> &rarr; <strong><?= $hr['new_rank'] !== null ? '#' . (int) $hr['new_rank'] : 'Removed' ?></strong></td>
                            <td><span class="pill pill-slate"><?= e((string) $hr['change_type']) ?></span> <?= e((string) ($hr['reason'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
