# COLLABZA — Phase 10 Rollback Guide

1. **Code Rollback**: Restore previous Phase 09 release tag/archive and clear PHP opcache.
2. **Database Rollback (Migration 009)**:
   - Restore pre-migration backup (recommended), **or** run:
   ```sql
   SET FOREIGN_KEY_CHECKS = 0;
   ALTER TABLE payments DROP FOREIGN KEY fk_payments_partner, DROP INDEX idx_payments_partner, DROP COLUMN partner_id;
   ALTER TABLE memberships DROP FOREIGN KEY fk_memberships_partner, DROP INDEX idx_memberships_partner, DROP COLUMN partner_id;
   DROP TABLE IF EXISTS territory_assignment_history, partner_assignment_history, partner_user_assignments, partner_staff, partner_territories, partners;
   ALTER TABLE profiles DROP COLUMN formatted_address, DROP COLUMN longitude, DROP COLUMN latitude, DROP COLUMN google_place_id, DROP COLUMN postal_code;
   ALTER TABLE locations DROP INDEX uq_locations_google_place_id, DROP COLUMN formatted_address, DROP COLUMN longitude, DROP COLUMN latitude, DROP COLUMN google_place_id, DROP COLUMN postal_code, MODIFY COLUMN type ENUM('country','state','city','locality') NOT NULL;
   DELETE FROM schema_migrations WHERE migration = '009_phase10_franchise_location_security.sql';
   SET FOREIGN_KEY_CHECKS = 1;
   ```
