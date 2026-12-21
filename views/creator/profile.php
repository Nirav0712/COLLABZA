<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;">
        <div>
            <span class="pill pill-indigo">Creator Profile</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Creator Profile &amp; Media</h1>
            <p class="muted" style="margin:0;">Completion: <strong><?= (int) ($completion['percent'] ?? 0) ?>%</strong> &middot; Direct contact info in public text is blocked automatically.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if (!empty($profile['username'])): ?>
                <a href="<?= url('/creators/' . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline btn-sm">View Public Profile</a>
            <?php endif; ?>
            <a href="<?= url('/creator/dashboard') ?>" class="btn btn-outline btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <form action="<?= url('/creator/profile') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="cpDisplayName">Professional Display Name <span class="req">*</span></label>
                <input id="cpDisplayName" type="text" name="display_name" class="form-control <?= isset($errors['display_name']) ? 'is-invalid' : '' ?>" value="<?= old('display_name', (string) ($profile['display_name'] ?? '')) ?>" required>
                <?= field_error($errors, 'display_name') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpHeadline">Professional Headline</label>
                <input id="cpHeadline" type="text" name="tagline" class="form-control <?= isset($errors['tagline']) ? 'is-invalid' : '' ?>" value="<?= old('tagline', (string) ($profile['tagline'] ?? '')) ?>" placeholder="Commercial Reels Director &amp; Product Photographer">
                <?= field_error($errors, 'tagline') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpType">Professional Role <span class="req">*</span></label>
                <select id="cpType" name="account_type" class="form-control <?= isset($errors['account_type']) ? 'is-invalid' : '' ?>" required>
                    <?php $selectedType = old('account_type', (string) ($profile['account_type'] ?? 'influencer')); ?>
                    <?php foreach ($creatorTypes as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'account_type') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpStartingPrice">Starting Price (INR, Optional)</label>
                <input id="cpStartingPrice" type="number" step="0.01" min="0" name="starting_price" class="form-control <?= isset($errors['starting_price']) ? 'is-invalid' : '' ?>" value="<?= old('starting_price', (string) ($profile['starting_price'] ?? '')) ?>" placeholder="15000">
                <?= field_error($errors, 'starting_price') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpCategory">Primary Category <span class="req">*</span></label>
                <select id="cpCategory" name="category_id" class="form-control <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" data-category-select required>
                    <option value="">Select category...</option>
                    <?php $selectedCat = old('category_id', (string) ($profile['category_id'] ?? '')); ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $selectedCat === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category_id') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpSubcategory">Specialty / Subcategory</label>
                <select id="cpSubcategory" name="subcategory_id" class="form-control <?= isset($errors['subcategory_id']) ? 'is-invalid' : '' ?>" data-subcategory-select>
                    <option value="">Select specialty (optional)...</option>
                    <?php $selectedSub = old('subcategory_id', (string) ($profile['subcategory_id'] ?? '')); ?>
                    <?php foreach ($subcategories as $sub): ?>
                        <option value="<?= (int) $sub['id'] ?>" data-category-id="<?= (int) $sub['category_id'] ?>" <?= $selectedSub === (string) $sub['id'] ? 'selected' : '' ?>>
                            <?= e($sub['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'subcategory_id') ?>
            </div>

            <div class="form-group full">
                <label class="form-label">Additional Professional Categories (Optional)</label>
                <div class="chip-grid">
                    <?php $checkedAdd = $additionalCategoryIds ?? []; ?>
                    <?php foreach ($categories as $cat): ?>
                        <label class="chip-check">
                            <input type="checkbox" name="additional_categories[]" value="<?= (int) $cat['id'] ?>" <?= in_array((int) $cat['id'], $checkedAdd, true) ? 'checked' : '' ?>>
                            <span><?= e($cat['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpCity">City <span class="req">*</span></label>
                <select id="cpCity" name="city_id" class="form-control <?= isset($errors['city_id']) ? 'is-invalid' : '' ?>" data-city-select required>
                    <option value="">Select city...</option>
                    <?php $selectedCity = old('city_id', (string) ($profile['city_id'] ?? '')); ?>
                    <?php foreach ($cities as $city): ?>
                        <option value="<?= (int) $city['id'] ?>" <?= $selectedCity === (string) $city['id'] ? 'selected' : '' ?>>
                            <?= e($city['name']) ?><?= !empty($city['state_name']) ? ', ' . e($city['state_name']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'city_id') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpLocality">Locality / Area</label>
                <select id="cpLocality" name="locality_id" class="form-control <?= isset($errors['locality_id']) ? 'is-invalid' : '' ?>" data-locality-select>
                    <option value="">Select locality (optional)...</option>
                    <?php $selectedLoc = old('locality_id', (string) ($profile['locality_id'] ?? '')); ?>
                    <?php foreach ($localities as $loc): ?>
                        <option value="<?= (int) $loc['id'] ?>" data-city-id="<?= (int) $loc['city_id'] ?>" <?= $selectedLoc === (string) $loc['id'] ? 'selected' : '' ?>>
                            <?= e($loc['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'locality_id') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpLanguages">Languages</label>
                <input id="cpLanguages" type="text" name="languages" class="form-control <?= isset($errors['languages']) ? 'is-invalid' : '' ?>" value="<?= old('languages', (string) ($profile['languages'] ?? '')) ?>" placeholder="English, Hindi, Gujarati">
                <?= field_error($errors, 'languages') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpExperience">Experience</label>
                <input id="cpExperience" type="text" name="experience" class="form-control <?= isset($errors['experience']) ? 'is-invalid' : '' ?>" value="<?= old('experience', (string) ($profile['experience'] ?? '')) ?>" placeholder="5+ years">
                <?= field_error($errors, 'experience') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="cpWebsite">Website URL (Optional)</label>
                <input id="cpWebsite" type="url" name="website_url" class="form-control <?= isset($errors['website_url']) ? 'is-invalid' : '' ?>" value="<?= old('website_url', (string) ($profile['website_url'] ?? '')) ?>" placeholder="https://yourportfolio.com">
                <?= field_error($errors, 'website_url') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpSkills">Skills (Comma-separated)</label>
                <input id="cpSkills" type="text" name="skills" class="form-control <?= isset($errors['skills']) ? 'is-invalid' : '' ?>" value="<?= old('skills', (string) ($profile['skills'] ?? '')) ?>" placeholder="Reels Editing, Color Grading, Product Lighting">
                <?= field_error($errors, 'skills') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpServices">Services Offered</label>
                <input id="cpServices" type="text" name="services_offered" class="form-control <?= isset($errors['services_offered']) ? 'is-invalid' : '' ?>" value="<?= old('services_offered', (string) ($profile['services_offered'] ?? '')) ?>" placeholder="Brand Reels, Commercial Shoots, Lookbooks">
                <?= field_error($errors, 'services_offered') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpAvatar">Profile Photo (JPG, PNG, WEBP &middot; Max 5 MB)</label>
                <input id="cpAvatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['avatar']) ? 'is-invalid' : '' ?>" data-preview-target="cpAvatarPreview">
                <div class="image-preview-box">
                    <img id="cpAvatarPreview" src="<?= !empty($profile['avatar_path']) ? e((string) $profile['avatar_path']) : '' ?>" alt="Profile Photo Preview" class="image-preview-thumb" style="<?= empty($profile['avatar_path']) ? 'display:none;' : '' ?>">
                </div>
                <?= field_error($errors, 'avatar') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="cpCover">Cover / Banner Image (JPG, PNG, WEBP &middot; Max 5 MB)</label>
                <input id="cpCover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['cover']) ? 'is-invalid' : '' ?>" data-preview-target="cpCoverPreview">
                <div class="image-preview-box">
                    <img id="cpCoverPreview" src="<?= !empty($profile['cover_path']) ? e((string) $profile['cover_path']) : '' ?>" alt="Cover Preview" class="image-preview-cover" style="<?= empty($profile['cover_path']) ? 'display:none;' : '' ?>">
                </div>
                <?= field_error($errors, 'cover') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="cpBio">About / Biography</label>
                <textarea id="cpBio" name="bio" rows="4" class="form-control <?= isset($errors['bio']) ? 'is-invalid' : '' ?>" placeholder="Share your creative background, notable campaigns, and workflow (do not include mobile or email here)..."><?= old('bio', (string) ($profile['bio'] ?? '')) ?></textarea>
                <?= field_error($errors, 'bio') ?>
            </div>
        </div>

        <div style="margin-top:22px;display:flex;gap:12px;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving Profile...">Save Creator Profile</button>
            <a href="<?= url('/creator/dashboard') ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
