# COLLABZA Database Schema

**Engine:** InnoDB (`utf8mb4_unicode_ci`)  
**Compatibility:** MySQL 8.0+ / MariaDB 10.6+ via PDO prepared statements (`ATTR_EMULATE_PREPARES = false`).  
**Migration Files:** `001`..`009` (`009_phase10_franchise_location_security.sql`)  
**Seed File:** `database/seeds/001_initial_seed.sql`

## Entity Overview (45 Tables)

### Identity & Access
1. `users` — Core user accounts (`brand`, `creator`, `admin`, `superadmin`), `full_name`, `terms_accepted_at`, password hashes, account status, reset tokens, `admin_role_id`.
2. `admin_roles` — Granular RBAC permission sets (`permissions_json`) for Admin & Superadmin accounts.
3. `profiles` — Public/private profile details, `account_type`, `mobile_number` (normalized & unique), `privacy_level` (`public`, `followers`, `private`), `languages`, `experience`, `skills`, `services_offered`, hierarchical location foreign keys (`country_id`, `state_id`, `city_id`, `locality_id`), category/subcategory, `is_verified` (only set by KYC approval), moderation status, and cached stats.
4. `portfolios` — Legacy/base portfolio reference table.
5. `profile_categories` — Additional professional categories per user (`UNIQUE(user_id, category_id)`).
6. `portfolio_items` — Phase 04 portfolio gallery items (`title`, `description`, `work_category`, `media_type`, `image_path`, `video_url`, `project_url`, `sort_order`, `is_featured`, `is_published`).
7. `social_links` — Phase 04 multi-platform social & external links (`instagram`, `facebook`, `youtube`, `behance`, `dribbble`, `linkedin`, `website`, `google_drive`, `whatsapp`, `custom`).
8. `profile_privacy_settings` — Granular visibility controls (`profile_visibility`, `about_visibility`, `portfolio_visibility`, `social_links_visibility`, `contact_visibility`).

### Taxonomy & Locations
5. `categories` — Primary creative service categories.
6. `subcategories` — Child specialties linked to `categories`.
7. `locations` — Self-referencing hierarchy (`country` -> `state` -> `city` -> `locality`), enabling independent ranking and search at every level.

### Membership, Manual Payments, Rankings & KYC
8. `membership_packages` — Admin-configurable annual or custom-duration slabs (`pos_1_5`, `pos_6_10`, `pos_11_15`, `pos_16_20`, `general`), `price` (`DECIMAL(10,2)`), `duration_days`, `is_visible`, and `access_status` (`open`, `invite_only`, `closed`).
9. `memberships` — Creator membership lifecycle (`pending`, `active`, `expired`, `cancelled`, `suspended`), `start_date`, `expiry_date`, `previous_expiry_date`, historical snapshots (`package_name_snapshot`, `package_price_snapshot`, `validity_days_snapshot`), and expiry notification flags (`nearing_expiry_notified_at`, `expired_notified_at`).
10. `membership_history` — Phase 05 immutable membership lifecycle log (`activated`, `renewed`, `expired`, `suspended`, `cancelled`) storing price & validity snapshots and notes per transaction.
11. `payments` — Offline/manual payment records (`bank_transfer`, `upi`, `cash`, `cheque`, `other`), status (`pending`, `under_review`, `approved`, `rejected`), server-recorded `package_price_snapshot` / `validity_days_snapshot`, `proof_file_path` (`storage/payments/`), `is_renewal`, `admin_remarks`, and `rejection_reason`. Strictly decoupled from KYC verification.
12. `ranking_allocations` — Independent ranking slots per `location_id` + `location_type` (`country`, `state`, `city`, `locality`) + optional `category_id`, nullable `membership_id` (supporting optional General tier), `tier_id`, `ranking_score`, `is_manual_override`, `override_reason`, `previous_rank`, `calculated_at`, and generated `active_slot_key` unique index preventing duplicate active ranks per scope.
13. `ranking_tiers` — Phase 06 admin-configurable ranking tiers (`name`, `slug`, `position_min`, `position_max`, `priority_order`, `eligible_slabs_json`, `is_active`), seeded with `Tier 1 (1–5)`, `Tier 2 (6–10)`, `Tier 3 (11–15)`, `Tier 4 (16–20)`, `General (21+)`.
14. `ranking_history` — Phase 06 immutable audit log of rank calculations, manual overrides, override resets, and expirations.
15. `verifications` — Mandatory creator ID verification storing private relative paths for `front_file_path` and nullable `back_file_path` in `storage/kyc/`, masked ID & hash, `confirmation_accepted`, status (`not_submitted`, `pending_review`, `approved`, `rejected`, `reupload_required`), `rejection_reason`, and `admin_remarks`.
16. `kyc_review_history` — Phase 05 historical KYC transition trail (`previous_status` → `new_status`, reviewer ID, reason/notes) preserved across re-uploads.

