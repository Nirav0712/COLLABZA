<?php
use App\Core\Auth;

$currentPath = $currentPath ?? '/';
$authUser = auth_user();
$isActive = static function (string $target) use ($currentPath): string {
    return $currentPath === $target ? 'active' : '';
};
$moonIcon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
?>
<header class="site-header">
    <div class="container nav-inner">
        <a href="<?= url('/') ?>" class="brand-logo" aria-label="The Collabza — COLLABZA Home">
            <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-img">
        </a>

        <nav class="nav-links" aria-label="Primary Navigation">
            <a href="<?= url('/') ?>" class="nav-link <?= $isActive('/') ?>">Home</a>
            <a href="<?= url('/creators') ?>" class="nav-link <?= $isActive('/creators') ?>">Find Creators</a>
            <a href="<?= url('/requirements') ?>" class="nav-link <?= $isActive('/requirements') ?>">Brand Briefs</a>
            <a href="<?= url('/pricing') ?>" class="nav-link <?= $isActive('/pricing') ?>">Membership Plans</a>
            <a href="<?= url('/how-it-works') ?>" class="nav-link <?= $isActive('/how-it-works') ?>">How It Works</a>
            <a href="<?= url('/contact') ?>" class="nav-link <?= $isActive('/contact') ?>">Contact Us</a>
        </nav>

        <div class="nav-actions">
            <button type="button" class="theme-toggle-btn theme-icon-btn" id="themeToggleBtn" data-theme-toggle aria-label="Switch to dark theme" title="Toggle Light or Dark Theme" aria-pressed="false"><?= $moonIcon ?></button>
            <?php if ($authUser !== null): ?>
                <?php
                $navUnread = 0;
                try {
                    $navUnread = (new \App\Services\NotificationService(\App\Core\Bootstrap::db()))->unreadCount((int) $authUser['id']);
                } catch (\Throwable $e) {
                    $navUnread = 0;
                }
                ?>
                <a href="<?= url('/notifications') ?>" class="btn btn-ghost btn-sm" aria-label="Notifications">
                    Inbox<?= $navUnread > 0 ? ' (' . $navUnread . ')' : '' ?>
                </a>
                <a href="<?= url(Auth::dashboardPath()) ?>" class="btn btn-outline btn-sm">Dashboard</a>
                <form action="<?= url('/logout') ?>" method="POST" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Sign Out</button>
                </form>
            <?php else: ?>
                <a href="<?= url('/login') ?>" class="btn btn-ghost btn-sm">Sign In</a>
                <a href="<?= url('/register') ?>" class="btn btn-primary btn-sm">Join COLLABZA</a>
            <?php endif; ?>
        </div>

        <button type="button" class="nav-toggle" id="navToggleBtn" aria-label="Toggle Menu" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
    </div>

    <div class="mobile-drawer" id="mobileDrawer">
        <div class="mobile-drawer-links">
            <a href="<?= url('/') ?>" class="<?= $isActive('/') ?>">Home</a>
            <a href="<?= url('/creators') ?>" class="<?= $isActive('/creators') ?>">Find Creators</a>
            <a href="<?= url('/requirements') ?>" class="<?= $isActive('/requirements') ?>">Brand Briefs</a>
            <a href="<?= url('/pricing') ?>" class="<?= $isActive('/pricing') ?>">Membership Plans</a>
            <a href="<?= url('/how-it-works') ?>" class="<?= $isActive('/how-it-works') ?>">How It Works</a>
            <a href="<?= url('/contact') ?>" class="<?= $isActive('/contact') ?>">Contact Us</a>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
            <button type="button" class="theme-toggle-btn theme-icon-btn" data-theme-toggle aria-label="Switch to dark theme" title="Toggle Light or Dark Theme" aria-pressed="false"><?= $moonIcon ?></button>
            <?php if ($authUser !== null): ?>
                <a href="<?= url(Auth::dashboardPath()) ?>" class="btn btn-primary" style="flex:1;">Dashboard</a>
                <form action="<?= url('/logout') ?>" method="POST" style="flex:1;margin:0;display:flex;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline" style="width:100%;">Sign Out</button>
                </form>
            <?php else: ?>
                <a href="<?= url('/login') ?>" class="btn btn-outline" style="flex:1;">Sign In</a>
                <a href="<?= url('/register') ?>" class="btn btn-primary" style="flex:1;">Join Free</a>
            <?php endif; ?>
        </div>
    </div>
</header>
