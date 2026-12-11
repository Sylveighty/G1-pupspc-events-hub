# Bug report: PUPSPC Events Hub

Tested on 11 December 2026 with Playwright (Firefox) on both sites:

- **Local:** XAMPP, PHP 8.2.12, MariaDB 10.4.32, a fresh import of `database/explicit_events_hub.sql`.
- **Live:** <https://spcevents.fwh.is> (InfinityFree).

Every test was run with the same steps on both sites. Anything created on live was named `TEST-...` and deleted afterwards. The only real record changed was the event in bug #7, with the owner's approval.

**Where** says where the bug shows: **Local**, **Live** or **Both**. All fixes were deployed to live on 11 December 2026 and re-tested there; see [Deployment and live verification](#deployment-and-live-verification).

## Summary

| # | Bug | Where | Status |
|---|-----|-------|--------|
| 1 | No place in the admin panel to review and approve events | Both | Fixed, verified on live |
| 2 | Org admins could not approve their own org's events | Both | Fixed, verified on live |
| 3 | Published ARMS event not on the public site | Both (reproduced locally) | Fixed (admin now warns), verified on live |
| 4 | "Need admin approval" option was easy to misread | Both | Fixed, verified on live |
| 5 | Updated CSS/JS not picked up by returning visitors after a deploy | Both | Fixed, verified on live |
| 6 | No anti-framing (clickjacking) headers | Both | Fixed, verified on live |
| 7 | An event could be marked Completed before it started, which hid it from the public lists | Both (seen in live data) | Fixed, verified on live; live event corrected |
| 8 | Old local database was missing tables and columns added later | Local | Fixed (upgrade script) |
| 9 | Offline tickets could load without their stylesheet | Live (found there; affects both) | Fixed (#7), verified on live |
| 10 | Registration actions removed the Export CSV, Check-in and Certificates buttons | Both | Fixed (#9), verified on live |
| 11 | Dark mode could not be turned off | Both | Fixed (#10), verified on live; switch moved to the footer in round 2 |
| 12 | Someone moved up from the waitlist still showed as Waitlisted after an admin action | Both | Fixed in round 2, verified locally |
| 13 | After deleting a registration, the "Showing 1 to N of N" line kept the old total | Both | Fixed in round 2, verified locally |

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

**Changed later (11 December 2026):** the group decided only super admins approve events, matching the documentation outline (sections 2.3 and 2.4). Event approvals is now super admin only (`require_super_admin()`), and org admins get 403 if they post an approval. Org admins can no longer pick Published on the event form. They submit with Pending review, and can keep Published only on an event that is already published, so editing a live event does not unpublish it.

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

**Live data:** fixed on 11 December 2026. The event was set back to **Published**, with its date and 3 registrations unchanged, and it is back in the public list. Set it to Completed after it ends on 19 December to issue certificates.

## 8. Old local database missing later changes (local only)

**What happened:** the `explicit_events_hub` database in XAMPP (`C:\xampp2`) was imported before account lockout, announcements by organization and the waitlist were added. It had no `login_throttle` table, an older `announcements` table, and no `waitlisted` registration status. A failed login, posting an announcement or joining a waitlist would end in a database error.

**Fix:** new script `database/migrations/2026-12-11_upgrade_old_local_db.sql` adds what was missing without changing or removing any rows. I ran it, then the pending-review migration, on that database. Its schema now matches `schema.sql`, and its data is unchanged (8 users, 9 events, 23 registrations). Groupmates with an old local copy should run the same two files. Live already had these changes and needs only the pending-review migration.

**Files:** `database/migrations/2026-12-11_upgrade_old_local_db.sql` (new).

---

## Round 2: after the UX update

A second full check on 11 December 2026, after the UX update (#6) and the follow-ups #7 to #10. Bugs 9 to 11 were found while checking each change on live and were fixed in their own pull requests. Bugs 12 and 13 were found in this round.

### 9. Offline tickets could load without their stylesheet

**What happened:** the service worker saved a ticket page, but not always the versioned stylesheet it uses (`style.css?v=...`). The browser sometimes served that file from its memory cache, which bypasses the service worker. Offline, the ticket would show unstyled.

**Fix:** offline, an asset that was never saved falls back to any saved copy of the same file. `style.css` is always saved when the service worker installs. **Files:** `htdocs/sw.js`.

### 10. Registration actions removed the page buttons

**What happened:** after approving, rejecting, cancelling or deleting a registration, the Export CSV, Check-in and Certificates buttons disappeared until a reload.

**Cause:** the area that the action's answer replaces also held those buttons, but the answer only carries the counts line.

**Fix:** that area now wraps only the counts line. **Files:** `htdocs/admin/registrations.php`.

### 11. Dark mode could not be turned off

**What happened:** dark mode followed the device setting, with no override.

**Fix:** an Auto / Light / Dark switch, remembered per browser and applied before the page is drawn. It first sat in the header. In round 2 it moved to the footer (and the bottom of the admin sidebar) as a three-option switch, so the top bar stays uncluttered. **Files:** `htdocs/includes/theme_switch.php` (new), `footer.php`, `header.php`, `admin_header.php`, `helpers.php`, `assets/css/style.css`, `assets/js/main.js`.

### 12. Waitlist promotion not shown after an admin action

**What happened:** an event at capacity had one person on the waitlist. An admin cancelled an approved registration. The message said "1 person moved up from the waitlist", but that person's row still showed Waitlisted until the page was reloaded.

**Cause:** since #8, an action's answer updates only the row that was clicked. Cancelling, rejecting or deleting can also promote someone from the waitlist, which changes another row.

**Fix:** `admin_update_registration()` now reports how many people were promoted. When anyone was promoted, or for a delete (bug 13), the answer leaves out the row, so the page redraws itself from a fresh copy. All other actions still take one request.

**Files:** `htdocs/includes/admin_tools.php`, `htdocs/admin/registrations.php`.

**Re-tested:** a cancel with promotion now shows the promoted person as Approved, using two requests. A plain approve still uses one.

### 13. Stale total after deleting a registration

**What happened:** after a delete, the row disappeared but "Showing 1 to 5 of 5 registrations" kept the old total.

**Fix:** a delete now redraws the page (see bug 12). **Re-tested:** it shows "1 to 4 of 4".

### Also changed in round 2 (requested, not bugs)

- **Home page:** removed the line under "Find your next event" that repeated the organization's name ("EXPLICIT BSIT Student Organization · BSIT"). The footer still names the organization. **Files:** `htdocs/index.php`, `assets/css/style.css`.

### Round 2 checks that passed

- **Crawl:** every page as guest, student, ARMS admin and super admin, at 1280 px and 390 px, on both sites.
  - No PHP warnings, no horizontal scrolling and no unexpected error responses.
  - Access control as before: the ARMS admin gets 403 on EXPLICIT records, and guests and students are sent to the right login page.
- **New JSON answers** (local): with a valid CSRF token, the ARMS admin posting to EXPLICIT's registrations, approvals or check-in gets 403 JSON. A post without a token gets 403.
  - The session-status endpoint tells a guest only that they are not signed in.
- **Admin flow** (local):
  - An event made with the form helpers was sent for review and approved from Event approvals in one request.
  - The new event then appeared on the public list.
  - Check-in gave the right banner for a valid, a reused, a wrong-event and an invalid code.
  - The CSV export downloads.
- **Student flow** (local):
  - Register and cancel work.
  - A student's own certificate downloads as PDF; other students' certificates get 403.
- **Saved tickets** (local): a ticket saved for one student is deleted when a different student signs in on that browser, even without logging out.
- **Theme switch** (local): Auto, Light and Dark, in the footer and the admin sidebar, at both widths. The choice persists across reloads and pages.

**Not bugs:** when pages are switched very quickly (as the crawl does), the browser cancels icon and image requests still loading. Firefox logs these as `NS_BINDING_ABORTED`, and because the service worker handles those files, also as "A ServiceWorker intercepted the request and encountered an unexpected error". The page they belonged to is already gone. Normal browsing showed none.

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

## Deployment and live verification

Done on 11 December 2026:

1. Ran `database/migrations/2026-12-11_event_pending_review.sql` on the live database in phpMyAdmin.
2. Merged pull request #5. The new GitHub Actions workflow (`.github/workflows/deploy.yml`) uploaded `htdocs/` to InfinityFree over FTP. It does not upload `config/config.php`, `test-db.php` or user uploads.
3. Re-tested on live with `TEST-` records, all deleted afterwards:
   - Bugs 1 to 7 behave as described above.
   - The ARMS admin cannot approve an EXPLICIT event (403).
   - `test-db.php` is not on the server.
   - A full crawl as guest, student, ARMS admin and super admin found no PHP errors, broken pages or console errors.
4. Set the bug #7 event back to Published.

**From now on:** any change to `htdocs/` merged into `main` is uploaded to live automatically. Database changes are not: run any new file in `database/migrations/` in phpMyAdmin **before** merging the code that needs it.
