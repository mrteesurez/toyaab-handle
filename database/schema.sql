-- =====================================================================
--  Toyaab Handle - full database schema (Phase 8.2)
--  MySQL 5.7+ / MariaDB 10.3+  |  InnoDB  |  utf8mb4_unicode_ci
--
--  Import in cPanel:  phpMyAdmin > select database > Import > this file.
--  This file is idempotent-ish: it drops the Toyaab Handle tables it owns
--  before recreating them. Do NOT run it on a database with live data.
--
--  Conventions
--    * BIGINT UNSIGNED AUTO_INCREMENT primary keys
--    * created_at / updated_at on every table
--    * usernames stored lowercase in `username` (UNIQUE) => case-insensitive
--    * soft deletion via deleted_at where data must survive account removal
--    * no plaintext passwords, no plaintext tokens (SHA-256 hashes only)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `api_request_logs`;
DROP TABLE IF EXISTS `api_rate_windows`;
DROP TABLE IF EXISTS `api_credentials`;
DROP TABLE IF EXISTS `api_services`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `remember_tokens`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `email_verification_tokens`;
DROP TABLE IF EXISTS `user_badges`;
DROP TABLE IF EXISTS `profile_links`;
DROP TABLE IF EXISTS `profiles`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- users - account + credentials + the unique handle
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
    `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`              VARCHAR(100)    NOT NULL,
    `email`             VARCHAR(190)    NOT NULL COMMENT 'always stored lowercase',
    `username`          VARCHAR(30)     NULL DEFAULT NULL COMMENT 'lowercase handle, unique, NULL until claimed',
    `username_display`  VARCHAR(30)     NULL DEFAULT NULL COMMENT 'casing the user typed',
    `username_claimed_at` DATETIME      NULL DEFAULT NULL COMMENT 'when the handle was claimed',
    `password_hash`     VARCHAR(255)    NOT NULL COMMENT 'password_hash() output only',
    `status`            ENUM('pending','active','suspended','deactivated') NOT NULL DEFAULT 'pending',
    `email_verified_at` DATETIME        NULL DEFAULT NULL,
    `terms_accepted_at` DATETIME        NULL DEFAULT NULL,
    `last_login_at`     DATETIME        NULL DEFAULT NULL,
    `last_login_ip`     VARBINARY(16)   NULL DEFAULT NULL,
    `deleted_at`        DATETIME        NULL DEFAULT NULL COMMENT 'soft deletion',
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_status` (`status`),
    KEY `idx_users_deleted_at` (`deleted_at`),
    KEY `idx_users_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- profiles - one public profile per user (Phase 4/5 fills the UI)
-- ---------------------------------------------------------------------
CREATE TABLE `profiles` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        BIGINT UNSIGNED NOT NULL,
    `display_name`   VARCHAR(100)    NULL DEFAULT NULL,
    `headline`       VARCHAR(160)    NULL DEFAULT NULL,
    `pronouns`       VARCHAR(40)     NULL DEFAULT NULL,
    `professional_title` VARCHAR(120) NULL DEFAULT NULL,
    `bio`            TEXT            NULL DEFAULT NULL,
    `location`       VARCHAR(120)    NULL DEFAULT NULL,
    `website_url`    VARCHAR(255)    NULL DEFAULT NULL,
    `public_email`   VARCHAR(190)    NULL DEFAULT NULL COMMENT 'shown only when show_email = 1',
    `public_phone`   VARCHAR(40)     NULL DEFAULT NULL COMMENT 'shown only when show_phone = 1',
    `show_email`     TINYINT(1)      NOT NULL DEFAULT 0,
    `show_phone`     TINYINT(1)      NOT NULL DEFAULT 0,
    `avatar_path`    VARCHAR(255)    NULL DEFAULT NULL COMMENT 'relative path in storage/uploads',
    `avatar_thumb_path` VARCHAR(255) NULL DEFAULT NULL COMMENT 'optimised copy',
    `cover_path`     VARCHAR(255)    NULL DEFAULT NULL,
    `cover_thumb_path`  VARCHAR(255) NULL DEFAULT NULL,
    `theme`          VARCHAR(30)     NOT NULL DEFAULT 'default' COMMENT 'preset key: default, clean, professional, creator, dark',
    `background_style` VARCHAR(30)   NOT NULL DEFAULT 'plain'   COMMENT 'preset key: plain, soft, gradient, dots',
    `button_style`   VARCHAR(30)     NOT NULL DEFAULT 'rounded' COMMENT 'preset key: rounded, pill, square, outline',
    `text_align`     VARCHAR(10)     NOT NULL DEFAULT 'left'    COMMENT 'preset key: left, center',
    `avatar_shape`   VARCHAR(20)     NOT NULL DEFAULT 'circle'  COMMENT 'preset key: circle, rounded, square',
    `card_style`     VARCHAR(20)     NOT NULL DEFAULT 'flat'    COMMENT 'preset key: flat, outline, elevated',
    `visibility`     ENUM('public','unlisted','private') NOT NULL DEFAULT 'public',
    `is_indexable`   TINYINT(1)      NOT NULL DEFAULT 1 COMMENT 'future Toyaab Search opt-in',
    `search_synced_at` DATETIME      NULL DEFAULT NULL COMMENT 'future Toyaab Search integration',
    `view_count`     BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `completion_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profiles_user` (`user_id`),
    KEY `idx_profiles_visibility` (`visibility`, `is_indexable`),
    CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- profile_links - ordered external links shown on a public profile
