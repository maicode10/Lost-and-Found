-- ============================================================
-- Lost and Found System - Database Setup Script
-- Run this script to initialize the database
-- CLI: mysql -u root -p < setup_database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS lost_and_found_db 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE lost_and_found_db;

-- Users Table (Authentication)
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    role        ENUM('admin','user') DEFAULT 'user',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Items Table (Main CRUD Table)
CREATE TABLE IF NOT EXISTS items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    item_name       VARCHAR(100)  NOT NULL,
    description     TEXT,
    category        ENUM('Electronics','Clothing','Accessories','Documents','Keys','Bags','Others') DEFAULT 'Others',
    status          ENUM('lost','found','claimed') NOT NULL DEFAULT 'lost',
    location        VARCHAR(150)  NOT NULL,
    date_reported   DATE          NOT NULL,
    reported_by     INT           NOT NULL,
    contact_info    VARCHAR(150),
    image_url       VARCHAR(255),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Audit Log Table
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    action      VARCHAR(50),
    table_name  VARCHAR(50),
    record_id   INT,
    details     TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- Seed Data
-- ============================================================

-- Default admin account (password: Admin@1234)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@lostandfound.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE id=id;

-- Default test user (password: User@1234)
INSERT INTO users (username, email, password, full_name, role) VALUES
('jdoe', 'jdoe@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 'user')
ON DUPLICATE KEY UPDATE id=id;

-- NOTE: The hashed password above is for 'password' (Laravel default hash used here as example)
-- When using the registration form, PHP password_hash() will generate proper hashes.
-- To generate a hash for 'Admin@1234':
-- PHP: echo password_hash('Admin@1234', PASSWORD_BCRYPT);

-- Sample lost/found items
INSERT INTO items (item_name, description, category, status, location, date_reported, reported_by, contact_info) VALUES
('iPhone 14 Pro', 'Black iPhone with cracked screen protector, has blue case', 'Electronics', 'lost', 'Library - 2nd Floor', '2024-01-15', 1, '09171234567'),
('Student ID', 'ID belonging to Maria Santos, College of Engineering', 'Documents', 'found', 'Cafeteria near exit', '2024-01-16', 1, 'admin@lostandfound.com'),
('Blue Backpack', 'Large blue Jansport bag with laptop inside', 'Bags', 'lost', 'Gymnasium Bleachers', '2024-01-17', 1, '09281234567'),
('Car Keys', 'Toyota key with red keychain', 'Keys', 'found', 'Parking Lot B', '2024-01-18', 1, 'securitydesk@school.edu'),
('Wristwatch', 'Silver Casio watch with leather strap', 'Accessories', 'claimed', 'Main Hallway', '2024-01-10', 1, '09351234567');

-- ============================================================
-- Verification Queries (run after setup to verify)
-- ============================================================
-- SELECT * FROM users;
-- SELECT i.*, u.full_name as reporter FROM items i JOIN users u ON i.reported_by = u.id;
-- SHOW TABLES;
-- DESCRIBE items;