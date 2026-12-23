<?php

declare(strict_types=1);

/**
 * COLLABZA Phase 12 Idempotent Production Migration Runner.
 *
 * Strictly CLI-only, strictly additive, and safe against partial/pre-seeded databases
 * where schema_migrations may only record later batches (e.g., 010, 011).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.' . PHP_EOL);
}

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/app/Core/Database.php';

use App\Core\Database;

Env::load(dirname(__DIR__) . '/.env');
$dbConfig = require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = Database::connect($dbConfig);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] Database connection failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$hasColumn = static function (PDO $db, string $table, string $column): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
         WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t AND `COLUMN_NAME` = :c"
    );
    $stmt->execute([':t' => $table, ':c' => $column]);
    return ((int) $stmt->fetchColumn()) > 0;
};

$hasTable = static function (PDO $db, string $table): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM `information_schema`.`TABLES`
         WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :t"
    );
    $stmt->execute([':t' => $table]);
    return ((int) $stmt->fetchColumn()) > 0;
};

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `schema_migrations` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `migration` VARCHAR(191) NOT NULL,
        `batch` INT UNSIGNED NOT NULL DEFAULT 1,
        `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_schema_migrations_migration` (`migration`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$batch = ((int) $pdo->query("SELECT COALESCE(MAX(`batch`), 0) FROM `schema_migrations`")->fetchColumn()) + 1;
$log = ['actions' => []];

// 1. Additive consent columns on `users`
if (!$hasColumn($pdo, 'users', 'terms_version')) {
    $afterTerms = $hasColumn($pdo, 'users', 'terms_accepted_at') ? ' AFTER `terms_accepted_at`' : '';
    $pdo->exec("
        ALTER TABLE `users`
            ADD COLUMN `terms_version` VARCHAR(40) NULL DEFAULT NULL{$afterTerms},
            ADD COLUMN `privacy_accepted_at` DATETIME NULL DEFAULT NULL AFTER `terms_version`,
            ADD COLUMN `privacy_version` VARCHAR(40) NULL DEFAULT NULL AFTER `privacy_accepted_at`,
            ADD COLUMN `marketing_consent` TINYINT(1) NOT NULL DEFAULT 0 AFTER `privacy_version`,
            ADD COLUMN `marketing_consent_at` DATETIME NULL DEFAULT NULL AFTER `marketing_consent`
    ");
    $log['actions'][] = 'users_consent_columns_added';
}

// 2. CMS Sections & Revisions
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `cms_sections` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `page_key` VARCHAR(60) NOT NULL,
        `section_key` VARCHAR(80) NOT NULL,
        `title` VARCHAR(220) DEFAULT NULL,
        `subtitle` VARCHAR(500) DEFAULT NULL,
        `body_html` LONGTEXT DEFAULT NULL,
        `cta_text` VARCHAR(100) DEFAULT NULL,
        `cta_url` VARCHAR(255) DEFAULT NULL,
        `image_path` VARCHAR(255) DEFAULT NULL,
        `image_alt` VARCHAR(200) DEFAULT NULL,
        `extra_json` LONGTEXT DEFAULT NULL,
        `display_order` INT NOT NULL DEFAULT 0,
        `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
        `status` ENUM('draft', 'published') NOT NULL DEFAULT 'published',
        `draft_payload_json` LONGTEXT DEFAULT NULL,
        `draft_updated_by` BIGINT UNSIGNED DEFAULT NULL,
        `published_by` BIGINT UNSIGNED DEFAULT NULL,
        `published_at` DATETIME DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_cms_page_section` (`page_key`, `section_key`),
        KEY `idx_cms_page_order` (`page_key`, `display_order`, `is_visible`),
        CONSTRAINT `fk_cms_draft_user` FOREIGN KEY (`draft_updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT `fk_cms_pub_user` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `cms_revisions` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `section_id` INT UNSIGNED NOT NULL,
        `revision_no` INT UNSIGNED NOT NULL DEFAULT 1,
        `action_type` ENUM('draft', 'publish', 'restore') NOT NULL DEFAULT 'publish',
        `snapshot_json` LONGTEXT NOT NULL,
        `change_note` VARCHAR(255) DEFAULT NULL,
        `created_by` BIGINT UNSIGNED DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_cms_rev_section` (`section_id`, `revision_no`),
        CONSTRAINT `fk_cms_rev_section` FOREIGN KEY (`section_id`) REFERENCES `cms_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_cms_rev_actor` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 3. Blog Categories & Posts
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `blog_categories` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(100) NOT NULL,
        `slug` VARCHAR(120) NOT NULL,
        `description` VARCHAR(255) DEFAULT NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `sort_order` INT NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_blog_cat_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `blogs` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `category_id` INT UNSIGNED DEFAULT NULL,
        `title` VARCHAR(220) NOT NULL,
        `slug` VARCHAR(240) NOT NULL,
        `excerpt` VARCHAR(500) DEFAULT NULL,
        `content_html` LONGTEXT NOT NULL,
        `tags_csv` VARCHAR(255) DEFAULT NULL,
        `featured_image` VARCHAR(255) DEFAULT NULL,
        `image_alt` VARCHAR(200) DEFAULT NULL,
        `author_name` VARCHAR(120) NOT NULL DEFAULT 'COLLABZA Editorial Team',
        `author_user_id` BIGINT UNSIGNED DEFAULT NULL,
        `seo_title` VARCHAR(220) DEFAULT NULL,
        `seo_description` VARCHAR(320) DEFAULT NULL,
        `canonical_url` VARCHAR(255) DEFAULT NULL,
        `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
        `status` ENUM('draft', 'published', 'scheduled', 'archived') NOT NULL DEFAULT 'draft',
        `published_at` DATETIME DEFAULT NULL,
        `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_blogs_slug` (`slug`),
        KEY `idx_blogs_status_pub` (`status`, `published_at`, `is_featured`),
        KEY `idx_blogs_category` (`category_id`),
        CONSTRAINT `fk_blogs_category` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT `fk_blogs_author` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 4. Support Categories, Tickets, Messages, Assignment History & Escalations
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `support_categories` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(120) NOT NULL,
        `slug` VARCHAR(140) NOT NULL,
        `description` VARCHAR(255) DEFAULT NULL,
        `default_priority` ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `sort_order` INT NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_support_cat_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `support_tickets` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `ticket_ref` VARCHAR(40) NOT NULL,
        `user_id` BIGINT UNSIGNED NOT NULL,
        `user_role` VARCHAR(40) NOT NULL,
        `category_id` INT UNSIGNED DEFAULT NULL,
        `related_module` VARCHAR(80) DEFAULT NULL,
        `subject` VARCHAR(200) NOT NULL,
        `description` TEXT NOT NULL,
        `priority` ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
        `status` ENUM('open', 'assigned', 'in_progress', 'waiting_user', 'resolved', 'closed', 'escalated') NOT NULL DEFAULT 'open',
        `country_id` INT UNSIGNED DEFAULT NULL,
        `state_id` INT UNSIGNED DEFAULT NULL,
        `city_id` INT UNSIGNED DEFAULT NULL,
        `locality_id` INT UNSIGNED DEFAULT NULL,
        `assigned_partner_id` BIGINT UNSIGNED DEFAULT NULL,
        `assigned_staff_user_id` BIGINT UNSIGNED DEFAULT NULL,
        `assigned_queue` ENUM('partner', 'superadmin') NOT NULL DEFAULT 'superadmin',
        `attachment_path` VARCHAR(255) DEFAULT NULL,
        `sla_deadline_at` DATETIME NOT NULL,
        `last_activity_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `resolved_at` DATETIME DEFAULT NULL,
        `closed_at` DATETIME DEFAULT NULL,
        `escalated_at` DATETIME DEFAULT NULL,
        `escalation_reason` VARCHAR(255) DEFAULT NULL,
        `is_escalated` TINYINT(1) NOT NULL DEFAULT 0,
        `reopened_count` INT UNSIGNED NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_support_ticket_ref` (`ticket_ref`),
        KEY `idx_st_user_status` (`user_id`, `status`),
        KEY `idx_st_partner_status` (`assigned_partner_id`, `status`),
        KEY `idx_st_city_status` (`city_id`, `status`),
        KEY `idx_st_sla_esc` (`status`, `is_escalated`, `sla_deadline_at`),
        CONSTRAINT `fk_st_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_st_category` FOREIGN KEY (`category_id`) REFERENCES `support_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT `fk_st_partner` FOREIGN KEY (`assigned_partner_id`) REFERENCES `partners` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT `fk_st_staff` FOREIGN KEY (`assigned_staff_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `support_ticket_messages` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `ticket_id` BIGINT UNSIGNED NOT NULL,
        `sender_user_id` BIGINT UNSIGNED DEFAULT NULL,
        `sender_role` VARCHAR(40) NOT NULL,
        `is_internal` TINYINT(1) NOT NULL DEFAULT 0,
        `message` TEXT NOT NULL,
        `attachment_path` VARCHAR(255) DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_stm_ticket_internal` (`ticket_id`, `is_internal`, `created_at`),
        CONSTRAINT `fk_stm_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_stm_sender` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `support_ticket_assignments` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `ticket_id` BIGINT UNSIGNED NOT NULL,
        `from_queue` VARCHAR(30) DEFAULT NULL,
        `to_queue` VARCHAR(30) NOT NULL,
        `from_partner_id` BIGINT UNSIGNED DEFAULT NULL,
        `to_partner_id` BIGINT UNSIGNED DEFAULT NULL,
        `assigned_staff_user_id` BIGINT UNSIGNED DEFAULT NULL,
        `city_id` INT UNSIGNED DEFAULT NULL,
        `reason` VARCHAR(255) DEFAULT NULL,
        `actor_user_id` BIGINT UNSIGNED DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_sta_ticket_created` (`ticket_id`, `created_at`),
        CONSTRAINT `fk_sta_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_sta_to_partner` FOREIGN KEY (`to_partner_id`) REFERENCES `partners` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT `fk_sta_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `support_ticket_escalations` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `ticket_id` BIGINT UNSIGNED NOT NULL,
        `reopen_cycle` INT UNSIGNED NOT NULL DEFAULT 0,
        `previous_queue` VARCHAR(30) DEFAULT NULL,
        `previous_partner_id` BIGINT UNSIGNED DEFAULT NULL,
        `sla_deadline_at` DATETIME NOT NULL,
        `escalated_at` DATETIME NOT NULL,
        `overdue_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
        `reason` VARCHAR(255) NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_ste_ticket_cycle` (`ticket_id`, `reopen_cycle`),
        KEY `idx_ste_escalated_at` (`escalated_at`),
        CONSTRAINT `fk_ste_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 5. Contact Inquiries & Notes
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `contact_inquiries` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `inquiry_ref` VARCHAR(40) NOT NULL,
        `name` VARCHAR(120) NOT NULL,
        `email` VARCHAR(191) NOT NULL,
        `organization` VARCHAR(150) DEFAULT NULL,
        `inquiry_type` VARCHAR(60) NOT NULL,
        `subject` VARCHAR(200) NOT NULL,
        `city_name` VARCHAR(120) DEFAULT NULL,
        `message` TEXT NOT NULL,
        `attachment_path` VARCHAR(255) DEFAULT NULL,
        `status` ENUM('new', 'under_review', 'in_progress', 'responded', 'closed', 'archived') NOT NULL DEFAULT 'new',
        `assigned_admin_id` BIGINT UNSIGNED DEFAULT NULL,
        `responded_at` DATETIME DEFAULT NULL,
        `submitter_ip` VARCHAR(45) DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_contact_inquiry_ref` (`inquiry_ref`),
        KEY `idx_ci_status_created` (`status`, `created_at`),
        KEY `idx_ci_type_status` (`inquiry_type`, `status`),
        CONSTRAINT `fk_ci_assigned_admin` FOREIGN KEY (`assigned_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `contact_inquiry_notes` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `inquiry_id` BIGINT UNSIGNED NOT NULL,
        `actor_user_id` BIGINT UNSIGNED DEFAULT NULL,
        `note_type` ENUM('status_change', 'assignment', 'internal_note') NOT NULL DEFAULT 'internal_note',
        `status_after` VARCHAR(30) DEFAULT NULL,
        `note` TEXT NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_cin_inquiry_created` (`inquiry_id`, `created_at`),
        CONSTRAINT `fk_cin_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `contact_inquiries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_cin_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
$log['actions'][] = 'phase12_tables_verified';

// 6. Seed reference Support Categories & Blog Categories idempotently (no demo users/posts)
$pdo->exec("
    INSERT IGNORE INTO `support_categories` (`name`, `slug`, `description`, `default_priority`, `is_active`, `sort_order`) VALUES
    ('Login & Account', 'login-account', 'Sign-in issues, password recovery, account access, and session errors.', 'high', 1, 1),
    ('Profile & Portfolio', 'profile-portfolio', 'Editing profiles, uploading portfolio assets, categories, and social icons.', 'medium', 1, 2),
    ('Membership & Subscription', 'membership-subscription', 'Annual membership plans, renewals, expiry dates, and plan upgrades.', 'medium', 1, 3),
    ('Payment & Refund', 'payment-refund', 'Manual offline payment proof review, invoice reference, and settlement help.', 'high', 1, 4),
    ('KYC Verification', 'kyc-verification', 'Identity document upload, front/back review, and verified badge status.', 'high', 1, 5),
    ('Requirements & Quotations', 'requirements-quotations', 'Submitting brand briefs, receiving leads, and sending or reviewing quotations.', 'medium', 1, 6),
    ('Messaging & Conversations', 'messaging-conversations', 'Creator-first-message unlock, chat access, and reporting behavior.', 'medium', 1, 7),
    ('Ranking & Lead Distribution', 'ranking-lead-distribution', 'City/locality rank calculation, ranking slabs, and staged lead access.', 'medium', 1, 8),
    ('Technical Issue', 'technical-issue', 'Page errors, attachment failures, or display bugs.', 'high', 1, 9),
    ('Other', 'other', 'Any general platform help request not listed above.', 'low', 1, 10)
");

$pdo->exec("
    INSERT IGNORE INTO `blog_categories` (`name`, `slug`, `description`, `is_active`, `sort_order`) VALUES
    ('Creator Economy', 'creator-economy', 'Insights for influencers, photographers, videographers, and creative teams.', 1, 1),
    ('Brand Marketing', 'brand-marketing', 'Practical playbooks for running creative campaigns and evaluating talent.', 1, 2),
    ('Platform Updates', 'platform-updates', 'Official COLLABZA product releases, policies, and marketplace improvements.', 1, 3),
    ('Guides & Best Practices', 'guides-best-practices', 'How-to resources for KYC readiness, portfolios, and clear quotations.', 1, 4)
");
$log['actions'][] = 'reference_categories_seeded';

// 7. Grant territory-scoped support permissions safely via PHP JSON manipulation
$roleGrants = [
    'partner-admin' => ['support.view', 'support.reply', 'support.manage'],
    'partner-city-manager' => ['support.view', 'support.reply'],
    'partner-support-executive' => ['support.view', 'support.reply'],
];

if ($hasTable($pdo, 'admin_roles')) {
    $rStmt = $pdo->prepare("SELECT `id`, `permissions_json` FROM `admin_roles` WHERE `slug` = :s LIMIT 1");
    $uStmt = $pdo->prepare("UPDATE `admin_roles` SET `permissions_json` = :p WHERE `id` = :id");
    foreach ($roleGrants as $slug => $perms) {
        $rStmt->execute([':s' => $slug]);
        $row = $rStmt->fetch();
        if (!$row) {
            continue;
        }
        $existing = json_decode((string) ($row['permissions_json'] ?? '[]'), true);
        if (!is_array($existing)) {
            $existing = [];
        }
        $changed = false;
        foreach ($perms as $perm) {
            if (!in_array($perm, $existing, true)) {
                $existing[] = $perm;
                $changed = true;
            }
        }
        if ($changed) {
            $uStmt->execute([
                ':p' => json_encode(array_values($existing), JSON_UNESCAPED_SLASHES),
                ':id' => (int) $row['id'],
            ]);
            $log['actions'][] = 'role_updated:' . $slug;
        }
    }
}

// 8. Record Migration 012 idempotently
$pdo->prepare("INSERT IGNORE INTO `schema_migrations` (`migration`, `batch`) VALUES (:m, :b)")
    ->execute([':m' => '012_phase12_cms_legal_blogs_support_inquiries.sql', ':b' => $batch]);

$tableCount = (int) $pdo->query("SELECT COUNT(*) FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE()")->fetchColumn();
$supCatCount = (int) $pdo->query("SELECT COUNT(*) FROM `support_categories`")->fetchColumn();
$blogCatCount = (int) $pdo->query("SELECT COUNT(*) FROM `blog_categories`")->fetchColumn();

echo json_encode([
    'ok' => true,
    'database' => $pdo->query("SELECT DATABASE()")->fetchColumn(),
    'mariadb_version' => $pdo->query("SELECT VERSION()")->fetchColumn(),
    'total_tables' => $tableCount,
    'support_categories' => $supCatCount,
    'blog_categories' => $blogCatCount,
    'actions' => $log['actions'],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
