# COLLABZA — Phase 08 Workflow Rules

## 1. Followers & Follow Requests
- **Public profiles (`profile_visibility = 'public'`):** Following sets `status = 'accepted'` immediately.
- **Followers-only or Private profiles (`profile_visibility IN ('followers','private')`):** Following creates `status = 'pending'`. Only the target profile owner can `accept` or `reject`. Requesters can `cancel` their own pending request or `unfollow` an accepted relationship. Profile owners can also remove an accepted follower (`removeFollower`).
- Self-follow, duplicate requests, and following suspended/deleted accounts are blocked.

## 2. Explicit Collaboration Completion & Mutual Reviews
- **Completion Rule:** Only the owning Brand of a requirement with an `accepted` quotation can mark the collaboration `completed` (`QuotationService::markCompleted()`).
- **Review Eligibility:** Both the Brand (reviewing the Creator) and the Creator (reviewing the Brand) may submit **one** review each for that completed collaboration (`UNIQUE(requirement_key, reviewer_id, reviewee_id)`).
- **Ratings & Averages:** Overall (`1–5`) + Communication, Professionalism, Quality, Timeliness (`1–5`). Public `profiles.avg_rating` and `profiles.total_reviews` are recomputed solely from `status = 'published'` reviews. Hidden/moderated reviews are excluded from averages.
