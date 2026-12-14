-- Run once in phpMyAdmin if GroveConnect was installed before the announcement notification feature.
USE groveconnect;
SET @has_column = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'announcements_last_seen_at'
);
SET @ddl = IF(@has_column = 0,
  'ALTER TABLE users ADD COLUMN announcements_last_seen_at DATETIME NULL AFTER updated_at',
  'SELECT \"announcements_last_seen_at already exists\" AS migration_status');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
