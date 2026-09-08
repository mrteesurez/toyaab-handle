-- ---------------------------------------------------------------------
-- Phase 4 - profile creation & editing
--
-- Adds the optional identity fields, contact-visibility switches and the
-- optimised avatar/cover thumbnail paths. Social links continue to live in
-- `profile_links` (icon = platform key, e.g. "facebook", "x", "github").
--
-- Safe to run once on an existing Phase 3 database.
-- ---------------------------------------------------------------------

ALTER TABLE `profiles`
    ADD COLUMN `pronouns`           VARCHAR(40)  NULL DEFAULT NULL AFTER `headline`,
    ADD COLUMN `professional_title` VARCHAR(120) NULL DEFAULT NULL AFTER `pronouns`,
    ADD COLUMN `public_email`       VARCHAR(190) NULL DEFAULT NULL AFTER `website_url`,
    ADD COLUMN `public_phone`       VARCHAR(40)  NULL DEFAULT NULL AFTER `public_email`,
    ADD COLUMN `show_email`         TINYINT(1)   NOT NULL DEFAULT 0 AFTER `public_phone`,
    ADD COLUMN `show_phone`         TINYINT(1)   NOT NULL DEFAULT 0 AFTER `show_email`,
    ADD COLUMN `avatar_thumb_path`  VARCHAR(255) NULL DEFAULT NULL AFTER `avatar_path`,
    ADD COLUMN `cover_thumb_path`   VARCHAR(255) NULL DEFAULT NULL AFTER `cover_path`,
    ADD COLUMN `completion_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `view_count`;

-- Phase 4 only exposes "public" and "unlisted" in the UI; "private" stays in
-- the enum for a future account-level hiding feature.
UPDATE `profiles` SET `is_indexable` = 0 WHERE `visibility` <> 'public';
