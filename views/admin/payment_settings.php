<div class="card">
    <span class="pill pill-indigo">Manual Payment Configuration</span>
    <h1 style="margin:10px 0 4px;font-size:1.5rem;font-weight:800;">Offline Payment Instructions</h1>
    <p class="muted" style="margin:0 0 20px;">Configure bank account, UPI ID, QR code, and support instructions displayed to creators during manual membership payments.</p>

    <form action="<?= url('/admin/payment-settings') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="psHolder">Bank Account Holder Name</label>
                <input id="psHolder" type="text" name="payment_bank_holder" class="form-control" value="<?= e($settings['payment_bank_holder'] ?? '') ?>" placeholder="COLLABZA Media Pvt Ltd">
            </div>

            <div class="form-group">
                <label class="form-label" for="psBank">Bank Name</label>
                <input id="psBank" type="text" name="payment_bank_name" class="form-control" value="<?= e($settings['payment_bank_name'] ?? '') ?>" placeholder="HDFC Bank">
            </div>

            <div class="form-group">
                <label class="form-label" for="psAcc">Account Number</label>
                <input id="psAcc" type="text" name="payment_account_number" class="form-control" value="<?= e($settings['payment_account_number'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="psIfsc">IFSC Code</label>
                <input id="psIfsc" type="text" name="payment_ifsc" class="form-control" value="<?= e($settings['payment_ifsc'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="psUpi">UPI ID</label>
                <input id="psUpi" type="text" name="payment_upi_id" class="form-control" value="<?= e($settings['payment_upi_id'] ?? '') ?>" placeholder="collabza@hdfcbank">
            </div>

            <div class="form-group">
                <label class="form-label" for="psQr">Payment QR Code (JPG, PNG)</label>
                <input id="psQr" type="file" name="payment_qr" accept="image/jpeg,image/png" class="form-control">
                <?php if (!empty($settings['payment_qr_path'])): ?>
                    <div style="margin-top:8px;">
                        <img src="<?= url('/media/payment-qr') ?>" alt="Current Payment QR" style="width:110px;height:110px;object-fit:contain;border:1px solid var(--border-light);border-radius:8px;background:#fff;padding:4px;">
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="psInst">Payment Instructions</label>
                <textarea id="psInst" name="payment_instructions" rows="3" class="form-control"><?= e($settings['payment_instructions'] ?? '') ?></textarea>
            </div>

            <div class="form-group full">
                <label class="form-label" for="psSupp">Support / Contact Instructions</label>
                <input id="psSupp" type="text" name="payment_support_info" class="form-control" value="<?= e($settings['payment_support_info'] ?? '') ?>" placeholder="billing@collabza.com · Mon–Sat 10 AM – 6 PM">
            </div>
        </div>

        <div style="margin-top:20px;">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving Settings...">Save Payment Settings</button>
        </div>
    </form>
</div>
