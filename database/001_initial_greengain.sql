-- GreenGain: Trash Management Reward System
-- Migration 001: database, users, activity logs, sessions
-- Run in order: 001 -> 002 -> 003 -> 004
-- phpMyAdmin (Import) or: mysql -u root -p < 001_initial_greengain.sql

CREATE DATABASE IF NOT EXISTS IT64
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE IT64;

-- USERS (roles: admin, manager, user)
CREATE TABLE IF NOT EXISTS users (
    user_id            INT AUTO_INCREMENT PRIMARY KEY,
    user_email         VARCHAR(100) NOT NULL,
    user_username      VARCHAR(30)  NOT NULL,
    user_fullname      VARCHAR(100) NOT NULL,
    user_password      VARCHAR(255) NULL,
    user_google_id     VARCHAR(255) NULL,
    user_role          ENUM('admin','manager','user') NOT NULL DEFAULT 'user',
    user_auth_provider ENUM('local','google') NOT NULL DEFAULT 'local',
    user_avatar_url    VARCHAR(255) NULL,
    user_created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_email (user_email),
    UNIQUE KEY uq_user_username (user_username),
    UNIQUE KEY uq_user_google_id (user_google_id)
) ENGINE=InnoDB;

-- ACTIVITY LOGS
CREATE TABLE IF NOT EXISTS activity_logs (
    activity_log_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 VARCHAR(50)  DEFAULT NULL,
    user_email              VARCHAR(100) DEFAULT NULL,
    activity_log_action     VARCHAR(60)  NOT NULL,
    activity_log_status     ENUM('success','failed') DEFAULT 'success',
    activity_log_ip_address VARCHAR(45)  DEFAULT NULL,
    activity_log_user_agent VARCHAR(255) DEFAULT NULL,
    activity_log_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- USER SESSIONS
CREATE TABLE IF NOT EXISTS user_sessions (
    session_id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id               INT NOT NULL,
    session_start         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    session_last_activity DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    session_end           DATETIME DEFAULT NULL,
    session_duration      INT DEFAULT NULL,
    CONSTRAINT fk_user_sessions_user_id FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
