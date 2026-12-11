-- PUPSPC Events Hub: database schema
--
-- Import order: schema.sql, then seed.sql.
-- In phpMyAdmin, select (or create) the database first, then use the Import tab.
-- Local database name: explicit_events_hub. On the host, use the name it assigns.
--
-- Re-importing this file drops and recreates every table, deleting all data.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS login_throttle;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS certificates;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS venues;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS org_admins;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS organizations;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE organizations (
    id             INT          NOT NULL AUTO_INCREMENT,
    acronym        VARCHAR(20)  NOT NULL,
    full_name      VARCHAR(150) NOT NULL,
    slug           VARCHAR(50)  NOT NULL,
    course_college VARCHAR(100) NULL,
    description    TEXT         NULL,
    logo_path      VARCHAR(255) NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_organizations_acronym (acronym),
    UNIQUE KEY uq_organizations_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id             INT          NOT NULL AUTO_INCREMENT,
    student_no     VARCHAR(20)  NOT NULL,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    course_section VARCHAR(50)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('student','org_admin','super_admin') NOT NULL DEFAULT 'student',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_student_no (student_no),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE org_admins (
    user_id         INT      NOT NULL,
    organization_id INT      NOT NULL,
    assigned_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, organization_id),
    KEY idx_org_admins_organization (organization_id),
    CONSTRAINT fk_org_admins_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_org_admins_organization FOREIGN KEY (organization_id)
        REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id         INT         NOT NULL AUTO_INCREMENT,
    name       VARCHAR(50) NOT NULL,
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE venues (
    id           INT          NOT NULL AUTO_INCREMENT,
    name         VARCHAR(100) NOT NULL,
    location     VARCHAR(150) NULL,
    max_capacity INT          NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
    id                    INT          NOT NULL AUTO_INCREMENT,
    organization_id       INT          NOT NULL,
    title                 VARCHAR(150) NOT NULL,
    description           TEXT         NOT NULL,
    category_id           INT          NOT NULL,
    venue_id              INT          NOT NULL,
    start_at              DATETIME     NOT NULL,
    end_at                DATETIME     NOT NULL,
    registration_deadline DATETIME     NOT NULL,
    capacity              INT          NOT NULL,
    requires_approval     TINYINT(1)   NOT NULL DEFAULT 0,
    banner_path           VARCHAR(255) NULL,
    banner_card_path      VARCHAR(255) NULL,
    status                ENUM('draft','pending_review','published','cancelled','completed') NOT NULL DEFAULT 'draft',
    review_note           VARCHAR(500) NULL,
    created_by            INT          NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_events_status_start (status, start_at),
    KEY idx_events_organization (organization_id),
    KEY idx_events_category (category_id),
    KEY idx_events_venue (venue_id),
    KEY idx_events_created_by (created_by),
    CONSTRAINT fk_events_organization FOREIGN KEY (organization_id)
        REFERENCES organizations (id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_venue FOREIGN KEY (venue_id)
        REFERENCES venues (id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_created_by FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per user per event. A cancelled registration is reactivated rather than duplicated.
-- "Attended" is not a status: it means checked_in_at is set.
-- "waitlisted" does not take a slot; the earliest one moves up when a slot opens.
CREATE TABLE registrations (
    id            INT         NOT NULL AUTO_INCREMENT,
    event_id      INT         NOT NULL,
    user_id       INT         NOT NULL,
    status        ENUM('pending','approved','rejected','cancelled','waitlisted') NOT NULL,
    ticket_code   VARCHAR(12) NOT NULL,
    registered_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    checked_in_at DATETIME    NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_registrations_ticket_code (ticket_code),
    UNIQUE KEY uq_registrations_event_user (event_id, user_id),
    KEY idx_registrations_user (user_id),
    KEY idx_registrations_event_status (event_id, status),
    CONSTRAINT fk_registrations_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE RESTRICT,
    CONSTRAINT fk_registrations_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE certificates (
    id              INT         NOT NULL AUTO_INCREMENT,
    registration_id INT         NOT NULL,
    certificate_no  VARCHAR(30) NOT NULL,
    issued_at       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_certificates_registration (registration_id),
    UNIQUE KEY uq_certificates_number (certificate_no),
    CONSTRAINT fk_certificates_registration FOREIGN KEY (registration_id)
        REFERENCES registrations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Section 5.9. organization_id NULL means a site-wide announcement (super admins only).
CREATE TABLE announcements (
    id              INT          NOT NULL AUTO_INCREMENT,
    organization_id INT          NULL,
    title           VARCHAR(150) NOT NULL,
    body            TEXT         NOT NULL,
    is_visible      TINYINT(1)   NOT NULL DEFAULT 1,
    created_by      INT          NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_announcements_visible_created (is_visible, created_at),
    KEY idx_announcements_organization (organization_id),
    KEY idx_announcements_created_by (created_by),
    CONSTRAINT fk_announcements_organization FOREIGN KEY (organization_id)
        REFERENCES organizations (id) ON DELETE CASCADE,
    CONSTRAINT fk_announcements_created_by FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed login counter per account (or per typed identifier when no account matches).
-- key_hash is sha256 of "u:<user id>" or "i:<identifier>", so no identifier is stored in plain text.
CREATE TABLE login_throttle (
    key_hash        CHAR(64)  NOT NULL,
    failures        SMALLINT  NOT NULL DEFAULT 0,
    locked_until    DATETIME  NULL,
    last_failure_at DATETIME  NOT NULL,
    PRIMARY KEY (key_hash),
    KEY idx_login_throttle_last_failure (last_failure_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
