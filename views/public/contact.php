<?php
$isLoggedIn = !empty($authUser) && !empty($authUser['id']);
$oldSection = old('form_section', '');
$activeTab = $oldSection === 'support' || !empty($createdTicketNotice) || (($initialTab ?? 'inquiry') === 'support')
    ? 'support'
    : 'inquiry';

$cHero = ($cms ?? [])['hero'] ?? [];
$userTypes = $userTypes ?? \App\Services\InquiryService::USER_TYPES;
$supportCategories = $supportCategories ?? [];
$supportPriorities = $supportPriorities ?? \App\Services\SupportService::PRIORITIES;
$supportGuestRoles = $supportGuestRoles ?? \App\Services\SupportService::GUEST_ROLES;
?>
<section class="page-header">
    <div class="container" style="max-width:840px;text-align:center;">
        <span class="pill pill-indigo"><?= e((string) ($cHero['extra']['badge'] ?? 'Get in Touch')) ?></span>
        <h1><?= e((string) ($cHero['title'] ?? 'Contact COLLABZA')) ?></h1>
        <p style="margin:0 auto;max-width:640px;">
            <?= e((string) ($cHero['subtitle'] ?? 'Reach our partnership desk for business inquiries or open an account and technical support ticket. Direct phone numbers and emails stay private to protect our community.')) ?>
        </p>
    </div>
</section>

