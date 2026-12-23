<section class="page-header">
    <div class="container" style="max-width:860px;">
        <span class="pill pill-indigo">Direct Superadmin Desk</span>
        <h1>Submit an Inquiry</h1>
        <p>Reach the COLLABZA platform team for partnerships, brand/creator collaborations, membership questions, or press inquiries. For existing account support, <a href="<?= url('/support') ?>" style="color:var(--brand-primary);font-weight:700;">visit the Support Desk</a>.</p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:860px;">
        <div class="card">
            <form action="<?= url('/contact') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
                <?= csrf_field() ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="inqName">Full Name <span class="req">*</span></label>
                        <input id="inqName" type="text" name="name" class="form-control" maxlength="120" value="<?= old('name') ?>" required placeholder="Your name">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="inqEmail">Email Address <span class="req">*</span></label>
                        <input id="inqEmail" type="email" name="email" class="form-control" maxlength="191" value="<?= old('email') ?>" required placeholder="name@company.com">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="inqOrg">Organization / Brand (Optional)</label>
                        <input id="inqOrg" type="text" name="organization" class="form-control" maxlength="150" value="<?= old('organization') ?>" placeholder="Studio or Brand name">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="inqCity">City (Optional)</label>
                        <input id="inqCity" type="text" name="city_name" class="form-control" maxlength="120" value="<?= old('city_name') ?>" placeholder="e.g. Ahmedabad, Mumbai">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="inqType">Inquiry Type <span class="req">*</span></label>
                        <select id="inqType" name="inquiry_type" class="form-control" required>
                            <?php foreach ($inquiryTypes as $tk => $tLabel): ?>
                                <option value="<?= e($tk) ?>" <?= old('inquiry_type', 'general') === $tk ? 'selected' : '' ?>><?= e($tLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="inqSubject">Subject <span class="req">*</span></label>
                        <input id="inqSubject" type="text" name="subject" class="form-control" maxlength="200" value="<?= old('subject') ?>" required placeholder="Brief summary of your inquiry">
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="inqMsg">Message <span class="req">*</span></label>
                        <textarea id="inqMsg" name="message" class="form-control" rows="5" maxlength="4000" required placeholder="Share full context so our team can assist cleanly..."><?= old('message') ?></textarea>
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="inqFile">Attachment (Optional — JPG, PNG, or PDF up to 8 MB)</label>
                        <input id="inqFile" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
                    </div>
                </div>

                <div style="margin-top:18px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center;">
                    <span class="muted" style="font-size:0.84rem;">All inquiries are reviewed confidentially by COLLABZA administration.</span>
                    <button type="submit" class="btn btn-primary btn-lg" data-loading-text="Submitting Inquiry...">Send Inquiry</button>
                </div>
            </form>
        </div>
    </div>
</section>
