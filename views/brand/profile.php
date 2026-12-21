<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;">
        <div>
            <span class="pill pill-indigo">Brand Profile</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Brand Profile &amp; Media</h1>
            <p class="muted" style="margin:0;">Completion: <strong><?= (int) ($completion['percent'] ?? 0) ?>%</strong> &middot; Public text fields block direct contact leaks.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if (!empty($profile['username'])): ?>
                <a href="<?= url('/brands/' . rawurlencode((string) $profile['username'])) ?>" class="btn btn-outline btn-sm">View Public Page</a>
            <?php endif; ?>
            <a href="<?= url('/brand/dashboard') ?>" class="btn btn-outline btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <form action="<?= url('/brand/profile') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="bpName">Brand / Business Name <span class="req">*</span></label>
                <input id="bpName" type="text" name="display_name" class="form-control <?= isset($errors['display_name']) ? 'is-invalid' : '' ?>" value="<?= old('display_name', (string) ($profile['display_name'] ?? '')) ?>" required>
                <?= field_error($errors, 'display_name') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="bpTagline">Brand Headline / Tagline</label>
                <input id="bpTagline" type="text" name="tagline" class="form-control <?= isset($errors['tagline']) ? 'is-invalid' : '' ?>" value="<?= old('tagline', (string) ($profile['tagline'] ?? '')) ?>" placeholder="Clean botanical skincare for modern India">
                <?= field_error($errors, 'tagline') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="bpCategory">Business Category <span class="req">*</span></label>
                <select id="bpCategory" name="category_id" class="form-control <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                    <option value="">Select category...</option>
                    <?php $selectedCat = old('category_id', (string) ($profile['category_id'] ?? '')); ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $selectedCat === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category_id') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="bpWebsite">Website URL (Optional)</label>
                <input id="bpWebsite" type="url" name="website_url" class="form-control <?= isset($errors['website_url']) ? 'is-invalid' : '' ?>" value="<?= old('website_url', (string) ($profile['website_url'] ?? '')) ?>" placeholder="https://yourbrand.com">
                <?= field_error($errors, 'website_url') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="bpCity">City <span class="req">*</span></label>
                <select id="bpCity" name="city_id" class="form-control <?= isset($errors['city_id']) ? 'is-invalid' : '' ?>" data-city-select required>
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
                <label class="form-label" for="bpLocality">Locality / Area</label>
                <select id="bpLocality" name="locality_id" class="form-control <?= isset($errors['locality_id']) ? 'is-invalid' : '' ?>" data-locality-select>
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
                <label class="form-label" for="bpLogo">Brand Logo (JPG, PNG, WEBP &middot; Max 5 MB)</label>
                <input id="bpLogo" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['avatar']) ? 'is-invalid' : '' ?>" data-preview-target="bpLogoPreview">
                <div class="image-preview-box">
                    <img id="bpLogoPreview" src="<?= !empty($profile['avatar_path']) ? e((string) $profile['avatar_path']) : '' ?>" alt="Brand Logo Preview" class="image-preview-thumb" style="<?= empty($profile['avatar_path']) ? 'display:none;' : '' ?>">
                </div>
                <?= field_error($errors, 'avatar') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="bpCover">Cover Banner (JPG, PNG, WEBP &middot; Max 5 MB)</label>
                <input id="bpCover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['cover']) ? 'is-invalid' : '' ?>" data-preview-target="bpCoverPreview">
                <div class="image-preview-box">
                    <img id="bpCoverPreview" src="<?= !empty($profile['cover_path']) ? e((string) $profile['cover_path']) : '' ?>" alt="Cover Preview" class="image-preview-cover" style="<?= empty($profile['cover_path']) ? 'display:none;' : '' ?>">
                </div>
                <?= field_error($errors, 'cover') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="bpBio">Brand Description</label>
                <textarea id="bpBio" name="bio" rows="4" class="form-control <?= isset($errors['bio']) ? 'is-invalid' : '' ?>" placeholder="Describe your brand, products, and collaboration goals (do not include phone/email here)..."><?= old('bio', (string) ($profile['bio'] ?? '')) ?></textarea>
                <?= field_error($errors, 'bio') ?>
            </div>
        </div>

        <div style="margin-top:22px;display:flex;gap:12px;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving Profile...">Save Brand Profile</button>
            <a href="<?= url('/brand/dashboard') ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
