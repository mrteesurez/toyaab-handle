-- =====================================================================
--  Phase 13 migration: plans, features, feature limits, subscriptions,
--  payments, and subscription lifecycle events.
--
--  Safe for existing live installations:
--    * Uses IF NOT EXISTS / IGNORE so re-running does not fail destructively.
--    * Preserves every existing user, profile, link, token, and session.
--    * Automatically assigns the active Personal (Free) plan to all
--      existing users who do not yet have a subscription row.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- plans - official subscription tiers and base pricing
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `plans` (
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

-- ---------------------------------------------------------------------
-- plan_features - central capability registry (implemented vs planned)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `plan_features` (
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

-- ---------------------------------------------------------------------
-- plan_feature_limits - entitlement matrix per plan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `plan_feature_limits` (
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

-- ---------------------------------------------------------------------
-- subscriptions - user subscription state and billing cycle metadata
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscriptions` (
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

-- ---------------------------------------------------------------------
-- payments - verified and pending billing records (never raw card data)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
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

-- ---------------------------------------------------------------------
-- subscription_events - immutable lifecycle and idempotent webhook log
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscription_events` (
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

-- ---------------------------------------------------------------------
-- Seed official Toyaab Handle plans (USD base pricing)
-- ---------------------------------------------------------------------
INSERT INTO `plans` (`name`, `slug`, `description`, `target_audience`, `monthly_price`, `annual_price`, `currency`, `is_active`, `is_recommended`, `display_order`)
VALUES
    ('Personal', 'personal', 'A genuinely useful free digital identity page with your unique @username, links, photo, privacy switches, and shareable link forever.', 'Everyone', 0.00, 0.00, 'USD', 1, 0, 1),
    ('Pro', 'pro', 'Expanded storage, custom SEO, advanced theme controls, visitor analytics, and custom domains as they roll out.', 'Professionals, freelancers, entrepreneurs, and content creators', 2.99, 29.99, 'USD', 1, 1, 2),
    ('Business', 'business', 'Multi-profile management, team permissions, lead capture, business layouts, and advanced insights for organisations.', 'Small businesses, organisations, entrepreneurs, and multi-identity managers', 7.99, 79.99, 'USD', 1, 0, 3)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `description` = VALUES(`description`),
    `target_audience` = VALUES(`target_audience`),
    `monthly_price` = VALUES(`monthly_price`),
    `annual_price` = VALUES(`annual_price`),
    `currency` = VALUES(`currency`),
    `is_active` = VALUES(`is_active`),
    `is_recommended` = VALUES(`is_recommended`),
    `display_order` = VALUES(`display_order`);

-- ---------------------------------------------------------------------
-- Seed feature definitions (honestly tagging implemented vs planned)
-- ---------------------------------------------------------------------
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
    ('advanced_customisation', 'Advanced Customisation & Premium Themes', 'Expanded colour palettes, typography presets, and premium profile layouts.', 'boolean', 'planned', 100),
    ('max_profile_sections', 'Additional Profile Sections', 'Multiple custom structured sections beyond bio and link cards.', 'limit', 'planned', 110),
    ('advanced_analytics', 'Advanced Profile Analytics & Visitor Insights', 'Traffic summaries, link click breakdowns, and profile performance reports.', 'boolean', 'planned', 120),
    ('custom_seo', 'Custom SEO Settings', 'Per-profile custom page titles, social share descriptions, and meta overrides.', 'boolean', 'planned', 130),
    ('custom_domain', 'Custom Domain Connection', 'Connect your own custom domain directly to your Toyaab Handle profile.', 'boolean', 'planned', 140),
    ('brand_removal', 'Remove Toyaab Branding', 'Hide the Powered by / Toyaab Handle footer attribution on your public page.', 'boolean', 'planned', 150),
    ('team_profiles', 'Team & Staff Profiles', 'Publish structured directory and staff identity profiles under one organisation.', 'boolean', 'planned', 160),
    ('centralised_management', 'Centralised Multi-Profile Management', 'Manage, publish, and update multiple profiles from one central workspace.', 'boolean', 'planned', 170),
    ('lead_capture_forms', 'Lead Capture & Contact Forms', 'Built-in inquiry and lead capture workflows on business profiles.', 'boolean', 'planned', 180),
    ('business_branding', 'Business Branding & Team Permissions', 'Organisation-wide visual branding and delegated management permissions.', 'boolean', 'planned', 190)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `description` = VALUES(`description`),
    `feature_type` = VALUES(`feature_type`),
    `implementation_status` = VALUES(`implementation_status`),
    `display_order` = VALUES(`display_order`);

-- ---------------------------------------------------------------------
-- Seed plan feature limits across Personal, Pro, and Business
-- ---------------------------------------------------------------------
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
    UNION ALL SELECT 'pro', 'advanced_customisation', 1, NULL, 'Planned'
    UNION ALL SELECT 'pro', 'max_profile_sections', 1, 5, 'Planned (up to 5)'
    UNION ALL SELECT 'pro', 'advanced_analytics', 1, NULL, 'Planned'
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
    UNION ALL SELECT 'business', 'advanced_customisation', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'max_profile_sections', 1, 15, 'Planned (up to 15)'
    UNION ALL SELECT 'business', 'advanced_analytics', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'custom_seo', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'custom_domain', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'brand_removal', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'team_profiles', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'centralised_management', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'lead_capture_forms', 1, NULL, 'Planned'
    UNION ALL SELECT 'business', 'business_branding', 1, NULL, 'Planned'
) v
INNER JOIN `plans` p ON p.slug = v.slug
INNER JOIN `plan_features` f ON f.feature_key = v.fkey
ON DUPLICATE KEY UPDATE
    `is_enabled` = VALUES(`is_enabled`),
    `limit_value` = VALUES(`limit_value`),
    `limit_label` = VALUES(`limit_label`);

-- ---------------------------------------------------------------------
-- Safely backfill existing users onto Personal (Free forever)
-- Preserves all user profiles, handles, tokens, and login sessions.
-- ---------------------------------------------------------------------
INSERT INTO `subscriptions` (
    `user_id`, `plan_id`, `billing_interval`, `status`, `started_at`, `current_period_start`, `current_period_end`
)
SELECT
    u.id,
    p.id,
    'lifetime',
    'active',
    COALESCE(u.created_at, NOW()),
    COALESCE(u.created_at, NOW()),
    NULL
FROM `users` u
INNER JOIN `plans` p ON p.slug = 'personal'
LEFT JOIN `subscriptions` s ON s.user_id = u.id
WHERE s.id IS NULL;

INSERT INTO `subscription_events` (
    `subscription_id`, `user_id`, `payment_id`, `event_type`, `summary`
)
SELECT
    s.id,
    s.user_id,
    NULL,
    'subscription_created',
    'Assigned Personal (Free) plan safely via Phase 13 migration'
FROM `subscriptions` s
INNER JOIN `plans` p ON p.id = s.plan_id AND p.slug = 'personal'
LEFT JOIN `subscription_events` se
    ON se.subscription_id = s.id AND se.event_type = 'subscription_created'
WHERE se.id IS NULL;
