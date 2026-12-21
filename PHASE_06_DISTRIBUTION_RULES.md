# COLLABZA — Phase 06 Lead Distribution Rules

## 1. Requirement Eligibility
A requirement distributes leads only when:
- `status = 'open'`
- `distribution_status IN ('pending', 'in_progress')`
- `published_at IS NOT NULL`
- Not expired (`expires_at IS NULL OR expires_at > NOW()`, and `deadline IS NULL OR deadline >= CURDATE()`)

## 2. Matching & Geographic Fallback
- **Category Match:** Creator's primary `profiles.category_id` or secondary `profile_categories.category_id` matches `requirements.category_id`. If `lead_category_strict_subcategory = 1` and `requirements.subcategory_id` is set, creator's `profiles.subcategory_id` must match.
- **Professional Type Match:** If `requirements.required_professional_type != 'any'`, `profiles.account_type` must match.
- **Geographic Matching:**
  - Starts at the finest specified target level (`locality` -> `city` -> `state` -> `country`).
  - **Fallback (`lead_geo_fallback_enabled`):** Disabled by default (`0`) so localized briefs never silently leak to unrelated areas. When explicitly enabled by admin (`1`) and eligible count at the exact target level is `< lead_geo_fallback_min_creators`, matching broadens step-by-step up the requirement's own hierarchy (`locality -> city -> state -> country`) only, never to unrelated cities/states.

## 3. Staged Lead Distribution Schedule (Configurable)
Relative to `requirements.published_at`:
1. **Stage 1 (`stage_1_top5`)**: Delay `0` min (Immediate). Batch size `5` (`lead_stage_1_batch_size`). Audience: Highest-ranked eligible paid + KYC-approved creators (prioritizing matching scope rank & Tier 1).
2. **Stage 2 (`stage_2_6_10`)**: Delay `240` min (4 hours, `lead_stage_2_delay_minutes`). Batch size `5` (`lead_stage_2_batch_size`). Audience: Next eligible paid + KYC-approved creators not yet notified.
3. **Stage 3 (`stage_3_paid`)**: Delay `360` min (after Stage 2, `lead_stage_3_delay_minutes`). Mode `all_remaining` (or batch). Audience: All remaining eligible paid + KYC-approved creators.
4. **Stage 4 (`stage_4_free`)**: Delay `1440` min (24 hours, `lead_stage_4_delay_minutes`). Audience: Eligible free creators (active, category & location matched, no active paid membership).

## 4. Idempotency & Concurrency Guarantees
- `cron/process_lead_distribution.php` processes each due requirement inside `Database::transaction()` using `SELECT ... FOR UPDATE` on the `requirements` row.
- `lead_distributions` enforces `UNIQUE(requirement_id, creator_id)` so repeated or concurrent runs can never deliver the same requirement twice to a creator.
- Internal notifications use `NotificationService::send(..., dedupHours: 720)` keyed cleanly per `(user_id, type, link_url)` so each delivered lead generates at most one notification.
