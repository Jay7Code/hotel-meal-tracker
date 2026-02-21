-- ============================================================
-- Migration v2 — Extra Rice + photo_path
-- Run this in phpMyAdmin if you already have the database
-- John Hay Hotels Employee Meal Tracker
-- ============================================================

USE hotel_meals;                                  -- Switch to the hotel_meals database

-- Add photo_path column to employees table (if it doesn't exist)
-- This stores the file path to the employee's uploaded photo
ALTER TABLE employees
    ADD COLUMN IF NOT EXISTS photo_path VARCHAR(255) DEFAULT NULL
    AFTER shift;                                  -- Place it after the shift column

-- Add extra_rice column to meal_logs table
-- Tracks whether the employee requested extra rice with their meal
-- 0 = no extra rice, 1 = extra rice claimed
ALTER TABLE meal_logs
    ADD COLUMN IF NOT EXISTS extra_rice TINYINT(1) NOT NULL DEFAULT 0
    AFTER scan_date;                              -- Place it after the scan_date column
