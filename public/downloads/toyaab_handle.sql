-- =====================================================================
--  Toyaab Handle - full database schema (Phase 14.2)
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

DROP TABLE IF EXISTS `profile_sections`;
DROP TABLE IF EXISTS `profile_customisations`;
DROP TABLE IF EXISTS `analytics_daily_link_stats`;
DROP TABLE IF EXISTS `analytics_daily_dimensions`;
DROP TABLE IF EXISTS `analytics_daily_stats`;
DROP TABLE IF EXISTS `analytics_daily_visitors`;
DROP TABLE IF EXISTS `analytics_events`;
DROP TABLE IF EXISTS `analytics_salts`;
DROP TABLE IF EXISTS `subscription_events`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `subscriptions`;
DROP TABLE IF EXISTS `plan_feature_limits`;
DROP TABLE IF EXISTS `plan_features`;
DROP TABLE IF EXISTS `plans`;
DROP TABLE IF EXISTS `admin_audit_logs`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `reserved_handles`;
DROP TABLE IF EXISTS `rate_limits`;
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
    `role`              ENUM('user','moderator','admin') NOT NULL DEFAULT 'user',
    `email_verified_at` DATETIME        NULL DEFAULT NULL,
    `terms_accepted_at` DATETIME        NULL DEFAULT NULL,
    `last_login_at`     DATETIME        NULL DEFAULT NULL,
    `last_login_ip`     VARBINARY(16)   NULL DEFAULT NULL,
    `suspended_at`      DATETIME        NULL DEFAULT NULL,
    `suspended_reason`  VARCHAR(255)    NULL DEFAULT NULL,
    `suspended_by`      BIGINT UNSIGNED NULL DEFAULT NULL,
    `deleted_at`        DATETIME        NULL DEFAULT NULL COMMENT 'soft deletion',
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_status` (`status`),
    KEY `idx_users_role` (`role`),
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
    `theme`          VARCHAR(40)     NOT NULL DEFAULT 'default' COMMENT 'preset key: 5 free + 8 premium themes',
    `background_style` VARCHAR(30)   NOT NULL DEFAULT 'plain'   COMMENT 'preset key: plain, soft, gradient, dots',
    `button_style`   VARCHAR(30)     NOT NULL DEFAULT 'rounded' COMMENT 'preset key: rounded, pill, square, outline',
    `text_align`     VARCHAR(10)     NOT NULL DEFAULT 'left'    COMMENT 'preset key: left, center',
    `avatar_shape`   VARCHAR(20)     NOT NULL DEFAULT 'circle'  COMMENT 'preset key: circle, rounded, square',
    `card_style`     VARCHAR(20)     NOT NULL DEFAULT 'flat'    COMMENT 'preset key: flat, outline, elevated',
    `visibility`     ENUM('public','unlisted','private') NOT NULL DEFAULT 'public',
    `is_indexable`   TINYINT(1)      NOT NULL DEFAULT 1 COMMENT 'future Toyaab Search opt-in',
    `moderation_status` ENUM('approved','flagged','hidden','removed') NOT NULL DEFAULT 'approved',
    `moderation_note` VARCHAR(500)   NULL DEFAULT NULL,
    `moderated_by`   BIGINT UNSIGNED NULL DEFAULT NULL,
    `moderated_at`   DATETIME        NULL DEFAULT NULL,
    `search_synced_at` DATETIME      NULL DEFAULT NULL COMMENT 'future Toyaab Search integration',
    `view_count`     BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `completion_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profiles_user` (`user_id`),
    KEY `idx_profiles_visibility` (`visibility`, `is_indexable`),
    KEY `idx_profiles_moderation` (`moderation_status`),
    CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_profiles_moderated_by` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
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