-- ---------------------------------------------------------------------
CREATE TABLE `profile_links` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `profile_id` BIGINT UNSIGNED NOT NULL,
    `label`      VARCHAR(80)     NOT NULL,
    `url`        VARCHAR(500)    NOT NULL,
    `icon`       VARCHAR(40)     NULL DEFAULT NULL COMMENT 'platform key or link icon key',
    `is_social`  TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '1 = fixed social platform row, 0 = user created link',
    `position`   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `is_visible` TINYINT(1)      NOT NULL DEFAULT 1,
    `click_count` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_links_profile_order` (`profile_id`, `position`),
    KEY `idx_links_profile_kind` (`profile_id`, `is_social`, `position`),
    CONSTRAINT `fk_links_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- user_badges - future verification / badge system
-- ---------------------------------------------------------------------
CREATE TABLE `user_badges` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `badge_type` VARCHAR(40)     NOT NULL COMMENT 'verified, creator, official, early_adopter, ...',
    `granted_by` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'admin user id, if applicable',
    `granted_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `revoked_at` DATETIME        NULL DEFAULT NULL,
    `note`       VARCHAR(255)    NULL DEFAULT NULL,
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_badge_user_type` (`user_id`, `badge_type`),
    CONSTRAINT `fk_badges_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- email_verification_tokens - single-use, hashed, expiring
-- ---------------------------------------------------------------------
CREATE TABLE `email_verification_tokens` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` CHAR(64)        NOT NULL COMMENT 'sha256 of the emailed token',
    `expires_at` DATETIME        NOT NULL,
    `used_at`    DATETIME        NULL DEFAULT NULL,
    `ip_address` VARBINARY(16)   NULL DEFAULT NULL,
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_evt_token` (`token_hash`),
    KEY `idx_evt_user` (`user_id`),
    KEY `idx_evt_expires` (`expires_at`),
    CONSTRAINT `fk_evt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- password_reset_tokens - single-use, hashed, expiring
-- ---------------------------------------------------------------------
CREATE TABLE `password_reset_tokens` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` CHAR(64)        NOT NULL,
    `expires_at` DATETIME        NOT NULL,
    `used_at`    DATETIME        NULL DEFAULT NULL,
    `ip_address` VARBINARY(16)   NULL DEFAULT NULL,
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prt_token` (`token_hash`),
    KEY `idx_prt_user` (`user_id`),
    KEY `idx_prt_expires` (`expires_at`),
    CONSTRAINT `fk_prt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- remember_tokens - "remember me" cookies (selector + hashed validator)
-- ---------------------------------------------------------------------
CREATE TABLE `remember_tokens` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        BIGINT UNSIGNED NOT NULL,
    `selector`       CHAR(32)        NOT NULL,
    `validator_hash` CHAR(64)        NOT NULL,
    `expires_at`     DATETIME        NOT NULL,
    `user_agent`     VARCHAR(255)    NULL DEFAULT NULL,
    `ip_address`     VARBINARY(16)   NULL DEFAULT NULL,
    `revoked_at`     DATETIME        NULL DEFAULT NULL,
    `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_remember_selector` (`selector`),
    KEY `idx_remember_user` (`user_id`),
    KEY `idx_remember_expires` (`expires_at`),
    CONSTRAINT `fk_remember_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempts - brute-force protection (per identifier and per IP)
-- ---------------------------------------------------------------------
CREATE TABLE `login_attempts` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `identifier` VARCHAR(190)    NOT NULL COMMENT 'submitted email or username, lowercased',
    `ip_address` VARBINARY(16)   NULL DEFAULT NULL,
    `successful` TINYINT(1)      NOT NULL DEFAULT 0,
    `attempted_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_attempts_identifier` (`identifier`, `attempted_at`),
    KEY `idx_attempts_ip` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Phase 8.2: apply once to an existing installation; no credentials seeded.
CREATE TABLE `api_services` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `requests_per_minute` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    `revoked_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`), UNIQUE KEY `uq_api_service_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_credentials` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_id` BIGINT UNSIGNED NOT NULL,
    `selector` CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `secret_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `scopes` VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `revoked_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`), UNIQUE KEY `uq_api_selector` (`selector`),
    KEY `idx_api_service` (`service_id`),
    CONSTRAINT `fk_api_credential_service` FOREIGN KEY (`service_id`) REFERENCES `api_services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One counter row per service (rotation cannot multiply the service quota).
CREATE TABLE `api_rate_windows` (
    `service_id` BIGINT UNSIGNED NOT NULL,
    `window_start` BIGINT UNSIGNED NOT NULL,
    `requests` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`service_id`),
    CONSTRAINT `fk_api_window_service` FOREIGN KEY (`service_id`) REFERENCES `api_services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_request_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `request_id` CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `service_id` BIGINT UNSIGNED NULL,
    `credential_id` BIGINT UNSIGNED NULL,
    `operation` VARCHAR(40) NOT NULL,
    `status_code` SMALLINT UNSIGNED NOT NULL,
    `duration_ms` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`), KEY `idx_api_log_created` (`created_at`),
    KEY `idx_api_log_service` (`service_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
