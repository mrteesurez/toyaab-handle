-- =====================================================================
--  Phase 11.1 migration: admin roles, moderation status, reserved handles,
--  abuse/profile reports, and immutable admin audit logs.
--
--  Apply ONCE to an existing Phase 9/10 database before enabling /admin.
--  Fresh imports of schema.sql / toyaab_handle.sql already include this.
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE `users`
    ADD COLUMN `role` ENUM('user','moderator','admin') NOT NULL DEFAULT 'user' AFTER `status`,
    ADD COLUMN `suspended_at` DATETIME NULL DEFAULT NULL AFTER `last_login_ip`,
    ADD COLUMN `suspended_reason` VARCHAR(255) NULL DEFAULT NULL AFTER `suspended_at`,
    ADD COLUMN `suspended_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `suspended_reason`,
    ADD KEY `idx_users_role` (`role`);

ALTER TABLE `profiles`
    ADD COLUMN `moderation_status` ENUM('approved','flagged','hidden','removed') NOT NULL DEFAULT 'approved' AFTER `is_indexable`,
    ADD COLUMN `moderation_note` VARCHAR(500) NULL DEFAULT NULL AFTER `moderation_status`,
    ADD COLUMN `moderated_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `moderation_note`,
    ADD COLUMN `moderated_at` DATETIME NULL DEFAULT NULL AFTER `moderated_by`,
    ADD KEY `idx_profiles_moderation` (`moderation_status`),
    ADD CONSTRAINT `fk_profiles_moderated_by` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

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
