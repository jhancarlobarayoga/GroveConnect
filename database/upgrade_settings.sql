-- Run once in phpMyAdmin for an existing GroveConnect database.
USE groveconnect;

INSERT INTO system_settings (setting_key, setting_value)
VALUES ('max_upload_mb', '5')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
