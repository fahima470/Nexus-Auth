-- ============================================================
--  Nexus Auth – Database Schema
--  Run this file in phpMyAdmin or via: mysql -u root -p < nexus.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS nexus_auth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexus_auth;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    email           VARCHAR(150) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(100) DEFAULT '',
    bio             TEXT         DEFAULT '',
    avatar_url      VARCHAR(255) DEFAULT '',
    role            ENUM('user','admin') DEFAULT 'user',
    is_verified     TINYINT(1)   DEFAULT 0,
    verify_token    VARCHAR(64)  DEFAULT NULL,
    reset_token     VARCHAR(64)  DEFAULT NULL,
    reset_expires   DATETIME     DEFAULT NULL,
    dark_mode       TINYINT(1)   DEFAULT 0,
    created_at      DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Activity / Login history ─────────────────────────────────
CREATE TABLE activity_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    action      VARCHAR(100) NOT NULL,
    ip_address  VARCHAR(45)  DEFAULT '',
    user_agent  VARCHAR(255) DEFAULT '',
    logged_at   DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Dummy Payment Records ────────────────────────────────────
CREATE TABLE payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    plan            VARCHAR(50)  NOT NULL,
    amount          DECIMAL(8,2) NOT NULL,
    status          ENUM('pending','success','failed') DEFAULT 'pending',
    transaction_ref VARCHAR(64)  NOT NULL,
    paid_at         DATETIME     DEFAULT NULL,
    created_at      DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
