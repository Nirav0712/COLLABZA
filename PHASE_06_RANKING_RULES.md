# COLLABZA — Phase 06 Ranking Rules

## 1. Eligibility Rules
- **Paid Ranking Eligibility:**
  1. `users.role = 'creator'` and `users.status = 'active'`
  2. `profiles.moderation_status = 'approved'` (not suspended/hidden)
  3. `profiles.category_id IS NOT NULL` and valid `country_id` / `state_id` / `city_id` / `locality_id`
  4. Active membership (`memberships.status = 'active'` AND `expiry_date >= CURDATE()`)
  5. Approved KYC (`profiles.is_verified = 1` backed by latest approved `verifications` record)
- **General / Free Creator Eligibility:**
  - When `ranking_allow_free_general = 1`, creators without an active paid membership (who are `active`, non-suspended, and have category + location) are eligible only for the `General` tier (`21+`), never paid priority tiers (`1–20`).

## 2. Geographic & Category Scopes
Rankings are calculated **independently** per `(location_id, location_type, category_id)` scope for every category assigned to the creator (`profiles.category_id` + `profile_categories`) across all populated geographic levels:
1. `country`
2. `state`
3. `city`
4. `locality`

A creator can simultaneously rank e.g. `#120` in India, `#35` in Gujarat, `#8` in Ahmedabad, and `#1` in Thaltej for a given category.

## 3. Configurable Scoring & Tier Placement
- Eligible creators in a scope are assigned to their matching active `ranking_tier` (based on their active membership `rank_slab` in `eligible_slabs_json`, or `general` for free creators).
- **Score Formula (configurable weights in Admin Panel):**
  - `tier_score = (100 / priority_order) * (ranking_weight_tier / 10)`
  - `validity_score = LEAST(remaining_days / 365, 1) * ranking_weight_validity`
  - `profile_score = (profile_completion_pct / 100) * ranking_weight_profile`
  - `portfolio_score = LEAST(published_portfolio_count / 6, 1) * ranking_weight_portfolio`
- **Deterministic Tie-Breaking Order:**
  1. Manual override pin (`is_manual_override DESC`, target manual position)
  2. Tier `priority_order ASC`
  3. Total `ranking_score DESC`
  4. Optional registration order (`users.created_at ASC` if `ranking_use_reg_order_tiebreak = 1`)
  5. `users.id ASC` (final deterministic tie-breaker)
- **Slot Assignment:** Manual overrides (only permitted for eligible creators) claim their requested position first if valid; remaining creators fill available positions starting at `GREATEST(tier.position_min, next_free_slot)` without ever assigning duplicate active positions in the same scope.
