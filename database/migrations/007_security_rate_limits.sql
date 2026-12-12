-- ---------------------------------------------------------------------
-- Migration 007 - Phase 9.1: security hardening & public rate limits
--
-- Adds a compact hashed-bucket rate-limit table used to protect public
-- availability/discovery endpoints, password-reset/verification email
-- endpoints, registration, and invalid-token v1 API floods.
-- Safe to run once on an existing Phase 8.2 database.
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rate_limits` (
    `bucket_key`   CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT 'sha256(scope:subject)',
    `window_start` BIGINT UNSIGNED NOT NULL,
    `hits`         INT UNSIGNED    NOT NULL DEFAULT 0,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`bucket_key`),
    KEY `idx_rate_limits_window` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
