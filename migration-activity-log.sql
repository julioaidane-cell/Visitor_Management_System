-- Migration: Activity Log, Password Reset Tokens, Remember Me, Host Email
-- Run this AFTER database.sql if you already have data

USE visitor_management1;

-- Activity log table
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

-- Add reset_token and reset_token_expiry to admins (for forgot password)
ALTER TABLE admins 
    ADD COLUMN IF NOT EXISTS reset_token VARCHAR(64) DEFAULT NULL AFTER profile_picture,
    ADD COLUMN IF NOT EXISTS reset_token_expiry DATETIME DEFAULT NULL AFTER reset_token;

-- Add remember_token to admins (for remember me)
ALTER TABLE admins 
    ADD COLUMN IF NOT EXISTS remember_token VARCHAR(64) DEFAULT NULL AFTER reset_token_expiry;

-- Add host_email to visitors
ALTER TABLE visitors 
    ADD COLUMN IF NOT EXISTS host_email VARCHAR(100) DEFAULT NULL AFTER host_department;
