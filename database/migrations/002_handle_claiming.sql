-- =====================================================================
--  Toyaab Handle - migration 002 (Phase 3.1: handle claiming)
--
--  * users.username / username_display become NULLable so an account can
--    exist before a handle is claimed (invite flows, social sign-in later).
--  * users.username_claimed_at records when the handle was taken.
--
--  Safe to run once on an existing Phase 2 database.
-- =====================================================================

ALTER TABLE `users`
    MODIFY `username`         VARCHAR(30) NULL DEFAULT NULL COMMENT 'lowercase handle, unique, NULL until claimed',
    MODIFY `username_display` VARCHAR(30) NULL DEFAULT NULL COMMENT 'casing the user typed',
    ADD COLUMN `username_claimed_at` DATETIME NULL DEFAULT NULL COMMENT 'when the handle was claimed' AFTER `username_display`;

-- Existing rows already own their handle; backfill the timestamp.
UPDATE `users`
   SET `username_claimed_at` = `created_at`
 WHERE `username` IS NOT NULL
   AND `username` <> ''
   AND `username_claimed_at` IS NULL;
