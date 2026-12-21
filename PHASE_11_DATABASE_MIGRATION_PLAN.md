# COLLABZA — Phase 11: Database Migration Plan

**Audit Date:** 2026-12-19  
**Verified Local Schema (`collabza`):** `45` tables, `103` foreign keys, `190` indexes, `0` orphaned records.

---

## 1. Migration Status Inventory (`database/migrations/`)

| Migration File | Scope | Status in Local DB |
|---|---|---|
| `001_initial_schema.sql` | Core users, profiles, locations, categories, sessions | **Applied** |
| `002_phase03_auth_profile_fields.sql` | Auth & onboarding profile fields | **Applied** |
| `003_phase04_portfolio_privacy.sql` | Portfolio items, social links, privacy settings | **Applied** |
| `004_phase05_membership_payments_kyc.sql` | Packages, memberships, manual payments, KYC verifications | **Applied** |
| `005_phase06_ranking_distribution.sql` | Ranking tiers, location rankings, lead distribution | **Applied** |
| `006_phase07_requirements_quotations_chat.sql` | Requirements, attachments, quotations, conversations, messages | **Applied** |
| `007_phase08_followers_reviews_analytics.sql` | Followers, mutual reviews, notifications, profile analytics | **Applied** |
| `008_phase09_admin_governance.sql` | Admin roles, permissions, audit logs, settings | **Applied** |
| `009_phase10_franchise_location_security.sql` | Partners, territories, territory history, Google Places fields | **Applied** |

> Note: The local database does not use a separate `migrations` history table (`has_migrations_table = false`); all 9 migrations are present in the live 45-table schema.

---

## 2. Safe Production Deployment Rules

- **Fresh Hostinger Database:** Import `database/schema.sql` (or `001`–`009` in numerical order) once, then create the production Superadmin account securely. **Do NOT import `seed.sql` or `DEMO_2026_` data into production.**
- **Existing Production Database:** Never drop/reset tables or rerun `seed.sql`. Always take a full `mysqldump` backup before applying any future `010_*.sql` migration.
- **Orphan Check:** All 9 parent-child integrity checks (`profiles`, `memberships`, `payments`, `verifications`, `requirements`, `quotations`, `conversations`, `messages`, `reviews`) returned **0 orphaned records**.
