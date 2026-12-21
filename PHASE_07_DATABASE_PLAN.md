# COLLABZA — Phase 07 Database Plan

## Migration `006_phase07_requirements_quotations_chat.sql`

### Extended Tables
1. **`requirements`**
   - Expanded `status` enum: `('draft', 'pending_review', 'open', 'in_progress', 'paused', 'rejected', 'closed', 'expired', 'cancelled')`
   - Added columns: `requirement_type` (`VARCHAR(80) DEFAULT 'campaign'`), `is_remote` (`TINYINT(1) DEFAULT 0`), `is_negotiable` (`TINYINT(1) DEFAULT 0`), `start_date` (`DATE NULL`), `expected_end_date` (`DATE NULL`), `reference_links_json` (`JSON NULL`), `moderation_reason` (`TEXT NULL`), `moderated_by` (`BIGINT UNSIGNED NULL`), `moderated_at` (`DATETIME NULL`).
2. **`quotations`**
   - Expanded `status` enum: `('submitted', 'viewed', 'shortlisted', 'accepted', 'rejected', 'withdrawn', 'expired')`
   - Added columns: `proposal_title` (`VARCHAR(180) NULL`), `proposed_start_date` (`DATE NULL`), `terms_accepted` (`TINYINT(1) DEFAULT 1`), `version_no` (`SMALLINT UNSIGNED DEFAULT 1`).

### New Tables
1. **`requirement_attachments`**: Private uploaded reference files (`requirement_id`, `uploaded_by`, `file_path`, `original_name`, `mime_type`, `file_size`, `created_at`).
2. **`quotation_versions`**: Immutable revision history (`quotation_id`, `version_no`, `proposal_title`, `proposed_price`, `project_understanding`, `deliverables`, `timeline`, `notes`, `created_at`).
3. **`requirement_moderation_logs`**: Audit trail for requirement moderation (`requirement_id`, `admin_id`, `previous_status`, `new_status`, `action`, `reason`, `created_at`).

### Reused Tables
- `conversations` (`requirement_id`, `quotation_id`, `brand_id`, `creator_id`, `creator_started`, `mobile_unlocked`, `mobile_unlocked_at`, `last_message_at`, `status`)
- `messages` (`conversation_id`, `sender_id`, `body`, `is_read`, `read_at`, `is_flagged`, `flag_reason`, `created_at`)
- `lead_distributions` & `notifications` & `admin_logs`.
