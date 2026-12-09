-- GreenGain: Trash Management Reward System
-- Run this file once in phpMyAdmin (Import) or: mysql -u root -p < greengain.sql

CREATE DATABASE IF NOT EXISTS IT64
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE IT64;     


DROP TABLE IF EXISTS disposals;

DROP TABLE IF EXISTS user_sessions;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS users;

-- USERS (from IT34B: admin, manager, user roles)
CREATE TABLE users (
    user_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_email     VARCHAR(100) NOT NULL,
    user_username  VARCHAR(30)  NOT NULL,
    user_fullname  VARCHAR(100) NOT NULL,
    user_password  VARCHAR(255) NULL,
    user_google_id VARCHAR(255) NULL,
    user_role      ENUM('admin','manager','user') NOT NULL DEFAULT 'user',
    user_auth_provider ENUM('local','google') NOT NULL DEFAULT 'local',
    user_avatar_url VARCHAR(255) NULL,
    user_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_email (user_email),
    UNIQUE KEY uq_user_username (user_username),
    UNIQUE KEY uq_user_google_id (user_google_id)
) ENGINE=InnoDB;


-- ACTIVITY LOGS 
CREATE TABLE activity_logs (
    activity_log_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 VARCHAR(50)  DEFAULT NULL,
    user_email              VARCHAR(100) DEFAULT NULL,
    activity_log_action     VARCHAR(60)  NOT NULL,
    activity_log_status     ENUM('success','failed') DEFAULT 'success',
    activity_log_ip_address VARCHAR(45)  DEFAULT NULL,
    activity_log_user_agent VARCHAR(255) DEFAULT NULL,
    activity_log_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- USER SESSIONS (from IT34B)
CREATE TABLE user_sessions (
    session_id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id               INT NOT NULL,
    session_start         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    session_last_activity DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    session_end           DATETIME DEFAULT NULL,
    session_duration      INT DEFAULT NULL,
    CONSTRAINT fk_user_sessions_user_id FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- WASTE TYPE: Plastic only (points per kilogram)
CREATE TABLE waste_categories (
    category_id            INT AUTO_INCREMENT PRIMARY KEY,
    category_name          VARCHAR(30) NOT NULL UNIQUE,
    category_points_per_kg INT NOT NULL DEFAULT 10,
    category_created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- DISPOSALS (from IT30B borrow table: who + what + when + status)
CREATE TABLE disposals (
    disposal_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL,
    category_id         INT NOT NULL,
    disposal_weight     DECIMAL(8,2) NOT NULL,
    disposal_points     INT NOT NULL,
    recorded_by         INT DEFAULT NULL,
    disposal_status     ENUM('valid','voided') NOT NULL DEFAULT 'valid',
    disposal_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_disposal_user (user_id),
    INDEX idx_disposal_status (disposal_status),
    CONSTRAINT fk_disposal_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_disposal_category FOREIGN KEY (category_id)
        REFERENCES waste_categories(category_id),
    CONSTRAINT fk_disposal_recorder FOREIGN KEY (recorded_by)
        REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- SEED DATA ------------------------------------------------------------
INSERT INTO waste_categories (category_name, category_points_per_kg) VALUES
    ('Plastic', 10);

-- Password for ALL demo accounts: greengain123
INSERT INTO users (user_email, user_username, user_fullname, user_password, user_role) VALUES
    ('admin@greengain.test',   'admin',   'System Admin',  '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'admin'),
    ('manager@greengain.test', 'manager', 'Collection Manager', '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'manager'),
    ('user@greengain.test',    'user',    'Demo User',     '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'user');
    
INSERT INTO disposals (user_id, category_id, disposal_weight, disposal_points, recorded_by)
SELECT u.user_id,
       (SELECT category_id FROM waste_categories WHERE category_name = 'Plastic'),
       v.kg, v.pts,
       (SELECT user_id FROM users WHERE user_username = 'manager')
FROM (
    SELECT 'user' AS uname, 2.50 AS kg, 25 AS pts
    UNION ALL SELECT 'user', 1.20, 12
) v
INNER JOIN users u ON u.user_username = v.uname;


-- UPDATED USERS FOR GMAIL ACC
UPDATE users SET user_password = NULL, user_fullname = user_username WHERE user_google_id IS NOT NULL;
UPDATE user_sessions SET session_end = NOW() WHERE session_end IS NULL;