-- Phase 9.1: public/auth IP and target rate-limit counters.
CREATE TABLE `rate_limits` (
    `bucket_key`   CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT 'sha256(scope:subject)',
    `window_start` BIGINT UNSIGNED NOT NULL,
    `hits`         INT UNSIGNED    NOT NULL DEFAULT 0,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`bucket_key`),
    KEY `idx_rate_limits_window` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Phase 11.1: admin handle holds/protections, abuse reports and audit log.
CREATE TABLE `reserved_handles` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `handle`       VARCHAR(30)     NOT NULL COMMENT 'always stored lowercase',
    `is_protected` TINYINT(1)      NOT NULL DEFAULT 1 COMMENT '1 = protected brand/platform handle, 0 = admin-reserved hold',
    `reason`       VARCHAR(255)    NULL DEFAULT NULL,
    `reserved_by`  BIGINT UNSIGNED NULL DEFAULT NULL,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_reserved_handle` (`handle`),
    KEY `idx_reserved_protected` (`is_protected`),
    CONSTRAINT `fk_reserved_by` FOREIGN KEY (`reserved_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reports` (
    `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reported_user_id`    BIGINT UNSIGNED NULL DEFAULT NULL,
    `reported_profile_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `reported_handle`     VARCHAR(30)     NOT NULL COMMENT 'lowercase handle submitted in report',
    `reporter_user_id`    BIGINT UNSIGNED NULL DEFAULT NULL,
    `reporter_ip`         VARBINARY(16)   NULL DEFAULT NULL,
    `category`            ENUM('impersonation','spam','abusive_content','inappropriate_profile','malicious_links') NOT NULL,
    `description`         TEXT            NULL DEFAULT NULL,
    `status`              ENUM('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
    `resolution_note`     VARCHAR(500)    NULL DEFAULT NULL,
    `reviewed_by`         BIGINT UNSIGNED NULL DEFAULT NULL,
    `reviewed_at`         DATETIME        NULL DEFAULT NULL,
    `created_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reports_status_created` (`status`, `created_at`),
    KEY `idx_reports_profile_status` (`reported_profile_id`, `status`),
    KEY `idx_reports_handle` (`reported_handle`),
    CONSTRAINT `fk_reports_reported_user` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reports_reported_profile` FOREIGN KEY (`reported_profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reports_reporter_user` FOREIGN KEY (`reporter_user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reports_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_audit_logs` (
    `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_user_id`     BIGINT UNSIGNED NULL DEFAULT NULL,
    `action`            VARCHAR(80)     NOT NULL,
    `target_type`       VARCHAR(40)     NOT NULL COMMENT 'user, handle, profile, report, system',
    `target_id`         BIGINT UNSIGNED NULL DEFAULT NULL,
    `target_identifier` VARCHAR(190)    NULL DEFAULT NULL,
    `details`           TEXT            NULL DEFAULT NULL COMMENT 'redacted JSON context',
    `ip_address`        VARBINARY(16)   NULL DEFAULT NULL,
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_admin_created` (`admin_user_id`, `created_at`),
    KEY `idx_audit_target` (`target_type`, `target_id`),
    KEY `idx_audit_created` (`created_at`),
    CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Phase 13: monetization, subscription plans, payments, and events
-- ---------------------------------------------------------------------
CREATE TABLE `plans` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`            VARCHAR(60)     NOT NULL,
    `slug`            VARCHAR(40)     NOT NULL,
    `description`     VARCHAR(500)    NOT NULL,
    `target_audience` VARCHAR(160)    NOT NULL,
    `monthly_price`   DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    `annual_price`    DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    `currency`        CHAR(3)         NOT NULL DEFAULT 'USD',
    `is_active`       TINYINT(1)      NOT NULL DEFAULT 1,
    `is_recommended`  TINYINT(1)      NOT NULL DEFAULT 0,
    `display_order`   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plans_slug` (`slug`),
    KEY `idx_plans_active_order` (`is_active`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plan_features` (
    `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `feature_key`           VARCHAR(64)     NOT NULL,
    `name`                  VARCHAR(120)    NOT NULL,
    `description`           VARCHAR(300)    NOT NULL,
    `feature_type`          ENUM('boolean','limit') NOT NULL DEFAULT 'boolean',
    `implementation_status` ENUM('implemented','planned') NOT NULL DEFAULT 'implemented',
    `display_order`         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plan_features_key` (`feature_key`),
    KEY `idx_plan_features_order` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plan_feature_limits` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plan_id`     BIGINT UNSIGNED NOT NULL,
    `feature_id`  BIGINT UNSIGNED NOT NULL,
    `is_enabled`  TINYINT(1)      NOT NULL DEFAULT 0,
    `limit_value` INT             NULL DEFAULT NULL,
    `limit_label` VARCHAR(80)     NULL DEFAULT NULL,
    `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plan_feature` (`plan_id`, `feature_id`),
    KEY `idx_pfl_feature` (`feature_id`),
    CONSTRAINT `fk_pfl_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pfl_feature` FOREIGN KEY (`feature_id`) REFERENCES `plan_features` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscriptions` (
    `id`                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`                  BIGINT UNSIGNED NOT NULL,
    `plan_id`                  BIGINT UNSIGNED NOT NULL,
    `billing_interval`         ENUM('lifetime','monthly','annual') NOT NULL DEFAULT 'lifetime',
    `status`                   ENUM('active','trialing','past_due','cancelled','expired','suspended') NOT NULL DEFAULT 'active',
    `cancel_at_period_end`     TINYINT(1)      NOT NULL DEFAULT 0,
    `pending_plan_id`          BIGINT UNSIGNED NULL DEFAULT NULL,
    `pending_billing_interval` ENUM('lifetime','monthly','annual') NULL DEFAULT NULL,
    `started_at`               DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `current_period_start`     DATETIME        NULL DEFAULT NULL,
    `current_period_end`       DATETIME        NULL DEFAULT NULL,
    `trial_ends_at`            DATETIME        NULL DEFAULT NULL,
    `cancelled_at`             DATETIME        NULL DEFAULT NULL,
    `expired_at`               DATETIME        NULL DEFAULT NULL,
    `suspended_at`             DATETIME        NULL DEFAULT NULL,
    `suspended_reason`         VARCHAR(255)    NULL DEFAULT NULL,
    `gateway`                  VARCHAR(40)     NULL DEFAULT NULL,
    `gateway_customer_ref`     VARCHAR(190)    NULL DEFAULT NULL,
    `gateway_subscription_ref` VARCHAR(190)    NULL DEFAULT NULL,
    `created_at`               DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`               DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_subscriptions_user` (`user_id`),
    KEY `idx_subscriptions_plan_status` (`plan_id`, `status`),
    KEY `idx_subscriptions_status_end` (`status`, `current_period_end`),
    KEY `idx_subscriptions_gateway_ref` (`gateway`, `gateway_subscription_ref`),
    CONSTRAINT `fk_subscriptions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_subscriptions_pending_plan` FOREIGN KEY (`pending_plan_id`) REFERENCES `plans` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
    `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`           BIGINT UNSIGNED NOT NULL,
    `subscription_id`   BIGINT UNSIGNED NULL DEFAULT NULL,
    `plan_id`           BIGINT UNSIGNED NOT NULL,
    `billing_interval`  ENUM('lifetime','monthly','annual') NOT NULL DEFAULT 'monthly',
    `amount`            DECIMAL(10,2)   NOT NULL,
    `currency`          CHAR(3)         NOT NULL DEFAULT 'USD',
    `payment_status`    ENUM('pending','succeeded','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
    `payment_gateway`   VARCHAR(40)     NOT NULL,
    `gateway_reference` VARCHAR(190)    NOT NULL,
    `gateway_event_id`  VARCHAR(190)    NULL DEFAULT NULL,
    `description`       VARCHAR(255)    NOT NULL,
    `payment_date`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `verified_at`       DATETIME        NULL DEFAULT NULL,
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_gateway_ref` (`payment_gateway`, `gateway_reference`),
    KEY `idx_payments_user_created` (`user_id`, `created_at`),
    KEY `idx_payments_subscription` (`subscription_id`),
    KEY `idx_payments_status_created` (`payment_status`, `created_at`),
    CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscription_events` (
    `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `subscription_id`  BIGINT UNSIGNED NULL DEFAULT NULL,
    `user_id`          BIGINT UNSIGNED NOT NULL,
    `payment_id`       BIGINT UNSIGNED NULL DEFAULT NULL,
    `event_type`       VARCHAR(60)     NOT NULL,
    `gateway`          VARCHAR(40)     NULL DEFAULT NULL,
    `gateway_event_id` VARCHAR(190)    NULL DEFAULT NULL,
    `summary`          VARCHAR(255)    NULL DEFAULT NULL,
    `metadata`         TEXT            NULL DEFAULT NULL COMMENT 'redacted JSON only; no card data or secrets',
    `created_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sub_events_gateway_event` (`gateway`, `gateway_event_id`),
    KEY `idx_sub_events_sub_created` (`subscription_id`, `created_at`),
    KEY `idx_sub_events_user_created` (`user_id`, `created_at`),
    KEY `idx_sub_events_type_created` (`event_type`, `created_at`),
    CONSTRAINT `fk_sub_events_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_sub_events_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sub_events_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `plans` (`name`, `slug`, `description`, `target_audience`, `monthly_price`, `annual_price`, `currency`, `is_active`, `is_recommended`, `display_order`)
VALUES
    ('Personal', 'personal', 'A genuinely useful free digital identity page with your unique @username, links, photo, privacy switches, and shareable link forever.', 'Everyone', 0.00, 0.00, 'USD', 1, 0, 1),
    ('Pro', 'pro', 'Expanded storage, custom SEO, advanced theme controls, visitor analytics, and custom domains as they roll out.', 'Professionals, freelancers, entrepreneurs, and content creators', 2.99, 29.99, 'USD', 1, 1, 2),
    ('Business', 'business', 'Multi-profile management, team permissions, lead capture, business layouts, and advanced insights for organisations.', 'Small businesses, organisations, entrepreneurs, and multi-identity managers', 7.99, 79.99, 'USD', 1, 0, 3);

INSERT INTO `plan_features` (`feature_key`, `name`, `description`, `feature_type`, `implementation_status`, `display_order`)
VALUES
    ('unique_handle', 'Unique Toyaab Handle (@username)', 'Permanent case-preserving handle at handle.toyaab.com/@username.', 'boolean', 'implemented', 10),
    ('max_profiles', 'Public Profiles Allowed', 'Maximum number of profiles managed under one account.', 'limit', 'implemented', 20),
    ('basic_profile_info', 'Complete Identity Details & Bio', 'Display name, headline, pronouns, professional title, location, and bio.', 'boolean', 'implemented', 30),
    ('profile_media', 'Profile Photo & Cover Banner', 'Safe EXIF-stripped JPG, PNG, GIF, or WebP avatar and cover uploads.', 'boolean', 'implemented', 40),
    ('storage_mb', 'Media Storage Allowance', 'Upload storage capacity across avatar and cover media.', 'limit', 'implemented', 50),
    ('max_custom_links', 'Custom Link Cards', 'Custom titled link cards with icons, ordering, and visibility toggles.', 'limit', 'implemented', 60),
    ('social_links', 'Website & 8 Social Platforms', 'Connect your primary website plus Facebook, X, Instagram, LinkedIn, GitHub, YouTube, TikTok, and WhatsApp.', 'boolean', 'implemented', 70),
    ('basic_customisation', 'Built-in Themes & Presets', 'Five core themes, backgrounds, button styles, alignments, and avatar frames.', 'boolean', 'implemented', 80),
    ('basic_privacy', 'Privacy & Search Indexing Controls', 'Public vs. Unlisted visibility, opt-in email/phone display, and crawler indexing toggle.', 'boolean', 'implemented', 90),
    ('advanced_customisation', 'Advanced Customisation & Premium Themes', 'Eight premium profile themes, validated custom hex colours, typography presets, spacing, width controls, and live previews.', 'boolean', 'implemented', 100),
    ('max_profile_sections', 'Additional Profile Sections', 'Add, reorder, show/hide, and customise structured sections such as Services, Skills, Portfolio, Experience, Education, and Featured Links.', 'limit', 'implemented', 110),
    ('advanced_analytics', 'Advanced Profile Analytics & Visitor Insights', 'Privacy-conscious profile views, approximate unique visitors, traffic sources, device categories, and link click insights.', 'boolean', 'implemented', 120),
    ('custom_seo', 'Custom SEO Settings', 'Per-profile custom page titles, social share descriptions, and meta overrides.', 'boolean', 'planned', 130),
    ('custom_domain', 'Custom Domain Connection', 'Connect your own custom domain directly to your Toyaab Handle profile.', 'boolean', 'planned', 140),
    ('brand_removal', 'Remove Toyaab Branding', 'Hide the Powered by / Toyaab Handle footer attribution on your public page.', 'boolean', 'planned', 150),
    ('team_profiles', 'Team & Staff Profiles', 'Publish structured directory and staff identity profiles under one organisation.', 'boolean', 'planned', 160),
    ('centralised_management', 'Centralised Multi-Profile Management', 'Manage, publish, and update multiple profiles from one central workspace.', 'boolean', 'planned', 170),
    ('lead_capture_forms', 'Lead Capture & Contact Forms', 'Built-in inquiry and lead capture workflows on business profiles.', 'boolean', 'planned', 180),
    ('business_branding', 'Business Branding & Team Permissions', 'Organisation-wide visual branding and delegated management permissions.', 'boolean', 'planned', 190);

INSERT INTO `plan_feature_limits` (`plan_id`, `feature_id`, `is_enabled`, `limit_value`, `limit_label`)
SELECT p.id, f.id, v.is_enabled, v.limit_value, v.limit_label
FROM (
    SELECT 'personal' AS slug, 'unique_handle' AS fkey, 1 AS is_enabled, NULL AS limit_value, 'Included' AS limit_label
    UNION ALL SELECT 'personal', 'max_profiles', 1, 1, '1 profile'
    UNION ALL SELECT 'personal', 'basic_profile_info', 1, NULL, 'Included'
    UNION ALL SELECT 'personal', 'profile_media', 1, NULL, 'Included'
    UNION ALL SELECT 'personal', 'storage_mb', 1, 10, '10 MB'
    UNION ALL SELECT 'personal', 'max_custom_links', 1, 50, 'Up to 50 links'
    UNION ALL SELECT 'personal', 'social_links', 1, NULL, 'Included'
    UNION ALL SELECT 'personal', 'basic_customisation', 1, NULL, 'Included'
    UNION ALL SELECT 'personal', 'basic_privacy', 1, NULL, 'Included'
    UNION ALL SELECT 'personal', 'advanced_customisation', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'max_profile_sections', 1, 1, 'Standard layout'
    UNION ALL SELECT 'personal', 'advanced_analytics', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'custom_seo', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'custom_domain', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'brand_removal', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'team_profiles', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'centralised_management', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'lead_capture_forms', 0, NULL, 'Not included'
    UNION ALL SELECT 'personal', 'business_branding', 0, NULL, 'Not included'
    UNION ALL SELECT 'pro', 'unique_handle', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'max_profiles', 1, 1, '1 profile'
    UNION ALL SELECT 'pro', 'basic_profile_info', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'profile_media', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'storage_mb', 1, 100, '100 MB'
    UNION ALL SELECT 'pro', 'max_custom_links', 1, 200, 'Up to 200 links'
    UNION ALL SELECT 'pro', 'social_links', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'basic_customisation', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'basic_privacy', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'advanced_customisation', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'max_profile_sections', 1, 5, 'Up to 5 sections'
    UNION ALL SELECT 'pro', 'advanced_analytics', 1, NULL, 'Included'
    UNION ALL SELECT 'pro', 'custom_seo', 1, NULL, 'Planned'
    UNION ALL SELECT 'pro', 'custom_domain', 1, NULL, 'Planned'
    UNION ALL SELECT 'pro', 'brand_removal', 1, NULL, 'Planned'
    UNION ALL SELECT 'pro', 'team_profiles', 0, NULL, 'Not included'
    UNION ALL SELECT 'pro', 'centralised_management', 0, NULL, 'Not included'
    UNION ALL SELECT 'pro', 'lead_capture_forms', 0, NULL, 'Not included'
    UNION ALL SELECT 'pro', 'business_branding', 0, NULL, 'Not included'
    UNION ALL SELECT 'business', 'unique_handle', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'max_profiles', 1, 10, 'Planned (up to 10)'
    UNION ALL SELECT 'business', 'basic_profile_info', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'profile_media', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'storage_mb', 1, 500, '500 MB'
    UNION ALL SELECT 'business', 'max_custom_links', 1, 500, 'Up to 500 links'
    UNION ALL SELECT 'business', 'social_links', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'basic_customisation', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'basic_privacy', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'advanced_customisation', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'max_profile_sections', 1, 15, 'Up to 15 sections'
    UNION ALL SELECT 'business', 'advanced_analytics', 1, NULL, 'Included'
    UNION ALL SELECT 'business', 'custom_seo', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'custom_domain', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'brand_removal', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'team_profiles', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'centralised_management', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'lead_capture_forms', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'business_branding', 1, NULL, 'Planned'
) v
INNER JOIN `plans` p ON p.slug = v.slug
INNER JOIN `plan_features` f ON f.feature_key = v.fkey;

-- ---------------------------------------------------------------------
-- Phase 14.1: privacy-conscious profile visitor analytics
-- ---------------------------------------------------------------------
CREATE TABLE `analytics_salts` (
    `salt_date`  DATE     NOT NULL,
    `salt`       CHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`salt_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `analytics_events` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `profile_id`      BIGINT UNSIGNED NOT NULL,
    `event_type`      ENUM('profile_view','link_click') NOT NULL,
    `link_id`         BIGINT UNSIGNED NULL DEFAULT NULL,
    `visitor_hash`    CHAR(64)        NOT NULL COMMENT 'HMAC-SHA256 rotating daily hash; never raw IP or cookie',
    `traffic_source`  ENUM('direct','search','social','external','other') NOT NULL DEFAULT 'direct',
    `device_category` ENUM('mobile','tablet','desktop','unknown') NOT NULL DEFAULT 'unknown',
    `event_date`      DATE            NOT NULL,
    `occurred_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ae_profile_date_type` (`profile_id`, `event_date`, `event_type`),
    KEY `idx_ae_dedup_view` (`profile_id`, `event_type`, `visitor_hash`, `occurred_at`),
    KEY `idx_ae_dedup_click` (`profile_id`, `event_type`, `link_id`, `visitor_hash`, `occurred_at`),
    KEY `idx_ae_link_date` (`link_id`, `event_date`),
    KEY `idx_ae_cleanup` (`event_date`),
    CONSTRAINT `fk_ae_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ae_link` FOREIGN KEY (`link_id`) REFERENCES `profile_links` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `analytics_daily_visitors` (
    `profile_id`   BIGINT UNSIGNED NOT NULL,
    `event_date`   DATE            NOT NULL,
    `visitor_hash` CHAR(64)        NOT NULL,
    PRIMARY KEY (`profile_id`, `event_date`, `visitor_hash`),
    KEY `idx_adv_cleanup` (`event_date`),
    CONSTRAINT `fk_adv_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `analytics_daily_stats` (
    `profile_id`        BIGINT UNSIGNED NOT NULL,
    `stat_date`         DATE            NOT NULL,
    `views_count`       INT UNSIGNED    NOT NULL DEFAULT 0,
    `unique_visitors`   INT UNSIGNED    NOT NULL DEFAULT 0,
    `link_clicks_count` INT UNSIGNED    NOT NULL DEFAULT 0,
    PRIMARY KEY (`profile_id`, `stat_date`),
    KEY `idx_ads_date` (`stat_date`),
    CONSTRAINT `fk_ads_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `analytics_daily_dimensions` (
    `profile_id`     BIGINT UNSIGNED NOT NULL,
    `stat_date`      DATE            NOT NULL,
    `dimension_type` ENUM('source','device') NOT NULL,
    `dimension_key`  VARCHAR(32)     NOT NULL,
    `hits_count`     INT UNSIGNED    NOT NULL DEFAULT 0,
    PRIMARY KEY (`profile_id`, `stat_date`, `dimension_type`, `dimension_key`),
    KEY `idx_add_date` (`stat_date`),
    CONSTRAINT `fk_add_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `analytics_daily_link_stats` (
    `profile_id`   BIGINT UNSIGNED NOT NULL,
    `stat_date`    DATE            NOT NULL,
    `link_id`      BIGINT UNSIGNED NOT NULL,
    `clicks_count` INT UNSIGNED    NOT NULL DEFAULT 0,
    PRIMARY KEY (`profile_id`, `stat_date`, `link_id`),
    KEY `idx_adls_link_date` (`link_id`, `stat_date`),
    CONSTRAINT `fk_adls_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_adls_link` FOREIGN KEY (`link_id`) REFERENCES `profile_links` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Phase 14.2: advanced profile customisation & structured profile sections
-- ---------------------------------------------------------------------
CREATE TABLE `profile_customisations` (
    `profile_id`          BIGINT UNSIGNED NOT NULL,
    `font_family`         VARCHAR(40)     NOT NULL DEFAULT 'system_sans',
    `title_size`          VARCHAR(20)     NOT NULL DEFAULT 'md',
    `content_spacing`     VARCHAR(20)     NOT NULL DEFAULT 'comfortable',
    `profile_width`       VARCHAR(20)     NOT NULL DEFAULT 'standard',
    `avatar_presentation` VARCHAR(20)     NOT NULL DEFAULT 'standard',
    `bg_color`            CHAR(7)         NULL DEFAULT NULL,
    `accent_color`        CHAR(7)         NULL DEFAULT NULL,
    `text_color`          CHAR(7)         NULL DEFAULT NULL,
    `button_color`        CHAR(7)         NULL DEFAULT NULL,
    `card_bg_color`       CHAR(7)         NULL DEFAULT NULL,
    `border_color`        CHAR(7)         NULL DEFAULT NULL,
    `created_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`profile_id`),
    CONSTRAINT `fk_pc_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `profile_sections` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `profile_id`   BIGINT UNSIGNED NOT NULL,
    `section_type` VARCHAR(40)     NOT NULL,
    `title`        VARCHAR(120)    NOT NULL,
    `subtitle`     VARCHAR(160)    NULL DEFAULT NULL,
    `body`         TEXT            NULL DEFAULT NULL,
    `items_json`   TEXT            NULL DEFAULT NULL,
    `position`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `is_visible`   TINYINT(1)      NOT NULL DEFAULT 1,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_profile_sections_order` (`profile_id`, `position`, `id`),
    KEY `idx_profile_sections_visible` (`profile_id`, `is_visible`, `position`, `id`),
    CONSTRAINT `fk_ps_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

