<?php
use App\Core\Auth;

$k = $dash['kpis'] ?? [];
$t = $dash['trends'] ?? [];
$w = $dash['window'] ?? ['range' => '30d', 'label' => 'Last 30 Days'];
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;">
        <div>
            <span class="pill pill-indigo">RBAC Protected Governance Console</span>
            <h1 style="margin:8px 0 4px;font-size:1.65rem;font-weight:800;">COLLABZA Admin Overview</h1>
            <p class="muted" style="margin:0;">
                Signed in as <strong><?= e($user['full_name'] ?? $user['email'] ?? 'Admin') ?></strong> &middot;
                Role: <strong><?= e(ucfirst((string) ($user['role'] ?? 'admin'))) ?></strong>
                <?php if (!empty($user['admin_role_name'])): ?>
                    (<?= e((string) $user['admin_role_name']) ?>)
                <?php endif; ?>
            </p>
        </div>

        <form action="<?= url('/admin/dashboard') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
            <select name="range" class="form-control" style="max-width:150px;">
                <option value="today" <?= $w['range'] === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="7d" <?= $w['range'] === '7d' ? 'selected' : '' ?>>Last 7 Days</option>
                <option value="30d" <?= $w['range'] === '30d' ? 'selected' : '' ?>>Last 30 Days</option>
                <option value="90d" <?= $w['range'] === '90d' ? 'selected' : '' ?>>Last 90 Days</option>
                <option value="custom" <?= $w['range'] === 'custom' ? 'selected' : '' ?>>Custom</option>
            </select>
            <input type="date" name="from" class="form-control" style="max-width:140px;" value="<?= e(substr((string) ($w['start'] ?? ''), 0, 10)) ?>">
            <input type="date" name="to" class="form-control" style="max-width:140px;" value="<?= e(substr((string) ($w['end'] ?? ''), 0, 10)) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        </form>
    </div>
</div>

