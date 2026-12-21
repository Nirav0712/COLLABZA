# COLLABZA — Phase 09 Database Plan

## Sequential Migration: `database/migrations/008_phase09_admin_governance.sql`

1. **`users.status` Extension**:
   - Alter `users.status` to `ENUM('active', 'suspended', 'pending', 'deactivated', 'deleted') NOT NULL DEFAULT 'active'` so admins can cleanly deactivate and restore accounts without colliding with `'deleted'`.
2. **`admin_logs` Audit Enrichment**:
   - Add `module VARCHAR(64) NOT NULL DEFAULT 'system'`
   - Add `reason VARCHAR(255) DEFAULT NULL`
   - Add `request_id VARCHAR(64) DEFAULT NULL`
   - Add index `idx_admin_logs_module_created (module, created_at)`
   - Preserves all existing Phase 01–08 `admin_logs` rows seamlessly.
3. **`admin_roles` Standard Role Seeding (Idempotent `INSERT IGNORE`)**:
   - Preserves `superadmin`, `operations-manager`, `kyc-reviewer`.
   - Adds `moderator`, `finance-manager`, `support-manager` with explicit least-privilege permission sets.
4. **`platform_settings` Defaults (Idempotent `INSERT IGNORE`)**:
   - Adds General (`platform_name`, `support_email`, `support_phone`, `default_timezone`, `default_currency`, `maintenance_mode`), Notifications (`notification_poll_interval`, `system_notifications_enabled`), Security (`max_upload_mb`, `allowed_upload_mimes`, `login_max_attempts`, `login_lockout_minutes`), and SEO (`seo_default_title`, `seo_default_description`).
5. **Rollback**:
   - Drop `idx_admin_logs_module_created`, drop `module`/`reason`/`request_id` on `admin_logs`, restore `users.status` enum (mapping `'deactivated'` -> `'suspended'`).
6. **Testing**:
   - Verify forward, rollback, and re-apply on isolated database `_collabza_mig08_test` before applying to `collabza` and exporting `database/schema.sql`.
