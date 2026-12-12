-- THE CAMPUS EDIT
-- BMIT3173 – Integrative Programming
-- Academic SQL submission script (NOT a database backup dump)
--
-- File: 01_create_database.sql
-- Purpose: Create the project database (MySQL 8.4 compatible)
-- Safe: uses CREATE DATABASE IF NOT EXISTS (does not DROP databases)

CREATE DATABASE IF NOT EXISTS `campus_event_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `campus_event_system`;
