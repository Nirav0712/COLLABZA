<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
        <div>
            <span class="pill pill-indigo">Manual Offline Payment</span>
            <h1 style="margin:8px 0 4px;font-size:1.5rem;font-weight:800;"><?= e((string) $package['name']) ?></h1>
            <p class="muted" style="margin:0;">
                Amount Due: <strong><?= e((string) $package['currency']) ?> <?= e(number_format((float) $package['price'], 2)) ?></strong>
                &middot; Validity: <strong><?= (int) $package['duration_days'] ?> days</strong>
            </p>
        </div>
        <a href="<?= url('/creator/membership') ?>" class="btn btn-outline btn-sm">Back to Packages</a>
    </div>

    <div class="alert alert-info" style="margin-top:0;">
        <strong>How Manual Verification Works:</strong> Transfer the exact package amount using the configured bank or UPI details below, then upload your payment receipt. Your membership activates only after an authorized administrator verifies and approves the payment.
    </div>

    <?php if (!$hasBank && !$hasUpi && empty($paySettings['payment_instructions'])): ?>
        <div class="alert alert-warning">
            Manual payment instructions have not been configured by the administrator yet. Please check back or contact support.
        </div>
    <?php else: ?>
        <div class="grid-2" style="margin-bottom:22px;">
            <?php if ($hasBank): ?>
                <div class="kv-item">
                    <span>Bank Transfer Details</span>
                    <div style="font-size:0.9rem;display:flex;flex-direction:column;gap:4px;margin-top:6px;">
                        <?php if (!empty($paySettings['payment_bank_holder'])): ?>
                            <div>Account Holder: <strong><?= e($paySettings['payment_bank_holder']) ?></strong></div>
                        <?php endif; ?>
                        <div>Bank: <strong><?= e($paySettings['payment_bank_name']) ?></strong></div>
                        <div>Account No: <strong><?= e($paySettings['payment_account_number']) ?></strong></div>
                        <?php if (!empty($paySettings['payment_ifsc'])): ?>
                            <div>IFSC: <strong><?= e($paySettings['payment_ifsc']) ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($hasUpi): ?>
                <div class="kv-item">
                    <span>UPI / QR Payment</span>
                    <div style="font-size:0.9rem;margin-top:6px;">
                        <?php if (!empty($paySettings['payment_upi_id'])): ?>
                            <div>UPI ID: <strong><?= e($paySettings['payment_upi_id']) ?></strong></div>
                        <?php endif; ?>
                        <?php if (!empty($paySettings['payment_qr_path'])): ?>
                            <div style="margin-top:10px;">
                                <img src="<?= url('/media/payment-qr') ?>" alt="Payment QR Code" style="width:150px;height:150px;object-fit:contain;border:1px solid var(--border-light);border-radius:8px;background:#fff;padding:6px;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($paySettings['payment_instructions']) || !empty($paySettings['payment_support_info'])): ?>
                <div class="kv-item" style="grid-column:1 / -1;">
                    <span>Payment &amp; Support Instructions</span>
                    <div style="font-size:0.9rem;color:var(--text-secondary);margin-top:6px;">
                        <?php if (!empty($paySettings['payment_instructions'])): ?>
                            <div><?= e($paySettings['payment_instructions']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($paySettings['payment_support_info'])): ?>
                            <div style="margin-top:4px;">Support: <strong><?= e($paySettings['payment_support_info']) ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form action="<?= url('/creator/membership/pay') ?>" method="POST" enctype="multipart/form-data" data-submit-loading>
        <?= csrf_field() ?>
        <input type="hidden" name="package_id" value="<?= (int) $package['id'] ?>">

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="payAmount">Amount Paid (<?= e((string) $package['currency']) ?>) <span class="req">*</span></label>
                <input id="payAmount" type="number" step="0.01" min="0" name="amount" class="form-control <?= isset($errors['amount']) ? 'is-invalid' : '' ?>" value="<?= old('amount', number_format((float) $package['price'], 2, '.', '')) ?>" required>
                <?= field_error($errors, 'amount') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="payMethod">Payment Method <span class="req">*</span></label>
                <select id="payMethod" name="payment_method" class="form-control <?= isset($errors['payment_method']) ? 'is-invalid' : '' ?>" required>
                    <option value="bank_transfer" <?= old('payment_method', 'bank_transfer') === 'bank_transfer' ? 'selected' : '' ?>>Bank Transfer (NEFT / IMPS / RTGS)</option>
                    <option value="upi" <?= old('payment_method') === 'upi' ? 'selected' : '' ?>>UPI</option>
                    <option value="cash" <?= old('payment_method') === 'cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="cheque" <?= old('payment_method') === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                    <option value="other" <?= old('payment_method') === 'other' ? 'selected' : '' ?>>Other</option>
                </select>
                <?= field_error($errors, 'payment_method') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="payTxnRef">Transaction / UTR / Reference Number <span class="req">*</span></label>
                <input id="payTxnRef" type="text" name="transaction_reference" class="form-control <?= isset($errors['transaction_reference']) ? 'is-invalid' : '' ?>" value="<?= old('transaction_reference') ?>" placeholder="UTR1234567890" required>
                <?= field_error($errors, 'transaction_reference') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="payDate">Payment Date <span class="req">*</span></label>
                <input id="payDate" type="date" name="payment_date" max="<?= date('Y-m-d') ?>" class="form-control <?= isset($errors['payment_date']) ? 'is-invalid' : '' ?>" value="<?= old('payment_date', date('Y-m-d')) ?>" required>
                <?= field_error($errors, 'payment_date') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="payReceipt">Payment Screenshot / Receipt (JPG, PNG, PDF &middot; Max 8 MB) <span class="req">*</span></label>
                <input id="payReceipt" type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" class="form-control <?= isset($errors['receipt']) ? 'is-invalid' : '' ?>" required>
                <span class="field-hint">Stored securely in private non-public storage; visible only to you and authorized administrators.</span>
                <?= field_error($errors, 'receipt') ?>
            </div>

            <div class="form-group full">
                <label class="form-label" for="payRemarks">Optional Remarks</label>
                <textarea id="payRemarks" name="proof_note" rows="3" class="form-control" placeholder="Bank name, sender name, or reference notes..."><?= old('proof_note') ?></textarea>
            </div>
        </div>

        <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary" data-loading-text="Submitting Payment...">Submit Payment for Approval</button>
            <a href="<?= url('/creator/membership') ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
