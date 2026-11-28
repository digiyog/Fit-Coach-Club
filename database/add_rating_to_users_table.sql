-- -------------------------------------------------------------
-- Fit Coach Club - Add rating and rating_date to users table
-- -------------------------------------------------------------

SET @dbname = DATABASE();
SET @tablename = "users";

-- Add rating column if not exists
SET @columnname = "rating";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = @columnname
  ) > 0,
  "SELECT 1",
  "ALTER TABLE `users` ADD COLUMN `rating` DECIMAL(3,1) DEFAULT NULL COMMENT 'Latest rating submitted by user' AFTER `status`"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add rating_date column if not exists
SET @columnname = "rating_date";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = @columnname
  ) > 0,
  "SELECT 1",
  "ALTER TABLE `users` ADD COLUMN `rating_date` DATETIME DEFAULT NULL COMMENT 'Date/Time when user added/updated rating' AFTER `rating`"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;
