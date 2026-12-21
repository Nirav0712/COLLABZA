<?php
use App\Core\Auth;
?>
<div class="card">
    <span class="pill pill-indigo">Geographic Hierarchy</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Locations Management (Country &rarr; State &rarr; City &rarr; Locality)</h1>
    <form action="<?= url('/admin/locations') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
        <input type="text" name="search" class="form-control" style="max-width:220px;" placeholder="Search location..." value="<?= e($search) ?>">
        <select name="type" class="form-control" style="max-width:150px;">
            <option value="">All Levels</option>
            <?php foreach (['country', 'state', 'city', 'locality'] as $tp): ?>
                <option value="<?= $tp ?>" <?= $type === $tp ? 'selected' : '' ?>><?= ucfirst($tp) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<?php if (Auth::hasPermission('locations.manage')): ?>
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.05rem;">Add Location Node (Google / GPS / Manual)</h2>
        <form action="<?= url('/admin/locations/store') ?>" method="POST" class="form-grid">
            <?= csrf_field() ?>
            <div class="form-group full"><?php require dirname(__DIR__) . '/partials/location_picker.php'; ?></div>
            <div class="form-group">
                <label class="form-label">Level</label>
                <select name="type" class="form-control" required>
                    <option value="country">Country</option>
                    <option value="state">State (Parent: Country)</option>
                    <option value="city">City (Parent: State)</option>
                    <option value="locality">Locality (Parent: City)</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Parent Location (if not Country)</label>
                <select name="parent_id" class="form-control">
                    <option value="">— None (Country) —</option>
                    <?php foreach ($parents as $p): ?>
                        <?php if ($p['type'] === 'locality') continue; ?>
                        <option value="<?= (int) $p['id'] ?>">[<?= e(ucfirst((string) $p['type'])) ?>] <?= e((string) $p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Name <span class="req">*</span></label><input type="text" name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Code (optional)</label><input type="text" name="code" class="form-control" placeholder="e.g. IN, GJ"></div>
            <div class="form-group full"><button type="submit" class="btn btn-primary btn-sm">Add Location</button></div>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Level</th><th>Name</th><th>Parent</th><th>Code</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($locations as $l): ?>
                    <tr>
                        <td><span class="pill pill-indigo"><?= e(ucfirst((string) $l['type'])) ?></span></td>
                        <td><strong><?= e((string) $l['name']) ?></strong></td>
                        <td><?= e((string) ($l['parent_name'] ?? '—')) ?></td>
                        <td><?= e((string) ($l['code'] ?? '—')) ?></td>
                        <td><span class="pill <?= (int) $l['is_active'] === 1 ? 'pill-verified' : 'pill-danger' ?>"><?= (int) $l['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <?php if (Auth::hasPermission('locations.manage')): ?>
                                <form action="<?= url('/admin/locations/' . (int) $l['id'] . '/toggle') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm"><?= (int) $l['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