### Marketplace, Quotations & Lead Distribution
17. `requirements` — Brand campaign briefs with category, location, `is_remote`, `is_negotiable`, budget range (`DECIMAL(12,2)`), deliverables, project dates, deadline, `expires_at`, `status` (`draft`, `pending_review`, `open`, `in_progress`, `paused`, `rejected`, `closed`, `expired`, `cancelled`), `moderation_reason`, `moderated_by`, `moderated_at`, `distribution_status`, `manual_distribution_allowed`, and stage timestamps.
18. `requirement_attachments` — Phase 07 private reference files (`storage/requirements/`) uploaded by owning brands.
19. `requirement_moderation_logs` — Phase 07 audit trail for admin moderation actions (`approve`, `reject`, `request_edits`, `pause`, `close`).
20. `quotations` — Creator bids (`UNIQUE(requirement_id, creator_id)`) with `proposal_title`, `proposed_price`, timeline, `proposed_start_date`, deliverables, `version_no`, `completed_at`, `completed_by`, and status (`submitted`, `viewed`, `shortlisted`, `accepted`, `completed`, `rejected`, `withdrawn`, `expired`).
21. `quotation_versions` — Phase 07 immutable revision history (`version_no`, price, understanding, deliverables, timeline) preserved across creator proposal revisions.
19. `lead_distributions` — Tracks staged lead delivery (`stage_1_top5`, `stage_2_6_10`, `stage_3_paid`, `stage_4_free`) with `UNIQUE(requirement_id, creator_id)` to strictly prevent duplicate distribution.
20. `lead_distribution_logs` — Phase 06 stage execution log (`attempted_count`, `delivered_count`, `skipped_count`, `status`, `notes`, `executed_by`).

### Messaging, Social, Reviews & Analytics
16. `conversations` — Requirement/quotation-linked brand-creator threads tracking `creator_started` and conversation-specific `mobile_unlocked` flags.
17. `messages` — Individual chat messages with read receipts and moderation flag support.
18. `conversation_reports` — User-submitted reports on conversations for admin moderation.
19. `followers` — Follow relationships and private/follower-only pending requests (`pending`, `accepted`, `rejected`, `cancelled`, `blocked`).
20. `reviews` — Mutual post-collaboration ratings (`1..5` overall + `communication_rating`, `professionalism_rating`, `quality_rating`, `timeliness_rating`), `quotation_id`, `moderation_reason`, and moderation status (`UNIQUE(quotation_id, reviewer_id, reviewee_id)`).
21. `review_moderation_logs` — Phase 08 immutable audit trail for admin review hide/restore decisions (`review_id`, `admin_id`, `previous_status`, `new_status`, `reason`).
22. `notifications` — In-app notifications for leads, quotations, messages, payments, KYC, follows, and reviews.
23. `profile_views` — Daily deduplicated profile view analytics (`viewer_ip_hash`, `viewed_date`, `profile_type`, `source_category`, `idx_pv_owner_created`).

### Administration & Security Infrastructure
23. `admin_logs` — Immutable redacted admin action audit log (`admin_id`, `action`, `module`, `target_type`, `target_id`, `reason`, `details_json`, `ip_address`, `request_id`).
24. `platform_settings` — Admin-configurable timings for staged lead distribution, privacy enforcement, and General/Notifications/Security/SEO settings.
25. `rate_limits` — Database-backed brute-force and spam rate limiting compatible with shared hosting.
26. `schema_migrations` — Tracks applied SQL migration batches.

### Multi-City Franchise & Territory Governance (Phase 10)
27. `partners` — City/franchise partners (`partner_code`, `partner_admin_user_id`, commission config, `start_date`, `expiry_date`, `status`).
28. `partner_territories` — Multi-level non-contiguous territory assignments (`country`, `state`, `district`, `city`, `area`, `locality`, `priority`).
29. `partner_staff` — Subordinate partner staff accounts inheriting partner territory boundaries.
30. `partner_user_assignments` — Current partner attribution per user (`auto`, `manual`, `transfer`), separated from profile location.
31. `partner_assignment_history` — Immutable user-partner transfer audit log.
32. `territory_assignment_history` — Immutable location-territory transfer audit log (`assigned`, `removed`, `transferred`).
