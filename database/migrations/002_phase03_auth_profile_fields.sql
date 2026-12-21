-- COLLABZA Phase 03 Migration: Authentication & Onboarding Fields
-- Safe, additive, non-destructive migration

ALTER TABLE `users`
    ADD COLUMN `full_name` VARCHAR(150) DEFAULT NULL AFTER `uuid`,
    ADD COLUMN `terms_accepted_at` DATETIME DEFAULT NULL AFTER `email_verified_at`;

ALTER TABLE `profiles`
    ADD UNIQUE KEY `uq_profiles_mobile_number` (`mobile_number`);
