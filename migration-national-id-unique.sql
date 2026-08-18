-- Migration: Add UNIQUE constraint on national_id column
-- This ensures no two visitors share the same National ID / Passport

USE visitor_management1;

-- First clean up any duplicate national_id values (keep the first one)
DELETE t1 FROM visitors t1
INNER JOIN visitors t2 
WHERE t1.id > t2.id AND t1.national_id = t2.national_id AND t1.national_id IS NOT NULL;

-- Add UNIQUE constraint
ALTER TABLE visitors ADD UNIQUE INDEX idx_national_id_unique (national_id);
