# COLLABZA — Phase 07 Workflow Rules

## 1. Requirement Lifecycle & Status Transitions
- **Brand actions:**
  - Create as `draft` or submit directly to `pending_review`.
  - Edit `draft` or `rejected` (re-submit to `pending_review`).
  - Pause/resume (`open` <-> `paused`), Close (`open`/`in_progress`/`paused` -> `closed`), Cancel (`draft`/`pending_review`/`open` -> `cancelled`).
  - **Brands cannot self-approve** `pending_review` -> `open`.
- **Admin moderation actions (`requirements.manage`):**
  - Approve (`pending_review` -> `open`, sets `published_at = COALESCE(published_at, NOW())`, triggers Phase 06 Stage 1 distribution).
  - Reject / Request Edits (`pending_review`/`open` -> `rejected` with mandatory `moderation_reason`).
  - Pause (`open` -> `paused`) or Close (`open`/`paused`/`in_progress` -> `closed`).
- **Distribution Guard:** `LeadEligibilityService` & `LeadDistributionService` only distribute when `status === 'open'`. Editing an already-distributed requirement never resets `lead_distributions` or `stage_*_sent_at`.

## 2. Quotation Lifecycle
- Only creators with a matching `lead_distributions` row for that `requirement_id` (while requirement is `open`/`in_progress`) may submit a quotation (`UNIQUE(requirement_id, creator_id)`).
- Creator may revise (`submitted`/`viewed` -> updates fields and appends `quotation_versions` row) or withdraw (`submitted`/`viewed`/`shortlisted` -> `withdrawn`).
- Brand may mark `viewed`, `shortlisted`, `accepted`, or `rejected` (with optional `brand_note`).

## 3. Conversation & Creator-First-Message Rule
- A conversation is created only after a creator submits a valid quotation.
- **Creator MUST send the first actual message.** If the brand attempts to send a message when `creator_started = 0` or zero creator messages exist, the backend rejects the request (`403`/`RuntimeException`).
- Once the creator sends message #1 inside that conversation, `creator_started = 1`, `mobile_unlocked = 1`, and `mobile_unlocked_at = NOW()` are recorded inside a transaction.
