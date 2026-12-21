# COLLABZA — Phase 09 Admin Workflows

1. **Dashboard & Date Filters**: Admin views live KPIs and growth trends filtered by `today`, `7d`, `30d`, `90d`, or `custom` range.
2. **User / Brand / Creator Governance**: Search by name/email/mobile, filter by role/status/date, inspect profile/membership/KYC/activity summary (without exposing password hashes or blanket mobile numbers), and suspend/activate/deactivate with mandatory reason.
3. **Admin & Role Governance**: Superadmin creates/edits/toggles admin accounts, assigns roles, creates custom roles, and toggles granular permissions. Last active Superadmin cannot be deactivated/suspended/demoted.
4. **Marketplace & Community Oversight**:
   - Quotations metadata (`/admin/quotations`) with status filters.
   - Conversations metadata & abuse reports (`/admin/conversations`) — metadata + report resolution only; zero blanket message body or mobile number exposure.
   - Lead distribution failed/pending retry (`/admin/distribution-settings` / `/admin/lead-analytics`) using `LeadDistributionService`.
   - Followers overview (`/admin/followers`) and Notifications overview (`/admin/notifications`).
5. **Categories & Locations**: Add, edit, sort, and activate/deactivate categories, subcategories, and hierarchical locations (`country` -> `state` -> `city` -> `locality`). Prevents duplicate slugs/names and blocks deletion of referenced nodes (preferring deactivation).
6. **Reports, CSV Exports, Audit Logs & Settings**: Server-filtered reports with formula-injection-safe CSV export (`reports.export`), immutable redacted audit logs (`/admin/audit-logs`), and non-secret platform settings (`/admin/settings`).
