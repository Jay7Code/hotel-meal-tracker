-- ============================================================
-- Digital Employee Meal Tracking System — John Hay Hotels
-- Database Schema — run this FIRST in phpMyAdmin
-- Version 1.0
-- ============================================================

-- Create the database if it does not exist, with UTF-8 support for special characters
CREATE DATABASE IF NOT EXISTS hotel_meals CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Switch to the hotel_meals database
USE hotel_meals;

-- Employees table: stores all hotel staff members who can claim meals
CREATE TABLE IF NOT EXISTS employees (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,        -- Unique auto-incrementing ID
    uuid       VARCHAR(64)  NOT NULL UNIQUE,                   -- Unique identifier used in QR codes
    name       VARCHAR(150) NOT NULL,                          -- Full name of the employee
    department VARCHAR(100) NOT NULL,                          -- Department (e.g. Housekeeping, F&B)
    shift      ENUM('Morning','Afternoon','Night','Flexible') NOT NULL DEFAULT 'Morning', -- Work shift determines meal entitlements
    photo_path VARCHAR(255) DEFAULT NULL,                      -- File path to employee photo (nullable)
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,                -- 1 = active, 0 = deactivated
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP -- When the employee was registered
) ENGINE=InnoDB;

-- Meal schedules table: defines the time windows for each meal type
CREATE TABLE IF NOT EXISTS meal_schedules (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,        -- Unique meal schedule ID
    meal_name  VARCHAR(50)  NOT NULL,                          -- Meal name: Breakfast, Lunch, or Dinner
    start_time TIME         NOT NULL,                          -- When this meal period starts
    end_time   TIME         NOT NULL,                          -- When this meal period ends
    is_active  TINYINT(1)   NOT NULL DEFAULT 1                 -- 1 = active schedule, 0 = disabled
) ENGINE=InnoDB;

-- Meal logs table: records every QR scan / meal claim by employees
CREATE TABLE IF NOT EXISTS meal_logs (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, -- Unique log entry ID
    employee_id        INT UNSIGNED NOT NULL,                   -- Which employee claimed the meal
    meal_schedule_id   INT UNSIGNED NOT NULL,                   -- Which meal type was claimed
    scan_date          DATE         NOT NULL,                   -- The date the meal was claimed
    extra_rice         TINYINT(1)   NOT NULL DEFAULT 0,         -- 1 = extra rice claimed, 0 = no extra rice
    scanned_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Exact timestamp of the scan
    FOREIGN KEY (employee_id)      REFERENCES employees(id)      ON DELETE CASCADE, -- Cascade delete if employee removed
    FOREIGN KEY (meal_schedule_id) REFERENCES meal_schedules(id) ON DELETE CASCADE, -- Cascade delete if schedule removed
    UNIQUE KEY uq_one_meal_per_day (employee_id, meal_schedule_id, scan_date) -- Prevent duplicate claims per day
) ENGINE=InnoDB;

-- Admin users table: stores login credentials for system administrators
CREATE TABLE IF NOT EXISTS admin_users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,     -- Unique admin ID
    username      VARCHAR(80)  NOT NULL UNIQUE,                -- Admin login username
    password_hash VARCHAR(255) NOT NULL,                       -- Bcrypt-hashed password
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP -- When admin account was created
) ENGINE=InnoDB;
