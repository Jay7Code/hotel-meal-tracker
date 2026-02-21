-- ============================================================
-- migration_v3.sql — Fix Meal Schedule Gaps
-- Updates meal times so there are NO gaps between meals:
--   Breakfast: 6:00 AM - 11:00 AM
--   Lunch:    11:00 AM -  5:00 PM
--   Dinner:    5:00 PM - 10:00 PM
-- Run this in phpMyAdmin after migration_v2.sql
-- ============================================================

USE hotel_meals;

-- Remove the 30-minute gaps between meal periods
-- Old: Breakfast 6-11, Lunch 11:30-17, Dinner 17:30-23
-- New: Breakfast 6-11, Lunch 11-17, Dinner 17-22 (seamless)

UPDATE meal_schedules SET start_time = '06:00:00', end_time = '11:00:00' WHERE meal_name = 'Breakfast';
UPDATE meal_schedules SET start_time = '11:00:00', end_time = '17:00:00' WHERE meal_name = 'Lunch';
UPDATE meal_schedules SET start_time = '17:00:00', end_time = '22:00:00' WHERE meal_name = 'Dinner';
