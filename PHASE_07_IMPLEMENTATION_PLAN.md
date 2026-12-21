# COLLABZA — Phase 07 Implementation Plan
## Brand Requirements, Creator Quotations, Conversations & Conditional Contact Unlock

**Date:** 2026-12-18  
**Target Stack:** PHP 8.2+ (PHP 8.0.30 local compatible) · MySQL 8.0+ / MariaDB 10.4+ (PDO) · Hostinger Shared Hosting  

---

## 1. Codebase Audit Summary
- **Existing Tables Reused:**
  - `requirements` (Phase 01/06): already stores brand_id, title, slug, category/subcategory, location hierarchy, budget_min/max, deliverables, deadline, expires_at, distribution_status, stage timestamps.
  - `quotations` (Phase 01): already stores requirement_id, creator_id (`UNIQUE(requirement_id, creator_id)`), proposed_price, project_understanding, deliverables, timeline, notes, portfolio_links_json, status, brand_note, reviewed_at.
  - `conversations` (Phase 01): already stores requirement_id/key, quotation_id, brand_id, creator_id (`UNIQUE(requirement_key, brand_id, creator_id)`), creator_started, mobile_unlocked, mobile_unlocked_at, last_message_at, status.
  - `messages` (Phase 01): already stores conversation_id, sender_id, body, is_read, read_at, is_flagged, flag_reason, created_at.
  - `lead_distributions` (Phase 01/06): gates creator requirement access strictly to genuinely distributed recipients.
- **Existing Core & Services Reused:** `Database::transaction`, `Auth`, `RateLimiter`, `Sanitizer`, `Validator`, `Uploader`, `NotificationService`, `AdminLogService`, `LeadEligibilityService`, `LeadDistributionService`.

## 2. Implementation Stages
1. **Migration 006 (`006_phase07_requirements_quotations_chat.sql`):** Extend `requirements` (`status` with `pending_review`, `rejected`, `paused`, `expired`; add `requirement_type`, `is_remote`, `is_negotiable`, `start_date`, `expected_end_date`, `reference_links_json`, `moderation_reason`, `moderated_by`, `moderated_at`, `edit_requested`), `quotations` (add `proposal_title`, `proposed_start_date`, `terms_accepted`, `version_no`, expand `status` with `viewed`, `expired`), and add `requirement_attachments`, `quotation_versions`, `requirement_moderation_logs`.
2. **Services & Models:**
   - Extend `RequirementModel` (brand CRUD, draft/submit/pause/close/cancel, admin moderation filters).
   - `RequirementService` (brand creation/edit, admin approve/reject/edit-request/pause/close with Phase 06 Stage 1 trigger on approval).
   - `QuotationModel` & `QuotationService` (creator submit/revise/withdraw with `quotation_versions` snapshots, brand view/shortlist/accept/reject, rate limit).
   - `ConversationModel`, `ConversationService` (creator-first-message enforcement, participant validation, message pagination, read receipts, XSS escaping, rate limit).
   - `ConversationContactUnlockService` (authoritative backend evaluation of mobile unlock inside the exact conversation only).
3. **Controllers & Views:**
   - Brand: `/brand/requirements`, `/brand/requirements/create`, `/brand/requirements/{id}/edit`, `/brand/requirements/{id}`, `/brand/quotations/{id}/{action}`.
   - Creator: `/creator/leads/{id}` (full brief + Submit/Revise/Withdraw Quotation + Start/Open Conversation), `/creator/quotations`.
   - Shared Conversations: `/conversations`, `/conversations/{id}`, `/conversations/{id}/messages`.
   - Admin: `/admin/requirements`, `/admin/requirements/{id}`, `/admin/requirements/{id}/moderate`, `/admin/collaboration-analytics`.
4. **Testing & Browser QA:** Expand `tests/run_tests.php` + run full Chrome CDP end-to-end QA across Brand -> Admin -> Distribution -> Creator -> Quotation -> Creator First Message -> Mobile Unlock -> Brand Reply!
