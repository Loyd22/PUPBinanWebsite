-- Alters the existing `news` table to add approval workflow columns.
-- Run in the target database (e.g., USE pupbcadmin5;).

ALTER TABLE `news`
  ADD COLUMN IF NOT EXISTS `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER `is_published`,
  ADD COLUMN IF NOT EXISTS `approved_by` INT UNSIGNED NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `approved_at` DATETIME NULL AFTER `approved_by`,
  MODIFY `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  ADD INDEX IF NOT EXISTS `idx_news_status` (`status`);

-- Backfill existing rows: mark previously published items as approved.
UPDATE `news`
SET
  `status` = CASE WHEN `is_published` = 1 THEN 'approved' ELSE 'pending' END,
  `approved_by` = CASE WHEN `is_published` = 1 THEN `created_by` ELSE NULL END,
  `approved_at` = CASE WHEN `is_published` = 1 THEN COALESCE(`updated_at`, `created_at`, NOW()) ELSE NULL END;
