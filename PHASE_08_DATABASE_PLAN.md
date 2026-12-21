# COLLABZA — Phase 08 Database Plan

## Migration `007_phase08_followers_reviews_analytics.sql`

### Extended Tables
1. **`followers`**: Expanded `status` ENUM to `('pending', 'accepted', 'rejected', 'cancelled', 'blocked')`.
2. **`quotations`**: Expanded `status` ENUM to `('submitted', 'viewed', 'shortlisted', 'accepted', 'completed', 'rejected', 'withdrawn', 'expired')`; added `completed_at` (`DATETIME NULL`) and `completed_by` (`BIGINT UNSIGNED NULL`, FK -> `users(id)`).
3. **`reviews`**: Added `quotation_id` (`BIGINT UNSIGNED NULL`, FK -> `quotations(id)`), `communication_rating`, `professionalism_rating`, `quality_rating`, `timeliness_rating` (`TINYINT UNSIGNED NOT NULL DEFAULT 5`), and `moderation_reason` (`TEXT NULL`).
4. **`profile_views`**: Added `profile_type` (`ENUM('creator','brand') DEFAULT 'creator'`), `source_category` (`VARCHAR(60) DEFAULT 'direct'`), and index `idx_pv_owner_created (profile_user_id, created_at)`.

### New Table
1. **`review_moderation_logs`**: `id`, `review_id` (FK -> `reviews`), `admin_id` (FK -> `users`), `previous_status`, `new_status`, `reason`, `created_at`.

### Reused Tables
- `notifications` (recipient-scoped inbox, read/unread state, timestamps).
- `profiles` (`avg_rating`, `total_reviews`, `profile_views_count` updated atomically).
