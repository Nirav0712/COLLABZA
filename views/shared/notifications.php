<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <span class="pill pill-indigo">Notification Center</span>
            <h1 style="margin:8px 0 4px;font-size:1.55rem;font-weight:800;">Notifications Inbox</h1>
            <p class="muted" style="margin:0;">Unread: <strong><?= (int) $inboxData['unread'] ?></strong> · Total: <?= (int) $inboxData['total'] ?></p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('/notifications?filter=all') ?>" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>">All</a>
            <a href="<?= url('/notifications?filter=unread') ?>" class="btn btn-sm <?= $filter === 'unread' ? 'btn-primary' : 'btn-outline' ?>">Unread (<?= (int) $inboxData['unread'] ?>)</a>
            <?php if ((int) $inboxData['unread'] > 0): ?>
                <form action="<?= url('/notifications/read-all') ?>" method="POST" style="margin:0;">
                    <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Mark All Read</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <?php if ($inboxData['items'] === []): ?>
        <div class="empty-state"><p class="muted" style="margin:0;">You are all caught up! No notifications to display.</p></div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($inboxData['items'] as $n): ?>
                <div class="card" style="padding:14px;box-shadow:none;background:<?= (int) $n['is_read'] === 0 ? 'var(--brand-primary-soft)' : 'var(--bg-surface)' ?>;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                    <div style="min-width:0;flex:1;">
                        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                            <strong><?= e((string) $n['title']) ?></strong>
                            <?php if ((int) $n['is_read'] === 0): ?><span class="pill pill-indigo">New</span><?php endif; ?>
                            <span class="muted" style="font-size:0.78rem;"><?= e((string) $n['created_at']) ?></span>
                        </div>
                        <div style="font-size:0.88rem;color:var(--text-secondary);margin-top:4px;"><?= e((string) $n['message']) ?></div>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <?php if ((int) $n['is_read'] === 0 || !empty($n['link_url'])): ?>
                            <form action="<?= url('/notifications/' . (int) $n['id'] . '/read') ?>" method="POST" style="margin:0;">
                                <?= csrf_field() ?>
                                <?php if (!empty($n['link_url'])): ?>
                                    <input type="hidden" name="redirect_to" value="<?= e((string) $n['link_url']) ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary btn-sm"><?= !empty($n['link_url']) ? 'Open' : 'Mark Read' ?></button>
                            </form>
                        <?php endif; ?>
                        <form action="<?= url('/notifications/' . (int) $n['id'] . '/delete') ?>" method="POST" style="margin:0;">
                            <?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--border-danger);">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
