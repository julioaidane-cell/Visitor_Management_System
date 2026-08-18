-- Visitor Management System Database

-- Create database
CREATE DATABASE IF NOT EXISTS visitor_management1;
USE visitor_management1;

-- Create admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT(11) NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'receptionist') NOT NULL DEFAULT 'receptionist',
    phone VARCHAR(20) DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    verification_code VARCHAR(6) DEFAULT NULL,
    verification_code_expiry DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create visitors table
CREATE TABLE IF NOT EXISTS visitors (
    id INT(11) NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) NOT NULL,
    national_id VARCHAR(50) DEFAULT NULL UNIQUE,
    photo VARCHAR(255) DEFAULT NULL,
    purpose_of_visit TEXT NOT NULL,
    host_name VARCHAR(100) NOT NULL,
    host_department VARCHAR(100) NOT NULL,
    host_email VARCHAR(100) DEFAULT NULL,
    expected_checkin DATETIME DEFAULT NULL,
    check_in_time DATETIME DEFAULT NULL,
    check_out_time DATETIME DEFAULT NULL,
    status ENUM('checked_in', 'checked_out', 'pending') DEFAULT 'pending',
    badge_number VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_status (status),
    KEY idx_check_in_time (check_in_time),
    KEY idx_badge_number (badge_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user
-- Password: admin123 (hashed with password_hash() via PHP)
INSERT IGNORE INTO admins (full_name, email, password, role, phone) VALUES 
('System Administrator', 'julioaidane@gmail.com', '$2y$10$oi9GDh5EIxDJlkPHJ/9bZeIIcWFAHLBGi5jHTYgW0nddGd8h.i6zC', 'admin', '+1234567890'),
('Receptionist', 'receptionist@example.com', '$2y$10$p5DM6lu1ZYbRko0ejVK3Buf0foy0YrAwdz9c44c2/MNAVEzkAn5SK', 'receptionist', '+1234567891');

-- Update existing admin (if the old default was used)
UPDATE admins SET email = 'julioaidane@gmail.com', role = 'admin' WHERE email = 'admin@vms.com';

-- Fix password hash for admin123 (old hash was for 'password' not 'admin123')
UPDATE admins SET password = '$2y$10$oi9GDh5EIxDJlkPHJ/9bZeIIcWFAHLBGi5jHTYgW0nddGd8h.i6zC' WHERE email = 'julioaidane@gmail.com';

-- Convert old role values to new two-role system
UPDATE admins SET role = 'admin' WHERE role IN ('super_admin', 'security', 'host');

-- Create activity_log table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT(11) NOT NULL AUTO_INCREMENT,
    admin_id INT(11) DEFAULT NULL,
    admin_name VARCHAR(100) DEFAULT NULL,
    action_type VARCHAR(50) NOT NULL,
    description TEXT,
    visitor_id INT(11) DEFAULT NULL,
    visitor_name VARCHAR(100) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_action_type (action_type),
    KEY idx_created_at (created_at),
    KEY idx_visitor_id (visitor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Update existing installations (safe to run even if already up-to-date)
ALTER TABLE admins MODIFY COLUMN role ENUM('admin','receptionist') NOT NULL DEFAULT 'receptionist';
ALTER TABLE admins ADD COLUMN IF NOT EXISTS verification_code VARCHAR(6) DEFAULT NULL;
ALTER TABLE admins ADD COLUMN IF NOT EXISTS verification_code_expiry DATETIME DEFAULT NULL;
ALTER TABLE visitors ADD COLUMN IF NOT EXISTS host_email VARCHAR(100) DEFAULT NULL AFTER host_department;

-- Create indexes for better performance
CREATE INDEX idx_visitors_name ON visitors(full_name);
CREATE INDEX idx_visitors_email ON visitors(email);
CREATE INDEX idx_visitors_phone ON visitors(phone);
CREATE INDEX idx_visitors_national_id ON visitors(national_id);
CREATE INDEX idx_visitors_host_name ON visitors(host_name);
CREATE INDEX idx_visitors_created_at ON visitors(created_at);
