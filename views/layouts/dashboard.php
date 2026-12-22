<?php
use App\Core\Auth;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? ($appName . ' Dashboard')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= url('/favicon.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script>try{var t=localStorage.getItem('collabza_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches){t='dark';}if(t==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}</script>
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/navbar.php'; ?>

    <main>
        <?php require dirname(__DIR__) . '/partials/flash.php'; ?>

        <div class="container dashboard-shell">
            <aside class="dashboard-sidebar" aria-label="Account Navigation">
                <div style="margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;gap:8px;">
                    <a href="<?= url('/') ?>" aria-label="COLLABZA Home" style="display:inline-flex;align-items:center;">
                        <img src="<?= url('/Collabza%20Rainbow%20Camera%20Logo.png') ?>" alt="COLLABZA" class="brand-logo-sidebar">
                    </a>
                    <span style="font-size:0.7rem;font-weight:700;letter-spacing:0.04em;color:var(--text-secondary);text-transform:uppercase;"><?= e(($user['role'] ?? 'creator') === 'superadmin' || ($user['role'] ?? '') === 'admin' ? 'Admin' : 'Workspace') ?></span>
                </div>
                <?php
                $user = (isset($user) && is_array($user) && $user !== []) ? $user : (auth_user() ?? []);
                $profile = (isset($profile) && is_array($profile)) ? $profile : [];
                $role = (string) ($user['role'] ?? 'creator');
                $displayName = (string) ($profile['display_name'] ?? ($user['display_name'] ?? ($user['full_name'] ?? 'Member')));
                $username = (string) ($profile['username'] ?? ($user['username'] ?? ''));
                $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $displayName) ?: 'CZ', 0, 2));
                $avatar = (string) ($profile['avatar_path'] ?? ($user['avatar_path'] ?? ''));
                ?>
                <div class="sidebar-user">
                    <?php if ($avatar !== ''): ?>
                        <img src="<?= e($avatar) ?>" alt="<?= e($displayName) ?>" class="sidebar-avatar">
                    <?php else: ?>
                        <div class="sidebar-avatar"><?= e($initials) ?></div>
                    <?php endif; ?>
                    <div style="min-width:0;">
                        <div style="font-weight:700;font-size:0.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($displayName) ?></div>
                        <span class="pill pill-indigo" style="margin-top:4px;"><?= e(ucfirst($role)) ?></span>
                    </div>
                </div>

                <nav class="sidebar-nav">
                    <?php if ($role === 'brand'): ?>
                        <a href="<?= url('/brand/dashboard') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/dashboard' ? 'active' : '' ?>">Overview</a>
                        <a href="<?= url('/brand/profile') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/profile' ? 'active' : '' ?>">Brand Profile</a>
                        <a href="<?= url('/brand/portfolio') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/portfolio' ? 'active' : '' ?>">Campaign Showcase</a>
                        <a href="<?= url('/brand/links') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/links' ? 'active' : '' ?>">Social &amp; Website Links</a>
                        <a href="<?= url('/brand/privacy') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/privacy' ? 'active' : '' ?>">Privacy Controls</a>
                        <?php if ($username !== ''): ?>
                            <a href="<?= url('/brands/' . rawurlencode($username)) ?>" class="sidebar-link">View Public Brand Page</a>
                        <?php endif; ?>
                        <a href="<?= url('/brand/requirements') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/brand/requirements') ? 'active' : '' ?>">My Requirements</a>
                        <a href="<?= url('/brand/requirements/create') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/requirements/create' ? 'active' : '' ?>">Post Requirement</a>
                        <a href="<?= url('/conversations') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/conversations') ? 'active' : '' ?>">Conversations</a>
                        <a href="<?= url('/followers') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/followers' || ($currentPath ?? '') === '/following' ? 'active' : '' ?>">Followers &amp; Following</a>
                        <a href="<?= url('/reviews') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/reviews' ? 'active' : '' ?>">Mutual Reviews</a>
                        <a href="<?= url('/notifications') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/notifications' ? 'active' : '' ?>">Notifications</a>
                        <a href="<?= url('/analytics') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/analytics' ? 'active' : '' ?>">Profile Analytics</a>
                        <a href="<?= url('/creators') ?>" class="sidebar-link">Browse Creators</a>
                    <?php elseif ($role === 'creator'): ?>
                        <a href="<?= url('/creator/dashboard') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/dashboard' ? 'active' : '' ?>">Overview</a>
                        <a href="<?= url('/creator/profile') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/profile' ? 'active' : '' ?>">Creator Profile</a>
                        <a href="<?= url('/creator/portfolio') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/portfolio' ? 'active' : '' ?>">Portfolio Gallery</a>
                        <a href="<?= url('/creator/links') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/links' ? 'active' : '' ?>">Social &amp; External Links</a>
                        <a href="<?= url('/creator/privacy') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/privacy' ? 'active' : '' ?>">Privacy Controls</a>
                        <a href="<?= url('/creator/membership') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/membership' ? 'active' : '' ?>">Membership &amp; Payments</a>
                        <a href="<?= url('/creator/kyc') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/kyc' ? 'active' : '' ?>">KYC Verification</a>
                        <a href="<?= url('/creator/rankings') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/rankings' ? 'active' : '' ?>">My Rankings</a>
                        <a href="<?= url('/creator/leads') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/leads' ? 'active' : '' ?>">Lead Inbox</a>
                        <a href="<?= url('/creator/quotations') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/quotations' ? 'active' : '' ?>">My Quotations</a>
                        <a href="<?= url('/conversations') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/conversations') ? 'active' : '' ?>">Conversations</a>
                        <a href="<?= url('/followers') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/followers' || ($currentPath ?? '') === '/following' ? 'active' : '' ?>">Followers &amp; Following</a>
                        <a href="<?= url('/reviews') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/reviews' ? 'active' : '' ?>">Mutual Reviews</a>
                        <a href="<?= url('/notifications') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/notifications' ? 'active' : '' ?>">Notifications</a>
                        <a href="<?= url('/analytics') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/analytics' ? 'active' : '' ?>">Profile Analytics</a>
                        <?php if ($username !== ''): ?>
                            <a href="<?= url('/creators/' . rawurlencode($username)) ?>" class="sidebar-link">View Public Profile</a>
                        <?php endif; ?>
                        <a href="<?= url('/requirements') ?>" class="sidebar-link">Brand Briefs</a>
                    <?php else: ?>
                        <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:6px 12px 2px;">Overview</div>
                        <a href="<?= url('/admin/dashboard') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/dashboard' ? 'active' : '' ?>">Dashboard</a>

                        <?php if (Auth::hasPermission('users.view') || Auth::hasPermission('brands.view') || Auth::hasPermission('creators.view') || Auth::hasPermission('admins.view') || Auth::hasPermission('roles.view')): ?>
                            <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:10px 12px 2px;">People</div>
                            <?php if (Auth::hasPermission('users.view')): ?>
                                <a href="<?= url('/admin/users') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/users' ? 'active' : '' ?>">All Users</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('brands.view')): ?>
                                <a href="<?= url('/admin/brands') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/brands' ? 'active' : '' ?>">Brands</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('creators.view')): ?>
                                <a href="<?= url('/admin/creators') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/creators' ? 'active' : '' ?>">Creators</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('admins.view')): ?>
                                <a href="<?= url('/admin/admins') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/admins' ? 'active' : '' ?>">Admins</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('roles.view')): ?>
                                <a href="<?= url('/admin/roles') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/roles' ? 'active' : '' ?>">Roles &amp; Permissions</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (Auth::hasPermission('memberships.view') || Auth::hasPermission('payments.view') || Auth::hasPermission('kyc.view')): ?>
                            <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:10px 12px 2px;">Business</div>
                            <?php if (Auth::hasPermission('memberships.view')): ?>
                                <a href="<?= url('/admin/memberships') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/memberships' ? 'active' : '' ?>">Memberships</a>
                                <a href="<?= url('/admin/packages') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/packages' ? 'active' : '' ?>">Packages</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('payments.view')): ?>
                                <a href="<?= url('/admin/payments') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/payments' ? 'active' : '' ?>">Payments</a>
                                <a href="<?= url('/admin/payment-settings') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/payment-settings' ? 'active' : '' ?>">Payment Settings</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('kyc.view')): ?>
                                <a href="<?= url('/admin/kyc') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/kyc' ? 'active' : '' ?>">KYC Verification</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (Auth::hasPermission('requirements.view') || Auth::hasPermission('quotations.view') || Auth::hasPermission('conversations.view_metadata') || Auth::hasPermission('distribution.view') || Auth::hasPermission('rankings.view')): ?>
                            <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:10px 12px 2px;">Marketplace</div>
                            <?php if (Auth::hasPermission('requirements.view')): ?>
                                <a href="<?= url('/admin/requirements') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/requirements' ? 'active' : '' ?>">Requirements</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('quotations.view')): ?>
                                <a href="<?= url('/admin/quotations') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/quotations' ? 'active' : '' ?>">Quotations</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('conversations.view_metadata')): ?>
                                <a href="<?= url('/admin/conversations') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/conversations' ? 'active' : '' ?>">Conversations</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('distribution.view')): ?>
                                <a href="<?= url('/admin/distribution-settings') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/distribution-settings' ? 'active' : '' ?>">Lead Distribution</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('rankings.view')): ?>
                                <a href="<?= url('/admin/rankings') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/rankings' ? 'active' : '' ?>">Creator Rankings</a>
                                <a href="<?= url('/admin/ranking-tiers') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/ranking-tiers' ? 'active' : '' ?>">Ranking Tiers</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (Auth::hasPermission('followers.view') || Auth::hasPermission('reviews.view') || Auth::hasPermission('notifications.view')): ?>
                            <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:10px 12px 2px;">Community</div>
                            <?php if (Auth::hasPermission('followers.view')): ?>
                                <a href="<?= url('/admin/followers') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/followers' ? 'active' : '' ?>">Followers</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('reviews.view')): ?>
                                <a href="<?= url('/admin/reviews') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/reviews' ? 'active' : '' ?>">Reviews</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('notifications.view')): ?>
                                <a href="<?= url('/admin/notifications') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/notifications' ? 'active' : '' ?>">Notifications</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (Auth::hasPermission('categories.view') || Auth::hasPermission('locations.view') || Auth::hasPermission('reports.view') || Auth::hasPermission('analytics.view')): ?>
                            <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:10px 12px 2px;">Platform</div>
                            <?php if (Auth::hasPermission('categories.view')): ?>
                                <a href="<?= url('/admin/categories') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/categories' ? 'active' : '' ?>">Categories</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('locations.view')): ?>
                                <a href="<?= url('/admin/locations') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/locations' ? 'active' : '' ?>">Locations</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('reports.view')): ?>
                                <a href="<?= url('/admin/reports') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/reports' ? 'active' : '' ?>">Reports &amp; Exports</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('analytics.view')): ?>
                                <a href="<?= url('/admin/engagement') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/engagement' ? 'active' : '' ?>">Engagement</a>
                                <a href="<?= url('/admin/lead-analytics') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/lead-analytics' ? 'active' : '' ?>">Lead Analytics</a>
                                <a href="<?= url('/admin/collaboration-analytics') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/collaboration-analytics' ? 'active' : '' ?>">Collaboration Analytics</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (Auth::hasPermission('partners.view') || Auth::hasPermission('territories.manage') || Auth::hasPermission('partner_staff.manage') || Auth::hasPermission('partner_reports.view')): ?>
                            <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:10px 12px 2px;">Franchise &amp; Territories</div>
                            <?php if (Auth::hasPermission('partners.view')): ?>
                                <a href="<?= url('/admin/partners') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/partners' ? 'active' : '' ?>">Partners Overview</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('partners.manage')): ?>
                                <a href="<?= url('/admin/partners/create') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/partners/create' ? 'active' : '' ?>">Add Partner</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('territories.manage')): ?>
                                <a href="<?= url('/admin/territories') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/territories' ? 'active' : '' ?>">Territories &amp; Cities</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('partner_staff.manage')): ?>
                                <a href="<?= url('/admin/partner-staff') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/partner-staff' ? 'active' : '' ?>">Partner Staff</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('partner_reports.view')): ?>
                                <a href="<?= url('/admin/partner-memberships') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/partner-memberships' ? 'active' : '' ?>">Partner Memberships</a>
                                <a href="<?= url('/admin/partner-payments') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/partner-payments' ? 'active' : '' ?>">Partner Payments</a>
                                <a href="<?= url('/admin/partner-reports') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/partner-reports' ? 'active' : '' ?>">Partner Reports</a>
                                <a href="<?= url('/admin/partner-logs') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/partner-logs' ? 'active' : '' ?>">Partner Logs</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (Auth::hasPermission('audit_logs.view') || Auth::hasPermission('settings.view')): ?>
                            <div class="muted" style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;padding:10px 12px 2px;">System</div>
                            <?php if (Auth::hasPermission('audit_logs.view')): ?>
                                <a href="<?= url('/admin/audit-logs') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/audit-logs' ? 'active' : '' ?>">Audit Logs</a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('settings.view')): ?>
                                <a href="<?= url('/admin/settings') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/admin/settings' ? 'active' : '' ?>">Settings</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>
            </aside>

            <section class="dashboard-main">
                <?= $content ?>
            </section>
        </div>
    </main>

    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>

    <script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
