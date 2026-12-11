-- Upgrade for databases imported BEFORE announcements-by-organization, the
-- waitlist and account lockout were added (BUGS.md, bug 8).
--
-- Not needed on the live site: it already has these changes.
-- Adds columns, an enum value and a table. No rows are changed or removed.
-- Run once, then also run 2026-12-11_event_pending_review.sql.
--
-- Symptoms of an old database: a database error after a failed login
-- (no login_throttle table), or when posting an announcement or joining a waitlist.

SET NAMES utf8mb4;

-- Announcements: one organization, or none for site-wide (Section 5.9).
ALTER TABLE announcements
    ADD COLUMN organization_id INT NULL AFTER id,
    ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at,
    ADD KEY idx_announcements_visible_created (is_visible, created_at),
    ADD KEY idx_announcements_organization (organization_id),
    ADD CONSTRAINT fk_announcements_organization FOREIGN KEY (organization_id)
        REFERENCES organizations (id) ON DELETE CASCADE;

-- Waitlist.
ALTER TABLE registrations
    MODIFY status ENUM('pending','approved','rejected','cancelled','waitlisted') NOT NULL;

-- Per-account login lockout.
CREATE TABLE IF NOT EXISTS login_throttle (
    key_hash        CHAR(64)  NOT NULL,
    failures        SMALLINT  NOT NULL DEFAULT 0,
    locked_until    DATETIME  NULL,
    last_failure_at DATETIME  NOT NULL,
    PRIMARY KEY (key_hash),
    KEY idx_login_throttle_last_failure (last_failure_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
