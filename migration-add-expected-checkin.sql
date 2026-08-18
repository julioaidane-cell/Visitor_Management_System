-- Migration: Add expected_checkin column to visitors table
-- Run this SQL query in your database to fix the error

USE visitor_management1;

-- Add expected_checkin column if it doesn't exist
ALTER TABLE visitors 
ADD COLUMN expected_checkin DATETIME DEFAULT NULL 
AFTER host_department;

-- Verify the column was added
DESCRIBE visitors;
