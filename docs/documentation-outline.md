# Project Documentation Outline

Check every part against the live site before submitting. The structure follows REQUIREMENTS.md Section 11.

---

## 1. Project information

| Item | Value |
|---|---|
| Website name | PUPSPC Events Hub |
| Host organization | EXPLICIT, the BSIT student organization of PUP |
| Purpose | Let student organizations publish events, take online registrations, check attendees in with QR tickets, and issue e-certificates. |
| Target users | PUP students (participants); officers of EXPLICIT and other organizations such as ARMS, GEMS, GEMMA, JPIA and JPMAP (org admins), who run their own organization's events; and super administrators, who approve submitted events or return them with a note, manage organizations and accounts, and oversee the platform. |
| Group members | See the table below |

**Group members**

| Member | Role / Assigned area |
|---|---|
| Alba, Sean Dave R. | Project Manager |
| Eurescial, Eunice A. | Quality Assurance Tester |
| Imperial, Aaron Paul D. | UI/UX Designer |
| Lumbo, Marianne Nicole A. | Technical Documentation |
| Marcos, Karl Raphael B. | Front-end and Back-end Developer |
| Simon, Russell Shaun D. | Scrum Master |
| Tungol, Jaimie N. | Quality Assurance Tester |

**Problem addressed.** Organizations relied on scattered online forms, paper attendance sheets and certificates made by hand. This caused double sign-ups, overbooked rooms, lost attendance records and slow certificate release, and students had no single place to see events across organizations.

---

## 2. Features

### 2.1 Main features
- Event listing with search, category, organization and upcoming/past filters
- Online registration with capacity limits, deadlines and optional officer approval, plus a waitlist when an event is full
- Event approval: officers submit events, and a super admin publishes them or returns them with a note
- QR code tickets (viewable offline once opened) and camera-based check-in
- PDF e-certificates for attendees who checked in, branded per organization
- Announcements on the home page and organization profiles
- Multi-organization support: each organization manages only its own events

### 2.2 User (student) functions
- Create an account, log in and log out
- Browse events and organizations, and view event details
- Register for an event and cancel a registration
- Join the waitlist of a full event, see their place in line, or leave it
- View and print the QR ticket, and add the event to a calendar (.ics file)
- See registration history and status on My Registrations
- Download certificates
- Edit profile and change password
- Choose a light, dark or automatic theme

### 2.3 Organization Officer (org admin) functions
- Dashboard with live counts, upcoming events, recent registrations and a registrations-per-month chart
- Create and edit their organization's events, and submit them for approval by saving them as Pending review. They cannot publish an event themselves.
- See a super admin's note when an event is returned, fix it, and submit it again
- Approve, reject, cancel or delete student registrations for their organization's events (approvals never go past capacity, and freed slots go to the waitlist); export participant lists to CSV
- Check in attendees by scanning their QR ticket or typing the ticket code
- Issue and download certificates once an event is marked Completed
- Post announcements for their organization
- Edit their organization's profile on My organization: full name, course or college, description and logo

### 2.4 Super Admin functions
- Everything an org admin can do, for every organization
- Review submitted events on Event approvals: approve and publish them, or return them to draft with a note saying what to change
- View a system-wide dashboard with event and registration statistics, total users and events awaiting approval, filterable by organization
- Manage organizations: add, edit (including acronym and logo), activate or deactivate, and delete
- Assign org admins to organizations and remove them, or create an org admin account for an officer who has not registered yet (shown a temporary password once)
- Manage user accounts: view, edit details and role, deactivate, delete and reset passwords (students create their own accounts through registration)
- Manage event categories and venues
- Post site-wide announcements

---

## 3. Screenshots

Screenshots 1–6, 8, 9, 11 and 14 are from the live site. 7, 10, 12 and 13 are from a local copy with the demo seed data, so no real accounts appear and approving or returning an event changes nothing on live. The check-in page shows manual code entry because the camera cannot run in the capture browser.

### 3.1 Home page

![Home page](screenshots/01-home.png)

### 3.2 Events list (with a search or filter applied)

![Events list (with a search or filter applied)](screenshots/02-events-list-filtered.png)

### 3.3 Event details

![Event details](screenshots/03-event-details.png)

### 3.4 Login and registration pages

![Login page](screenshots/04a-login.png)
![Registration page](screenshots/04b-register.png)

### 3.5 My Registrations and a ticket with its QR code

![My Registrations](screenshots/05a-my-registrations.png)
![Ticket with QR code](screenshots/05b-ticket.png)

### 3.6 A generated certificate (PDF)

![A generated certificate (PDF)](screenshots/06-certificate.png)

### 3.7 Admin dashboard

![Admin dashboard](screenshots/07-admin-dashboard.png)

### 3.8 Event management (list and edit form)

![Event list](screenshots/08a-event-list.png)
![Event edit form](screenshots/08b-event-edit-form.png)

### 3.9 Registration management for one event

![Registration management for one event](screenshots/09-registration-management.png)

### 3.10 Check-in page

![Check-in page](screenshots/10-check-in.png)

