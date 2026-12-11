# PUPSPC Events Hub: Project Requirements and Build Plan

---

## 1. Project Summary

| Item | Value |
|---|---|
| Working name | **PUPSPC Events Hub** (stored as `APP_NAME` in config so it can be renamed) |
| Host organization | **EXPLICIT**, the BSIT student organization of PUP |
| Type | Event management and registration website for student organizations, launched with one org and designed to support more |
| Purpose | Let student orgs publish events, take online registrations, check attendees in with QR tickets, and issue e-certificates |
| Target users | PUP students (participants), EXPLICIT officers (administrators), and later, officers of other orgs such as ARMS, GEMS, GEMMA, JPIA and JPMAP |
| Problem addressed | Orgs currently rely on scattered Google Forms, paper attendance sheets, and manually made certificates. This causes double sign-ups, overbooked rooms, lost attendance records, and slow certificate release. Students also have no single place to see events across orgs |
| Course context | Group project: functional PHP + MySQL website deployed to online hosting, with a real admin panel |

### 1.1 Multi-organization approach
- **Launch scope:** only EXPLICIT is active. The site works and looks like EXPLICIT's events site.
- **Built in from day one:** every event belongs to an organization (`organization_id`), and organizations live in their own table. Nothing in the code may hard-code "EXPLICIT" except the seed data and config defaults.
- **Extension (Stage 13):** a super admin can add other orgs and assign org admins who can only manage their own org's events. No schema change should be needed to switch this on.

---

## 2. Technology Stack and Constraints

### 2.1 Stack
- **Backend:** PHP 8.x, plain PHP (no Laravel), organized in a simple MVC-like structure
- **Database:** MySQL / MariaDB, accessed only through **PDO with prepared statements**
- **Frontend:** HTML5, custom CSS (CSS variables for a consistent design system), vanilla JavaScript
- **Third-party libraries (bundled locally, no CDN dependency for core features):**
  - `qrcode.js` (or `qrcodejs`): generate QR tickets in the browser
  - `html5-qrcode`: scan QR tickets with a phone camera on the admin check-in page
  - `FPDF`: generate PDF e-certificates (single-file library, no Composer needed)
  - Optional: `Chart.js` for admin dashboard charts

### 2.2 Hosting constraints (target: InfinityFree or similar free PHP hosting)
- No SSH, no Composer on the server, no cron jobs. All libraries must be committed as plain files.
- Outbound email (`mail()`/SMTP) is unreliable or blocked: **no feature may depend on sending email.** Use on-site notifications/messages instead.
- Document root is `htdocs/`. Config and include files must be protected from direct web access (`.htaccess` deny rules).
- The site must work with database credentials supplied by the host (host, name, user, password differ from localhost).
- Max upload size is limited: event banners must be capped at **2 MB**.
- Use relative or config-based base URLs so the site works both on localhost and on the live domain without code changes.

---

## 3. User Roles and Access Levels

| Role | How created | Can do |
|---|---|---|
| **Guest** (not logged in) | n/a | View home page, browse published events, view event details, register an account, log in |
| **Student / Member** | Self-registration | Everything a guest can, plus: register for events, cancel own registration, view own tickets (QR), view own registration history and status, download own certificates, edit own profile, change own password |
| **Super Admin** (EXPLICIT site administrators) | Seeded in DB or promoted by another super admin | Everything in the admin panel (Section 5) across **all** organizations, plus managing organizations, assigning org admins, and approving events submitted for review. Cannot be created through public registration |
| **Org Admin** (officer of one org) | Assigned by a super admin (Stage 13), from an existing account or a new one the super admin creates | Admin panel features limited to **their own organization's** events, registrations, check-in and certificates. Submits events for approval but cannot publish them. Edits their own organization's profile (My organization). Cannot manage organizations, categories, venues, or users |

At launch, EXPLICIT officers use **Super Admin** accounts, so the site behaves like a single-org system. The Org Admin role is wired into the schema and guards from Stage 1 but only gets its own UI in Stage 13.

