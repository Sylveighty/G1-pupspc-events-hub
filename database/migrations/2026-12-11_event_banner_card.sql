-- Migration: a cropped copy of the event banner for event cards
--
-- Adds events.banner_card_path. When an officer crops the banner on the event
-- form, the cropped copy is stored here and used on the smaller event cards
-- (Discover, organization pages, the home page list). The full banner in
-- banner_path is still used on the home page featured area and the event page.
-- NULL means no crop was made: cards use the full banner, as before.
--
-- Run once on every existing database (local and live), in phpMyAdmin: select
-- the database, open the SQL tab, paste this file and click Go.
-- Existing rows get NULL; no data is changed or removed.
-- Fresh installs from schema.sql or explicit_events_hub.sql already include it.

ALTER TABLE events
    ADD COLUMN banner_card_path VARCHAR(255) NULL AFTER banner_path;
