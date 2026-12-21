# COLLABZA — Phase 05 Database Plan

**Migration File:** `database/migrations/004_phase05_membership_payments_kyc.sql`  
**Strategy:** Reuse existing Phase 01 tables (`membership_packages`, `memberships`, `payments`, `verifications`, `platform_settings`, `notifications`, `admin_logs`) with strictly additive columns and 2 necessary audit/history tables (`membership_history`, `kyc_review_history`). Zero existing data dropped or truncated.

---

## 1. Existing Table Extensions

1. **`membership_packages`** (add package visibility & access status):
   - `is_visible TINYINT(1) NOT NULL DEFAULT 1 AFTER is_active`
   - `access_status ENUM('open', 'invite_only', 'closed') NOT NULL DEFAULT 'open' AFTER is_visible`
2. **`memberships`** (add price/validity snapshots, renewal & notification tracking):
   - `package_name_snapshot VARCHAR(120) DEFAULT NULL AFTER package_id`
   - `package_price_snapshot DECIMAL(10,2) DEFAULT NULL AFTER package_name_snapshot`
   - `validity_days_snapshot SMALLINT UNSIGNED DEFAULT NULL AFTER package_price_snapshot`
   - `previous_expiry_date DATE DEFAULT NULL AFTER expiry_date`
   - `is_renewal TINYINT(1) NOT NULL DEFAULT 0 AFTER auto_renew`
   - `expiry_notified_at DATETIME DEFAULT NULL AFTER approved_at`
3. **`payments`** (add `under_review` status, price/validity snapshots, private receipt path, remarks):
   - Modify `status` to `ENUM('pending', 'under_review', 'approved', 'rejected') NOT NULL DEFAULT 'pending'`
   - `package_price_snapshot DECIMAL(10,2) DEFAULT NULL AFTER amount`
   - `validity_days_snapshot SMALLINT UNSIGNED DEFAULT NULL AFTER package_price_snapshot`
   - `proof_file_path VARCHAR(255) DEFAULT NULL AFTER proof_note`
   - `admin_remarks TEXT DEFAULT NULL AFTER rejection_reason`
   - `is_renewal TINYINT(1) NOT NULL DEFAULT 0 AFTER proof_file_path`
4. **`verifications`** (support optional back file for PAN/Passport, confirmation checkbox, admin remarks):
   - Modify `back_file_path` to `VARCHAR(255) DEFAULT NULL`
   - `confirmation_accepted TINYINT(1) NOT NULL DEFAULT 0 AFTER id_number_masked`
   - `admin_remarks TEXT DEFAULT NULL AFTER rejection_reason`

---

## 2. New Audit & History Tables

1. **`membership_history`**:
   - `id`, `membership_id` (FK `memberships` CASCADE), `user_id` (FK `users` CASCADE), `package_id` (FK `membership_packages` RESTRICT), `payment_id` (FK `payments` SET NULL), `event_type` ENUM(`'activated'`, `'renewed'`, `'expired'`, `'suspended'`, `'cancelled'`), `start_date`, `expiry_date`, `package_name_snapshot`, `price_snapshot` (`DECIMAL(10,2)`), `validity_days_snapshot` (`SMALLINT UNSIGNED`), `notes`, `actor_id` (FK `users` SET NULL), `created_at`.
2. **`kyc_review_history`**:
   - `id`, `verification_id` (FK `verifications` CASCADE), `user_id` (FK `users` CASCADE), `previous_status`, `new_status`, `reason`, `remarks`, `reviewed_by` (FK `users` SET NULL), `created_at`.

---

## 3. Rollback Plan
- Drop `kyc_review_history` and `membership_history`.
- Revert added columns on `verifications`, `payments`, `memberships`, and `membership_packages`.
- Tested on isolated `_collabza_mig04_test` before applying to `collabza`.
