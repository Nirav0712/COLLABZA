# COLLABZA — Phase 08 Security Requirements

1. **CSRF & Auth:** Every POST action (follow, unfollow, accept/reject/cancel/remove, mark complete, submit review, notification mark read/delete, admin review moderation) requires `AuthMiddleware` + `CsrfMiddleware`.
2. **IDOR Prevention:** Follow accept/reject/remove checks `following_id === Auth::id()`; cancel/unfollow checks `follower_id === Auth::id()`; review submission checks completed quotation ownership; notification actions check `user_id === Auth::id()`.
3. **RBAC:** Admin sections enforce `followers.view`, `followers.manage`, `reviews.view`, `reviews.manage`, `notifications.view`, `analytics.view` via `AdminOnlyMiddleware` + `AdminPermissionMiddleware`.
4. **Rate Limiting:** Follow toggles (`60/5min`), review submissions (`10/hr`), and notification actions (`120/5min`) are throttled via `RateLimiter`.
5. **Immutable Audit Trail:** Admin review hide/restore actions require a reason and write to `review_moderation_logs` and `admin_logs`.
