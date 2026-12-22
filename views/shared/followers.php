<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Network &amp; Privacy</span>
            <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;"><?= $mode === 'followers' ? 'Followers & Follow Requests' : 'Accounts You Follow' ?></h1>
            <p class="muted" style="margin:0;">Manage followers, pending follow approvals, and accounts you follow.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/followers') ?>" class="btn btn-sm <?= $mode === 'followers' ? 'btn-primary' : 'btn-outline' ?>">Followers (<?= (int) $counts['followers'] ?>)</a>
            <a href="<?= url('/following') ?>" class="btn btn-sm <?= $mode === 'following' ? 'btn-primary' : 'btn-outline' ?>">Following (<?= (int) $counts['following'] ?>)</a>
        </div>
    </div>
</div>

<?php if ($mode === 'followers' && !empty($pendingRequests)): ?>
<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.15rem;">Pending Follow Requests (<?= count($pendingRequests) ?>)</h2>
    <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($pendingRequests as $pr): ?>
            <div class="card" style="padding:14px;box-shadow:none;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                <div>
                    <strong><?= e((string) $pr['display_name']) ?></strong>
                    <span class="pill pill-slate"><?= e(ucfirst((string) $pr['role'])) ?></span>
                    <div class="muted" style="font-size:0.8rem;">@<?= e((string) $pr['username']) ?> · Requested <?= e((string) $pr['requested_at']) ?></div>
                </div>
                <div style="display:flex;gap:8px;">
                    <form action="<?= url('/follow-requests/' . (int) $pr['follow_id'] . '/accept') ?>" method="POST" style="margin:0;">
                        <?= csrf_field() ?><button type="submit" class="btn btn-primary btn-sm">Accept</button>
                    </form>
                    <form action="<?= url('/follow-requests/' . (int) $pr['follow_id'] . '/reject') ?>" method="POST" style="margin:0;">
                        <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Reject</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.15rem;"><?= $mode === 'followers' ? 'Approved Followers' : 'Following' ?> (<?= (int) $listData['total'] ?>)</h2>
    <?php if ($listData['items'] === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">No accounts in this list yet.</p></div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($listData['items'] as $row): ?>
                <?php $pubPrefix = (string) $row['role'] === 'brand' ? '/brands/' : '/creators/'; ?>
                <div class="card" style="padding:14px;box-shadow:none;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                    <div>
                        <a href="<?= url($pubPrefix . rawurlencode((string) $row['username'])) ?>" style="font-weight:700;color:var(--text-primary);"><?= e((string) $row['display_name']) ?></a>
                        <span class="pill pill-slate"><?= e(ucfirst((string) $row['role'])) ?></span>
                        <?php if ((int) ($row['is_verified'] ?? 0) === 1): ?><span class="pill pill-verified">Verified</span><?php endif; ?>
                        <div class="muted" style="font-size:0.8rem;">@<?= e((string) $row['username']) ?></div>
                    </div>
                    <?php if ($mode === 'followers'): ?>
                        <form action="<?= url('/followers/' . (int) $row['user_id'] . '/remove') ?>" method="POST" style="margin:0;">
                            <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Remove</button>
                        </form>
                    <?php else: ?>
                        <form action="<?= url('/unfollow/' . (int) $row['user_id']) ?>" method="POST" style="margin:0;">
                            <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Unfollow</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
