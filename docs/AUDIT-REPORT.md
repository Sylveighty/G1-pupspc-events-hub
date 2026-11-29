# Audit Report

- Branch / commit: claude/dreamy-galileo-o5mgmb @ 10c815d (open as PR #2 into main)
- Date: 2026-11-29
- Environment: PHP 8.3.6 CLI, MariaDB 10.11.14, `php -S 127.0.0.1:8080` serving `htdocs/` with `schema.sql` then `seed.sql` imported fresh; curl tests with cookie jars and CSRF tokens: yes; Chromium (Playwright) for label and layout checks: yes; Apache `.htaccess` behavior: no (the PHP built-in server ignores `.htaccess`); fpdf.org: not reachable from the audit environment.

## 1. Verdict

Minor drift. Every functional item in Stages 1 to 13 works and was verified by running it: 124 of 130 checklist items pass, including all database, access-control, authentication, registration, admin and security items. The drift is in packaging and presentation, not behavior. Top 3 risks for the grade: (1) the FPDF font definition files are not the upstream originals but were regenerated from Liberation font metrics, and Courier, Symbol and ZapfDingbats are missing (S-07); (2) the frontend was intentionally stripped for handoff, so the mobile nav toggle required by REQUIREMENTS 7.3 no longer exists and the site has no visual design until the frontend team delivers one (I-02); (3) the `.htaccess` protections for `config/`, `includes/`, `lib/` and `uploads/` have not been tested on Apache, and `test-db.php` must be deleted before deploying (X-05, X-11).

## 2. Scorecard

| Area | PASS | PARTIAL | FAIL | UNVERIFIED | N/A |
|---|---|---|---|---|---|
| Identity & scope | 6 | 0 | 0 | 0 | 0 |
| Stack & hosting | 7 | 0 | 1 | 0 | 0 |
| Database | 21 | 0 | 0 | 0 | 0 |
| Roles & access | 10 | 0 | 0 | 0 | 0 |
| Auth & sessions | 12 | 0 | 0 | 0 | 0 |
| Public & student | 21 | 0 | 0 | 0 | 0 |
| Admin panel | 16 | 0 | 0 | 0 | 0 |
| Security | 11 | 0 | 0 | 1 | 0 |
| Validation | 6 | 0 | 0 | 0 | 0 |
| UI & design | 6 | 1 | 0 | 0 | 0 |
| Deployment | 4 | 0 | 0 | 0 | 1 |
| Docs & process | 4 | 1 | 0 | 0 | 1 |

## 3. Blockers ([BRIEF] items that are FAIL or PARTIAL)

**I-02 (PARTIAL): no mobile nav toggle.**
- What is wrong: REQUIREMENTS 7.3 says "Mobile nav collapses into a menu toggle." When the frontend was stripped for handoff, the toggle button and its script were removed; the nav is now a plain list that wraps. Pages are still usable with no sideways scrolling at 360px and 1280px, and admin tables scroll.
- Evidence: `htdocs/includes/header.php` has no toggle (`grep -c nav-toggle` returns 0); `htdocs/assets/css/style.css:52` `.site-nav ul { display: flex; flex-wrap: wrap; ... }`; `htdocs/assets/css/style.css:122` `.table-wrap { overflow-x: auto; }`. Playwright at 360px and 1280px: no overflow on home, events, event, dashboard, registrations and event form.
- Suggested fix: the frontend team adds a menu toggle (button plus a few lines in `main.js`) as part of the new design, or the toggle from commit 63bac47 is restored.

## 4. Other failures ([SPEC] items that are FAIL or PARTIAL)

**S-07 (FAIL): FPDF font definition files are not the upstream release.**
- What is wrong: `fpdf.php` and `license.txt` are byte-identical to the upstream copy (FPDF 1.9, from the Setasign/FPDF GitHub mirror at commit 051b70e). But the `font/` folder holds 8 JSON files generated during the build from Liberation Sans and Liberation Serif widths, because the original font files could not be downloaded. The upstream set also includes Courier, Symbol and ZapfDingbats, which are absent. Widths match the Adobe values for letters and digits; a few rare symbols (for example ± and µ) differ slightly. The other two libraries are genuine: `qrcode.min.js` and its LICENSE (davidshimjs/qrcodejs at commit 04f46c6), and `html5-qrcode.min.js` 2.3.8 with its LICENSE, are byte-identical to the downloads.
- Evidence: `ls htdocs/lib/fpdf/font` shows only `helvetica*.json` and `times*.json`; `htdocs/lib/fpdf/fpdf.php:110` lists `courier`, `symbol` and `zapfdingbats` as core fonts; README "Third-party code" states the fonts were generated.
- Suggested fix: download the official FPDF 1.9 package from fpdf.org and replace `htdocs/lib/fpdf/font/` with its `font/` folder. Optionally also add its other files, so the bundle matches the release.

**C-04 (PARTIAL): commit split and attribution lines.**
- What is wrong: Stages 7 to 13 are in one commit instead of one per stage. Two older commits already on `main` contain `Co-Authored-By` attribution lines. The Stage 3 to 13 commits contain none.
- Evidence: `git log --oneline` shows `10c815d Stages 7 to 13: ...`; `d2b3df6` and `a1eedf0` contain `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Suggested fix: accept as is and note it in the documentation, or split the branch commit before merging. Rewriting the two commits on `main` would change shared history, so only do it if the whole group agrees.

## 5. Deviations from the plan

1. **Past lists include completed events** (`htdocs/includes/events.php`, `public_event_where()`). REQUIREMENTS 4.2 says the list shows only `published` events. The project owner decided past lists should also show `completed` events, because finished events are marked completed. Upcoming lists still show only published events. Acceptable (owner decision), but REQUIREMENTS 4.2 should be updated to match. Demo: explain why past events appear.
2. **Frontend stripped for handoff.** All pages use plain HTML and one minimal stylesheet; the decorative hero, cards, admin sidebar and mobile toggle were removed (see I-02). `docs/frontend-handoff.md` documents the template contract. Acceptable for handoff, but the final submission needs the designed UI. Demo: the design comes from the frontend team.
3. **Admin nav is a top list, not a sidebar** (`htdocs/includes/admin_header.php`). It still shows only the links the role may use (M-02). Acceptable.
4. **FPDF fonts regenerated** (see S-07). Not acceptable for submission until replaced with the official files.
5. **Removing an org admin's last organization makes the account a student again** (`htdocs/admin/organizations/admins.php:63`). Not in REQUIREMENTS; added so no admin account is left with access to nothing. Acceptable. Demo: explain the rule.
6. **Rejected students can register again** while slots and the deadline allow (`htdocs/includes/events.php`, `register_for_event()`). This follows REQUIREMENTS 4.4 literally, since only pending and approved count as active. Acceptable. Demo: be ready to explain.
7. **Ticket codes avoid 0, O, 1 and I** (`TICKET_CODE_ALPHABET`), so codes typed by hand are not misread. Still 12 uppercase alphanumeric characters. Acceptable.
8. **Extra files beyond the Section 7.5 list:**
   - `includes/` helpers: `auth.php`, `upload.php`, `validation.php`, `events.php`, `event_card.php`, `admin_tools.php`, `certificates.php`, `includes/admin/*.php` partials.
   - `admin/users/reset-password.php`, `admin/organizations/admins.php`, `actions/register-event.php`, `actions/cancel-registration.php`.
   - All of these are equivalent structure and are protected or POST-only where needed.
9. **`docs/frontend-handoff.md`** is an extra doc (see C-03). It explains to the frontend team how templates are wired and what must not change. Acceptable.
10. **Public nav shows an "Admin panel" link** to logged-in admins (`htdocs/includes/header.php`). Small addition. Acceptable.
11. **The login rate limit is per session**, not per IP (`htdocs/includes/auth.php`, `record_login_failure()`). REQUIREMENTS 7.1 allows "per session/IP"; per-IP would need a table not in Section 6. Clearing cookies resets the counter. Demo: be ready to explain.
12. **ARMS is inactive in the seed** (D-18). This matches REQUIREMENTS 8 ("ARMS seeded as inactive"); Stage 13 is shown by activating it in Admin, Organizations.
13. **Blueprint and REQUIREMENTS disagreements** (REQUIREMENTS wins):
    - U-06 says "cancelled-hidden" events return 404, but REQUIREMENTS 4.3 requires a cancelled event's page to show the disabled register button with the reason. Cancelled events of active orgs are viewable and drafts return 404.
    - H-01 asks for "plain PHP/MariaDB" setup, which REQUIREMENTS 11 does not require; the README covers it with `php -S`.
    - U-03 says "only published", which conflicts with deviation 1.

## 6. Unverified items

**X-05: `.htaccess` deny rules.**
- Why: the PHP built-in server ignores `.htaccess`, so the 403 responses could not be observed.
- Static check: `htdocs/config/.htaccess`, `htdocs/includes/.htaccess` and `htdocs/lib/fpdf/.htaccess` contain `Require all denied`. `htdocs/uploads/.htaccess` turns the PHP engine off, denies everything except jpg/png/webp, and denies script extensions.
- How to check manually: on XAMPP or the live host, open `/config/config.php`, `/includes/db.php` and `/lib/fpdf/fpdf.php` (each must show 403). Then copy a file named `x.php` into `uploads/banners/` and open it: it must be denied, not executed.

## 7. Full checklist

| ID | Status | Evidence |
|---|---|---|
| P-01 | PASS | No "EXPLICIT Events Hub" literal in `htdocs/**/*.php` outside `config/`; pages print `APP_NAME` |
| P-02 | PASS | `about.php:12` "Why this site exists" (problem, purpose, officers, data); README first paragraph |
| P-03 | PASS | `grep EXPLICIT htdocs/*.php` finds only 2 comments (`certificates.php:6`, `helpers.php:39`); org comes from `default_org()` |
| P-04 | PASS | index, events, event, org pages call `find_public_events()` / `find_public_event()` (DB queries) |
| P-05 | PASS | grep for `mail(`, PHPMailer, payment SDKs, OAuth, curl: no matches |
| P-06 | PASS | Extra files and behaviors listed under Deviations with reasons |
| S-01 | PASS | No `composer.json`, no `vendor/` |
| S-02 | PASS | No `mysqli_` / `mysql_` calls |
| S-03 | PASS | `includes/db.php:14` `charset=utf8mb4`, `:17` ERRMODE_EXCEPTION, `:19` EMULATE_PREPARES false |
| S-04 | PASS | No `exec`/`shell_exec`/`system`/`proc_open`/`mail` in app code |
| S-05 | PASS | `localhost` only in config comments and DB_HOST default and a JS help string; links use `url()` |
| S-06 | PASS | `assets/vendor/qrcodejs`, `assets/vendor/html5-qrcode`, `lib/fpdf`; no remote `<script src="http` |
| S-07 | FAIL | FPDF `font/` regenerated, Courier/Symbol/ZapfDingbats missing; other files byte-identical to upstream |
| S-08 | PASS | `validation.php:68` logo 1048576 bytes, `:150` banner 2097152 bytes |
| D-01 | PASS | All 8 tables plus `announcements` present after import |
| D-02 | PASS | information_schema: every table InnoDB, utf8mb4_unicode_ci, PRIMARY key |
| D-03 | PASS | `role enum('student','org_admin','super_admin')`; uq_users_email, uq_users_student_no; `password_hash`, `is_active` |
| D-04 | PASS | uq_organizations_acronym, uq_organizations_slug; all listed columns present |
| D-05 | PASS | org_admins PRIMARY (user_id, organization_id); both FKs CASCADE |
| D-06 | PASS | `events.organization_id int NOT NULL`, FK RESTRICT |
| D-07 | PASS | category/venue FKs RESTRICT, `created_by` SET NULL, status enum as specified |
| D-08 | PASS | uq_registrations_event_user, uq_registrations_ticket_code, status enum, `checked_in_at` nullable |
| D-09 | PASS | uq_certificates_registration (FK CASCADE), uq_certificates_number |
| D-10 | PASS | FK rules match 6.1 (registrations.event_id RESTRICT, user_id CASCADE) |
| D-11 | PASS | `docs/erd.md:9-18` has every listed relationship |
| D-12 | PASS | Script comparing ERD entity columns to information_schema: no missing or extra tables or columns |
| D-13 | PASS | `mysql < schema.sql` then `< seed.sql`: no errors |
| D-14 | PASS | Header says "schema + demo data in one file"; contains schema.sql and seed.sql verbatim |
| D-15 | PASS | All 12 emails `@explicit.test`; fictional names; student numbers `20xx-900xx-SP-0`; no lorem |
| D-16 | PASS | 8 `$2y$` hashes, no plain passwords |
| D-17 | PASS | `password_verify` OK for admin, arms.admin, student1, student2 |
| D-18 | PASS | EXPLICIT active, ARMS inactive (per REQUIREMENTS 8), org_admins (3, 2) |
| D-19 | PASS | 2 super admins, 1 org admin, 5 students (4 courses), 5 categories, 4 venues |
| D-20 | PASS | 9 events: open, nearly full (4/5), past deadline, approval, draft, cancelled, 2 completed with check-ins and certificates |
| D-21 | PASS | Registrations: pending 2, approved 16 (6 checked in), rejected 1, cancelled 4 |
| R-01 | PASS | `auth.php:191,202,217` guards; used in every protected page |
| R-02 | PASS | Every `admin/` file has the guard on line 4 except `login.php` and `logout.php`; logout only destroys the session (POST + CSRF) and does no admin work |
| R-03 | PASS | organizations, categories, venues, users files call `require_super_admin()` on line 4 |
| R-04 | PASS | `require_login()` on line 4 of all student pages and the cancel action; `actions/register-event.php:10` redirects guests to login (equivalent) |
| R-05 | PASS | student1 on another user's ticket 403, certificate 403, cancel POST 403 |
| R-06 | PASS | `admin_event_scope()`, `admin_event_from_request()`, `can_manage_org()`, `event_org_options()` used in dashboard, events, registrations, check-in, export, certificates |
| R-07 | PASS | arms.admin: 403 on edit, registrations, checkin, export, certificates (EXPLICIT IDs), and on POST delete and approve |
| R-08 | PASS | Guest on student pages redirected to login.php; guest and student on `/admin/` redirected to admin/login.php |
| R-09 | PASS | `validation.php` `user_lockout_problem()`; tampered self-demote, self-deactivate and self-delete rejected |
| R-10 | PASS | POST `role=super_admin` to register.php stores `student` |
| A-01 | PASS | Each invalid field and duplicate email/student number gets its own message (curl) |
| A-02 | PASS | `auth.php` `password_problem()`: 8+ chars, a letter and a digit |
| A-03 | PASS | `password_hash(..., PASSWORD_DEFAULT)` in register, change-password, reset; `password_verify` in `attempt_login()` |
| A-04 | PASS | Email or student number; "Invalid email or password." for both cases |
| A-05 | PASS | 5th failure shows "Please wait 5 minutes"; 6th blocked (per session, see Deviations) |
| A-06 | PASS | `auth.php:77` in `login_user()` |
| A-07 | PASS | `bootstrap.php:59-61` secure when HTTPS, httponly, Lax; idle timeout 1800 s |
| A-08 | PASS | `auth.php:87-105` `end_session()`: clear, expire cookie, destroy, new id; both logout pages use it |
| A-09 | PASS | student5 login refused with clear message; `sync_session_user()` logs out deactivated users on next request |
| A-10 | PASS | Student credentials at admin/login.php refused: "does not have access to the admin panel" |
| A-11 | PASS | Tampered POST with email, student_no and role leaves them unchanged |
| A-12 | PASS | `change-password.php` checks current, rule, confirmation, and different-from-current |
| U-01 | PASS | index.php: org heading, tagline, CTA, upcoming events from DB; header nav and footer with org info (plain markup) |
| U-02 | PASS | Organizations link and org filter only when `active_org_count() > 1`; both pages work with one org |
| U-03 | PASS | Published only for upcoming; search, category, org and when combine; 9 per page (past includes completed, see Deviations) |
| U-04 | PASS | `event_card.php`: banner, org badge (multi-org mode), title, date/time, venue, category, slots or FULL, closed badge |
| U-05 | PASS | `event.php` shows all 4.3 fields; every button state seen (login, registered, closed, cancelled, full, register) |
| U-06 | PASS | Draft 5 and inactive-org 9 return 404; cancelled 6 shows 200 by design (see Deviations) |
| U-07 | PASS | "1 of 5 slots left" matches 4 pending + approved |
| G-01 | PASS | POST only; no token returns 403; guest redirected to login |
| G-02 | PASS | Messages for missing, draft, inactive org, cancelled, past deadline, full, already registered |
| G-03 | PASS | `events.php:179` beginTransaction, `:185` `WHERE ev.id = ? FOR UPDATE`; 5-process race gave 1 winner |
| G-04 | PASS | `events.php:236` catches SQLSTATE 23000 as "already registered" |
| G-05 | PASS | `events.php:217` UPDATE reactivates cancelled or rejected rows with a new ticket code |
| G-06 | PASS | `random_int`, 12 chars, uniqueness loop (`events.php:147-160`); sample DJ7GK2JMDWVU |
| G-07 | PASS | Approval event stored `pending`; others `approved` |
| G-08 | PASS | Approved: redirect to ticket.php; pending: redirect to my-registrations.php with flash |
| G-09 | PASS | `my-registrations.php` badges for all statuses plus Attended |
| G-10 | PASS | `can_cancel_registration()`; double cancel gives "Only pending or approved..."; `data-confirm` in UI |
| G-11 | PASS | Owner and approved only (pending redirects with message); QR of ticket code; print CSS |
| G-12 | PASS | Button only when checked in and certificate exists; other owner gets 403 |
| G-13 | PASS | PDF rendered: org name, logo (PNG and WEBP tested), name, title, date, number, issue date |
| G-14 | PASS | `EXPLICIT-2026-000007`, `ARMS-2026-000001`; unique index |
| M-01 | PASS | Dashboard counts equal SQL counts; org filter for super admin; org admin sees only ARMS |
| M-02 | PASS | `admin_header.php` adds super-admin links only for `super_admin` (top nav, not sidebar) |
| M-03 | PASS | `admin/events/`: search, org/status/category filters, 10 per page, create, edit, delete |
| M-04 | PASS | Invalid post returns title, description, end, deadline and venue-capacity errors; capacity below 5 active registrations refused |
| M-05 | PASS | arms.admin posting organization_id=1: "Choose an organization." |
| M-06 | PASS | Delete of event with registrations refused with "set its status to Cancelled instead" |
| M-07 | PASS | `upload.php`: finfo MIME, `getimagesize`, size limit, random name, `uploads/banners` or `uploads/logos`; renamed `.php` rejected |
| M-08 | PASS | Unique acronym and slug, auto slug, logo, active toggle; delete with events refused |
| M-09 | PASS | `admins.php:38` sets `org_admin`; `:63` last removal sets `student` (see Deviations) |
| M-10 | PASS | Duplicate category refused; in-use category and venue deletes refused |
| M-11 | PASS | Filters and search; actions work; approving into a full event refused "at its capacity of 5" |
| M-12 | PASS | BOM `EF BB BF`, fputcsv quoting, `csv_safe()` prefixes `= + - @`, scoped through `admin_event_from_request()` |
| M-13 | PASS | Success with name; already used, wrong event, not approved, invalid each shown; counter "1 / 2 approved"; camera started in Chromium with a fake camera |
| M-14 | PASS | Published event refused; completed event issues only missing ones; list and download work |
| M-15 | PASS | `admin/users/`: search, role filter, pagination, view and history, edit, role, active, reset shown once, delete with confirm |
| M-16 | PASS | Every file that writes data calls `verify_csrf()`; GET handlers only read (certificate download) |
| X-01 | PASS | Only interpolations are fixed WHERE fragments built from constant strings with `?`, and the DB time zone offset from `DateTime` (`db.php:34`) |
| X-02 | PASS | No `echo $` or bare `<?= $var ?>`; every value goes through `e()` |
| X-03 | PASS | Only script block is the static `no-js` class swap; no PHP values in scripts |
| X-04 | PASS | Every `method="post"` form has `csrf_field()`; `verify_csrf()` uses `hash_equals`; missing token returns 403 |
| X-05 | UNVERIFIED | Deny rules present in all four `.htaccess` files; runtime 403 not observable on `php -S` |
| X-06 | PASS | `git ls-files htdocs/config` shows only `.htaccess` and `config.example.php`; config.php never committed |
| X-07 | PASS | `git log -p` scan for keys and tokens: nothing found |
| X-08 | PASS | `bootstrap.php:28-29` display_errors on only in development; log_errors on |
| X-09 | PASS | 403.php returns 403, 404.php returns 404, both with the friendly page |
| X-10 | PASS | `next=https://evil.test` and `next=//evil.test` both land on `/index.php` |
| X-11 | PASS | `test-db.php:8` returns 404 unless `APP_ENV` is development; prints DB host and name, never the password; must be deleted before deploying (see H-04) |
| X-12 | PASS | `main.js:12-13` disables the submit button; registration lock plus the unique key on the server |
| V-01 | PASS | Every form re-validated server side (curl posts bypassing HTML5 were rejected) |
| V-02 | PASS | `field_error()` per field; `old()` keeps values; passwords never kept |
| V-03 | PASS | `flash()` and `flashes()` in the session; messages shown after 303 redirects |
| V-04 | PASS | `id=abc`, `-1`, `999999`, empty, `id[]=1`, `slug=../x` all return the friendly 404 |
| V-05 | PASS | Server log empty of warnings, notices and deprecations after all audit runs |
| V-06 | PASS | `php -l` on all 69 tracked PHP files: 0 failures |
| I-01 | PASS | Every page uses header/footer or admin header/footer; `style.css` `:root` variables |
| I-02 | PARTIAL | No mobile nav toggle (see Blockers); responsive with no overflow at 360 and 1280 |
| I-03 | PASS | `style.css` badge rules give each status a fixed color pair |
| I-04 | PASS | Chromium check on 15 pages: every visible input, select and textarea has a label; every `<img>` has `alt`; `:focus-visible` outline |
| I-05 | PASS | Every list page and the event picker has an empty-state message |
| I-06 | PASS | No "lorem" in htdocs, docs or SQL |
| I-07 | PASS | No em dash character in any php, md, css, js or sql file |
| H-01 | PASS | `docs/setup.md` covers XAMPP and InfinityFree (DB, phpMyAdmin import, config, upload) |
| H-02 | PASS | All runtime paths are under `htdocs/` (`APP_ROOT` is `htdocs`) |
| H-03 | PASS | All links built with `url()`; subfolder test with `BASE_URL=/explicit` loaded every link and logged in |
| H-04 | PASS | Pre-deploy blockers: delete `test-db.php`; set `APP_ENV` to production; real DB values in config.php; change or remove demo accounts; replace FPDF fonts (S-07); confirm `.htaccess` on the host (X-05) |
| H-05 | N/A | Not deployed yet; README says "Live site: TBA" |
| C-01 | PASS | `docs/documentation-outline.md` has all 7 Section 11 parts plus the presentation flow |
| C-02 | PASS | README: purpose, stack, setup link, demo accounts, team table (empty for the group to fill) |
| C-03 | PASS | `docs/frontend-handoff.md` listed under Deviations |
| C-04 | PARTIAL | Stages 7 to 13 in one commit; attribution lines in d2b3df6 and a1eedf0 on main |
| C-05 | N/A | No automated test script in the repo; audit used ad hoc curl scripts |
| C-06 | PASS | Done-when by stage, all met: S1 D-13, X-05 (unverified on Apache); S2 I-01, I-02 (partial); S3 A-01, A-03, A-08, R-08; S4 M-04, M-06 to M-08, M-10; S5 U-02, U-03, U-07; S6 G-02, G-07, R-05; S7 M-11 to M-13; S8 G-12, G-14, M-14; S9 M-01, M-15, R-09, A-09; S10 X-01 to X-12; S11 H-01 to H-03, D-14; S12 C-01; S13 R-07, M-09, G-13, G-14 |

## 8. Brief compliance map

| Brief line (REQUIREMENTS Section 10) | Status | Blueprint IDs |
|---|---|---|
| Homepage loads properly | PASS | U-01, P-04 |
| Navigation links work | PASS | U-01, U-02, H-03 |
| Pages display the correct information | PASS | U-03 to U-07, M-01 |
| Images, CSS, JavaScript and other resources load correctly | PASS | S-06, H-03 |
| Responsive on desktop and mobile | PARTIAL | I-02 |
| Forms accept valid information | PASS | A-01, M-04, V-01 |
| Forms reject invalid or incomplete information | PASS | A-01, M-04, V-01, V-02 |
| PHP processes submissions correctly | PASS | G-01 to G-08, M-11 |
| Success and error messages work properly | PASS | V-03, G-02, M-13 |
| Invalid inputs and unexpected actions are handled | PASS | V-04, R-05, R-07, X-04 |
| MySQL database properly connected | PASS | S-03, D-13 |
| Data is saved to the database | PASS | G-05, M-03, M-08 |
| Data can be retrieved and displayed | PASS | U-03, M-01, G-09 |
| Data can be edited and deleted where applicable | PASS | M-03, M-06, M-08, M-10, M-15 |
| Database operations work on the hosting server | UNVERIFIED | H-05 (not deployed) |
| User registration works | PASS | A-01 |
| User login works | PASS | A-04 |
| User logout works | PASS | A-08 |
| Passwords are hashed | PASS | A-03, D-16 |
| Restricted pages have server-side access controls | PASS | R-01 to R-04, R-08 |
| Users cannot access other users' private data | PASS | R-05, R-07 |
| Users can perform the main activities | PASS | G-01 to G-13 |
| Admin login works | PASS | A-10 |
| Admin dashboard displays relevant information | PASS | M-01 |
| Admin can manage organizations, events, categories, venues, registrations, users | PASS | M-03, M-08, M-10, M-11, M-15 |
| Admin can perform check-in and certificate issuance | PASS | M-13, M-14 |
| Unauthorized users cannot access the admin panel | PASS | R-02, R-08, A-10 |
| Admin logout works | PASS | A-08 |
| All SQL uses prepared statements | PASS | X-01 |
| User inputs are validated and outputs escaped | PASS | V-01, X-02 |
| CSRF tokens on all forms | PASS | X-04 |
| Database credentials configured securely | PASS (Apache part UNVERIFIED) | X-05, X-06 |
| Website accessible through its online URL | N/A | H-05 |
| Works outside localhost | UNVERIFIED | H-03 (subfolder test only), H-05 |
| Main functions work on the deployed version | N/A | H-05 |
