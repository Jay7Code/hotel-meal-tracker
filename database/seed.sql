-- ============================================================
-- Seed Data — run AFTER schema.sql
-- Inserts the default meal schedule times and admin user
-- John Hay Hotels Employee Meal Tracker v1.0
-- ============================================================

USE hotel_meals;                        -- Switch to the hotel_meals database

-- Meal Schedule Windows — defines when each meal is available for scanning
-- The scanner will only accept scans during these time windows
-- Breakfast: 6:00 AM to 11:00 AM
-- Lunch:     11:00 AM to 5:00 PM (no gap after Breakfast)
-- Dinner:    5:00 PM to 10:00 PM (no gap after Lunch)
INSERT INTO meal_schedules (meal_name, start_time, end_time) VALUES
    ('Breakfast', '06:00:00', '11:00:00'),   -- Morning meal: starts at 6 AM, ends at 11 AM
    ('Lunch',     '11:00:00', '17:00:00'),   -- Midday meal: starts at 11 AM, ends at 5 PM
    ('Dinner',    '17:00:00', '22:00:00');   -- Evening meal: starts at 5 PM, ends at 10 PM

-- Default admin user for first-time login
-- Username: admin  |  Password: admin123  (bcrypt hashed)
-- IMPORTANT: Change this password after initial setup for security
INSERT INTO admin_users (username, password_hash) VALUES
    ('admin', '$2y$10$XvxUIYrA2NuiRJ5St6daM.W88LOaV6wrjl8SCptPtNGZoukhqxQZW');  -- Bcrypt hash of 'admin123'
