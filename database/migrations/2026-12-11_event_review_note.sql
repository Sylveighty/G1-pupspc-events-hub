-- Migration: note when a super admin returns an event to draft
--
-- Adds events.review_note. On Admin > Event approvals, "Return to draft"
-- requires a short note saying what to fix. The org admin sees it on the
-- Events list and the edit form. Approving the event clears it.
--
-- Run once on every existing database (local and live), after
-- 2026-12-11_event_pending_review.sql, in phpMyAdmin: select the database,
-- open the SQL tab, paste this file and click Go.
-- Existing rows get NULL (no note); no data is changed or removed.
-- Fresh installs from schema.sql or explicit_events_hub.sql already include it.

ALTER TABLE events
    ADD COLUMN review_note VARCHAR(500) NULL AFTER status;