### 3.11 User management

![User management](screenshots/11-user-management.png)

### 3.12 Event approvals (with the "Return with note" box open)

![Event approvals (with the "Return with note" box open)](screenshots/12-event-approvals.png)

### 3.13 An org admin's returned event with the super admin's note

![An org admin's returned event with the super admin's note](screenshots/13-returned-event.png)

### 3.14 My organization (org admin)

![My organization (org admin)](screenshots/14-my-organization.png)

---

## 4. Database

**Database name:** `explicit_events_hub` (on the host: `if0_43654003_events`)

| Table | Purpose |
|---|---|
| `organizations` | Student organizations that can host events (EXPLICIT at launch; ARMS and others later) |
| `users` | Student and admin accounts and their login credentials |
| `org_admins` | Links org admin users to the organizations they may manage |
| `categories` | Groups events by type (Seminar, Workshop, Sportsfest, Outreach, Competition) |
| `venues` | Rooms and halls where events are held, with their maximum capacity |
| `events` | Each organization's events, with their status (draft, pending review, published, cancelled, completed) and the super admin's note when one is returned |
| `registrations` | Links users to events: registration status (including waitlisted), ticket code and check-in time |
| `certificates` | E-certificates issued to attendees who checked in |
| `announcements` | Short notices from an organization, or site-wide from a super admin |
| `login_throttle` | Failed login counts per account, used to lock an account for 5 minutes after 5 failures |

**ERD:** `docs/erd.png`, rendered from the Mermaid source in `docs/erd.md`.

![Entity relationship diagram of the 10 tables](erd.png)

---

## 5. Live website link

<https://spcevents.fwh.is>

---

## 6. Source code

- Repository: <https://github.com/Sylveighty/G1-pupspc-events-hub>
- Complete project files: the `htdocs/` folder
- SQL export: `database/explicit_events_hub.sql` (or `schema.sql` plus `seed.sql`)
- Setup instructions: `docs/setup.md`

---

## 7. Security measures

All of these are enforced on the server, not just in the browser.

- **Passwords** are stored as `password_hash()` (bcrypt) and never in plain text. A password must be at least 8 characters with a letter and a number. Admin password resets show a one-time temporary password on screen instead of emailing it.
- **SQL injection** is prevented by using PDO prepared statements for every query; user input is always a bound parameter, never built into the SQL string.
- **Cross-site scripting (XSS)** is prevented by escaping all output through a single `e()` helper (`htmlspecialchars`).
- **CSRF**: every form carries a per-session token that is checked on submit. All state-changing actions are POST only. A missing or wrong token is rejected with a 403.
- **Sessions**: cookies are `HttpOnly`, `SameSite=Lax` and `Secure` over HTTPS; the session ID is regenerated on login and logout; and a session is wiped after 30 minutes of inactivity.
- **Access control**: reusable guards (`require_login`, `require_admin`, `require_super_admin`) protect every admin page, and org admins are scoped to their own organizations' records through one shared helper, so one org admin cannot see or change another organization's events, registrations or certificates.
- **Login protection**: a generic "invalid email or password" message, plus a lockout for 5 minutes after 5 failed attempts, counted both per session and per account in the database so clearing cookies does not reset it.
- **File uploads**: banners and logos are checked by their real file type (not the file name), capped at 2 MB (1 MB for logos), and saved under a random name. The uploads folder has the PHP engine turned off, so an uploaded file can never run as code.
- **HTTP headers**: `Content-Security-Policy` (scripts run only from the site or a per-request nonce), `X-Frame-Options`, `X-Content-Type-Options` and `Referrer-Policy`. Visitors on `http://` are redirected to `https://`.
- Database credentials live in `config/config.php`, which is outside version control, and direct web access to the config and include files is denied.

The team also ran a self-penetration test of the live site (SQL injection, XSS, CSRF, privilege escalation, file and directory exposure) and found no exploitable issues.

---

## 8. Demo accounts

All demo data is fictional.

| Role | Email | Password |
|---|---|---|
| Super admin | `admin@explicit.test` | `Admin@12345` |
| Super admin | `admin2@explicit.test` | `Admin@12345` |
| Org admin (ARMS) | `arms.admin@explicit.test` | `OrgAdmin@12345` |
| Student | `student1@explicit.test` | `Student@12345` |
| Student | `student2@explicit.test` | `Student@12345` |

---

## Presentation flow

1. Introduce the site and the problem it solves.
2. Student flow: register an account, browse, register for an event, show the QR ticket.
3. Event approval: the ARMS org admin creates an event and saves it as Pending review. The super admin returns it with a note, the org admin fixes it and submits it again, and the super admin approves and publishes it.
4. Admin flow: dashboard, approve a registration, check in by scanning the ticket, issue a certificate (set the event to Completed first).
5. Student downloads the certificate from My Registrations.
6. Show the records changing in phpMyAdmin.
7. Show access control: a student opening `/admin/` is sent to the admin login; the org admin has no Event approvals page and cannot open another organization's records; invalid form inputs are rejected.
8. Show it running on the live URL.
