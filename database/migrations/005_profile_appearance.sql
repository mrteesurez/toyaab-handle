-- ---------------------------------------------------------------------
-- Migration 005 - Phase 6.2: basic profile customization
--
-- Adds a small set of preset columns to `profiles`. Every column stores a
-- short key from a fixed whitelist (validated in PHP before writing), never
-- user supplied HTML, CSS or colour values - the public page only ever maps
-- these keys onto predefined CSS classes.
-- Safe to run once on an existing Phase 6.1 database.
-- ---------------------------------------------------------------------

ALTER TABLE `profiles`
    ADD COLUMN `background_style` VARCHAR(30) NOT NULL DEFAULT 'plain'
        COMMENT 'preset key: plain, soft, gradient, dots' AFTER `theme`,
    ADD COLUMN `button_style` VARCHAR(30) NOT NULL DEFAULT 'rounded'
        COMMENT 'preset key: rounded, pill, square, outline' AFTER `background_style`,
    ADD COLUMN `text_align` VARCHAR(10) NOT NULL DEFAULT 'left'
        COMMENT 'preset key: left, center' AFTER `button_style`,
    ADD COLUMN `avatar_shape` VARCHAR(20) NOT NULL DEFAULT 'circle'
        COMMENT 'preset key: circle, rounded, square' AFTER `text_align`,
    ADD COLUMN `card_style` VARCHAR(20) NOT NULL DEFAULT 'flat'
        COMMENT 'preset key: flat, outline, elevated' AFTER `avatar_shape`;

-- Older rows may carry a theme key that is no longer offered.
UPDATE `profiles`
   SET `theme` = 'default'
 WHERE `theme` NOT IN ('default', 'clean', 'professional', 'creator', 'dark');
