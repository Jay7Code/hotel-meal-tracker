-- ============================================================
-- Migration v1.0 — Run this in phpMyAdmin on existing databases
-- Adds photo_path column to employees table
-- ============================================================

USE hotel_meals; -- Select the hotel_meals database

-- Add photo_path column to employees table (stores file path to employee photo)
ALTER TABLE employees
    ADD COLUMN photo_path VARCHAR(255) DEFAULT NULL AFTER shift; -- Nullable, placed after shift column
