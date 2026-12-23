<?php
$isLoggedIn = !empty($authUser) && !empty($authUser['id']);
$oldSection = old('form_section', '');
?>
<section class="page-header">
    <div class="container">
        <span class="pill pill-indigo">Confidential Platform Communication</span>
        <h1>Contact Us</h1>
        <p>Choose the right channel below so your message reaches the right team immediately. Direct emails and phone numbers are never shared publicly for member privacy.</p>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:14px;">
            <a href="<?= url('/contact#general-inquiry') ?>" class="btn btn-outline btn-sm">Section A: General Inquiry &amp; Partnerships</a>
            <a href="<?= url('/contact#support-ticket') ?>" class="btn btn-primary btn-sm">Section B: Account &amp; Technical Support Ticket</a>
            <a href="<?= url('/cities') ?>" class="btn btn-outline btn-sm">Explore Acquired Gujarat Cities</a>
        </div>
    </div>
</section>

<?php if (!empty($createdTicketNotice) && is_array($createdTicketNotice)): ?>
    <section class="section" style="padding-bottom:0;">
        <div class="container">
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
    <div class="container">
        <div class="grid-2" style="align-items:start;">
            <!-- SECTION A: GENERAL INQUIRY -->
            <div class="card" id="general-inquiry">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                    <span class="pill pill-indigo">Section A &middot; Direct to Superadmin</span>
                </div>
                <h2 style="margin:0 0 6px;font-size:1.3rem;">General Inquiry Form</h2>
                <p class="muted" style="margin:0 0 16px;font-size:0.9rem;">
                    For business partnerships, agency collaborations, press, membership questions, or platform inquiries. Every general inquiry goes straight to COLLABZA Superadmin.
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
                            <input id="inqMobile" type="tel" name="mobile_number" class="form-control" maxlength="20" value="<?= $oldSection === 'inquiry' ? old('mobile_number') : '' ?>" placeholder="+91 98XXXXXXXX (optional)">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="inqUserType">User Type <span class="req">*</span></label>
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
                            <label class="form-label" for="inqCity">City (Optional Reference)</label>
                            <input id="inqCity" type="text" name="city_name" class="form-control" maxlength="120" value="<?= $oldSection === 'inquiry' ? old('city_name') : '' ?>" placeholder="e.g. Ahmedabad, Surat, Vadodara">
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="inqSubject">Inquiry Subject <span class="req">*</span></label>
                            <input id="inqSubject" type="text" name="subject" class="form-control" maxlength="200" value="<?= $oldSection === 'inquiry' ? old('subject') : '' ?>" required placeholder="Brief summary of your business or partnership inquiry">
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="inqMsg">Inquiry Message <span class="req">*</span></label>
                            <textarea id="inqMsg" name="message" class="form-control" rows="5" maxlength="4000" required placeholder="Share details so Superadmin can respond quickly..."><?= $oldSection === 'inquiry' ? old('message') : '' ?></textarea>
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="inqFile">Optional Attachment (JPG, PNG, or PDF up to 8 MB)</label>
                            <input id="inqFile" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
                        </div>
                    </div>

                    <div style="margin-top:16px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;align-items:center;">
                        <span class="muted" style="font-size:0.82rem;">Handled confidentially by Superadmin.</span>
                        <button type="submit" class="btn btn-primary" data-loading-text="Sending Inquiry...">Submit General Inquiry</button>
                    </div>
                </form>
            </div>

            <!-- SECTION B: SUPPORT TICKET FORM -->
            <div class="card" id="support-ticket">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                    <span class="pill pill-amber">Section B &middot; Smart City Support Desk</span>
                </div>
                <h2 style="margin:0 0 6px;font-size:1.3rem;">Support Ticket Form</h2>
                <p class="muted" style="margin:0 0 16px;font-size:0.9rem;">
                    For existing account, KYC, membership, payment, campaign, or technical issues. Automatically routes to your city's authorized support partner (with 24h Superadmin SLA escalation) or directly to Superadmin.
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
                                <label class="form-label">Registered Email &amp; Role</label>
                                <input type="text" class="form-control" value="<?= e((string) ($authUser['email'] ?? '')) ?> (<?= e(ucfirst((string) ($authUser['role'] ?? 'member'))) ?>)" readonly>
                            </div>
                            <div class="form-group full">
                                <span class="muted" style="font-size:0.84rem;">
                                    Detected City: <strong><?= e($registeredCityName !== '' ? $registeredCityName : 'Unassigned / Central Queue') ?></strong>
                                    (routing &amp; territory assignment are resolved automatically from your profile).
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
                            <div class="form-group">
                                <label class="form-label" for="supGuestCity">City (For Support Routing)</label>
                                <select id="supGuestCity" name="city_id" class="form-control">
                                    <option value="">Outside Listed Cities / Unsure (Superadmin)</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>" <?= ($oldSection === 'support' && (int) old('city_id') === (int) $c['id']) ? 'selected' : '' ?>>
                                            <?= e((string) $c['name']) ?><?= !empty($c['state_name']) ? ' (' . e((string) $c['state_name']) . ')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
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
                            <label class="form-label" for="supFile">Optional Screenshot / Attachment (JPG, PNG, or PDF up to 8 MB)</label>
                            <input id="supFile" type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,application/pdf">
                        </div>
                    </div>

                    <div style="margin-top:16px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;align-items:center;">
                        <?php if ($isLoggedIn): ?>
                            <a href="<?= url('/dashboard/support') ?>" class="muted" style="font-size:0.84rem;font-weight:600;">View My Existing Tickets &rarr;</a>
                        <?php else: ?>
                            <a href="<?= url('/support') ?>" class="muted" style="font-size:0.84rem;font-weight:600;">Already have a Ticket Ref? Track Ticket &rarr;</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary" data-loading-text="Creating Ticket...">Create Support Ticket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
