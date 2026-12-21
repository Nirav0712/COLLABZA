# COLLABZA — Phase 10 Implementation Plan
## Final Security, Multi-City Franchise Management, Location Intelligence & Hostinger Readiness

1. **Migration `009_phase10_franchise_location_security.sql`**: Extend `locations`, `profiles`, `memberships`, `payments`, and add `partners`, `partner_territories`, `partner_staff`, `partner_user_assignments`, `partner_assignment_history`, `territory_assignment_history`, plus partner RBAC roles/permissions.
2. **Services**:
   - `PartnerService`: Partner CRUD, Partner Admin linking/creation (no duplicate user if linked), Territory multi-select assignment/transfer with immutable history, Partner Staff creation (cannot exceed Partner Admin permissions or territory), and Partner Dashboard/Reports.
   - `TerritoryScopeService`: Authoritative server-side territory resolution (`GLOBAL`, `COUNTRY`, `STATE`, `DISTRICT`, `CITY`, `AREA`, `LOCALITY`) enforcing cross-partner and cross-city isolation.
   - `TerritoryAssignmentService`: Auto-assigns registering Brands/Creators by specificity (`locality > area > city > district > state > country`) with deterministic priority tie-breaking and manual Superadmin reassignment + history.
   - `LocationIntelligenceService`: Google Places / Geocoding API integration (using `GOOGLE_MAPS_BROWSER_KEY` and server-only `GOOGLE_GEOCODING_API_KEY` from `.env`), Place ID deduplication, reverse geocoding, and graceful fallback to manual entry.
3. **Controllers & UI**:
   - `AdminFranchiseController`: Partner Dashboard, All Partners, Add/Edit Partner, Partner Staff, Territory Management, City Assignments, Partner Memberships, Partner Payments, Partner Reports & CSV Export, Partner Activity Logs.
   - `AdminSystemController::locations`: Enhanced with Google Search, GPS "Use My Current Location", and Manual hierarchical entry.
   - Registration & Profile UI: 3-method location selector (Google Places Search, GPS "Use My Current Location", Manual Country/State/City/Locality) with graceful fallback when API key is absent.
4. **Testing, Chrome CDP & Hostinger Readiness**: Full regression + Phase 10 tests, Chrome CDP across Desktop/Tablet/Mobile, Hostinger deployment/migration/Google Maps/rollback/checklist docs.
