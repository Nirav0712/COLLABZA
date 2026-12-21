# COLLABZA — Phase 10 Franchise & Partner Architecture

- **Global Superadmin (`users.role = 'superadmin'`)**: Unscoped (`GLOBAL`) visibility across all countries, states, cities, partners, users, memberships, payments, and settings.
- **Partner Admin (`users.role = 'admin'` linked to `partners.partner_admin_user_id` or `partner_staff`)**: Scoped strictly to `partner_territories` assigned to their `partner_id`. Can view/manage eligible Brands/Creators, view local memberships & payments, sell/assign authorized memberships, create subordinate `partner_staff` (never exceeding their own permissions or territory), and export territory-scoped CSV reports.
- **Partner Staff**: Inherit `partner_id` and `partner_territories` from their parent partner and are bounded by `admin_roles.permissions_json` intersected with Partner Admin's capabilities.
- **Historical Attribution**: `memberships.partner_id` and `payments.partner_id` capture the owning partner at transaction time; transferring a city to a new partner updates `territory_assignment_history` without rewriting historical financial ownership.
