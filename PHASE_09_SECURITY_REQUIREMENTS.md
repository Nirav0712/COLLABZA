# COLLABZA — Phase 09 Security Requirements

1. **Strict Backend RBAC**: Every admin route enforces `AdminOnlyMiddleware` + `AdminPermissionMiddleware($perm)`. Unauthorized access returns HTTP `403`.
2. **Last Superadmin Protection**: Service layer blocks suspending, deactivating, deleting, or demoting the last active `superadmin`.
3. **No Password / Secret Exposure**: Admin user views and CSV exports never expose `password_hash`, `reset_token_hash`, session IDs, or private KYC document URLs.
4. **Contact & Conversation Privacy**: Admin user/brand/creator/conversation oversight never exposes raw participant mobile numbers or blanket private message bodies.
5. **CSV Formula Injection Prevention**: `AdminReportExportService` prefixes any cell beginning with `=`, `+`, `-`, `@`, `\t`, or `\r` with a single quote (`'`).
6. **Immutable Redacted Audit Logs**: `AdminLogService` redacts sensitive keys (`password`, `token`, `secret`, `mobile`, `email` where appropriate) and records `admin_id`, `module`, `action`, `target_type`, `target_id`, `reason`, `request_id`, `ip_address`, `details_json`. No edit/delete routes exist for `admin_logs`.
7. **CSRF & Prepared Statements**: Every POST action uses `CsrfMiddleware` and PDO prepared statements; all outputs use `e()`.
