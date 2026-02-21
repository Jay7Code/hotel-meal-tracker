-- ============================================================
-- Digital Employee Meal Tracking System
-- Database Schema — run this FIRST in phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS hotel_meals CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_meals;

CREATE TABLE IF NOT EXISTS employees (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid       VARCHAR(64)  NOT NULL UNIQUE,
    name       VARCHAR(150) NOT NULL,
    department VARCHAR(100) NOT NULL,
    shift      ENUM('Morning','Afternoon','Night','Flexible') NOT NULL DEFAULT 'Morning',
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meal_schedules (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    meal_name  VARCHAR(50)  NOT NULL,
    start_time TIME         NOT NULL,
    end_time   TIME         NOT NULL,
    is_active  TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meal_logs (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id        INT UNSIGNED NOT NULL,
    meal_schedule_id   INT UNSIGNED NOT NULL,
    scan_date          DATE         NOT NULL,
    scanned_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id)      REFERENCES employees(id)      ON DELETE CASCADE,
    FOREIGN KEY (meal_schedule_id) REFERENCES meal_schedules(id) ON DELETE CASCADE,
    UNIQUE KEY uq_one_meal_per_day (employee_id, meal_schedule_id, scan_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(80)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
