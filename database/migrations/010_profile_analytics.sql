-- =====================================================================
--  Phase 14.1 migration: Privacy-conscious profile visitor analytics.
--
--  Safe for existing live installations:
--    * Uses IF NOT EXISTS so re-running is safe.
--    * Stores zero plain visitor IP addresses, raw User-Agent strings,
--      full referrer URLs, destination link URL copies, or precise geo.
--    * Marks the Phase 13 `advanced_analytics` entitlement as implemented
--      for Pro and Business plans.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- analytics_salts - daily rotating cryptographic salt for anonymous hashes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `analytics_salts` (
    `salt_date`  DATE     NOT NULL,
    `salt`       CHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`salt_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- analytics_events - bounded short-retention raw events (views & clicks)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `analytics_events` (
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

-- ---------------------------------------------------------------------
-- analytics_daily_visitors - short-lived daily deduplication set
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `analytics_daily_visitors` (
    `profile_id`   BIGINT UNSIGNED NOT NULL,
    `event_date`   DATE            NOT NULL,
    `visitor_hash` CHAR(64)        NOT NULL,
    PRIMARY KEY (`profile_id`, `event_date`, `visitor_hash`),
    KEY `idx_adv_cleanup` (`event_date`),
    CONSTRAINT `fk_adv_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- analytics_daily_stats - compact permanent daily view & click totals
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `analytics_daily_stats` (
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

-- ---------------------------------------------------------------------
-- analytics_daily_dimensions - aggregated daily source & device counts
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `analytics_daily_dimensions` (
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

-- ---------------------------------------------------------------------
-- analytics_daily_link_stats - compact daily link click rollups by ID
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `analytics_daily_link_stats` (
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
-- Activate Phase 13 `advanced_analytics` entitlement (Pro & Business)
-- ---------------------------------------------------------------------
UPDATE `plan_features`
   SET `implementation_status` = 'implemented',
       `description` = 'Privacy-conscious profile views, approximate unique visitors, traffic sources, device categories, and link click insights.'
 WHERE `feature_key` = 'advanced_analytics';

UPDATE `plan_feature_limits` l
INNER JOIN `plan_features` f ON f.id = l.feature_id
INNER JOIN `plans` p ON p.id = l.plan_id
   SET l.limit_label = 'Included'
 WHERE f.feature_key = 'advanced_analytics'
   AND p.slug IN ('pro', 'business')
   AND l.is_enabled = 1;
