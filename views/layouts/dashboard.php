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
                    <div style="min-width:0;flex:1;">
                        <div style="font-weight:700;font-size:0.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($displayName) ?></div>
                        <span class="pill pill-indigo" style="margin-top:4px;"><?= e(ucfirst($role)) ?></span>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm sb-mobile-toggle" data-sb-mobile-toggle aria-expanded="false">Menu</button>
                </div>

                <nav class="sidebar-nav" data-sb-nav>
                    <?php if ($role === 'brand'): ?>
                        <a href="<?= url('/brand/dashboard') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/dashboard' ? 'active' : '' ?>">Overview</a>
                        <a href="<?= url('/brand/profile') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/profile' ? 'active' : '' ?>">Brand Profile</a>
                        <a href="<?= url('/brand/portfolio') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/portfolio' ? 'active' : '' ?>">Campaign Showcase</a>
                        <a href="<?= url('/brand/links') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/links' ? 'active' : '' ?>">Social &amp; Website Links</a>
                        <a href="<?= url('/brand/privacy') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/privacy' ? 'active' : '' ?>">Privacy Controls</a>
                        <?php if ($username !== ''): ?>
                            <a href="<?= url('/brands/' . rawurlencode($username)) ?>" class="sidebar-link">View Public Brand Page</a>
                        <?php endif; ?>
                        <a href="<?= url('/brand/requirements') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/brand/requirements') && ($currentPath ?? '') !== '/brand/requirements/create' ? 'active' : '' ?>">My Requirements</a>
                        <a href="<?= url('/brand/requirements/create') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/brand/requirements/create' ? 'active' : '' ?>">Post Requirement</a>
                        <a href="<?= url('/conversations') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/conversations') ? 'active' : '' ?>">Conversations</a>
                        <a href="<?= url('/followers') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/followers' || ($currentPath ?? '') === '/following' ? 'active' : '' ?>">Followers &amp; Following</a>
                        <a href="<?= url('/reviews') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/reviews' ? 'active' : '' ?>">Mutual Reviews</a>
                        <a href="<?= url('/notifications') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/notifications' ? 'active' : '' ?>">Notifications</a>
                        <a href="<?= url('/analytics') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/analytics' ? 'active' : '' ?>">Profile Analytics</a>
                        <a href="<?= url('/dashboard/support') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/dashboard/support') ? 'active' : '' ?>">Help &amp; Support</a>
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
                        <a href="<?= url('/creator/recommendations') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/recommendations' ? 'active' : '' ?>">Recommendations</a>
                        <a href="<?= url('/creator/quotations') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/creator/quotations' ? 'active' : '' ?>">My Quotations</a>
                        <a href="<?= url('/conversations') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/conversations') ? 'active' : '' ?>">Conversations</a>
                        <a href="<?= url('/followers') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/followers' || ($currentPath ?? '') === '/following' ? 'active' : '' ?>">Followers &amp; Following</a>
                        <a href="<?= url('/reviews') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/reviews' ? 'active' : '' ?>">Mutual Reviews</a>
                        <a href="<?= url('/notifications') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/notifications' ? 'active' : '' ?>">Notifications</a>
                        <a href="<?= url('/analytics') ?>" class="sidebar-link <?= ($currentPath ?? '') === '/analytics' ? 'active' : '' ?>">Profile Analytics</a>
                        <a href="<?= url('/dashboard/support') ?>" class="sidebar-link <?= str_starts_with((string) ($currentPath ?? ''), '/dashboard/support') ? 'active' : '' ?>">Help &amp; Support</a>
                        <?php if ($username !== ''): ?>
                            <a href="<?= url('/creators/' . rawurlencode($username)) ?>" class="sidebar-link">View Public Profile</a>
                        <?php endif; ?>
                        <a href="<?= url('/requirements') ?>" class="sidebar-link">Brand Briefs</a>
                    <?php else: ?>
                        <?php
                        $cur = (string) ($currentPath ?? '');
                        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
                        $qParams = [];
                        if ($qs !== '') {
                            parse_str($qs, $qParams);
                        }
                        $canPerm = static function (string ...$keys): bool {
                            foreach ($keys as $k) {
                                if (Auth::hasPermission($k)) {
                                    return true;
                                }
                            }
                            return false;
                        };
                        $sbIcons = [
                            'dashboard' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
                            'users' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
                            'categories' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
                            'marketplace' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>',
                            'membership' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
                            'franchise' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
                            'community' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
                            'support' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
                            'website' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
                            'reports' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
                            'system' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
                        ];

                        $adminGroups = [
                            [
                                'key' => 'dashboard',
                                'label' => 'Dashboard',
                                'icon' => $sbIcons['dashboard'],
                                'items' => [
                                    ['label' => 'Dashboard', 'url' => '/admin/dashboard', 'show' => $canPerm('dashboard.view'), 'active' => $cur === '/admin/dashboard'],
                                ],
                            ],
                            [
                                'key' => 'users',
                                'label' => 'User & Account Management',
                                'icon' => $sbIcons['users'],
                                'items' => [
                                    ['label' => 'All Users', 'url' => '/admin/users', 'show' => $canPerm('users.view'), 'active' => $cur === '/admin/users' || str_starts_with($cur, '/admin/users/')],
                                    ['label' => 'Brands', 'url' => '/admin/brands', 'show' => $canPerm('brands.view'), 'active' => $cur === '/admin/brands'],
                                    ['label' => 'Creators', 'url' => '/admin/creators', 'show' => $canPerm('creators.view'), 'active' => $cur === '/admin/creators'],
                                    ['label' => 'Admins & Staff', 'url' => '/admin/admins', 'show' => $canPerm('admins.view'), 'active' => $cur === '/admin/admins'],
                                    ['label' => 'Roles & Permissions', 'url' => '/admin/roles', 'show' => $canPerm('roles.view'), 'active' => $cur === '/admin/roles'],
                                    ['label' => 'KYC Verification', 'url' => '/admin/kyc', 'show' => $canPerm('verifications.manage', 'kyc.view'), 'active' => str_starts_with($cur, '/admin/kyc')],
                                ],
                            ],
                            [
                                'key' => 'categories',
                                'label' => 'Categories & Services',
                                'icon' => $sbIcons['categories'],
                                'items' => [
                                    ['label' => 'Categories', 'url' => '/admin/categories', 'show' => $canPerm('categories.view'), 'active' => $cur === '/admin/categories'],
                                    ['label' => 'Subcategories', 'url' => '/admin/subcategories', 'show' => $canPerm('categories.view'), 'active' => $cur === '/admin/subcategories'],
                                    ['label' => 'Custom Service Requests', 'url' => '/admin/custom-services', 'show' => $canPerm('categories.view'), 'active' => $cur === '/admin/custom-services'],
                                    ['label' => 'Portfolio Configuration', 'url' => '/admin/portfolio-config', 'show' => $canPerm('categories.view'), 'active' => $cur === '/admin/portfolio-config'],
                                ],
                            ],
                            [
                                'key' => 'marketplace',
                                'label' => 'Marketplace Management',
                                'icon' => $sbIcons['marketplace'],
                                'items' => [
                                    ['label' => 'Brand Requirements', 'url' => '/admin/requirements', 'show' => $canPerm('requirements.manage', 'requirements.view'), 'active' => ($cur === '/admin/requirements' && ($qParams['status'] ?? '') !== 'pending_review') || (str_starts_with($cur, '/admin/requirements/') && $cur !== '/admin/requirements')],
                                    ['label' => 'Requirement Moderation', 'url' => '/admin/requirements?status=pending_review', 'show' => $canPerm('requirements.manage', 'requirements.view'), 'active' => $cur === '/admin/requirements' && ($qParams['status'] ?? '') === 'pending_review'],
                                    ['label' => 'Creator Recommendations', 'url' => '/admin/recommendations', 'show' => $canPerm('requirements.manage', 'requirements.view'), 'active' => $cur === '/admin/recommendations'],
                                    ['label' => 'Quotations', 'url' => '/admin/quotations', 'show' => $canPerm('quotations.view'), 'active' => $cur === '/admin/quotations'],
                                    ['label' => 'Conversations', 'url' => '/admin/conversations', 'show' => $canPerm('conversations.view_metadata'), 'active' => $cur === '/admin/conversations'],
                                    ['label' => 'Lead Distribution', 'url' => '/admin/distribution-settings', 'show' => $canPerm('leads.manage', 'distribution.view'), 'active' => $cur === '/admin/distribution-settings'],
                                    ['label' => 'Creator Rankings', 'url' => '/admin/rankings', 'show' => $canPerm('rankings.manage', 'rankings.view'), 'active' => $cur === '/admin/rankings'],
                                ],
                            ],
                            [
                                'key' => 'membership',
                                'label' => 'Membership & Payments',
                                'icon' => $sbIcons['membership'],
                                'items' => [
                                    ['label' => 'Membership Packages', 'url' => '/admin/packages', 'show' => $canPerm('memberships.manage', 'memberships.view'), 'active' => $cur === '/admin/packages'],
                                    ['label' => 'Active Memberships', 'url' => '/admin/memberships', 'show' => $canPerm('memberships.manage', 'memberships.view'), 'active' => $cur === '/admin/memberships'],
                                    ['label' => 'Payment Management', 'url' => '/admin/payments', 'show' => $canPerm('payments.manage', 'payments.view'), 'active' => str_starts_with($cur, '/admin/payments')],
                                    ['label' => 'Payment Settings', 'url' => '/admin/payment-settings', 'show' => $canPerm('payments.manage', 'payments.view'), 'active' => $cur === '/admin/payment-settings'],
                                    ['label' => 'Ranking Tiers', 'url' => '/admin/ranking-tiers', 'show' => $canPerm('rankings.manage', 'rankings.view'), 'active' => $cur === '/admin/ranking-tiers'],
                                ],
                            ],
                            [
                                'key' => 'franchise',
                                'label' => 'Franchise & Locations',
                                'icon' => $sbIcons['franchise'],
                                'items' => [
                                    ['label' => 'Partners', 'url' => '/admin/partners', 'show' => $canPerm('partners.view'), 'active' => $cur === '/admin/partners'],
                                    ['label' => 'Add Partner', 'url' => '/admin/partners/create', 'show' => $canPerm('partners.manage'), 'active' => $cur === '/admin/partners/create'],
                                    ['label' => 'Partner Staff', 'url' => '/admin/partner-staff', 'show' => $canPerm('partner_staff.manage'), 'active' => $cur === '/admin/partner-staff'],
                                    ['label' => 'Territory Management', 'url' => '/admin/territories', 'show' => $canPerm('territories.manage'), 'active' => $cur === '/admin/territories'],
                                    ['label' => 'Acquired Cities & Coverage', 'url' => '/admin/cities', 'show' => $canPerm('locations.view'), 'active' => $cur === '/admin/cities'],
                                    ['label' => 'Countries / States / Cities', 'url' => '/admin/locations?type=city', 'show' => $canPerm('locations.view'), 'active' => $cur === '/admin/locations' && ($qParams['type'] ?? '') !== ''],
                                    ['label' => 'Location Management', 'url' => '/admin/locations', 'show' => $canPerm('locations.view'), 'active' => $cur === '/admin/locations' && ($qParams['type'] ?? '') === ''],
                                ],
                            ],
                            [
                                'key' => 'community',
                                'label' => 'Community & Engagement',
                                'icon' => $sbIcons['community'],
                                'items' => [
                                    ['label' => 'Followers', 'url' => '/admin/followers', 'show' => $canPerm('followers.view'), 'active' => $cur === '/admin/followers'],
                                    ['label' => 'Reviews', 'url' => '/admin/reviews', 'show' => $canPerm('reviews.view'), 'active' => $cur === '/admin/reviews'],
                                    ['label' => 'Notifications', 'url' => '/admin/notifications', 'show' => $canPerm('notifications.view'), 'active' => $cur === '/admin/notifications'],
                                    ['label' => 'Profile Analytics', 'url' => '/admin/engagement', 'show' => $canPerm('analytics.view'), 'active' => $cur === '/admin/engagement'],
                                ],
                            ],
                            [
                                'key' => 'support',
                                'label' => 'Communication & Support',
                                'icon' => $sbIcons['support'],
                                'items' => [
                                    ['label' => 'Support Tickets', 'url' => '/admin/support', 'show' => $canPerm('support.view'), 'active' => $cur === '/admin/support' || (str_starts_with($cur, '/admin/support/') && $cur !== '/admin/support/categories')],
                                    ['label' => 'Contact Inquiries', 'url' => '/admin/inquiries', 'show' => $canPerm('inquiries.view'), 'active' => str_starts_with($cur, '/admin/inquiries')],
                                    ['label' => 'Ticket Categories', 'url' => '/admin/support/categories', 'show' => $canPerm('support.categories.manage', 'support.manage'), 'active' => $cur === '/admin/support/categories'],
                                ],
                            ],
                            [
                                'key' => 'website',
                                'label' => 'Website Management',
                                'icon' => $sbIcons['website'],
                                'items' => [
                                    ['label' => 'Website CMS', 'url' => '/admin/cms', 'show' => $canPerm('cms.view'), 'active' => $cur === '/admin/cms'],
                                    ['label' => 'Blogs', 'url' => '/admin/blogs', 'show' => $canPerm('blogs.view'), 'active' => str_starts_with($cur, '/admin/blogs')],
                                    ['label' => 'Legal Pages', 'url' => '/admin/legal', 'show' => $canPerm('legal.manage', 'cms.view'), 'active' => $cur === '/admin/legal'],
                                    ['label' => 'Footer Settings', 'url' => '/admin/footer', 'show' => $canPerm('cms.view'), 'active' => $cur === '/admin/footer'],
                                ],
                            ],
                            [
                                'key' => 'reports',
                                'label' => 'Reports & Analytics',
                                'icon' => $sbIcons['reports'],
                                'items' => [
                                    ['label' => 'Business Reports', 'url' => '/admin/reports', 'show' => $canPerm('reports.view'), 'active' => $cur === '/admin/reports'],
                                    ['label' => 'Revenue Reports', 'url' => '/admin/partner-payments', 'show' => $canPerm('partner_reports.view'), 'active' => $cur === '/admin/partner-payments'],
                                    ['label' => 'Membership Reports', 'url' => '/admin/partner-memberships', 'show' => $canPerm('partner_reports.view'), 'active' => $cur === '/admin/partner-memberships'],
                                    ['label' => 'Partner Reports', 'url' => '/admin/partner-reports', 'show' => $canPerm('partner_reports.view'), 'active' => $cur === '/admin/partner-reports'],
                                    ['label' => 'Lead Reports', 'url' => '/admin/lead-analytics', 'show' => $canPerm('analytics.view'), 'active' => $cur === '/admin/lead-analytics'],
                                    ['label' => 'Platform Analytics', 'url' => '/admin/collaboration-analytics', 'show' => $canPerm('analytics.view'), 'active' => $cur === '/admin/collaboration-analytics'],
                                ],
                            ],
                            [
                                'key' => 'system',
                                'label' => 'Security & System',
                                'icon' => $sbIcons['system'],
                                'items' => [
                                    ['label' => 'Audit Logs', 'url' => '/admin/audit-logs', 'show' => $canPerm('audit_logs.view'), 'active' => $cur === '/admin/audit-logs' && ($qParams['module'] ?? '') !== 'rbac'],
                                    ['label' => 'Admin Activity', 'url' => '/admin/audit-logs?module=rbac', 'show' => $canPerm('audit_logs.view'), 'active' => $cur === '/admin/audit-logs' && ($qParams['module'] ?? '') === 'rbac'],
                                    ['label' => 'Partner Logs', 'url' => '/admin/partner-logs', 'show' => $canPerm('partner_reports.view'), 'active' => $cur === '/admin/partner-logs'],
                                    ['label' => 'System Settings', 'url' => '/admin/settings', 'show' => $canPerm('settings.view'), 'active' => $cur === '/admin/settings' && ($qParams['group'] ?? '') === ''],
                                    ['label' => 'Email Settings', 'url' => '/admin/settings?group=email#email', 'show' => $canPerm('settings.view'), 'active' => $cur === '/admin/settings' && ($qParams['group'] ?? '') === 'email'],
                                    ['label' => 'Google Maps Settings', 'url' => '/admin/settings?group=maps#maps', 'show' => $canPerm('settings.view'), 'active' => $cur === '/admin/settings' && ($qParams['group'] ?? '') === 'maps'],
                                    ['label' => 'Storage / Upload Settings', 'url' => '/admin/settings?group=storage#storage', 'show' => $canPerm('settings.view'), 'active' => $cur === '/admin/settings' && ($qParams['group'] ?? '') === 'storage'],
                                ],
                            ],
                        ];
                        ?>
                        <?php foreach ($adminGroups as $grp): ?>
                            <?php
                            $visibleItems = array_values(array_filter($grp['items'], static fn (array $it): bool => !empty($it['show'])));
                            if ($visibleItems === []) {
                                continue;
                            }
                            $groupActive = false;
                            foreach ($visibleItems as $it) {
                                if (!empty($it['active'])) {
                                    $groupActive = true;
                                    break;
                                }
                            }
                            ?>
                            <div class="sb-group <?= $groupActive ? 'is-open is-active-group' : '' ?>" data-sb-group="<?= e($grp['key']) ?>">
                                <button type="button" class="sb-group-btn" data-sb-group-toggle aria-expanded="<?= $groupActive ? 'true' : 'false' ?>">
                                    <span class="sb-group-title">
                                        <?= $grp['icon'] ?>
                                        <span><?= e($grp['label']) ?></span>
                                    </span>
                                    <span class="sb-group-chevron" aria-hidden="true">&#9662;</span>
                                </button>
                                <div class="sb-group-items">
                                    <?php foreach ($visibleItems as $it): ?>
                                        <a href="<?= url($it['url']) ?>" class="sidebar-link <?= !empty($it['active']) ? 'active' : '' ?>">
                                            <span><?= e($it['label']) ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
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
