# COLLABZA — Phase 10 Database Plan (`009_phase10_franchise_location_security.sql`)

- **Extend `locations`**: Expand `type` enum (`country`, `state`, `district`, `city`, `area`, `locality`, `sub_locality`) and add `postal_code`, `google_place_id` (`UNIQUE`), `latitude`, `longitude`, `formatted_address`.
- **Extend `profiles`**: Add `postal_code`, `google_place_id`, `latitude`, `longitude`, `formatted_address`.
- **New Tables (6)**:
  1. `partners`
  2. `partner_territories`
  3. `partner_staff`
  4. `partner_user_assignments`
  5. `partner_assignment_history`
  6. `territory_assignment_history`
- **Extend `memberships` & `payments`**: Add nullable `partner_id` FK (`ON DELETE SET NULL`) for historical revenue attribution.
- **Seed Partner Roles**: `partner-admin`, `partner-city-manager`, `partner-sales-executive`, `partner-support-executive`.
- **Testing**: Isolated test on `_collabza_mig09_test` (forward, rollback, re-apply) before applying to `collabza` and exporting UTF-8 `database/schema.sql`.
