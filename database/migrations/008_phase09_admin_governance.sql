-- COLLABZA Phase 09 Migration: Admin Governance, RBAC Roles, Audit Enrichment & Platform Settings
-- Engine: MySQL 8.0+ / MariaDB 10.4+ (Hostinger Shared Hosting Compatible)

-- 1. Extend users.status enum to support explicit 'deactivated' status
ALTER TABLE `users`
    MODIFY COLUMN `status` ENUM('active', 'suspended', 'pending', 'deactivated', 'deleted') NOT NULL DEFAULT 'active';

-- 2. Enrich admin_logs with module, reason, and request correlation id
ALTER TABLE `admin_logs`
    ADD COLUMN `module` VARCHAR(64) NOT NULL DEFAULT 'system' AFTER `action`,
    ADD COLUMN `reason` VARCHAR(255) DEFAULT NULL AFTER `target_id`,
    ADD COLUMN `request_id` VARCHAR(64) DEFAULT NULL AFTER `ip_address`,
    ADD KEY `idx_admin_logs_module_created` (`module`, `created_at`);

-- 3. Seed standard least-privilege admin roles (idempotent)
INSERT IGNORE INTO `admin_roles` (`name`, `slug`, `permissions_json`, `description`) VALUES
(
    'Moderator',
    'moderator',
    '["dashboard.view","requirements.view","requirements.manage","reviews.view","reviews.manage","conversations.view_metadata","conversations.manage_reports","followers.view"]',
    'Moderates brand requirements, mutual reviews, and conversation abuse reports.'
),
(
    'Finance Manager',
    'finance-manager',
    '["dashboard.view","memberships.view","memberships.manage","memberships.packages.manage","payments.view","payments.review","payments.approve","payments.reject","reports.view","reports.export"]',
    'Manages membership packages, manual payment verification, and financial reports.'
),
(
    'Support Manager',
    'support-manager',
    '["dashboard.view","users.view","brands.view","creators.view","conversations.view_metadata","conversations.manage_reports","notifications.view","followers.view"]',
    'Assists brands and creators, reviews conversation reports, and monitors support queues.'
);

-- 4. Update operations-manager with Phase 09 oversight permissions (preserving existing permissions)
UPDATE `admin_roles`
SET `permissions_json` = '["dashboard.view","dashboard.analytics","users.view","users.manage","brands.view","brands.manage","creators.view","creators.manage","categories.view","categories.manage","locations.view","locations.manage","memberships.view","memberships.manage","memberships.packages.manage","payments.view","payments.manage","rankings.view","rankings.manage","verifications.manage","requirements.view","requirements.manage","quotations.view","quotations.manage","leads.manage","distribution.view","distribution.manage","distribution.retry","conversations.view_metadata","conversations.manage_reports","moderation.manage","reports.view","reports.manage","reports.export","followers.view","followers.manage","reviews.view","reviews.manage","notifications.view","notifications.manage","analytics.view","analytics.export","audit_logs.view","settings.view"]'
WHERE `slug` = 'operations-manager';

-- 5. Seed default non-secret platform_settings (idempotent)
INSERT IGNORE INTO `platform_settings` (`setting_key`, `setting_value`, `setting_type`, `group_name`, `description`) VALUES
('platform_name', 'COLLABZA', 'string', 'general', 'Public marketplace name'),
('support_email', 'support@collabza.in', 'string', 'general', 'Support email shown to users'),
('support_phone', '', 'string', 'general', 'Optional public support helpline'),
('default_timezone', 'Asia/Kolkata', 'string', 'general', 'Default application timezone'),
('default_currency', 'INR', 'string', 'general', 'Default marketplace currency'),
('maintenance_mode', '0', 'boolean', 'general', 'Enable maintenance banner/mode for non-admins'),
('notification_poll_interval', '60', 'integer', 'notifications', 'Client polling interval in seconds'),
('system_notifications_enabled', '1', 'boolean', 'notifications', 'Enable in-app system notifications'),
('max_upload_mb', '5', 'integer', 'security', 'Maximum file upload size in MB'),
('allowed_upload_mimes', 'image/jpeg,image/png,image/webp,application/pdf', 'string', 'security', 'Permitted upload MIME types'),
('login_max_attempts', '5', 'integer', 'security', 'Max failed login attempts before lockout'),
('login_lockout_minutes', '15', 'integer', 'security', 'Login lockout window in minutes'),
('seo_default_title', 'COLLABZA — Where Brands Meet Creators', 'string', 'seo', 'Default SEO title'),
('seo_default_description', 'Connect with verified influencers, photographers, designers, and creative agencies.', 'string', 'seo', 'Default SEO meta description');
