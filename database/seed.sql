-- ============================================================
-- Seed Data — run AFTER schema.sql
-- ============================================================
USE hotel_meals;

-- Meal Schedule Windows
-- Breakfast: 6:00 AM to 11:00 AM
-- Lunch:     11:30 AM to 5:00 PM
-- Dinner:    5:30 PM to 11:00 PM
INSERT INTO meal_schedules (meal_name, start_time, end_time) VALUES
    ('Breakfast', '06:00:00', '11:00:00'),
    ('Lunch',     '11:30:00', '17:00:00'),
    ('Dinner',    '17:30:00', '23:00:00');

-- Default admin user  (username: admin  |  password: admin123)
INSERT INTO admin_users (username, password_hash) VALUES
    ('admin', '$2y$10$XvxUIYrA2NuiRJ5St6daM.W88LOaV6wrjl8SCptPtNGZoukhqxQZW');