<div class="kpi-grid" style="margin-bottom:18px;">
    <div class="kpi-card"><span class="pill pill-indigo">Registered Users</span><div class="kpi-val"><?= (int) ($k['total_users'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Brands: <?= (int) ($k['total_brands'] ?? 0) ?> · Creators: <?= (int) ($k['total_creators'] ?? 0) ?></div></div>
    <div class="kpi-card"><span class="pill pill-verified">Creators &amp; KYC</span><div class="kpi-val"><?= (int) ($k['active_creators'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Verified: <?= (int) ($k['verified_creators'] ?? 0) ?> · Pending KYC: <?= (int) ($pendingKyc ?? 0) ?></div></div>
    <div class="kpi-card"><span class="pill pill-amber">Memberships &amp; Pay</span><div class="kpi-val"><?= (int) ($memSummary['active'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Expired: <?= (int) ($memSummary['expired'] ?? 0) ?> · Pending Pay: <?= (int) ($pendingPayments ?? 0) ?> · Approved: <?= (int) ($k['approved_payments'] ?? 0) ?></div></div>
    <div class="kpi-card"><span class="pill pill-slate">Requirements &amp; Quotes</span><div class="kpi-val"><?= (int) ($k['total_requirements'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Active: <?= (int) ($k['active_requirements'] ?? 0) ?> · Pending Mod: <?= (int) ($k['pending_moderation'] ?? 0) ?> · Quotes: <?= (int) ($k['total_quotations'] ?? 0) ?></div></div>
    <div class="kpi-card"><span class="pill pill-indigo">Community &amp; Views</span><div class="kpi-val"><?= (int) ($k['total_profile_views'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Followers: <?= (int) ($k['total_followers'] ?? 0) ?> · Reviews: <?= (int) ($k['total_reviews'] ?? 0) ?> (★ <?= e(number_format((float) ($k['avg_rating'] ?? 0), 2)) ?>)</div></div>
    <div class="kpi-card"><span class="pill pill-slate">Conversations &amp; Slabs</span><div class="kpi-val"><?= (int) ($k['active_conversations'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Packages: <?= (int) ($packageCount ?? 0) ?> configured slabs</div></div>
    <div class="kpi-card"><span class="pill pill-indigo">Support &amp; Inquiries</span><div class="kpi-val"><?= (int) ($k['open_tickets'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">New Inquiries: <?= (int) ($k['new_inquiries'] ?? 0) ?> · Partner Queue: <?= (int) ($k['partner_tickets'] ?? 0) ?> · Central Queue: <?= (int) ($k['unassigned_tickets'] ?? 0) ?></div></div>
    <div class="kpi-card"><span class="pill <?= (int) ($k['escalated_tickets'] ?? 0) > 0 || (int) ($k['overdue_tickets'] ?? 0) > 0 ? 'pill-danger' : 'pill-verified' ?>">SLA &amp; Acquired Cities</span><div class="kpi-val"><?= (int) ($k['acquired_cities'] ?? 0) ?></div><div class="muted" style="font-size:0.8rem;">Overdue Tickets: <?= (int) ($k['overdue_tickets'] ?? 0) ?> · Escalated: <?= (int) ($k['escalated_tickets'] ?? 0) ?></div></div>
</div>

<?php $cityCreatorStats = $dash['cityCreatorStats'] ?? []; ?>
<?php if (!empty($cityCreatorStats)): ?>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;">
            <h2 style="margin:0;font-size:1.1rem;">Active Creators by City</h2>
            <a href="<?= url('/admin/cities') ?>" class="btn btn-outline btn-sm">Manage Cities &rarr;</a>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($cityCreatorStats as $cs): ?>
                <span class="pill <?= (int) ($cs['is_acquired'] ?? 0) === 1 ? 'pill-verified' : 'pill-slate' ?>">
                    <?= e((string) $cs['name']) ?>: <?= (int) $cs['active_creators'] ?> creators
                </span>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (Auth::hasPermission('dashboard.analytics') || Auth::hasPermission('analytics.view')): ?>
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.15rem;">Growth Trends (<?= e((string) ($w['label'] ?? 'Last 30 Days')) ?>)</h2>
        <div class="kpi-grid">
            <div class="kpi-card"><span class="muted" style="font-size:0.78rem;">New Registrations</span><div class="kpi-val" style="font-size:1.35rem;"><?= (int) (($t['new_brands'] ?? 0) + ($t['new_creators'] ?? 0)) ?></div><div class="muted" style="font-size:0.78rem;">Brands: <?= (int) ($t['new_brands'] ?? 0) ?> · Creators: <?= (int) ($t['new_creators'] ?? 0) ?></div></div>
            <div class="kpi-card"><span class="muted" style="font-size:0.78rem;">Membership &amp; Collections</span><div class="kpi-val" style="font-size:1.35rem;">₹<?= e(number_format((float) ($t['payment_collection'] ?? 0), 0)) ?></div><div class="muted" style="font-size:0.78rem;">New Memberships: <?= (int) ($t['new_memberships'] ?? 0) ?></div></div>
            <div class="kpi-card"><span class="muted" style="font-size:0.78rem;">Requirement &amp; Quote Flow</span><div class="kpi-val" style="font-size:1.35rem;"><?= (int) ($t['new_requirements'] ?? 0) ?> / <?= (int) ($t['new_quotations'] ?? 0) ?></div><div class="muted" style="font-size:0.78rem;">Accepted/Completed: <?= (int) ($t['accepted_quotations'] ?? 0) ?></div></div>
            <div class="kpi-card"><span class="muted" style="font-size:0.78rem;">Profile Views</span><div class="kpi-val" style="font-size:1.35rem;"><?= (int) ($t['profile_views'] ?? 0) ?></div><div class="muted" style="font-size:0.78rem;">Deduplicated daily views</div></div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Granted RBAC Permissions</h2>
    <?php
    $perms = $user['role'] === 'superadmin' ? ['* (Full Superadmin Access)'] : ($user['admin_permissions'] ?? []);
    ?>
    <?php if (!empty($perms)): ?>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($perms as $p): ?>
                <span class="pill pill-slate"><?= e((string) $p) ?></span>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted" style="margin:0;">No granular permissions assigned yet.</p>
    <?php endif; ?>
</div>