<?php if (!empty($createdTicketNotice) && is_array($createdTicketNotice)): ?>
    <section class="section" style="padding-bottom:0;">
        <div class="container" style="max-width:840px;">
            <div class="card" style="border:2px solid var(--brand-primary);background:rgba(40,103,232,0.06);">
                <span class="pill pill-verified">Support Ticket Created</span>
                <h2 style="margin:8px 0 6px;font-size:1.2rem;">Save Your Ticket Reference &amp; Verification Code</h2>
                <p style="margin:0 0 10px;">
                    Ticket Reference: <strong style="font-size:1.05rem;"><code><?= e((string) ($createdTicketNotice['ticket_ref'] ?? '')) ?></code></strong> &middot;
                    Verification Code: <strong style="font-size:1.05rem;"><code><?= e((string) ($createdTicketNotice['guest_access_code'] ?? '')) ?></code></strong>
                </p>
                <p class="muted" style="margin:0 0 12px;font-size:0.86rem;">Keep this verification code safe. You will need both your email address and verification code to check support replies privately.</p>
                <a href="<?= url('/support/ticket/' . rawurlencode((string) ($createdTicketNotice['ticket_ref'] ?? ''))) ?>" class="btn btn-primary btn-sm">Open Ticket Thread &rarr;</a>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="section">
    <div class="container" style="max-width:840px;">
        <div style="text-align:center;">
            <div class="contact-switch" role="tablist" aria-label="Contact Form Type">
                <button type="button"
                        class="contact-switch-btn <?= $activeTab === 'inquiry' ? 'is-active' : '' ?>"
                        data-contact-tab="inquiry"
                        role="tab"
                        aria-selected="<?= $activeTab === 'inquiry' ? 'true' : 'false' ?>"
                        aria-controls="panelGeneralInquiry">
                    General Inquiry
                </button>
                <button type="button"
                        class="contact-switch-btn <?= $activeTab === 'support' ? 'is-active' : '' ?>"
                        data-contact-tab="support"
                        role="tab"
                        aria-selected="<?= $activeTab === 'support' ? 'true' : 'false' ?>"
                        aria-controls="panelSupportTicket">
                    Support Ticket
                </button>
            </div>
        </div>

        <div class="card">
            <!-- PANEL 1: GENERAL INQUIRY -->
            <div id="panelGeneralInquiry" class="contact-panel <?= $activeTab === 'inquiry' ? 'is-active' : '' ?>" data-contact-panel="inquiry" role="tabpanel" <?= $activeTab === 'inquiry' ? '' : 'hidden' ?>>
                <h2 style="margin:0 0 6px;font-size:1.35rem;">Send a General Inquiry</h2>
                <p class="muted" style="margin:0 0 18px;font-size:0.92rem;">
                    For brand partnerships, creator collaborations, agency onboarding, press requests, or general platform questions.
                </p>

                <form action="<?= url('/contact/inquiry') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_section" value="inquiry">
                    <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                        <label for="inqHp">Leave blank</label>
                        <input id="inqHp" type="text" name="company_website_hp" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="inqName">Full Name <span class="req">*</span></label>
                            <input id="inqName" type="text" name="name" class="form-control" maxlength="120" value="<?= $oldSection === 'inquiry' ? old('name') : ($isLoggedIn ? e((string) ($authUser['full_name'] ?? '')) : '') ?>" required placeholder="Your full name">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="inqEmail">Email Address <span class="req">*</span></label>
                            <input id="inqEmail" type="email" name="email" class="form-control" maxlength="191" value="<?= $oldSection === 'inquiry' ? old('email') : ($isLoggedIn ? e((string) ($authUser['email'] ?? '')) : '') ?>" required placeholder="name@company.com">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="inqMobile">Mobile Number (Optional)</label>
                            <input id="inqMobile" type="tel" name="mobile_number" class="form-control" maxlength="20" value="<?= $oldSection === 'inquiry' ? old('mobile_number') : '' ?>" placeholder="+91 98XXXXXXXX">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="inqUserType">I Am A <span class="req">*</span></label>
                            <select id="inqUserType" name="user_type" class="form-control" required>
                                <?php foreach ($userTypes as $uk => $uLabel): ?>
                                    <option value="<?= e($uk) ?>" <?= ($oldSection === 'inquiry' ? old('user_type', 'brand') : 'brand') === $uk ? 'selected' : '' ?>><?= e($uLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="inqType">Inquiry Category <span class="req">*</span></label>
                            <select id="inqType" name="inquiry_type" class="form-control" required>
                                <?php foreach ($inquiryTypes as $tk => $tLabel): ?>
                                    <option value="<?= e($tk) ?>" <?= ($oldSection === 'inquiry' ? old('inquiry_type', 'general') : 'general') === $tk ? 'selected' : '' ?>><?= e($tLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="inqCity">City (Optional)</label>
                            <input id="inqCity" type="text" name="city_name" class="form-control" maxlength="120" value="<?= $oldSection === 'inquiry' ? old('city_name') : '' ?>" placeholder="e.g. Mumbai, Ahmedabad, Bengaluru">
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="inqSubject">Subject <span class="req">*</span></label>
                            <input id="inqSubject" type="text" name="subject" class="form-control" maxlength="200" value="<?= $oldSection === 'inquiry' ? old('subject') : '' ?>" required placeholder="Brief summary of your inquiry">
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="inqMsg">Message <span class="req">*</span></label>
                            <textarea id="inqMsg" name="message" class="form-control" rows="5" maxlength="4000" required placeholder="Share your questions, partnership goals, or collaboration details..."><?= $oldSection === 'inquiry' ? old('message') : '' ?></textarea>
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="inqFile">Attachment (Optional — JPG, PNG, or PDF up to 8 MB)</label>
                            <input id="inqFile" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
                        </div>
                    </div>

                    <div style="margin-top:18px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center;">
                        <a href="<?= url('/cities') ?>" class="muted" style="font-size:0.86rem;font-weight:600;">View Active Cities &rarr;</a>
                        <button type="submit" class="btn btn-primary" data-loading-text="Sending Inquiry...">Send General Inquiry</button>
                    </div>
                </form>
            </div>

            <!-- PANEL 2: SUPPORT TICKET -->
            <div id="panelSupportTicket" class="contact-panel <?= $activeTab === 'support' ? 'is-active' : '' ?>" data-contact-panel="support" role="tabpanel" <?= $activeTab === 'support' ? '' : 'hidden' ?>>
                <h2 style="margin:0 0 6px;font-size:1.35rem;">Open a Support Ticket</h2>
                <p class="muted" style="margin:0 0 18px;font-size:0.92rem;">
                    Need help with your account, profile, KYC verification, membership payment, brand brief, or messaging? Submit a support request and track replies securely.
                </p>

                <form action="<?= url('/contact/support') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_section" value="support">
                    <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                        <label for="supHp">Leave blank</label>
                        <input id="supHp" type="text" name="support_website_hp" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-grid">
                        <?php if ($isLoggedIn): ?>
                            <div class="form-group">
                                <label class="form-label">Signed-In Account</label>
                                <input type="text" class="form-control" value="<?= e((string) ($authUser['full_name'] ?? $authUser['email'] ?? 'Member')) ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Account Email &amp; Role</label>
                                <input type="text" class="form-control" value="<?= e((string) ($authUser['email'] ?? '')) ?> (<?= e(ucfirst((string) ($authUser['role'] ?? 'member'))) ?>)" readonly>
                            </div>
                            <div class="form-group full">
                                <span class="muted" style="font-size:0.84rem;">
                                    Registered Location: <strong><?= e($registeredCityName !== '' ? $registeredCityName : 'Central Support') ?></strong>
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="form-group">
                                <label class="form-label" for="supGuestName">Full Name <span class="req">*</span></label>
                                <input id="supGuestName" type="text" name="guest_name" class="form-control" maxlength="120" value="<?= $oldSection === 'support' ? old('guest_name') : '' ?>" required placeholder="Your registered name">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="supGuestEmail">Account Email <span class="req">*</span></label>
                                <input id="supGuestEmail" type="email" name="guest_email" class="form-control" maxlength="191" value="<?= $oldSection === 'support' ? old('guest_email') : '' ?>" required placeholder="name@example.com">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="supGuestRole">Account Role <span class="req">*</span></label>
                                <select id="supGuestRole" name="user_role" class="form-control" required>
                                    <?php foreach ($supportGuestRoles as $rk => $rLabel): ?>
                                        <option value="<?= e($rk) ?>" <?= ($oldSection === 'support' ? old('user_role', 'creator') : 'creator') === $rk ? 'selected' : '' ?>><?= e($rLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php
                            $locCountries = $countries ?? [];
                            $locStates = $states ?? [];
                            $locCities = $cities ?? [];
                            $locLocalities = [];
                            $locDefaultCountryId = $defaultCountryId ?? 0;
                            $selectedCountryId = $oldSection === 'support' ? old('country_id', '') : '';
                            $selectedStateId = $oldSection === 'support' ? old('state_id', '') : '';
                            $selectedCityId = $oldSection === 'support' ? old('city_id', '') : '';
                            $showLocalitySelect = false;
                            $cityRequired = false;
                            $locIdPrefix = 'supGuestLoc';
                            require dirname(__DIR__) . '/partials/dependent_location_selects.php';
                            ?>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label" for="supCategory">Issue Category <span class="req">*</span></label>
                            <select id="supCategory" name="category_id" class="form-control" required>
                                <?php foreach ($supportCategories as $sc): ?>
                                    <option value="<?= (int) $sc['id'] ?>" <?= ($oldSection === 'support' && (int) old('category_id') === (int) $sc['id']) ? 'selected' : '' ?>><?= e((string) $sc['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="supPriority">Priority <span class="req">*</span></label>
                            <select id="supPriority" name="priority" class="form-control" required>
                                <?php foreach ($supportPriorities as $pk => $pLabel): ?>
                                    <?php if ($pk === 'low') continue; ?>
                                    <option value="<?= e($pk) ?>" <?= ($oldSection === 'support' ? old('priority', 'medium') : 'medium') === $pk ? 'selected' : '' ?>><?= e($pLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="supSubject">Issue Subject <span class="req">*</span></label>
                            <input id="supSubject" type="text" name="subject" class="form-control" maxlength="200" value="<?= $oldSection === 'support' ? old('subject') : '' ?>" required placeholder="Short title of the technical or account issue">
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="supDesc">Detailed Issue Description <span class="req">*</span></label>
                            <textarea id="supDesc" name="description" class="form-control" rows="5" maxlength="4000" required placeholder="Describe what happened, relevant reference IDs, or steps to reproduce..."><?= $oldSection === 'support' ? old('description') : '' ?></textarea>
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="supFile">Screenshot / Document (Optional — JPG, PNG, or PDF up to 8 MB)</label>
                            <input id="supFile" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
                        </div>
                    </div>

                    <div style="margin-top:18px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center;">
                        <?php if ($isLoggedIn): ?>
                            <a href="<?= url('/dashboard/support') ?>" class="muted" style="font-size:0.86rem;font-weight:600;">View My Support Tickets &rarr;</a>
                        <?php else: ?>
                            <a href="<?= url('/support') ?>" class="muted" style="font-size:0.86rem;font-weight:600;">Already have a Ticket Reference? Check Ticket Status &rarr;</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary" data-loading-text="Submitting Ticket...">Submit Support Ticket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
