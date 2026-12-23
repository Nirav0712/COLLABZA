<div class="card">
    <h1 style="margin:0 0 4px;font-size:1.5rem;font-weight:800;">Support Ticket Categories</h1>
    <p class="muted" style="margin:0;">Configure issue categories available to Brands and Creators in the Support Desk.</p>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Add New Ticket Category</h2>
    <form action="<?= url('/admin/support/categories/save') ?>" method="POST" class="form-grid">
        <?= csrf_field() ?>
        <div class="form-group">
            <label class="form-label">Category Name <span class="req">*</span></label>
            <input type="text" name="name" class="form-control" maxlength="120" required>
        </div>
        <div class="form-group">
            <label class="form-label">Default Priority</label>
            <select name="default_priority" class="form-control">
                <?php foreach ($priorities as $pk => $pLabel): ?>
                    <option value="<?= e($pk) ?>" <?= $pk === 'medium' ? 'selected' : '' ?>><?= e($pLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" maxlength="255">
        </div>
        <div class="form-group">
            <label class="form-label">Sort Order</label>
            <input type="number" min="0" name="sort_order" class="form-control" value="20">
        </div>
        <div class="form-group full">
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="btn btn-primary btn-sm">Create Support Category</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Configured Categories (<?= count($categories) ?>)</h2>
    <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($categories as $cat): ?>
            <form action="<?= url('/admin/support/categories/save') ?>" method="POST" class="card" style="padding:12px 14px;box-shadow:none;">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="<?= e((string) $cat['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Default Priority</label>
                        <select name="default_priority" class="form-control">
                            <?php foreach ($priorities as $pk => $pLabel): ?>
                                <option value="<?= e($pk) ?>" <?= $cat['default_priority'] === $pk ? 'selected' : '' ?>><?= e($pLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control" value="<?= e((string) ($cat['description'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sort Order</label>
                        <input type="number" min="0" name="sort_order" class="form-control" value="<?= (int) $cat['sort_order'] ?>">
                    </div>
                    <div class="form-group full" style="display:flex;flex-direction:row;justify-content:space-between;align-items:center;">
                        <div>
                            <input type="hidden" name="is_active" value="0">
                            <label class="checkbox-row">
                                <input type="checkbox" name="is_active" value="1" <?= (int) $cat['is_active'] === 1 ? 'checked' : '' ?>>
                                <span>Active</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">Update Category</button>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</div>
