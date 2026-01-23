-- Add flags used for temporary/admin-forced passwords
ALTER TABLE `admins`
    ADD COLUMN `must_change_password` TINYINT(1) NOT NULL DEFAULT 1 AFTER `password_hash`,
    ADD COLUMN `temp_password_created_at` DATETIME NULL DEFAULT NULL AFTER `must_change_password`;

-- Keep current admins usable right after the migration
UPDATE `admins`
SET `must_change_password` = 0,
    `temp_password_created_at` = NULL
WHERE `must_change_password` IS NULL;
