-- Migration: event approval workflow (BUGS.md, bugs 1 and 2)
--
-- Adds the 'pending_review' event status. An event saved as "Pending review"
-- is hidden from the public site until an admin of its organization (or a
-- super admin) approves it on Admin > Event approvals, which publishes it.
--
-- Run once on every existing database (local and live), in phpMyAdmin:
-- select the database, open the SQL tab, paste this file and click Go.
-- Existing rows keep their status; no data is changed or removed.
-- Fresh installs from schema.sql or explicit_events_hub.sql already include it.

ALTER TABLE events
    MODIFY status ENUM('draft','pending_review','published','cancelled','completed') NOT NULL DEFAULT 'draft';