Access rules (all enforced **server-side**, not just by hiding links):
- Every page under `/admin/` requires a logged-in user with `role` in (`super_admin`, `org_admin`). Others are redirected to the admin login with an error message.
- Super-admin-only pages (organizations, categories, venues, users, event approvals) use a `require_super_admin()` guard.
- For org admins, every admin query on events, registrations, check-ins and certificates is filtered by the org IDs they are assigned to, and every ID-based action verifies the record belongs to one of those orgs (otherwise 403). Implement this through one helper (e.g., `admin_org_ids()` / `can_manage_event($eventId)`) so it is never forgotten in individual pages.
- Every student page (My Registrations, Profile, Certificates, Ticket) requires login.
- A student may only view, cancel, or download **their own** registrations, tickets, and certificates. Every request that takes an ID must verify ownership against `$_SESSION['user_id']`, otherwise return a 403 page.
- An admin cannot delete or demote their own account, and the last active super admin cannot be removed (prevents lockout).

---

## 4. Functional Requirements: Student / Public Side

### 4.1 Home page
- Hero section with EXPLICIT branding (logo, name, short tagline) and a call-to-action to browse events.
- "Upcoming events" section showing the next published events (cards with banner, organizing org, title, date, venue, slots left).
- Navigation bar: Home, Events, Organizations, About, Login/Register (or My Registrations, Profile, Logout when logged in). The Organizations link only shows when more than one org is active.
- Footer with org info.

### 4.1a Organizations page and org profile
- `organizations.php`: grid of active orgs (logo, acronym, full name, course/college). Hidden from the nav while only one org is active, but the page still works.
- `org.php?slug=explicit`: org profile with logo, description, and that org's upcoming and past events.

