-- Migration: Add department column to employees table
-- Run this once on existing installations
ALTER TABLE employees ADD COLUMN IF NOT EXISTS department VARCHAR(255) DEFAULT '' AFTER password;

-- Migration: Add is_temp_password column for forced password change workflow
ALTER TABLE employees ADD COLUMN IF NOT EXISTS is_temp_password TINYINT(1) NOT NULL DEFAULT 1 AFTER department;
