-- Add per-admin password reset OTP tracking fields
ALTER TABLE `admins`
    ADD COLUMN `reset_otp_hash` VARCHAR(255) NULL AFTER `temp_password_created_at`,
    ADD COLUMN `reset_otp_expires_at` DATETIME NULL DEFAULT NULL AFTER `reset_otp_hash`,
    ADD COLUMN `reset_otp_attempts` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `reset_otp_expires_at`,
    ADD COLUMN `reset_otp_last_sent_at` DATETIME NULL DEFAULT NULL AFTER `reset_otp_attempts`;

-- Optional index to quickly find active OTPs (by expiry)
ALTER TABLE `admins`
    ADD INDEX `idx_reset_otp_expires` (`reset_otp_expires_at`);
