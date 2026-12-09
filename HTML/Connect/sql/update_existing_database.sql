-- ==========================================================
-- update_existing_database.sql        ADDED by Moses
-- Run this ONCE in phpMyAdmin (SQL tab) if you imported eventhub_full.sql BEFORE these changes. A fresh import of
-- eventhub_full.sql already includes them, so a new setup does not need this file.
--   1. events.seats_per_row            : the organiser can choose how many seats are in a row (default 10)
--   2. event_speakers.record_datetime / created_by and password_resets.created_by : every table has the 3 required columns
-- ==========================================================
USE eventhub;

ALTER TABLE events ADD COLUMN seats_per_row TINYINT UNSIGNED NOT NULL DEFAULT 10 AFTER capacity;

ALTER TABLE event_speakers
  ADD COLUMN record_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN created_by VARCHAR(10) NOT NULL DEFAULT 'system';
UPDATE event_speakers s JOIN events e ON e.event_id = s.event_id SET s.created_by = e.organiser_id;

ALTER TABLE password_resets ADD COLUMN created_by VARCHAR(10) NOT NULL DEFAULT 'system';
