-- GroveConnect database schema for XAMPP / MySQL 8+
-- Import this file through phpMyAdmin. It creates tables if they do not exist.
-- It does not delete existing data.

CREATE DATABASE IF NOT EXISTS groveconnect
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE groveconnect;

CREATE TABLE IF NOT EXISTS users (
  user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  phase VARCHAR(60) DEFAULT NULL,
  block VARCHAR(60) DEFAULT NULL,
  lot VARCHAR(60) DEFAULT NULL,
  role ENUM('homeowner','hoa_admin','system_admin') NOT NULL DEFAULT 'homeowner',
  account_status ENUM('pending','verified','suspended','rejected') NOT NULL DEFAULT 'pending',
  verified_by INT UNSIGNED DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, account_status),
  CONSTRAINT fk_users_verified_by FOREIGN KEY (verified_by)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS complaints (
  complaint_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  title VARCHAR(180) NOT NULL,
  category ENUM('Drainage/Utilities','Security','Streetlights','Maintenance','Others') NOT NULL,
  location_details VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('Unread','Read','Ongoing','Resolved') NOT NULL DEFAULT 'Unread',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (complaint_id),
  KEY idx_complaints_user (user_id),
  KEY idx_complaints_status_date (status, created_at),
  KEY idx_complaints_category (category),
  CONSTRAINT fk_complaints_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS complaint_images (
  image_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  complaint_id INT UNSIGNED NOT NULL,
  uploaded_by INT UNSIGNED DEFAULT NULL,
  image_path VARCHAR(255) NOT NULL,
  image_type ENUM('evidence','resolution') NOT NULL DEFAULT 'evidence',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (image_id),
  KEY idx_complaint_images_complaint (complaint_id),
  CONSTRAINT fk_complaint_images_complaint FOREIGN KEY (complaint_id)
    REFERENCES complaints(complaint_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_complaint_images_user FOREIGN KEY (uploaded_by)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS complaint_comments (
  comment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  complaint_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  comment_text TEXT NOT NULL,
  comment_type ENUM('regular','official_reply') NOT NULL DEFAULT 'regular',
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  moderated_by INT UNSIGNED DEFAULT NULL,
  moderated_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (comment_id),
  KEY idx_complaint_comments_complaint (complaint_id, created_at),
  CONSTRAINT fk_complaint_comments_complaint FOREIGN KEY (complaint_id)
    REFERENCES complaints(complaint_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_complaint_comments_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_complaint_comments_moderator FOREIGN KEY (moderated_by)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcements (
  announcement_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  title VARCHAR(180) NOT NULL,
  announcement_type ENUM('General','Urgent Advisory','Missing Pet','Missing Item','Missing Person') NOT NULL DEFAULT 'General',
  content TEXT NOT NULL,
  publication_status ENUM('draft','published') NOT NULL DEFAULT 'published',
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (announcement_id),
  KEY idx_announcements_status_date (publication_status, published_at),
  CONSTRAINT fk_announcements_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcement_comments (
  comment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  announcement_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  comment_text TEXT NOT NULL,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  moderated_by INT UNSIGNED DEFAULT NULL,
  moderated_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (comment_id),
  KEY idx_announcement_comments_announcement (announcement_id, created_at),
  CONSTRAINT fk_announcement_comments_announcement FOREIGN KEY (announcement_id)
    REFERENCES announcements(announcement_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_announcement_comments_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_announcement_comments_moderator FOREIGN KEY (moderated_by)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_logs (
  log_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  action_type VARCHAR(100) NOT NULL,
  description VARCHAR(500) NOT NULL,
  related_table VARCHAR(100) DEFAULT NULL,
  related_id BIGINT UNSIGNED DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_system_logs_action_date (action_type, created_at),
  CONSTRAINT fk_system_logs_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_settings (
  setting_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NOT NULL,
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_id),
  UNIQUE KEY uq_system_settings_key (setting_key),
  CONSTRAINT fk_system_settings_user FOREIGN KEY (updated_by)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO system_settings (setting_key, setting_value)
VALUES
  ('community_name', 'Garden Grove Village'),
  ('allow_registration', '1')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
