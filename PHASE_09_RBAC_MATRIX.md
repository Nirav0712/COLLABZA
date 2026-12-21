# COLLABZA — Phase 09 RBAC Matrix

## Role Hierarchy
- **Superadmin (`users.role = 'superadmin'`)**: Unrestricted (`*`) platform governance; only Superadmin (or explicit `admins.manage`/`roles.manage`/`permissions.manage`) manages admin accounts and roles. Last active Superadmin cannot be suspended, deactivated, or deleted.
- **Admin (`users.role = 'admin'`)**: Bound strictly to `admin_roles.permissions_json`.
  - **Operations Manager** (`operations-manager`)
  - **Moderator** (`moderator`): `dashboard.view`, `requirements.view`, `requirements.manage`, `reviews.view`, `reviews.manage`, `conversations.view_metadata`, `conversations.manage_reports`, `followers.view`
  - **Finance Manager** (`finance-manager`): `dashboard.view`, `memberships.view`, `memberships.manage`, `memberships.packages.manage`, `payments.view`, `payments.review`, `payments.approve`, `payments.reject`, `reports.view`, `reports.export`
  - **KYC Reviewer** (`kyc-reviewer`): `dashboard.view`, `kyc.view`, `kyc.review`, `kyc.approve`, `kyc.reject`, `verifications.manage`
  - **Support Manager** (`support-manager`): `dashboard.view`, `users.view`, `brands.view`, `creators.view`, `conversations.view_metadata`, `conversations.manage_reports`, `notifications.view`, `followers.view`
  - **Custom Admin Roles**: Created by Superadmin with selectable permissions.

## Legacy & Granular Permission Compatibility
`Auth::hasPermission()` resolves exact matches plus safe backward-compatible mappings so existing Phase 05–08 roles continue working:
- `payments.manage` <-> `payments.view`, `payments.review`, `payments.approve`, `payments.reject`
- `verifications.manage` <-> `kyc.view`, `kyc.review`, `kyc.approve`, `kyc.reject`
- `leads.manage` <-> `distribution.view`, `distribution.manage`, `distribution.retry`
- `users.manage` <-> `users.view`, `users.create`, `users.edit`, `users.suspend`, `users.activate`
- `brands.manage` <-> `brands.view`, `creators.manage` <-> `creators.view`, `memberships.manage` <-> `memberships.view`, `memberships.packages.manage`
- `requirements.manage` <-> `requirements.view`, `quotations.manage` <-> `quotations.view`, `reviews.manage` <-> `reviews.view`
- `categories.manage` <-> `categories.view`, `locations.manage` <-> `locations.view`, `reports.manage` <-> `reports.view`, `reports.export`, `settings.manage` <-> `settings.view`
