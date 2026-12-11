# PUPSPC Events Hub: Entity Relationship Diagram

Database: `explicit_events_hub` (on the host, the name it assigns). All tables use InnoDB and utf8mb4.

The diagram below uses Mermaid. It renders on GitHub and in VS Code with a Mermaid preview extension. The image for the documentation is [`erd.png`](erd.png). If the diagram changes, export a new one at <https://mermaid.live>: paste the diagram, set the layout to **ELK** (Config: `"layout": "elk"`) so lines do not cross the tables, and export a PNG over `erd.png`.

```mermaid
erDiagram
    organizations ||--o{ events : "hosts"
    organizations ||--o{ org_admins : "is managed through"
    users ||--o{ org_admins : "is assigned as"
    users |o--o{ events : "creates (created_by)"
    categories ||--o{ events : "groups"
    venues ||--o{ events : "hosts"
    users ||--o{ registrations : "makes"
    events ||--o{ registrations : "receives"
    registrations ||--o| certificates : "earns"
    users |o--o{ announcements : "posts"
    organizations |o--o{ announcements : "is announced for"

    organizations {
        INT id PK
        VARCHAR acronym UK
        VARCHAR full_name
        VARCHAR slug UK
        VARCHAR course_college "nullable"
        TEXT description "nullable"
        VARCHAR logo_path "nullable"
        TINYINT is_active
        DATETIME created_at
        DATETIME updated_at
    }

    users {
        INT id PK
        VARCHAR student_no UK
        VARCHAR full_name
        VARCHAR email UK
        VARCHAR course_section
        VARCHAR password_hash
        ENUM role "student, org_admin, super_admin"
        TINYINT is_active
        DATETIME created_at
        DATETIME updated_at
    }

    org_admins {
        INT user_id PK, FK
        INT organization_id PK, FK
        DATETIME assigned_at
    }

    categories {
        INT id PK
        VARCHAR name UK
        DATETIME created_at
    }

    venues {
        INT id PK
        VARCHAR name
        VARCHAR location "nullable"
        INT max_capacity
        DATETIME created_at
    }

    events {
        INT id PK
        INT organization_id FK
        VARCHAR title
        TEXT description
        INT category_id FK
        INT venue_id FK
        DATETIME start_at
        DATETIME end_at
        DATETIME registration_deadline
        INT capacity
        TINYINT requires_approval
        VARCHAR banner_path "nullable"
        ENUM status "draft, pending_review, published, cancelled, completed"
        VARCHAR review_note "nullable"
        INT created_by FK "nullable"
        DATETIME created_at
        DATETIME updated_at
    }

    registrations {
        INT id PK
        INT event_id FK
        INT user_id FK
        ENUM status "pending, approved, rejected, cancelled, waitlisted"
        VARCHAR ticket_code UK
        DATETIME registered_at
        DATETIME checked_in_at "nullable, set = attended"
    }

    certificates {
        INT id PK
        INT registration_id FK, UK
        VARCHAR certificate_no UK
        DATETIME issued_at
    }

    announcements {
        INT id PK
        INT organization_id FK "nullable, NULL = site-wide"
        VARCHAR title
        TEXT body
        TINYINT is_visible
        INT created_by FK "nullable"
        DATETIME created_at
        DATETIME updated_at
    }

    login_throttle {
        CHAR key_hash PK "sha256 of account or identifier"
        SMALLINT failures
        DATETIME locked_until "nullable"
        DATETIME last_failure_at
    }
```

## Relationships

| Relationship | Type | Foreign key | On delete |
|---|---|---|---|
| organizations to events | 1 : N | `events.organization_id` | RESTRICT (an org with events cannot be deleted) |
| users to organizations, through org_admins | M : N | `org_admins.user_id`, `org_admins.organization_id` | CASCADE on both sides |
| users (admin) to events | 1 : N | `events.created_by` | SET NULL |
| categories to events | 1 : N | `events.category_id` | RESTRICT |
| venues to events | 1 : N | `events.venue_id` | RESTRICT |
| users to registrations | 1 : N | `registrations.user_id` | CASCADE |
| events to registrations | 1 : N | `registrations.event_id` | RESTRICT |
| registrations to certificates | 1 : 0..1 | `certificates.registration_id` (unique) | CASCADE |
| users to announcements | 1 : N | `announcements.created_by` | SET NULL |
| organizations to announcements | 1 : N | `announcements.organization_id` (NULL = site-wide) | CASCADE |

## Notes

- `registrations` has `UNIQUE (event_id, user_id)`: a user has at most one row per event. Re-registering after cancelling reactivates that row.
- "Attended" is not a stored status. A registration counts as attended when `checked_in_at` is set.
- `certificate_no` starts with the organizing org's acronym, for example `EXPLICIT-2026-000123`.
- `announcements` is the feature in REQUIREMENTS.md Section 5.9. Org admins post for their own organizations; only super admins post site-wide (`organization_id` NULL).
- `waitlisted` registrations do not take a slot. When a slot opens (a cancel, reject or delete, or a higher capacity), the earliest waitlisted registration becomes `pending` or `approved`, in the same transaction that locks the event row.
- `login_throttle` counts failed logins per account (or per typed identifier when no account matches), so the lockout survives clearing cookies. It has no foreign key on purpose: the key is a hash, and rows older than a day are deleted on the next failure.
