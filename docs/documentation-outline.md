# Project Documentation Outline

Fill in the parts marked _TODO_ and add the screenshots before submitting. The structure follows REQUIREMENTS.md Section 11.

---

## 1. Project information

| Item | Value |
|---|---|
| Website name | EXPLICIT Events Hub |
| Host organization | EXPLICIT, the BSIT student organization of PUP |
| Purpose | Let student organizations publish events, take online registrations, check attendees in with QR tickets, and issue e-certificates. |
| Target users | PUP students (participants), EXPLICIT officers (administrators) and officers of other organizations such as ARMS, GEMS, GEMMA, JPIA and JPMAP, and a super administrator that review event requests, approve or reject them, manage organization accounts, and oversee the platform.  |
| Group members | _TODO: names and roles_ |

**Problem addressed.** Organizations relied on scattered online forms, paper attendance sheets and certificates made by hand. This caused double sign-ups, overbooked rooms, lost attendance records and slow certificate release, and students had no single place to see events across organizations.

---

## 2. Features

### 2.1 Main features
- Event listing with search, category, organization and upcoming/past filters
- Online registration with capacity limits, deadlines and optional officer approval
- QR code tickets and camera-based check-in
- PDF e-certificates for attendees who checked in, branded per organization
- Multi-organization support: each organization manages only its own events

### 2.2 User (student) functions
- Create an account, log in and log out
- Browse events and view event details
- Register for an event and cancel a registration
- View and print the QR ticket
- See registration history and status on My Registrations
- Download certificates
- Edit profile and change password

### 2.3 Organization Officer functions
- Dashboard with live counts, upcoming events and recent registrations
- Submit event requests for approval.
- Approve, reject, cancel, view ,or delete student registrations in their organization's event; export participant lists to CSV
- Check in attendees by scanning their QR ticket or typing the ticket code
- Issue and download certificates
- View and manage their organization's information.

### 2.4 Organization Officer functions
- Oversee system-wide records and administrative activities.
- Review, approve, reject, or request revisions to submitted event requests.
- View a system-wide dashboard showing event statistics, registered users, organizations, and pending event requests
- Create, update, deactivate, or delete user accounts.
- Assign and manage Organization Officers or organization administrators.
- Restrict organization administrators to managing only their assigned organization's events.
- Monitor registrations and activities across the platform.

---

## 3. Screenshots

Take each screenshot on the live site and paste it under its heading.

1. Home page: _TODO_
2. Events list (with a search or filter applied): _TODO_
3. Event details: _TODO_
4. Login and registration pages: _TODO_
5. My Registrations and a ticket with its QR code: _TODO_
6. A generated certificate (PDF): _TODO_
7. Admin dashboard: _TODO_
8. Event management (list and edit form): _TODO_
9. Registration management for one event: _TODO_
10. Check-in page (scanner and a success message): _TODO_
11. User management: _TODO_

---

## 4. Database

**Database name:** `explicit_events_hub` (on the host: _TODO: the name InfinityFree assigned_)

| Table | Purpose |
|---|---|
| `organizations` | Student organizations that can host events (EXPLICIT at launch; ARMS and others later) |
| `users` | Student and admin accounts and their login credentials |
| `org_admins` | Links org admin users to the organizations they may manage |
| `categories` | Groups events by type (Seminar, Workshop, Sportsfest, Outreach, Competition) |
| `venues` | Rooms and halls where events are held, with their maximum capacity |
| `events` | The events published by an organization |
| `registrations` | Links users to events: registration status, ticket code and check-in time |
| `certificates` | E-certificates issued to attendees who checked in |
| `announcements` | Optional short notices (table only; not used by the site) |

**ERD:** render `docs/erd.md` (Mermaid) at <https://mermaid.live>, then paste the image here. _TODO_

---

## 5. Live website link

_TODO: https://..._

---

## 6. Source code

- Repository: _TODO: link_
- Complete project files: the `htdocs/` folder
- SQL export: `database/explicit_events_hub.sql` (or `schema.sql` plus `seed.sql`)
- Setup instructions: `docs/setup.md`

---

## 7. Demo accounts

All demo data is fictional.

| Role | Email | Password |
|---|---|---|
| Super admin | `admin@explicit.test` | `Admin@12345` |
| Org admin (ARMS) | `arms.admin@explicit.test` | `OrgAdmin@12345` |
| Student | `student1@explicit.test` | `Student@12345` |
| Student | `student2@explicit.test` | `Student@12345` |

---

## Presentation flow

1. Introduce the site and the problem it solves.
2. Student flow: register an account, browse, register for an event, show the QR ticket.
3. Admin flow: dashboard, create an event, approve a registration, check in by scanning the ticket, issue a certificate (set the event to Completed first).
4. Student downloads the certificate from My Registrations.
5. Show the records changing in phpMyAdmin.
6. Show access control: a student opening `/admin/` is sent to the admin login; invalid form inputs are rejected.
7. Show it running on the live URL.
