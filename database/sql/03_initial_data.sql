-- THE CAMPUS EDIT
-- BMIT3173 – Integrative Programming
-- Academic SQL submission script (NOT a database backup dump)
--
-- File: 03_initial_data.sql
-- Purpose: Synthetic reference / demo data + Laravel migration ledger
-- MySQL: 8.4 compatible
--
-- SAFETY:
-- - Synthetic emails only (@campusedit.test / @partner-university.test)
-- - Passwords stored as bcrypt hashes (never plaintext production secrets)
-- - No API keys, APP_KEY, or Attendance QR secrets
-- - Demo accounts are for local academic demonstration only
--
-- DEMO ACCOUNTS (local evaluation only — do not reuse on the Internet):
--   admin@campusedit.test     / Admin@Campus2026
--   clubrep@campusedit.test   / Campus2026
--   partner@campusedit.test   / Campus2026
--   student@campusedit.test   / Campus2026

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

USE `campus_event_system`;

-- ---------------------------------------------------------------------------
-- Laravel migration ledger
-- Marks all current project migrations as applied so Method A (SQL install)
-- does not later re-run CREATE TABLE migrations against this schema.
-- ---------------------------------------------------------------------------
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
  (1, '0001_01_01_000000_create_users_table', 1),
  (2, '0001_01_01_000001_create_cache_table', 1),
  (3, '0001_01_01_000002_create_jobs_table', 1),
  (4, '2026_12_01_152019_add_role_to_users_table', 1),
  (5, '2026_12_01_152247_add_role_to_users_table', 1),
  (6, '2026_12_11_100000_create_roles_table', 1),
  (7, '2026_12_11_100100_add_role_id_to_users_table', 1),
  (8, '2026_12_11_100200_seed_roles_and_backfill_users_role_id', 1),
  (9, '2026_12_11_100300_enforce_role_id_on_users_table', 1),
  (10, '2026_12_11_200000_create_organisations_table', 1),
  (11, '2026_12_11_200100_add_organisation_id_to_users_table', 1),
  (12, '2026_12_11_200200_create_event_categories_table', 1),
  (13, '2026_12_11_200300_create_venues_table', 1),
  (14, '2026_12_11_200400_create_events_table', 1),
  (15, '2026_12_11_200500_create_event_approvals_table', 1),
  (16, '2026_12_11_210000_convert_legacy_event_schedules_to_utc', 1),
  (17, '2026_12_12_100000_create_registrations_table', 1),
  (18, '2026_12_12_300000_create_attendance_qr_tokens_table', 1),
  (19, '2026_12_12_300100_create_attendances_table', 1)
ON DUPLICATE KEY UPDATE `migration` = VALUES(`migration`), `batch` = VALUES(`batch`);

-- ---------------------------------------------------------------------------
-- Module 4 – Roles (synthetic catalogue)
-- ---------------------------------------------------------------------------
INSERT INTO `roles` (`id`, `name`, `label`, `created_at`, `updated_at`) VALUES
  (1, 'student', 'Student', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (2, 'club_representative', 'Club Representative', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (3, 'administrator', 'Administrator', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (4, 'external_organisation', 'External Organisation', UTC_TIMESTAMP(), UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`), `updated_at` = VALUES(`updated_at`);

-- ---------------------------------------------------------------------------
-- Module 1 – Event categories, venues, organisations
-- ---------------------------------------------------------------------------
INSERT INTO `event_categories` (`id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
  (1, 'Seminar', 'seminar', 'Talks and forums by academics and industry speakers.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (2, 'Workshop', 'workshop', 'Hands-on sessions to build practical skills.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (3, 'Career Fair', 'career-fair', 'Meet employers and explore internships and careers.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (4, 'University Activity', 'university-activity', 'Official TAR UMT activities and ceremonies.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (5, 'Sports', 'sports', 'Tournaments, sports days and fitness activities.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (6, 'Competition', 'competition', 'Hackathons, challenges and contests.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (7, 'Club and Society', 'club-and-society', 'Activities organised by student clubs and societies.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (8, 'Festival', 'festival', 'Cultural and creative celebrations on campus.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`), `updated_at` = VALUES(`updated_at`);

INSERT INTO `venues` (`id`, `name`, `location`, `capacity`, `is_active`, `created_at`, `updated_at`) VALUES
  (1, 'Main Hall', 'Main Campus, Setapak', 800, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (2, 'Student Centre', 'Student Centre, Level 2', 250, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (3, 'University Hall', 'Main Campus, Block A', 600, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (4, 'Lecture Theatre 1', 'Block D, Ground Floor', 300, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (5, 'Innovation Hub', 'Block K, Level 3', 120, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (6, 'Sports Complex', 'Sports Complex, Main Campus', 500, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE `location` = VALUES(`location`), `capacity` = VALUES(`capacity`), `updated_at` = VALUES(`updated_at`);

INSERT INTO `organisations` (`id`, `name`, `type`, `contact_email`, `website`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
  (1, 'Computing Club', 'club', 'computing.club@campusedit.test', NULL, 'Student club for programming, technology and innovation activities.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (2, 'Partner University Career Network', 'external', 'careers@partner-university.test', 'https://partner-university.test', 'Approved external university partner organising career and industry events.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`), `updated_at` = VALUES(`updated_at`);

-- ---------------------------------------------------------------------------
-- Synthetic demo users (bcrypt password hashes; local academic demo only)
-- ---------------------------------------------------------------------------
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `role_id`, `organisation_id`, `remember_token`, `created_at`, `updated_at`) VALUES
  (1, 'Campus Administrator', 'admin@campusedit.test', UTC_TIMESTAMP(), '$2y$12$aFhR9bf0zXkE0Y.OWsyrp.dxh95HdjXJwmreHa/okJRemrF4lLF.C', 'administrator', 3, NULL, NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (2, 'Computing Club Representative', 'clubrep@campusedit.test', UTC_TIMESTAMP(), '$2y$12$m5OLlE4ppCmhLfuV.dEGhOkEa7Vo5.7Taf7wAGmfWRp8.O7/wf6o2', 'club_representative', 2, 1, NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (3, 'Partner University Liaison', 'partner@campusedit.test', UTC_TIMESTAMP(), '$2y$12$m5OLlE4ppCmhLfuV.dEGhOkEa7Vo5.7Taf7wAGmfWRp8.O7/wf6o2', 'external_organisation', 4, 2, NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (4, 'Demo Student', 'student@campusedit.test', UTC_TIMESTAMP(), '$2y$12$m5OLlE4ppCmhLfuV.dEGhOkEa7Vo5.7Taf7wAGmfWRp8.O7/wf6o2', 'student', 1, NULL, NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `updated_at` = VALUES(`updated_at`);

SET FOREIGN_KEY_CHECKS = 1;
