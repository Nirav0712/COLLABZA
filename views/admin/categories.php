<?php
use App\Core\Auth;

$canManage = Auth::hasPermission('categories.manage');
$allCategories = $allCategories ?? $categories;
$filters = $filters ?? ['q' => '', 'status' => '', 'category_id' => 0];
$focusTab = $focusTab ?? 'all';
$scope = old('form_scope');
$catOld = $scope === 'category';
$subOld = $scope === 'subcategory';
$activeCategoriesCount = count(array_filter($categories, static fn(array $c): bool => (int) ($c['is_active'] ?? 0) === 1));
$activeSubcategoriesCount = count(array_filter($subcategories, static fn(array $s): bool => (int) ($s['is_active'] ?? 0) === 1));
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;">
        <div>
            <span class="pill pill-indigo">Taxonomy</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= $focusTab === 'subcategories' ? 'Subcategories Management' : 'Categories &amp; Subcategories' ?></h1>
            <p style="margin:0;color:var(--text-muted);font-size:.9rem;">
                Manage main categories and subcategories dynamically. Categories or subcategories linked to active or historical records cannot be permanently deleted or moved — deactivate them safely instead.
            </p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
            <span class="pill pill-indigo"><?= count($categories) ?> Categories (<?= $activeCategoriesCount ?> active)</span>
            <span class="pill pill-slate"><?= count($subcategories) ?> Subcategories (<?= $activeSubcategoriesCount ?> active)</span>
            <a href="<?= url('/admin/custom-services') ?>" class="btn btn-outline btn-sm">Custom Requests</a>
            <a href="<?= url('/admin/portfolio-config') ?>" class="btn btn-outline btn-sm">Portfolio Config</a>
        </div>
    </div>

    <form action="<?= url($focusTab === 'subcategories' ? '/admin/subcategories' : '/admin/categories') ?>" method="GET" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;">
        <input type="text" name="q" class="form-control" style="max-width:230px;" placeholder="Search name or slug..." value="<?= e((string) ($filters['q'] ?? '')) ?>">
        <select name="category_id" class="form-control" style="max-width:220px;">
            <option value="">All Parent Categories</option>
            <?php foreach ($allCategories as $c): ?>
                <option value="<?= (int) ($c['id'] ?? 0) ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) ($c['id'] ?? 0) ? 'selected' : '' ?>>
                    <?= e((string) ($c['name'] ?? '')) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-control" style="max-width:150px;">
            <option value="">All Statuses</option>
            <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active Only</option>
            <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive Only</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Search &amp; Filter</button>
        <?php if (($filters['q'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || (int) ($filters['category_id'] ?? 0) > 0): ?>
            <a href="<?= url($focusTab === 'subcategories' ? '/admin/subcategories' : '/admin/categories') ?>" class="btn btn-outline btn-sm">Reset</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($canManage): ?>
    <div class="grid-2">
        <div class="card">
            <h2 style="margin:0 0 10px;font-size:1.05rem;">Add Main Category</h2>
            <form action="<?= url('/admin/categories/store') ?>" method="POST" class="form-grid" data-submit-loading="Saving...">
                <?= csrf_field() ?>
                <input type="hidden" name="form_scope" value="category">
                <div class="form-group">
                    <label class="form-label" for="addCatName">Category Name <span class="req">*</span></label>
                    <input id="addCatName" type="text" name="name" class="form-control" maxlength="120" required
                           placeholder="e.g. Fashion &amp; Lifestyle"
                           value="<?= e($catOld ? old('name') : '') ?>"
                           data-slug-source="add-cat-slug">
                </div>
                <div class="form-group">
                    <label class="form-label" for="addCatSlug">Slug (optional)</label>
                    <input id="addCatSlug" type="text" name="slug" class="form-control" maxlength="140"
                           placeholder="auto-generated-from-name"
                           value="<?= e($catOld ? old('slug') : '') ?>"
                           data-slug-target="add-cat-slug">
                    <small style="color:var(--text-muted);font-size:.76rem;">Auto-generated from name if left blank.</small>
                </div>
                <div class="form-group">
                    <label class="form-label" for="addCatOrder">Display Order</label>
                    <input id="addCatOrder" type="number" name="sort_order" class="form-control" min="0" max="9999"
                           value="<?= e($catOld ? old('sort_order', '0') : '0') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="addCatActive">Status</label>
                    <?php $addCatActive = $catOld ? old('is_active', '1') : '1'; ?>
                    <select id="addCatActive" name="is_active" class="form-control">
                        <option value="1" <?= $addCatActive === '1' ? 'selected' : '' ?>>Active (visible)</option>
                        <option value="0" <?= $addCatActive === '0' ? 'selected' : '' ?>>Inactive (hidden)</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label class="form-label" for="addCatDesc">Description (optional)</label>
                    <input id="addCatDesc" type="text" name="description" class="form-control" maxlength="255"
                           placeholder="Short description for creators, brands &amp; discovery"
                           value="<?= e($catOld ? old('description') : '') ?>">
                </div>
                <div class="form-group full">
                    <button type="submit" class="btn btn-primary btn-sm">Add Category</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2 style="margin:0 0 10px;font-size:1.05rem;">Add Subcategory</h2>
            <form action="<?= url('/admin/subcategories/store') ?>" method="POST" class="form-grid" data-submit-loading="Saving...">
                <?= csrf_field() ?>
                <input type="hidden" name="form_scope" value="subcategory">
                <div class="form-group full">
                    <label class="form-label" for="addSubParent">Parent Category <span class="req">*</span></label>
                    <?php $selectedParent = $subOld ? old('category_id') : ''; ?>
                    <select id="addSubParent" name="category_id" class="form-control" required>
                        <option value="">Select parent category</option>
                        <?php foreach ($allCategories as $c): ?>
                            <?php $cid = (int) ($c['id'] ?? 0); ?>
                            <option value="<?= $cid ?>" <?= (string) $cid === (string) $selectedParent ? 'selected' : '' ?>>
                                <?= e((string) ($c['name'] ?? '')) ?><?= (int) ($c['is_active'] ?? 1) === 0 ? ' (Inactive)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="addSubName">Subcategory Name <span class="req">*</span></label>
                    <input id="addSubName" type="text" name="name" class="form-control" maxlength="120" required
                           placeholder="e.g. Streetwear &amp; Lookbooks"
                           value="<?= e($subOld ? old('name') : '') ?>"
                           data-slug-source="add-sub-slug">
                </div>
                <div class="form-group">
                    <label class="form-label" for="addSubSlug">Slug (optional)</label>
                    <input id="addSubSlug" type="text" name="slug" class="form-control" maxlength="140"
                           placeholder="auto-generated-from-name"
                           value="<?= e($subOld ? old('slug') : '') ?>"
                           data-slug-target="add-sub-slug">
                    <small style="color:var(--text-muted);font-size:.76rem;">Unique inside the selected parent category.</small>
                </div>
                <div class="form-group">
                    <label class="form-label" for="addSubOrder">Display Order</label>
                    <input id="addSubOrder" type="number" name="sort_order" class="form-control" min="0" max="9999"
                           value="<?= e($subOld ? old('sort_order', '0') : '0') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="addSubActive">Status</label>
                    <?php $addSubActive = $subOld ? old('is_active', '1') : '1'; ?>
                    <select id="addSubActive" name="is_active" class="form-control">
                        <option value="1" <?= $addSubActive === '1' ? 'selected' : '' ?>>Active (visible)</option>
                        <option value="0" <?= $addSubActive === '0' ? 'selected' : '' ?>>Inactive (hidden)</option>
                    </select>
                </div>
                <div class="form-group full">
                    <button type="submit" class="btn btn-primary btn-sm">Add Subcategory</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.05rem;">Main Categories</h2>
    <?php if (empty($categories)): ?>
        <div class="alert alert-info" style="margin:0;">No categories found yet. Use the form above to add the first category.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Order</th>
                        <th>Linked Records</th>
                        <th>Status</th>
                        <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                        <?php
                        $cid = (int) ($c['id'] ?? 0);
                        $cName = (string) ($c['name'] ?? '');
                        $cSlug = (string) ($c['slug'] ?? '');
                        $cDesc = (string) ($c['description'] ?? '');
                        $cOrder = (int) ($c['sort_order'] ?? 0);
                        $cActive = (int) ($c['is_active'] ?? 0) === 1;
                        $cUsage = (int) ($c['usage_count'] ?? 0);
                        $cCanDelete = array_key_exists('can_delete', $c) ? (bool) $c['can_delete'] : ($cUsage === 0);

                        $refMap = [
                            'subcategories' => (int) ($c['subcategories_count'] ?? 0),
                            'profiles' => (int) ($c['profiles_count'] ?? 0) + (int) ($c['profile_subcategories_count'] ?? 0),
                            'profile links' => (int) ($c['profile_categories_count'] ?? 0),
                            'portfolio' => (int) ($c['portfolio_items_count'] ?? 0),
                            'requirements' => (int) ($c['requirements_count'] ?? 0) + (int) ($c['requirement_categories_count'] ?? 0),
                            'rankings' => (int) ($c['ranking_allocations_count'] ?? 0),
                            'history' => (int) ($c['ranking_history_count'] ?? 0),
                        ];
                        $refSummary = [];
                        foreach ($refMap as $lbl => $cnt) {
                            if ($cnt > 0) {
                                $refSummary[] = $cnt . ' ' . $lbl;
                            }
                        }
                        $refSummaryText = implode(', ', $refSummary);
                        $editPayload = json_encode([
                            'id' => $cid,
                            'name' => $cName,
                            'slug' => $cSlug,
                            'description' => $cDesc,
                            'sort_order' => $cOrder,
                            'is_active' => $cActive ? 1 : 0,
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        ?>
                        <tr>
                            <td>
                                <strong><?= e($cName) ?></strong>
                                <?php if ($cDesc !== ''): ?>
                                    <div style="font-size:.78rem;color:var(--text-muted);"><?= e($cDesc) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><code><?= e($cSlug) ?></code></td>
                            <td><?= $cOrder ?></td>
                            <td>
                                <?php if ($cUsage === 0): ?>
                                    <span class="pill pill-slate">0 linked</span>
                                <?php else: ?>
                                    <span class="pill pill-amber" title="<?= e($refSummaryText) ?>"><?= $cUsage ?> linked</span>
                                    <?php if ($refSummaryText !== ''): ?>
                                        <div style="font-size:.74rem;color:var(--text-muted);margin-top:2px;"><?= e($refSummaryText) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="pill <?= $cActive ? 'pill-verified' : 'pill-danger' ?>">
                                    <?= $cActive ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <?php if ($canManage): ?>
                                <td>
                                    <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                        <button type="button"
                                                class="btn btn-outline btn-sm"
                                                data-edit-category="<?= e((string) $editPayload) ?>"
                                                data-update-url="<?= e(url('/admin/categories/' . $cid . '/update')) ?>">
                                            Edit
                                        </button>
                                        <form action="<?= url('/admin/categories/' . $cid . '/toggle') ?>" method="POST" style="margin:0;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                <?= $cActive ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <?php if ($cCanDelete): ?>
                                            <form action="<?= url('/admin/categories/' . $cid . '/delete') ?>" method="POST" style="margin:0;"
                                                  data-confirm="Permanently delete unused category &quot;<?= e($cName) ?>&quot;? This cannot be undone.">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-ghost btn-sm" disabled
                                                    title="In use (<?= e($refSummaryText !== '' ? $refSummaryText : $cUsage . ' linked records') ?>). Deactivate instead.">
                                                In Use
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin:0 0 10px;font-size:1.05rem;">Subcategories</h2>
    <?php if (empty($subcategories)): ?>
        <div class="alert alert-info" style="margin:0;">No subcategories found yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Parent Category</th>
                        <th>Subcategory</th>
                        <th>Slug</th>
                        <th>Order</th>
                        <th>Linked Records</th>
                        <th>Status</th>
                        <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subcategories as $s): ?>
                        <?php
                        $sid = (int) ($s['id'] ?? 0);
                        $sCatId = (int) ($s['category_id'] ?? 0);
                        $sCatName = (string) ($s['category_name'] ?? '');
                        $sCatActive = (int) ($s['category_is_active'] ?? 1) === 1;
                        $sName = (string) ($s['name'] ?? '');
                        $sSlug = (string) ($s['slug'] ?? '');
                        $sOrder = (int) ($s['sort_order'] ?? 0);
                        $sActive = (int) ($s['is_active'] ?? 0) === 1;
                        $sUsage = (int) ($s['usage_count'] ?? 0);
                        $sCanDelete = array_key_exists('can_delete', $s) ? (bool) $s['can_delete'] : ($sUsage === 0);

                        $subRefs = [];
                        $subProfTotal = (int) ($s['profiles_count'] ?? 0) + (int) ($s['profile_subcategories_count'] ?? 0);
                        $subReqTotal = (int) ($s['requirements_count'] ?? 0) + (int) ($s['requirement_subcategories_count'] ?? 0);
                        $subPiTotal = (int) ($s['portfolio_items_count'] ?? 0);
                        if ($subProfTotal > 0) {
                            $subRefs[] = $subProfTotal . ' profiles';
                        }
                        if ($subReqTotal > 0) {
                            $subRefs[] = $subReqTotal . ' requirements';
                        }
                        if ($subPiTotal > 0) {
                            $subRefs[] = $subPiTotal . ' portfolio';
                        }
                        $subRefText = implode(', ', $subRefs);

                        $editSubPayload = json_encode([
                            'id' => $sid,
                            'category_id' => $sCatId,
                            'name' => $sName,
                            'slug' => $sSlug,
                            'sort_order' => $sOrder,
                            'is_active' => $sActive ? 1 : 0,
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        ?>
                        <tr>
                            <td>
                                <span class="pill <?= $sCatActive ? 'pill-indigo' : 'pill-slate' ?>">
                                    <?= e($sCatName) ?><?= !$sCatActive ? ' (Inactive)' : '' ?>
                                </span>
                            </td>
                            <td><strong><?= e($sName) ?></strong></td>
                            <td><code><?= e($sSlug) ?></code></td>
                            <td><?= $sOrder ?></td>
                            <td>
                                <?php if ($sUsage === 0): ?>
                                    <span class="pill pill-slate">0 linked</span>
                                <?php else: ?>
                                    <span class="pill pill-amber" title="<?= e($subRefText) ?>"><?= $sUsage ?> linked</span>
                                    <?php if ($subRefText !== ''): ?>
                                        <div style="font-size:.74rem;color:var(--text-muted);margin-top:2px;"><?= e($subRefText) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="pill <?= $sActive ? 'pill-verified' : 'pill-danger' ?>">
                                    <?= $sActive ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <?php if ($canManage): ?>
                                <td>
                                    <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                        <button type="button"
                                                class="btn btn-outline btn-sm"
                                                data-edit-subcategory="<?= e((string) $editSubPayload) ?>"
                                                data-update-url="<?= e(url('/admin/subcategories/' . $sid . '/update')) ?>">
                                            Edit
                                        </button>
                                        <form action="<?= url('/admin/subcategories/' . $sid . '/toggle') ?>" method="POST" style="margin:0;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                <?= $sActive ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <?php if ($sCanDelete): ?>
                                            <form action="<?= url('/admin/subcategories/' . $sid . '/delete') ?>" method="POST" style="margin:0;"
                                                  data-confirm="Permanently delete unused subcategory &quot;<?= e($sName) ?>&quot;? This cannot be undone.">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-ghost btn-sm" disabled
                                                    title="In use (<?= e($subRefText !== '' ? $subRefText : $sUsage . ' linked records') ?>). Deactivate instead.">
                                                In Use
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($canManage): ?>
    <div id="editCategoryModal" class="cz-modal" role="dialog" aria-modal="true" aria-labelledby="editCategoryModalTitle">
        <div class="cz-modal-dialog" style="max-width:560px;">
            <div class="cz-modal-head">
                <strong id="editCategoryModalTitle">Edit Main Category</strong>
                <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Close modal">&times;</button>
            </div>
            <div class="cz-modal-body">
                <form id="editCategoryForm" action="<?= url('/admin/categories') ?>" method="POST" class="form-grid" data-submit-loading="Updating...">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="editCatName">Category Name <span class="req">*</span></label>
                        <input id="editCatName" type="text" name="name" class="form-control" maxlength="120" required data-slug-source="edit-cat-slug">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editCatSlug">Slug</label>
                        <input id="editCatSlug" type="text" name="slug" class="form-control" maxlength="140" data-slug-target="edit-cat-slug">
                        <small style="color:var(--text-muted);font-size:.76rem;">Updating slug changes discovery URL references cleanly while preserving ID.</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editCatOrder">Display Order</label>
                        <input id="editCatOrder" type="number" name="sort_order" class="form-control" min="0" max="9999" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editCatActive">Status</label>
                        <select id="editCatActive" name="is_active" class="form-control">
                            <option value="1">Active (visible)</option>
                            <option value="0">Inactive (hidden)</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label" for="editCatDesc">Description</label>
                        <input id="editCatDesc" type="text" name="description" class="form-control" maxlength="255">
                    </div>
                    <div class="form-group full" style="display:flex;justify-content:flex-end;gap:8px;flex-direction:row;">
                        <button type="button" class="btn btn-outline btn-sm" data-modal-close>Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="editSubcategoryModal" class="cz-modal" role="dialog" aria-modal="true" aria-labelledby="editSubcategoryModalTitle">
        <div class="cz-modal-dialog" style="max-width:560px;">
            <div class="cz-modal-head">
                <strong id="editSubcategoryModalTitle">Edit Subcategory</strong>
                <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Close modal">&times;</button>
            </div>
            <div class="cz-modal-body">
                <form id="editSubcategoryForm" action="<?= url('/admin/subcategories/store') ?>" method="POST" class="form-grid" data-submit-loading="Updating...">
                    <?= csrf_field() ?>
                    <div class="form-group full">
                        <label class="form-label" for="editSubCatId">Parent Category <span class="req">*</span></label>
                        <select id="editSubCatId" name="category_id" class="form-control" required>
                            <?php foreach ($allCategories as $c): ?>
                                <option value="<?= (int) ($c['id'] ?? 0) ?>">
                                    <?= e((string) ($c['name'] ?? '')) ?><?= (int) ($c['is_active'] ?? 1) === 0 ? ' (Inactive)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="editSubMoveNote" style="color:var(--text-muted);font-size:.76rem;">Unused subcategories can be moved safely to another parent category.</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editSubName">Subcategory Name <span class="req">*</span></label>
                        <input id="editSubName" type="text" name="name" class="form-control" maxlength="120" required data-slug-source="edit-sub-slug">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editSubSlug">Slug</label>
                        <input id="editSubSlug" type="text" name="slug" class="form-control" maxlength="140" data-slug-target="edit-sub-slug">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editSubOrder">Display Order</label>
                        <input id="editSubOrder" type="number" name="sort_order" class="form-control" min="0" max="9999" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editSubActive">Status</label>
                        <select id="editSubActive" name="is_active" class="form-control">
                            <option value="1">Active (visible)</option>
                            <option value="0">Inactive (hidden)</option>
                        </select>
                    </div>
                    <div class="form-group full" style="display:flex;justify-content:flex-end;gap:8px;flex-direction:row;">
                        <button type="button" class="btn btn-outline btn-sm" data-modal-close>Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
