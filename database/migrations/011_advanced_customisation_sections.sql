-- =====================================================================
--  Toyaab Handle - Phase 14.2: Advanced Profile Customisation & Sections
--  Adds:
--    1. Widens profiles.theme to VARCHAR(40) for premium theme slugs
--    2. profile_customisations (Pro/Business palette, typography & layout)
--    3. profile_sections (Pro up to 5 / Business up to 15 structured blocks)
--    4. Marks advanced_customisation and max_profile_sections implemented
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE `profiles`
    MODIFY COLUMN `theme` VARCHAR(40) NOT NULL DEFAULT 'default'
        COMMENT 'preset key (5 free + 8 premium themes)';

CREATE TABLE IF NOT EXISTS `profile_customisations` (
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

CREATE TABLE IF NOT EXISTS `profile_sections` (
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

-- Mark Phase 13 customisation and section entitlements as live.
UPDATE `plan_features`
   SET `implementation_status` = 'implemented',
       `description` = 'Eight premium profile themes, validated custom hex colours, typography presets, spacing, width controls, and live previews.'
 WHERE `feature_key` = 'advanced_customisation';

UPDATE `plan_features`
   SET `implementation_status` = 'implemented',
       `description` = 'Add, reorder, show/hide, and customise structured sections such as Services, Skills, Portfolio, Experience, Education, and Featured Links.'
 WHERE `feature_key` = 'max_profile_sections';

UPDATE `plan_feature_limits` pfl
INNER JOIN `plans` p ON p.id = pfl.plan_id
INNER JOIN `plan_features` f ON f.id = pfl.feature_id
   SET pfl.limit_label = 'Included'
 WHERE p.slug IN ('pro', 'business')
   AND f.feature_key = 'advanced_customisation';

UPDATE `plan_feature_limits` pfl
INNER JOIN `plans` p ON p.id = pfl.plan_id
INNER JOIN `plan_features` f ON f.id = pfl.feature_id
   SET pfl.limit_label = 'Up to 5 sections'
 WHERE p.slug = 'pro'
   AND f.feature_key = 'max_profile_sections';

UPDATE `plan_feature_limits` pfl
INNER JOIN `plans` p ON p.id = pfl.plan_id
INNER JOIN `plan_features` f ON f.id = pfl.feature_id
   SET pfl.limit_label = 'Up to 15 sections'
 WHERE p.slug = 'business'
   AND f.feature_key = 'max_profile_sections';
