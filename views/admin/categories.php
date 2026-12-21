<?php
use App\Core\Auth;
?>
<div class="card">
    <span class="pill pill-indigo">Taxonomy Governance</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Categories &amp; Subcategories</h1>
    <p class="muted" style="margin:0;">Deactivate unused categories safely without breaking historical profiles or requirements.</p>
</div>

<?php if (Auth::hasPermission('categories.manage')): ?>
    <div class="grid-2">
        <div class="card">
            <h2 style="margin:0 0 10px;font-size:1.05rem;">Add Main Category</h2>
            <form action="<?= url('/admin/categories/store') ?>" method="POST" class="form-grid">
                <?= csrf_field() ?>
                <div class="form-group"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Sort Order</label><input type="number" name="sort_order" class="form-control" value="0"></div>
                <div class="form-group full"><label class="form-label">Description</label><input type="text" name="description" class="form-control"></div>
                <div class="form-group full"><button type="submit" class="btn btn-primary btn-sm">Add Category</button></div>
            </form>
        </div>

        <div class="card">
            <h2 style="margin:0 0 10px;font-size:1.05rem;">Add Subcategory</h2>
            <form action="<?= url('/admin/subcategories/store') ?>" method="POST" class="form-grid">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">Parent Category</label>
                    <select name="category_id" class="form-control" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e((string) $c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Subcategory Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Sort Order</label><input type="number" name="sort_order" class="form-control" value="0"></div>
                <div class="form-group full"><button type="submit" class="btn btn-primary btn-sm">Add Subcategory</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.1rem;">Main Categories (<?= count($categories) ?>)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Slug</th><th>Order</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><strong><?= e((string) $c['name']) ?></strong></td>
                        <td><?= e((string) $c['slug']) ?></td>
                        <td><?= (int) $c['sort_order'] ?></td>
                        <td><span class="pill <?= (int) $c['is_active'] === 1 ? 'pill-verified' : 'pill-danger' ?>"><?= (int) $c['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <?php if (Auth::hasPermission('categories.manage')): ?>
                                <form action="<?= url('/admin/categories/' . (int) $c['id'] . '/toggle') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm"><?= (int) $c['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.1rem;">Subcategories (<?= count($subcategories) ?>)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Parent</th><th>Subcategory</th><th>Order</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($subcategories as $s): ?>
                    <tr>
                        <td><?= e((string) $s['category_name']) ?></td>
                        <td><strong><?= e((string) $s['name']) ?></strong></td>
                        <td><?= (int) $s['sort_order'] ?></td>
                        <td><span class="pill <?= (int) $s['is_active'] === 1 ? 'pill-verified' : 'pill-danger' ?>"><?= (int) $s['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <?php if (Auth::hasPermission('categories.manage')): ?>
                                <form action="<?= url('/admin/subcategories/' . (int) $s['id'] . '/toggle') ?>" method="POST" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm"><?= (int) $s['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
