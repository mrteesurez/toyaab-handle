-- ---------------------------------------------------------------------
-- Migration 004 - Phase 6.1: full profile link management
--
-- Adds a flag that separates the fixed social-platform rows (managed by the
-- profile editor) from the free-form links a user adds, edits, reorders and
-- enables/disables in the new Links manager. Both kinds still live in
-- `profile_links`, so the public profile can render them together.
-- Safe to run once on an existing Phase 4/5 database.
-- ---------------------------------------------------------------------

ALTER TABLE `profile_links`
    ADD COLUMN `is_social` TINYINT(1) NOT NULL DEFAULT 0
        COMMENT '1 = fixed social platform row, 0 = user created link'
        AFTER `icon`;

-- Existing rows created by the Phase 4 social form use a known platform key.
UPDATE `profile_links`
   SET `is_social` = 1
 WHERE `icon` IN ('facebook','x','instagram','linkedin','github','youtube','tiktok','whatsapp');

-- Links previously saved through the single "custom" slot become normal links.
UPDATE `profile_links`
   SET `icon` = 'website', `is_social` = 0
 WHERE `icon` = 'custom';

ALTER TABLE `profile_links`
    ADD KEY `idx_links_profile_kind` (`profile_id`, `is_social`, `position`);
