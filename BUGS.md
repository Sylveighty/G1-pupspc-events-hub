# Bug report: PUPSPC Events Hub

Tested on 11 December 2026 with Playwright (Firefox) on both sites:

- **Local:** XAMPP, PHP 8.2.12, MariaDB 10.4.32, a fresh import of `database/explicit_events_hub.sql`.
- **Live:** <https://spcevents.fwh.is> (InfinityFree).

Every test was run with the same steps on both sites. Anything created on live was named `TEST-...` and deleted afterwards. No real records were edited.

**Where** says where the bug shows: **Local**, **Live** or **Both**. Code fixes are made locally and reach live only after the steps in [What to do on the live site](#what-to-do-on-the-live-site).

## Summary

| # | Bug | Where | Status |
|---|-----|-------|--------|
| 1 | No place in the admin panel to review and approve events | Both | Fixed (needs migration on live) |
| 2 | Org admins could not approve their own org's events | Both | Fixed (same change as #1) |
| 3 | Published ARMS event not on the public site | Both (reproduced locally) | Fixed: admin now warns |
| 4 | "Need admin approval" option was easy to misread | Both | Fixed |
| 5 | Updated CSS/JS not picked up by returning visitors after a deploy | Both | Fixed |
| 6 | No anti-framing (clickjacking) headers | Both | Fixed |
| 7 | An event could be marked Completed before it started, which hid it from the public lists | Both (seen in live data) | Fixed (one live event needs its status corrected) |
| 8 | Old local database was missing tables and columns added later | Local | Fixed (upgrade script) |

---

## 1. No place to review and approve events

**What happened:** an event marked "Needs Admin Approval" did not show up anywhere for an admin to approve.

**Cause:** the app had no event approval workflow. The "Need admin approval" option on the event form only means each **student registration** starts as Pending. Those registrations are approved under Admin > Registrations, which works. There was no status for "event waiting for approval" and no page listing such events.

**Fix:**
- New event status **Pending review** (`pending_review`). Pending events are hidden from the public site and refuse registrations.
- New page **Admin > Event approvals** (`admin/events/approvals.php`). It lists pending events with **Approve and publish** and **Return to draft**. The sidebar link shows how many are waiting.
- The dashboard has an "Events awaiting approval" counter and a button that opens the queue.
- The event form's Status hint explains Pending review. The create/edit success message says the event is waiting for approval.
- Actions are POST only, with CSRF, prepared statements and a server-side org check. The update also re-checks `status = 'pending_review'`, so two admins acting at once cannot both succeed.

**Files:** `admin/events/approvals.php` (new), `includes/admin_tools.php`, `includes/validation.php`, `includes/events.php`, `includes/admin_header.php`, `admin/index.php`, `admin/events/index.php`, `admin/events/create.php`, `admin/events/edit.php`, `includes/admin/event_fields.php`, `assets/css/style.css`, `database/schema.sql`, `database/explicit_events_hub.sql`, **`database/migrations/2026-12-11_event_pending_review.sql` (new)**.

**Re-tested locally:**
- Super admin and ARMS admin each submit a Pending review event: neither shows publicly (`event.php` returns 404).
- The ARMS admin sees only the ARMS event in the queue and approves it, and it appears publicly.
- The super admin sees all pending events and returns one to draft.
- Approving an event that is no longer pending is refused.

## 2. Org admins could not approve their own org's events

**What happened:** only the super admin seemed able to approve. Intended: org admins approve their own org's events; super admins approve any org's.

**Cause:** same as #1; the workflow did not exist.

**Fix:** the Event approvals queue and actions are scoped through `admin_event_scope()` and `can_manage_org()`, the same helpers every other admin page uses. Org admins see and act on their own organizations' events only; super admins see all.

**Re-tested locally:** the ARMS admin posting an approval for an EXPLICIT event gets **403**, and the event is unchanged.

**Files:** same as #1.

## 3. Published ARMS event does not show on the public site

**What happened:** an ARMS event with status Published showed in the super admin panel but not on the public site. The suspected cause was a public query that only returns EXPLICIT events.

**Cause:** the public query has no EXPLICIT filter. It shows published events from **all active** organizations (`o.is_active = 1` in `includes/events.php`). The seed data imports ARMS as **inactive**, and events of an inactive org are hidden on purpose (REQUIREMENTS.md Section 8). Nothing in the admin panel said so: the event list showed "Published" and the create message said "created".

- Reproduced locally: the ARMS admin publishes an event, gets "created", and students cannot see it. After a super admin activates ARMS, it appears.
- On live, ARMS is currently active and all three published ARMS events do show publicly. Groupmates most likely saw this while ARMS was still inactive.
- "Section BSENT" is not an event field. The closest field is the organization's Course or college, and it has no effect on visibility. I tested with it set to BSENT.

**Fix:** the hiding rule is unchanged, since it is by design, but it is now visible to admins:
- The admin Events list shows a **"Hidden: org inactive"** badge on such events.
- The event form warns under the organization picker when an inactive org is listed.
- Saving a published event for an inactive org adds a note to the success message saying it is hidden until the org is activated.
- Approving a pending event of an inactive org says the same.

**Files:** `admin/events/index.php`, `includes/admin/event_fields.php`, `includes/validation.php` (`event_saved_note()`), `admin/events/create.php`, `admin/events/edit.php`, `includes/admin_tools.php`.

## 4. "Need admin approval" was easy to misread

**What happened:** the registration option's wording made groupmates think it approved the event itself, which led to reports #1 and #2.

**Fix:** the field is now **Student registrations**, the option is **Each registration needs officer approval**, and a hint points to Status > Pending review for approving the event itself. The admin Events list now shows a pending-registrations count and a **Registrations** button on each event.

**Files:** `includes/admin/event_fields.php`, `admin/events/index.php`.

## 5. Updated CSS/JS not picked up after a deploy

**What happened:** after `style.css` changed, Firefox kept using its cached copy and the new styles did not apply until a hard refresh. Returning visitors on live would see the same after every upload.

**Cause:** the stylesheet and script were linked without a version, and the server sends no cache headers, so browsers cache them heuristically.

**Fix:** a new `asset_url()` helper adds `?v=<file modification time>`. Uploading a changed file changes the URL, so browsers fetch the new one.

**Files:** `includes/helpers.php`, `includes/header.php`, `includes/admin_header.php`, `admin/login.php`.

## 6. No anti-framing headers

**What happened:** pages were sent without `X-Frame-Options` or `X-Content-Type-Options` on both sites, so another site could load the admin panel in a frame (clickjacking).

**Fix:** `bootstrap.php` sends `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff` and `Referrer-Policy: strict-origin-when-cross-origin`. They are sent from PHP rather than `.htaccess`, so they work on InfinityFree whether or not `mod_headers` is enabled.

**Files:** `includes/bootstrap.php`.

## 7. Event marked Completed before it started

**What happened (live data):** "Intro to Web Development with PHP and MySQL" is **Completed** but dated **19 December 2026**, which is still in the future. Upcoming lists show only published events, and past lists show completed events only after their start date, so this event appears in neither. Certificates can also be issued for it before it has happened.

**Cause:** the event form lets any event be set to Completed, whatever its date.

**Fix:** the event form refuses Completed until the event's start time has passed ("An event can only be marked Completed once it has started"). The Status hint says so. Events that have already started can still be marked Completed and issue certificates.

**Files:** `includes/validation.php`, `includes/admin/event_fields.php`.

**Re-tested locally:** setting an upcoming event to Completed is refused with the message above. Re-saving a past completed event still works.

**Live data:** the event above still needs fixing by hand. Until it is set back to Published, or its date is corrected, the new rule will refuse to save any edit to it.

## 8. Old local database missing later changes (local only)

**What happened:** the `explicit_events_hub` database in XAMPP (`C:\xampp2`) was imported before account lockout, announcements by organization and the waitlist were added. It had no `login_throttle` table, an older `announcements` table, and no `waitlisted` registration status. A failed login, posting an announcement or joining a waitlist would end in a database error.

**Fix:** new script `database/migrations/2026-12-11_upgrade_old_local_db.sql` adds what was missing without changing or removing any rows. I ran it, then the pending-review migration, on that database. Its schema now matches `schema.sql`, and its data is unchanged (8 users, 9 events, 23 registrations). Groupmates with an old local copy should run the same two files. Live already had these changes and needs only the pending-review migration.

**Files:** `database/migrations/2026-12-11_upgrade_old_local_db.sql` (new).

---

## Tested and working on both sites

No differences between local and live in any of these:

- **Every page, for every role** (guest, student, ARMS org admin, super admin): about 70 pages per role crawled through every link. No PHP warnings or errors, no 4xx/5xx responses, no console errors, no failed requests.
- **Access control:**
  - Guests are sent to the right login page.
  - Students are kept out of the admin panel and get 403 on other students' tickets and certificates.
  - The ARMS admin gets 403 on every super-admin page and every EXPLICIT record (event, registrations, check-in, certificates, CSV export, announcements).
  - Destructive POSTs with a valid CSRF token were also tried locally (delete event, category, venue, org, user; reset password; assign org admin; approve/cancel registration; check in; issue certificates). All got 403, and the database was unchanged.
  - Missing CSRF tokens get 403.
- **Full CRUD:** categories, venues, organizations, events, announcements and users: create, edit, delete. Delete is refused while records are in use, and an event with registrations cannot be deleted.
- **Student flow:** register account, register for an approval-required event, duplicate registration refused, admin approves, ticket with QR code, check-in (a reused ticket is refused), CSV export, mark completed, issue certificate, PDF download, admin password reset.
- **Waitlist (local):** a full event offers the waitlist, and a cancellation promotes the first person in line.
- **Validation:** every form refuses empty input, over-long input (5,000 characters, with HTML limits removed so the server is tested) and HTML/script input, with field-level messages. Text containing HTML is shown escaped everywhere; no script ran.
- **Sessions:**
  - The session ID changes on login.
  - The cookie is HttpOnly and SameSite=Lax, plus Secure on live.
  - Admin pages send `Cache-Control: no-store`.
  - Logout works only by POST, and an old session ID is rejected after logout.
  - Lockout starts after 5 failed logins, survives clearing cookies, and refuses even the right password while locked.
- **Layout:** no horizontal overflow at 375 px or 1280 px on any page tested. The mobile menus open on both the public site and the admin panel.

**Not bugs** (found while testing, caused by the host or the test tools):

- InfinityFree answers the first request from a new browser with a JavaScript cookie check page. It returns status 200 and has no `<!DOCTYPE>`, which Firefox reports as "Quirks Mode". With the cookie set, live behaves like local.
- The `NS_BINDING_ABORTED` font requests in the logs are requests cancelled by navigating away.

## What to do on the live site

1. **Run the migration first.** In phpMyAdmin, select the live database, open the **SQL** tab, paste `database/migrations/2026-12-11_event_pending_review.sql` and click **Go**. It only adds the new status value; no data changes. Without it, saving an event as Pending review fails on live.
2. **Upload these files** from `htdocs/` to the same paths on the server:
   - `admin/events/approvals.php` (new)
   - `admin/events/create.php`, `admin/events/edit.php`, `admin/events/index.php`
   - `admin/index.php`, `admin/login.php`
   - `assets/css/style.css`
   - `includes/admin/event_fields.php`, `includes/admin_header.php`, `includes/admin_tools.php`, `includes/bootstrap.php`, `includes/events.php`, `includes/header.php`, `includes/helpers.php`, `includes/validation.php`

   Do **not** upload `config/config.php` from another computer. Live has its own.
3. **Check:** log in as `arms.admin@explicit.test`. "Event approvals" should be in the sidebar, and the Status dropdown on Create event should include "Pending review".
4. **Fix the live data for bug #7:** edit "Intro to Web Development with PHP and MySQL" and set it back to Published, or correct its date.
