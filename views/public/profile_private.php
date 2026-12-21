<section class="section">
    <div class="container" style="max-width:540px;">
        <div class="card" style="padding:36px 28px;text-align:center;">
            <span class="pill pill-amber"><?= ($visibility ?? 'private') === 'followers' ? 'Followers Only Profile' : 'Private Profile' ?></span>
            <h1 style="margin:14px 0 8px;font-size:1.65rem;font-weight:800;">This Profile Is Restricted</h1>
            <p class="muted" style="margin:0 0 22px;">
                <?php if (($visibility ?? 'private') === 'followers'): ?>
                    Only approved followers can view this profile's details, portfolio, and links.
                <?php else: ?>
                    This member has set their profile to Private. Only the account owner and authorized administrators can view it.
                <?php endif; ?>
            </p>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <?php if (!empty($isLoggedIn) && !empty($targetUserId)): ?>
                    <?php if (($followStatus ?? 'none') === 'pending'): ?>
                        <form action="<?= url('/unfollow/' . (int) $targetUserId) ?>" method="POST" style="margin:0;">
                            <?= csrf_field() ?><button type="submit" class="btn btn-outline">Follow Requested (Cancel)</button>
                        </form>
                    <?php else: ?>
                        <form action="<?= url('/follow/' . (int) $targetUserId) ?>" method="POST" style="margin:0;">
                            <?= csrf_field() ?><button type="submit" class="btn btn-primary">Send Follow Request</button>
                        </form>
                    <?php endif; ?>
                <?php elseif (empty($isLoggedIn)): ?>
                    <a href="<?= url('/login') ?>" class="btn btn-outline">Sign In</a>
                <?php endif; ?>
                <a href="<?= url('/creators') ?>" class="btn btn-outline">Explore Public Creators</a>
            </div>
        </div>
    </div>
</section>