### 4.2 Events list
- Upcoming events: only `status = 'published'`, soonest first.
- Past events: `published` or `completed` events whose start has passed, since officers mark finished events as completed (project owner's decision, see docs/AUDIT-REPORT.md).
- Events of inactive organizations never show.
- Search by title or keyword.
- Filter by organization, category, and "upcoming / past". (The organization filter only shows when more than one org is active.)
- Pagination (e.g., 9 per page).
- Each card shows: banner, organizing org (acronym badge), title, category, date and time, venue, slots left or "FULL", and a "Registration closed" badge if past the deadline.

### 4.3 Event details
- Full description, banner, organizing org (linked to its profile), category, venue, start and end date/time, registration deadline, capacity and slots remaining.
- Register button with clear states:
  - Not logged in: "Log in to register"
  - Already registered: shows current status and a link to the ticket
  - Full / past deadline / cancelled event: button disabled with the reason shown
  - Otherwise: "Register"

### 4.4 Event registration rules (server-side)
Registration is **rejected with a clear error message** if any of these are true:
- User is not logged in
- Event does not exist or is not `published`
- Current time is past `registration_deadline`
- Approved + pending registrations already equal `capacity`
- User already has an active (non-cancelled, non-rejected) registration for that event

Capacity check and insert must run **inside a single database transaction** (lock the event row with `SELECT ... FOR UPDATE`) so two users cannot take the last slot at the same time.

On success:
- Create a registration with a unique random `ticket_code` (e.g., 10 to 12 uppercase alphanumeric characters).
- Status is `pending` if the event has `requires_approval = 1`, otherwise `approved`.
- Show a success message and redirect to the ticket page.

### 4.5 My Registrations
- List of the user's registrations with event title, date, status badge (pending / approved / waitlisted / rejected / cancelled / attended), and actions.
- Cancel registration (only before the event starts and only if pending or approved), with a confirmation prompt.
- Re-registering after cancelling is allowed if slots and deadline still permit.

### 4.6 Ticket page
- Only for the owner of the registration, and only when status is `approved`.
- Shows event info, attendee name, ticket code, and a QR code that encodes the ticket code.
- Print-friendly layout.

### 4.7 Certificates
- A "Download certificate" button appears only when the registration is checked in (`checked_in_at` is set) and the admin has issued certificates for that event.
- Certificate is a generated PDF using the **organizing org's** name and logo (so an ARMS event produces an ARMS certificate later): attendee full name, event title, event date, certificate number, and issue date.
- Only the owner can download their certificate.

### 4.8 Account
- **Register:** full name, student number, email, course & section, password, confirm password.
- **Login:** email (or student number) + password.
- **Logout:** destroys the session and redirects to home with a message.
- **Profile:** view and edit name, course & section. Email and student number are shown but not editable by the student.
- **Change password:** requires current password, new password, and confirmation.

---

## 5. Functional Requirements: Admin Panel (`/admin/`)

The admin panel is a section of the same site at `/admin/`, with its own login page and layout (sidebar navigation).

### 5.1 Admin authentication
- Separate admin login page at `/admin/login.php`. Only `super_admin` and `org_admin` accounts can log in there.
- Admin logout destroys the session.
- The sidebar only shows the sections the logged-in role may use.

### 5.2 Dashboard
Must show real data from the database (super admins see all orgs, with an org filter; org admins see only their own orgs):
- Total users (super admins only), events awaiting approval, total published events, upcoming events count, total registrations, pending registrations count
- Table of the next 5 upcoming events with registered / capacity
- Recent registrations (latest 10)
- Optional: Chart.js chart of registrations per event or per month

### 5.3 Event management (full CRUD)
- List all events (any status) with search, filter by organization, status and category, and pagination.
- Create / edit event: organizing organization (super admins pick from active orgs, defaulting to EXPLICIT; org admins can only pick their own orgs), title, description, category, venue, start date/time, end date/time, registration deadline, capacity, requires approval (yes/no), banner image upload, status (draft / pending review / published / cancelled / completed). Org admins cannot choose Published, except to keep an event that is already published; they submit with Pending review (see Section 13, Event approvals). Completed is only allowed once the event has started.
- Delete event, with a confirmation prompt. If the event has registrations, block hard delete and suggest cancelling instead (or soft delete).
- Validation:
  - Required fields present; title 3 to 150 characters
  - End is after start; deadline is on or before start
  - Capacity is a positive integer and not greater than the venue's `max_capacity`
  - Capacity cannot be reduced below the current number of active registrations
  - Banner: JPG/PNG/WEBP only, checked by real MIME type (not just extension), max 2 MB, saved with a random file name in `uploads/banners/`

### 5.3a Organization management (super admin only, CRUD)
- List, add, edit organizations: acronym (unique, e.g., EXPLICIT, ARMS, GEMS, GEMMA, JPIA, JPMAP), full name, slug (unique, auto-generated from acronym), course/college, description, logo upload (same rules as banners, max 1 MB), active/inactive.
- Deactivating an org hides it and its events from the public site but keeps all records.
- Block deleting an org that has events; suggest deactivating instead.
- EXPLICIT is the seeded default org.
- (Stage 13) Assign and remove org admins for each org.
- Create an org admin account for an officer who has not registered (see Section 13, Creating org admin accounts).

### 5.4 Category and venue management (super admin only, CRUD)
- Add, edit, delete categories (unique name).
- Add, edit, delete venues (name, location, max capacity).
- Block deleting a category or venue that is still used by events, and show an error message.

### 5.5 Registration management
- Per-event registration list: attendee name, student number, course & section, status, registered at, checked in at.
- Filter by status; search by name or student number.
- Actions: approve, reject, mark as cancelled, delete record.
- Approving must respect capacity (cannot approve beyond capacity).
- Export the participant list to **CSV**.

### 5.6 Check-in
- Check-in page per event with:
  - Camera QR scanner (`html5-qrcode`)
  - Manual ticket code input as a fallback
- Server validates that the ticket code exists, belongs to **this** event, and is `approved`, and that it is not already checked in.
- On success, set `checked_in_at` and show the attendee's name in a green success message. Show clear red errors for invalid, wrong-event, unapproved, or already-used tickets.
- Live counter: checked in / approved.

### 5.7 Certificate issuance
- Button on a completed event to "Issue certificates": creates a `certificates` row (unique certificate number) for every checked-in registration that does not already have one.
- Admin can view the list of issued certificates and download any of them.

### 5.8 User management (super admin only)
- List users with search (name, email, student number), filter by role, and pagination.
- View a user's details and registration history.
- Edit user details, change role (student / org admin / super admin), activate / deactivate account.
- Reset a user's password to a temporary password shown once on screen (no email).
- Delete user, with confirmation (blocked for your own account).
- Deactivated users cannot log in and see a clear message.

### 5.9 Announcements (optional, if time allows)
- Admin CRUD for short announcements shown on the home page.

---

## 6. Database Design

Database name: `explicit_events_hub` (on hosting, use whatever name the host assigns; set it in config).

All tables use `InnoDB`, `utf8mb4`, and foreign keys.

| Table | Purpose |
|---|---|
| `organizations` | Student orgs that can host events (EXPLICIT at launch; ARMS, GEMS, GEMMA, JPIA, JPMAP and others later) |
| `users` | Stores student and admin accounts and their login credentials |
| `org_admins` | Links org admin users to the organizations they may manage |
| `categories` | Groups events by type (Seminar, Workshop, Sportsfest, Outreach, etc.) |
| `venues` | Rooms/halls where events are held, with their maximum capacity |
| `events` | The events published by an organization |
| `registrations` | Links users to events: registration status, ticket code, and check-in time |
| `certificates` | E-certificates issued to attendees who checked in |
| `announcements` (optional) | Short notices shown on the home page |

### 6.1 Columns

**organizations**
- `id` INT PK AUTO_INCREMENT
- `acronym` VARCHAR(20) UNIQUE NOT NULL (e.g., `EXPLICIT`)
- `full_name` VARCHAR(150) NOT NULL (the group fills in the official name)
- `slug` VARCHAR(50) UNIQUE NOT NULL (e.g., `explicit`)
- `course_college` VARCHAR(100) NULL (e.g., `BSIT`)
- `description` TEXT NULL
- `logo_path` VARCHAR(255) NULL
- `is_active` TINYINT(1) NOT NULL DEFAULT 1
- `created_at`, `updated_at`

**org_admins**
- `user_id` INT FK -> users.id (ON DELETE CASCADE)
- `organization_id` INT FK -> organizations.id (ON DELETE CASCADE)
- `assigned_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- PRIMARY KEY (`user_id`, `organization_id`)

**users**
- `id` INT PK AUTO_INCREMENT
- `student_no` VARCHAR(20) UNIQUE NOT NULL
- `full_name` VARCHAR(100) NOT NULL
- `email` VARCHAR(150) UNIQUE NOT NULL
- `course_section` VARCHAR(50) NOT NULL
- `password_hash` VARCHAR(255) NOT NULL
- `role` ENUM('student','org_admin','super_admin') NOT NULL DEFAULT 'student'
- `is_active` TINYINT(1) NOT NULL DEFAULT 1
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

**categories**
- `id` INT PK, `name` VARCHAR(50) UNIQUE NOT NULL, `created_at`

**venues**
- `id` INT PK, `name` VARCHAR(100) NOT NULL, `location` VARCHAR(150), `max_capacity` INT NOT NULL, `created_at`

**events**
- `id` INT PK
- `organization_id` INT NOT NULL FK -> organizations.id (ON DELETE RESTRICT)
- `title` VARCHAR(150) NOT NULL
- `description` TEXT NOT NULL
- `category_id` INT FK -> categories.id (ON DELETE RESTRICT)
- `venue_id` INT FK -> venues.id (ON DELETE RESTRICT)
- `start_at` DATETIME NOT NULL, `end_at` DATETIME NOT NULL
- `registration_deadline` DATETIME NOT NULL
- `capacity` INT NOT NULL
- `requires_approval` TINYINT(1) NOT NULL DEFAULT 0
- `banner_path` VARCHAR(255) NULL
- `status` ENUM('draft','pending_review','published','cancelled','completed') NOT NULL DEFAULT 'draft'
- `review_note` VARCHAR(500) NULL (why a super admin returned the event to draft; cleared on approval)
- `created_by` INT FK -> users.id (ON DELETE SET NULL, nullable)
- `created_at`, `updated_at`

**registrations**
- `id` INT PK
- `event_id` INT FK -> events.id (ON DELETE RESTRICT)
- `user_id` INT FK -> users.id (ON DELETE CASCADE)
- `status` ENUM('pending','approved','rejected','cancelled','waitlisted') NOT NULL
- `ticket_code` VARCHAR(12) UNIQUE NOT NULL
- `registered_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `checked_in_at` DATETIME NULL
- `UNIQUE (event_id, user_id)` (a cancelled registration is reactivated rather than duplicated)

**certificates**
- `id` INT PK
- `registration_id` INT UNIQUE FK -> registrations.id (ON DELETE CASCADE)
- `certificate_no` VARCHAR(30) UNIQUE NOT NULL (org acronym prefix, e.g., `EXPLICIT-2026-000123`)
- `issued_at` DATETIME DEFAULT CURRENT_TIMESTAMP

**announcements**
- `id`, `organization_id` FK -> organizations.id (nullable: NULL means site-wide), `title`, `body`, `is_visible`, `created_by` FK -> users.id, `created_at`, `updated_at`

### 6.2 Relationships (for the ERD)
- users 1 : N registrations
- events 1 : N registrations
- categories 1 : N events
- venues 1 : N events
- organizations 1 : N events
- users M : N organizations through org_admins (org admins and the orgs they manage)
- organizations 1 : N announcements (an announcement with no organization is site-wide)
- users (admin) 1 : N events (created_by)
- registrations 1 : 0..1 certificates

### 6.3 Deliverable files
- `database/schema.sql`: CREATE TABLE statements
- `database/seed.sql`: demo data (see Section 8)
- `docs/erd.md`: ERD in Mermaid `erDiagram` syntax (can be rendered and screenshotted for documentation)

---

## 7. Non-Functional Requirements

### 7.1 Security (maps to the activity's checklist)
- **SQL injection:** every query uses PDO prepared statements with bound parameters. No string-concatenated SQL with user input. `PDO::ATTR_EMULATE_PREPARES = false`.
- **Passwords:** `password_hash()` (PASSWORD_DEFAULT) and `password_verify()`. Minimum 8 characters, with at least one letter and one number.
- **Output escaping:** all user-supplied data printed in HTML goes through an `e()` helper wrapping `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`.
- **CSRF:** every POST form includes a per-session CSRF token that is verified on submit. All state-changing actions (create, update, delete, approve, cancel, check-in) are POST only, never GET.
- **Sessions:** `session_regenerate_id(true)` on login; cookies `HttpOnly`, `SameSite=Lax`, and `Secure` when on HTTPS; idle timeout (e.g., 30 minutes); full destroy on logout.
- **Access control:** reusable `require_login()`, `require_admin()` (super or org admin) and `require_super_admin()` guards at the top of every protected page; ownership checks on every ID-based request; org scoping for org admins through a single helper (Section 3).
- **Login protection:** generic error message ("Invalid email or password"); simple rate limit (e.g., lock out for 5 minutes after 5 failed attempts per session/IP).
- **Uploads:** MIME check with `finfo`, size limit, random file names, `uploads/` folder has an `.htaccess` that blocks PHP execution.
- **Config:** DB credentials live in `config/config.php` (not committed with real values; provide `config/config.example.php`). `config/` and `includes/` deny direct web access via `.htaccess`. `display_errors` off in production; errors logged instead.
- **Error pages:** friendly 403 and 404 pages.

### 7.2 Validation and messages
- Validate on both client side (HTML5 attributes for convenience) **and** server side (the real check).
- Forms keep previously entered values on validation errors (except passwords).
- Show field-level error messages and a flash message system (success / error / info) that survives redirects (Post/Redirect/Get pattern).
- Handle unexpected actions gracefully: missing or invalid IDs, tampered form values, direct URL access to restricted pages, double submissions.

### 7.3 UI / Design
- Consistent layout, colors, and typography across all pages via shared header/footer/sidebar partials and a CSS variable design system.
- Fully responsive: usable at 360px (phone), 768px (tablet), and 1280px+ (desktop). Mobile nav collapses into a menu toggle. Admin tables scroll horizontally or collapse into cards on small screens.
- Clear status badges with consistent colors (pending, approved, rejected, cancelled, attended).
- Accessible basics: labels on all inputs, alt text on images, sufficient color contrast, visible focus states.
- Empty states (e.g., "No events yet") and loading/disabled states on buttons.
- No placeholder "lorem ipsum" in the final build. Use realistic but fictional content.

### 7.4 Code quality
- Folder structure as in Section 7.5. No business logic mixed into HTML templates beyond simple loops/echoes.
- Reusable helpers: `db()`, `e()`, `redirect()`, `flash()`, `csrf_field()`, `verify_csrf()`, `require_login()`, `require_admin()`, `require_super_admin()`, `admin_org_ids()`, `can_manage_event()`, `old()`.
- Comments only where logic is not obvious. Consistent naming.
- No PHP warnings or notices on any page.

### 7.5 Suggested folder structure
```
htdocs/
  index.php
  events.php
  event.php
  login.php  register.php  logout.php
  my-registrations.php  ticket.php  certificate.php
  profile.php  change-password.php
  about.php  organizations.php  org.php
  admin/
    login.php  logout.php  index.php (dashboard)
    events/       (index, create, edit, delete)
    organizations/  categories/   venues/   users/
    registrations.php  checkin.php  certificates.php  export.php
  actions/        (POST handlers, if separated from pages)
  includes/       (bootstrap.php, db.php, auth.php, helpers.php, csrf.php, header.php, footer.php, admin_header.php ...)  + .htaccess deny
  config/         (config.php, config.example.php)  + .htaccess deny
  assets/
    css/  js/  img/
    vendor/       (qrcode.js, html5-qrcode, chart.js)
  lib/fpdf/       + .htaccess deny
  uploads/banners/  uploads/logos/  + .htaccess (no PHP execution)
database/
  schema.sql  seed.sql
docs/
  erd.md  setup.md  documentation-outline.md
README.md
```

---

## 8. Demo Data and Accounts

The seed file must create fictional data only (no real names, student numbers, or emails):
- Organizations: **EXPLICIT** (active, default) plus **ARMS** seeded as **inactive** so the multi-org feature can be demonstrated by switching it on. The group should replace the `full_name` and `description` placeholders with the official org details
- 2 super admin accounts, 1 org admin account assigned to ARMS (used in Stage 13), 3 to 5 student accounts with a mix of courses
- 5 categories, 4 venues
- At least 8 events across statuses: several upcoming published (one nearly full, one past deadline, one requiring approval), one draft, one cancelled, two completed with check-ins and issued certificates
- Registrations in every status so every screen has something to show

Demo credentials (document these in the README and the final documentation):

| Role | Email | Password |
|---|---|---|
| Super Admin | `admin@explicit.test` | `Admin@12345` |
| Org Admin (ARMS, Stage 13) | `arms.admin@explicit.test` | `OrgAdmin@12345` |
| Student | `student1@explicit.test` | `Student@12345` |
| Student | `student2@explicit.test` | `Student@12345` |

(Passwords must be stored as `password_hash` output in `seed.sql`, never as plain text.)

---

## 9. Build Stages

Each stage lists what to build and the **acceptance criteria** to check before moving on.

### Stage 1: Project setup and database
- Create the folder structure, `.htaccess` protections, `config.example.php`, `bootstrap.php` (session start with secure settings, config load, autoload helpers), PDO connection helper.
- Write `schema.sql` and `seed.sql`. Write `docs/erd.md` (Mermaid).
- Helper functions: `e()`, `redirect()`, `flash()`, CSRF helpers, `old()`.
- **Done when:** importing both SQL files in phpMyAdmin works without errors; a test page connects to the DB; direct access to `/config/` and `/includes/` returns 403.

### Stage 2: Layout and design system
- Base CSS (variables, typography, buttons, forms, cards, tables, badges, alerts, responsive nav), public header/footer, admin layout with sidebar, 403/404 pages.
- Static versions of Home and About using the layout.
- **Done when:** layout is consistent and responsive at 360px, 768px and 1280px; nav works on mobile.

### Stage 3: Authentication
- Student register, login, logout, profile, change password. Admin login/logout. Guards `require_login()` / `require_admin()`. Login rate limiting. Deactivated account handling.
- **Done when:** registration validates all fields and rejects duplicates; passwords are hashed in the DB; logging out kills the session; a student visiting `/admin/` is blocked; a logged-out user visiting `my-registrations.php` is redirected to login.

### Stage 4: Admin: organizations, categories, venues, events CRUD
- Super admin CRUD for organizations (5.3a, without org admin assignment), categories and venues, then events with organization selection, banner upload and all validation rules from 5.3.
- **Done when:** admin can add, list, edit, delete each record; invalid inputs show errors; deleting an in-use org/category/venue is blocked; bad uploads are rejected; every event is saved with an `organization_id`.

### Stage 5: Public events browsing
- Home page upcoming events from DB, events list with search/filter/pagination, event details with correct register-button states, organizations page and org profile page.
- **Done when:** only published events from active orgs appear; search and filters work together; slots-left numbers are correct; the org filter and Organizations nav link appear only when 2+ orgs are active.

### Stage 6: Registration flow
- Register for event (transaction + all rules in 4.4), My Registrations, cancel, ticket page with QR code.
- **Done when:** full, past-deadline, duplicate, and unpublished cases are all rejected with messages; approval-required events start as pending; a student cannot open another student's ticket by changing the ID in the URL.

### Stage 7: Admin: registrations, check-in, export
- Per-event registration management (approve/reject/cancel/delete, capacity-aware), CSV export, check-in page with QR scanner and manual input.
- **Done when:** approving beyond capacity is blocked; scanning a valid ticket checks in once; reusing, wrong-event, and unapproved tickets show errors; CSV opens correctly in Excel.

### Stage 8: Certificates
- Issue certificates for checked-in attendees, FPDF certificate generation, student download, admin list.
- **Done when:** only checked-in attendees receive certificates; certificate numbers are unique; students can only download their own.

### Stage 9: Admin dashboard and user management
- Dashboard stats from 5.2, user management from 5.8. Optional announcements.
- **Done when:** dashboard numbers match the database; admin can manage users; admin cannot delete/demote themselves; deactivated users cannot log in.

### Stage 10: Hardening and polish
- Review every query for prepared statements, every output for `e()`, every form for CSRF, every protected page for guards and ownership checks.
- Empty states, flash messages everywhere, double-submit protection, final responsive pass, remove debug output.
- **Done when:** the full checklist in Section 10 passes on localhost.

### Stage 11: Deployment preparation
- `docs/setup.md`: step-by-step for localhost (XAMPP) and for InfinityFree (create DB, import SQL via phpMyAdmin, edit `config.php`, upload via FTP/File Manager into `htdocs/`).
- Base URL handling verified for a live domain.
- Export a clean final `database/explicit_events_hub.sql`.
- **Done when:** a fresh setup following `setup.md` works; the group can deploy and re-run the Section 10 checklist on the live URL.

### Stage 12: Documentation outline
- `docs/documentation-outline.md` following Section 11, with placeholders for screenshots and the live URL.

### Stage 13: Multi-organization extension (after the core site is deployed and stable)
- Org admin assignment UI in organization management (assign/remove users as org admins of an org; assigning sets the user's role to `org_admin`).
- Org-scoped admin panel for `org_admin` users: dashboard, events, registrations, check-in and certificates filtered to their orgs; super-admin-only sections hidden and blocked.
- Activate ARMS from the seed and verify the public site switches to multi-org mode (org badges, org filter, Organizations page).
- **Done when:** the ARMS org admin can create and manage only ARMS events; changing an event or registration ID in the URL to an EXPLICIT record returns 403; the ARMS admin cannot open organizations, categories, venues or users pages; ARMS event certificates show ARMS branding and the `ARMS-` number prefix.

---

## 10. Compliance Checklist (from the activity brief)

Run this on localhost after Stage 10 and again on the live URL after deployment.

**General**
- [ ] Homepage loads properly
- [ ] Navigation links work
- [ ] Pages display the correct information
- [ ] Images, CSS, JavaScript and other resources load correctly
- [ ] Responsive on desktop and mobile

**Forms and PHP processing**
- [ ] Forms accept valid information
- [ ] Forms reject invalid or incomplete information
- [ ] PHP processes submissions correctly
- [ ] Success and error messages work properly
- [ ] Invalid inputs and unexpected actions are handled (bad IDs, tampered values, direct URL access)

**Database and CRUD**
- [ ] MySQL database properly connected
- [ ] Data is saved to the database
- [ ] Data can be retrieved and displayed
- [ ] Data can be edited and deleted where applicable
- [ ] Database operations work on the hosting server

**Authentication and access**
- [ ] User registration works
- [ ] User login works
- [ ] User logout works
- [ ] Passwords are hashed
- [ ] Restricted pages have server-side access controls
- [ ] Users cannot access other users' private data
- [ ] Users can perform the main activities (browse, register, view ticket, cancel, download certificate)

**Admin panel**
- [ ] Admin login works
- [ ] Admin dashboard displays relevant information
- [ ] Admin can manage organizations, events, categories, venues, registrations, users
- [ ] Admin can perform check-in and certificate issuance
- [ ] Unauthorized users cannot access the admin panel
- [ ] Admin logout works

**Security**
- [ ] All SQL uses prepared statements
- [ ] User inputs are validated and outputs escaped
- [ ] CSRF tokens on all forms
- [ ] Database credentials configured securely (not exposed, not hard-coded in public files)

**Deployment**
- [ ] Website accessible through its online URL
- [ ] Works outside localhost
- [ ] Main functions work on the deployed version

---

## 11. Submission Deliverables (documentation outline)

1. **Project information:** website name, purpose, target users, problem addressed
2. **Features:** main features, user functions, administrator functions
3. **Screenshots:** homepage, events list, event details, login and registration, My Registrations and ticket, certificate, admin dashboard, event management, registration management, check-in, user management
4. **Database:** database name, list of tables with a brief purpose for each (Section 6), ERD image
5. **Live website link**
6. **Source code:** complete project files, SQL export, setup instructions (`docs/setup.md`)
7. **Demo accounts:** usernames and passwords from Section 8 (fictional only)

### Presentation flow (for the demo)
1. Introduce the site and the problem it solves
2. Student flow: register account, browse, register for an event, show QR ticket
3. Admin flow: dashboard, create an event, approve a registration, check in by scanning the ticket, issue a certificate
4. Student downloads the certificate
5. Show the records changing in phpMyAdmin
6. Show access control (student blocked from `/admin/`, invalid inputs rejected)
7. Show it running on the live URL

---

## 12. Out of Scope

- Real online payments
- Email or SMS notifications
- Social login (Google, Facebook)
- Separate subdomains, themes or databases per organization (all orgs share one site and one database)
- Org membership rosters and dues (any PUP student can register for any open event)
- Native mobile app

---

## 13. Additions After the Build Plan

Added after Stage 13, with the project owner's approval. They follow the same rules as the rest of this file (prepared statements, `e()`, CSRF, guards, org scoping).

- **Announcements (Section 5.9) are built.** Admins post, edit, hide and delete them at `/admin/announcements/`. Each one belongs to an organization, or to none (site-wide, super admins only). Org admins manage only their own organizations' announcements. The home page shows the 3 newest visible ones; an org's profile page shows its own.
- **Dashboard chart (Section 5.2) is built** as plain HTML and CSS instead of Chart.js, so no library or CDN is added: registrations per month for the last 6 months, scoped like the other dashboard numbers, with a table view.
- **Waitlist.** When an event is full (and still published, before its deadline and start), a logged-in student can join its waitlist (`registrations.status = 'waitlisted'`). A waitlisted registration does not take a slot and has no usable ticket. When a slot opens (a student cancels, an admin rejects, cancels or deletes a registration, or the capacity is raised), the earliest waitlisted registration becomes `pending` or `approved` (as in Section 4.4) inside the same transaction that locks the event row. Students see their place in line and can leave the waitlist. A plain "Register" click on a full event is still refused (Section 4.4), with a hint to join the waitlist.
- **Add to calendar.** `event-calendar.php?id=` returns the event as an `.ics` file with a 1 hour reminder, linked from the event page and the ticket. No email or cron is involved.
- **Login lockout per account.** On top of the per-session limit, failed logins are counted in `login_throttle` per account (or per typed identifier when no account matches), so clearing cookies does not reset it. 5 failures lock for 5 minutes. A super admin's password reset clears the lock. Both login pages tell users to ask a site administrator when they forget their password.
- **Event approvals (super admins only).** Org admins submit an event by saving it as Pending review (`events.status = 'pending_review'`). They cannot publish on their own, but can keep Published on an event that is already published. On Admin > Event approvals, a super admin either approves (publishes) the event or returns it to draft with a required note of up to 500 characters (`events.review_note`) saying what to change. The org admin sees the note on the Events list and the edit form. Approving clears it.
- **My organization (org admins).** `/admin/my-organization.php` lets an org admin edit their own organization's public profile: full name, course or college, description and logo (same rules as Section 5.3a). The acronym, which sets the profile address and certificate numbers, and the Active setting stay with super admins. An org admin of several organizations picks one; any other organization gets 403. Super admins are sent to Organizations instead.
- **Creating org admin accounts (super admins).** On an organization's page, "Create an org admin account" opens `/admin/organizations/new-admin.php?org=ID`. It takes the same fields and checks as registration (full name, email, student number, course and section), creates the account with role `org_admin`, and assigns it to that organization in one transaction. The password is a temporary one shown once on the user's page, the same way as a password reset (Section 5.8, no email). The officer changes it under Profile. An email or student number that already has an account is refused with a hint to assign that account instead. Only org admins can be created here; super admins are still only seeded or promoted.
