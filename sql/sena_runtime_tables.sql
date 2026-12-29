-- =====================================================================
-- SENA Digital Hub — Consolidated Runtime Tables Schema (DB-001)
-- Versioned DDL for tables previously auto-created on first request:
--   - site_satisfaction_votes
--   - monthly_reports
--   - procurement_notices
--   - agency_calendar_events
--   - agency_personnel
-- Safe to run multiple times (idempotent CREATE TABLE IF NOT EXISTS).
-- =====================================================================

CREATE TABLE IF NOT EXISTS `site_satisfaction_votes` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `vote_day` DATE NOT NULL,
    `voter_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_day_voter` (`vote_day`, `voter_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `monthly_reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `summary` VARCHAR(500) NOT NULL DEFAULT '',
    `report_month` VARCHAR(60) NOT NULL DEFAULT '',
    `media_type` VARCHAR(20) NOT NULL DEFAULT 'pdf',
    `media_url` VARCHAR(1000) NOT NULL DEFAULT '',
    `file_path` VARCHAR(500) NOT NULL DEFAULT '',
    `cover_image` VARCHAR(500) NOT NULL DEFAULT '',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_active_sort` (`is_active`, `sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `procurement_notices` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `notice_type` VARCHAR(40) NOT NULL DEFAULT 'invitation',
    `reference_no` VARCHAR(100) NOT NULL DEFAULT '',
    `fiscal_year` VARCHAR(10) NOT NULL DEFAULT '',
    `budget_amount` DECIMAL(14,2) DEFAULT NULL,
    `published_date` DATE NOT NULL,
    `file_path` VARCHAR(500) NOT NULL DEFAULT '',
    `external_url` VARCHAR(1000) NOT NULL DEFAULT '',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_active_date` (`is_active`, `published_date`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `agency_calendar_events` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `category` VARCHAR(40) NOT NULL DEFAULT 'other',
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `start_time` VARCHAR(10) NOT NULL DEFAULT '',
    `end_time` VARCHAR(10) NOT NULL DEFAULT '',
    `location` VARCHAR(255) NOT NULL DEFAULT '',
    `description` TEXT NULL,
    `url` VARCHAR(1000) NOT NULL DEFAULT '',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_dates` (`start_date`, `end_date`),
    KEY `idx_category_active` (`category`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `agency_personnel` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tier` VARCHAR(32) NOT NULL DEFAULT 'employee',
    `full_name` VARCHAR(255) NOT NULL,
    `position` VARCHAR(255) NOT NULL DEFAULT '',
    `subdistrict` VARCHAR(255) NOT NULL DEFAULT '',
    `study_group` VARCHAR(255) NOT NULL DEFAULT '',
    `phone` VARCHAR(60) NOT NULL DEFAULT '',
    `email` VARCHAR(180) NOT NULL DEFAULT '',
    `image` VARCHAR(255) NOT NULL DEFAULT '',
    `image_position_x` INT NOT NULL DEFAULT 50,
    `image_position_y` INT NOT NULL DEFAULT 15,
    `image_zoom` INT NOT NULL DEFAULT 100,
    `image_fit` VARCHAR(16) NOT NULL DEFAULT 'cover',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_tier_sort` (`tier`, `sort_order`, `id`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
