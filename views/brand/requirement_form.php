<?php
$isEdit = $requirement !== null;
$actionUrl = $isEdit ? url('/brand/requirements/' . (int) $requirement['id'] . '/update') : url('/brand/requirements/store');
$val = static function (string $key, string $default = '') use ($requirement): string {
    return old($key, (string) ($requirement[$key] ?? $default));
};
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-indigo"><?= $isEdit ? 'Edit Requirement' : 'New Campaign Brief' ?></span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= $isEdit ? 'Update Requirement' : 'Post a Brand Requirement' ?></h1>
            <p class="muted" style="margin:0;">Save as a draft or submit for admin moderation. Once approved, COLLABZA distributes it to eligible creators.</p>
        </div>
        <a href="<?= url('/brand/requirements') ?>" class="btn btn-outline btn-sm">Back to Requirements</a>
    </div>

    <form action="<?= $actionUrl ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group full">
                <label class="form-label" for="reqTitle">Requirement Title <span class="req">*</span></label>
                <input id="reqTitle" type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= e($val('title')) ?>" placeholder="e.g. Festive Fashion Lookbook Photography in Ahmedabad" required>
                <?= field_error($errors, 'title') ?>
            </div>

            <?php
            $oldInput = \App\Core\Session::get('_old_input', []);
            $msTree = $categoryTree ?? [];
            $msSelectedCatIds = is_array($oldInput) && isset($oldInput['service_category_ids']) && is_array($oldInput['service_category_ids'])
                ? $oldInput['service_category_ids']
                : ($selectedCategoryIds ?? (!empty($requirement['category_id']) ? [(int) $requirement['category_id']] : []));
            $msSelectedSubIds = is_array($oldInput) && isset($oldInput['service_subcategory_ids']) && is_array($oldInput['service_subcategory_ids'])
                ? $oldInput['service_subcategory_ids']
                : ($selectedSubcategoryIds ?? (!empty($requirement['subcategory_id']) ? [(int) $requirement['subcategory_id']] : []));
            $msWidgetId = 'reqMultiServices';
            $msTitle = 'Required Categories & Services';
            $msSubtitle = 'Select one or more campaign categories and specific services needed. Matching distributes leads to eligible creators offering those services.';
            $msError = (string) ($errors['category_id'] ?? ($errors['subcategory_id'] ?? ''));
            ?>
            <div class="form-group full">
                <?php if ($msTree !== []): ?>
                    <?php require dirname(__DIR__) . '/partials/multi_service_selector.php'; ?>
                <?php else: ?>
                    <label class="form-label" for="reqCat">Primary Category <span class="req">*</span></label>
                    <select id="reqCat" name="category_id" class="form-control <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= $val('category_id') === (string) $cat['id'] ? 'selected' : '' ?>><?= e((string) $cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'category_id') ?>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="reqProfType">Required Creator Type</label>
                <select id="reqProfType" name="required_professional_type" class="form-control">
                    <?php foreach (['any' => 'Any Matching Professional', 'influencer' => 'Influencer / Creator', 'designer' => 'Graphic Designer', 'photographer' => 'Photographer', 'videographer' => 'Videographer', 'production_team' => 'Production Team', 'agency' => 'Creative Agency'] as $pk => $pl): ?>
                        <option value="<?= e($pk) ?>" <?= $val('required_professional_type', 'any') === $pk ? 'selected' : '' ?>><?= e($pl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="reqType">Requirement Type</label>
                <input id="reqType" type="text" name="requirement_type" class="form-control" value="<?= e($val('requirement_type', 'campaign')) ?>" placeholder="Campaign / Product Shoot / Retainer">
            </div>

            <div class="form-group">
                <label class="form-label" for="reqCity">Target City</label>
                <select id="reqCity" name="city_id" class="form-control <?= isset($errors['city_id']) ? 'is-invalid' : '' ?>" data-dependent-target="reqLocality">
                    <option value="">Select City (or mark Remote)</option>
                    <?php foreach ($cities as $ct): ?>
                        <option value="<?= (int) $ct['id'] ?>" <?= $val('city_id') === (string) $ct['id'] ? 'selected' : '' ?>><?= e((string) $ct['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'city_id') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="reqLocality">Target Locality</label>
                <select id="reqLocality" name="locality_id" class="form-control">
                    <option value="">Whole City</option>
                    <?php foreach ($localities as $lc): ?>
                        <option value="<?= (int) $lc['id'] ?>" data-parent="<?= (int) $lc['city_id'] ?>" <?= $val('locality_id') === (string) $lc['id'] ? 'selected' : '' ?>><?= e((string) $lc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="reqBMin">Minimum Budget (INR)</label>
                <input id="reqBMin" type="number" step="0.01" min="0" name="budget_min" class="form-control" value="<?= e($val('budget_min')) ?>" placeholder="15000">
            </div>

            <div class="form-group">
                <label class="form-label" for="reqBMax">Maximum Budget (INR)</label>
                <input id="reqBMax" type="number" step="0.01" min="0" name="budget_max" class="form-control" value="<?= e($val('budget_max')) ?>" placeholder="35000">
            </div>

            <div class="form-group">
                <label class="form-label" for="reqNeeded">Creators Needed</label>
                <input id="reqNeeded" type="number" min="1" name="creators_needed" class="form-control" value="<?= e($val('creators_needed', '1')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="reqDeadline">Application Deadline</label>
                <input id="reqDeadline" type="date" name="deadline" min="<?= date('Y-m-d') ?>" class="form-control" value="<?= e($val('deadline')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="reqStart">Expected Start Date</label>
                <input id="reqStart" type="date" name="start_date" class="form-control" value="<?= e($val('start_date')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="reqDuration">Project Duration</label>
                <input id="reqDuration" type="text" name="project_duration" class="form-control" value="<?= e($val('project_duration')) ?>" placeholder="e.g. 2 Weeks">
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_remote" value="1" <?= $val('is_remote') === '1' ? 'checked' : '' ?>>
                    <span>Remote / Online collaboration permitted</span>
                </label>
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_negotiable" value="1" <?= $val('is_negotiable') === '1' ? 'checked' : '' ?>>
                    <span>Budget is negotiable</span>
                </label>
            </div>

            <div class="form-group full">
                <label class="form-label" for="reqDesc">Detailed Description <span class="req">*</span></label>
                <textarea id="reqDesc" name="description" rows="4" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" placeholder="Describe brand tone, campaign goals, shooting/design requirements..." required><?= e($val('description')) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="reqDeliv">Deliverables</label>
                <textarea id="reqDeliv" name="deliverables" rows="2" class="form-control" placeholder="e.g. 20 retouched stills + 3 reels"><?= e($val('deliverables')) ?></textarea>
            </div>

            <div class="form-group full">
                <label class="form-label" for="reqInstr">Additional Instructions</label>
                <textarea id="reqInstr" name="additional_instructions" rows="2" class="form-control"><?= e($val('additional_instructions')) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="reqLinks">Reference Links (One URL per line)</label>
                <textarea id="reqLinks" name="reference_links_text" rows="2" class="form-control" placeholder="https://drive.google.com/..."><?= e(old('reference_links_text')) ?></textarea>
                <?= field_error($errors, 'reference_links_text') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="reqFile">Optional Reference File (JPG, PNG, PDF · Max 8 MB)</label>
                <input id="reqFile" type="file" name="attachment" accept="image/jpeg,image/png,application/pdf" class="form-control">
                <?= field_error($errors, 'attachment') ?>
            </div>
        </div>

        <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;">
            <button type="submit" name="submit_action" value="submit" class="btn btn-primary" data-loading-text="Submitting...">Submit for Admin Approval</button>
            <button type="submit" name="submit_action" value="draft" class="btn btn-outline">Save as Draft</button>
        </div>
    </form>
</div>

<?php
if (!empty($categories) && !$isEdit) {
    $csrCategories = $categories;
    $csrReturnTo = '/brand/requirements/create';
    $csrMyRequests = $myCustomRequests ?? [];
    require dirname(__DIR__) . '/partials/custom_service_request_box.php';
}
?>
