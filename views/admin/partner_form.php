<div class="card">
    <span class="pill pill-indigo">New Franchise Territory Partner</span>
    <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;">Add City / Franchise Partner</h1>
    <p class="muted" style="margin:0;">Create a partner, link or create their Partner Admin account, and assign multi-city territories.</p>
</div>

<div class="card">
    <form action="<?= url('/admin/partners/store') ?>" method="POST" class="form-grid">
        <?= csrf_field() ?>
        <div class="form-group"><label class="form-label">Partner Code <span class="req">*</span></label><input type="text" name="partner_code" class="form-control" placeholder="e.g. AMD-01" required></div>
        <div class="form-group"><label class="form-label">Partner Name <span class="req">*</span></label><input type="text" name="partner_name" class="form-control" placeholder="e.g. Ahmedabad City Partner" required></div>
        <div class="form-group"><label class="form-label">Business / Company Name <span class="req">*</span></label><input type="text" name="business_name" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Contact Person <span class="req">*</span></label><input type="text" name="contact_person" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Contact / Admin Email <span class="req">*</span></label><input type="email" name="contact_email" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Contact Mobile</label><input type="text" name="contact_mobile" class="form-control"></div>
        <div class="form-group"><label class="form-label">Partner Admin Password (if new account)</label><input type="password" name="admin_password" class="form-control" minlength="8" placeholder="Leave blank if linking existing"></div>
        <div class="form-group"><label class="form-label">Commission Rate (%)</label><input type="number" step="0.01" name="commission_rate" class="form-control" value="20.00"></div>
        <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="<?= e(date('Y-m-d')) ?>"></div>
        <div class="form-group"><label class="form-label">Expiry Date (Optional)</label><input type="date" name="expiry_date" class="form-control"></div>
        <div class="form-group full">
            <label class="form-label">Assign Initial Territories (Multi-Select)</label>
            <select name="territory_ids[]" class="form-control" multiple size="6">
                <?php foreach ($locations as $l): ?>
                    <option value="<?= (int) $l['id'] ?>">[<?= e(ucfirst((string) $l['type'])) ?>] <?= e((string) $l['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Create Partner &amp; Assign Territories</button></div>
    </form>
</div>
