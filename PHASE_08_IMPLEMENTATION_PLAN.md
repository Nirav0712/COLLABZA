# COLLABZA — Phase 08 Implementation Plan
## Followers, Mutual Reviews, Notifications Inbox & Profile Analytics

**Date:** 2026-12-19  
**Target Stack:** PHP 8.2+ (PHP 8.0.30 local compatible) · MySQL 8.0+ / MariaDB 10.4+ (PDO) · Hostinger Shared Hosting  

---

## 1. Codebase Audit Summary
- **Existing Tables Reused:** `followers`, `reviews`, `notifications`, `profile_views`, `profiles` (`avg_rating`, `total_reviews`, `profile_views_count`), `quotations`, `requirements`, `admin_roles`, `admin_logs`.
- **Existing Services Reused:** `NotificationService`, `ProfilePrivacyService`, `AdminLogService`, `RateLimiter`, `Database::transaction`.

## 2. Implementation Stages
1. **Migration 007 (`007_phase08_followers_reviews_analytics.sql`):**
   - Extend `followers.status` with `'cancelled'`.
   - Extend `quotations` with `'completed'` status + `completed_at`, `completed_by` for explicit collaboration completion.
   - Extend `reviews` with `quotation_id`, 4 sub-ratings (`communication_rating`, `professionalism_rating`, `quality_rating`, `timeliness_rating`), and `moderation_reason`; add `review_moderation_logs`.
   - Extend `profile_views` with `profile_type`, `source_category`, and `(profile_user_id, created_at)` index.
   - Update `Operations Manager` role permissions with `followers.view`, `followers.manage`, `reviews.view`, `reviews.manage`, `notifications.view`.
2. **Followers System:** `FollowerModel`, `FollowerService`, `FollowerController`, public profile Follow/Request/Unfollow button, and `/followers` / `/following` dashboard tabs.
3. **Mutual Reviews & Moderation:** `QuotationService::markCompleted()` (Brand explicit completion), `ReviewModel`, `ReviewService`, `ReviewController`, `AdminPhase8Controller` (`/admin/reviews`, hide/restore with reason & history), and public profile review summary & list.
4. **Notification Inbox:** Extend `NotificationService` (`listForUser`, `unreadCount`, `markRead`, `markAllRead`, `deleteForUser`), `NotificationController` (`/notifications`, `/notifications/read/{id}`, `/notifications/read-all`, `/notifications/{id}/delete`), navbar unread badge + dropdown.
5. **Profile View Analytics:** `ProfileAnalyticsService` (24-hour / session-deduplicated privacy-safe tracking in `PublicProfileController`), aggregated Today / 7d / 30d / Monthly / Followers / Rating metrics on Brand & Creator dashboards.
6. **Admin Panel & RBAC:** `/admin/engagement` (followers, reviews, notifications & analytics overview) and `/admin/reviews` (moderation & history) gated by `followers.view`/`reviews.view`/`reviews.manage`/`notifications.view`/`analytics.view`.
7. **Verification:** Expand `tests/run_tests.php --mysql`, run PHP lint, execute Chrome CDP E2E QA, and finalize documentation.
