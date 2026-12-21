# COLLABZA — Phase 07 Security Requirements

1. **Ownership & IDOR Prevention:** Every requirement edit/close/quotation action verifies `requirement.brand_id === Auth::id()`; creator lead/quotation actions verify `lead_distributions` delivery or `quotation.creator_id === Auth::id()`; conversation read/post verifies participant membership (`brand_id` or `creator_id`).
2. **RBAC:** Admin requirement moderation & collaboration analytics enforce `AdminOnlyMiddleware` + `AdminPermissionMiddleware('requirements.manage' | 'analytics.view')`.
3. **CSRF & XSS:** Every state-changing POST route uses `CsrfMiddleware`; all user-entered titles, descriptions, quotation text, and chat messages are HTML-escaped via `e()` on output.
4. **Rate Limiting:** Quotation submissions (`20/hr` per user) and chat messages (`60/5min` per user) use `RateLimiter` (`config/security.php`).
5. **Private Attachments:** Optional requirement reference files are stored in `storage/requirements/` via `Uploader::storePrivateDocument()` and streamed only to the owning brand, distributed creators, or `requirements.manage` admins via `PrivateFileController`.
6. **Duplicate Submission Protection:** `UNIQUE(requirement_id, creator_id)` on `quotations` and duplicate-body window check (`5s`) on chat messages prevent accidental double-submits.
