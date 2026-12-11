<p align="center">
  <img src="htdocs/assets/img/logo.png" alt="PUPSPC Events Hub logo" width="220">
</p>

# PUPSPC Events Hub

Event management and registration website for student organizations at PUP San Pedro Campus, starting with **EXPLICIT**, the BSIT student organization. Students browse and register for org events, receive QR tickets, check in at the venue, and download e-certificates. Officers manage everything from an admin panel. Other orgs (ARMS, GEMS, GEMMA, JPIA, JPMAP and more) can be switched on from the same site.

**Stack:** PHP 8, MySQL, HTML, CSS, JavaScript. Hosted on InfinityFree.

- Full requirements and build plan: [REQUIREMENTS.md](REQUIREMENTS.md)
- Setup (XAMPP and InfinityFree): [docs/setup.md](docs/setup.md)
- Notes for the frontend team: [docs/frontend-handoff.md](docs/frontend-handoff.md)
- Documentation outline for submission: [docs/documentation-outline.md](docs/documentation-outline.md)
- Database diagram: [docs/erd.md](docs/erd.md)
- Audit against the requirements: [docs/AUDIT-REPORT.md](docs/AUDIT-REPORT.md)
- Figma design QA report: [docs/FIGMA QA REPORT.docx](docs/FIGMA%20QA%20REPORT.docx)
- Live site: https://spcevents.fwh.is (InfinityFree, demo data for the class presentation)

## Status

**Backend:** all build stages in REQUIREMENTS.md Section 9 are implemented, including the multi-organization extension (Stage 13). The audit in [docs/AUDIT-REPORT.md](docs/AUDIT-REPORT.md) passed 124 of 130 checklist items, and every functional item in Stages 1 to 13 works.

**Added after the build plan** (REQUIREMENTS.md Section 13):

- Announcements on the home and org pages, managed by officers for their own organizations
- A registrations-per-month chart on the officer dashboard
- A waitlist for full events: the first person in line moves up automatically when a slot opens
- "Add to calendar" (`.ics`) on event pages and tickets
- Login lockout per account (not just per browser session), cleared by an admin password reset

**Frontend:** the Figma design is applied across the public pages, auth screens, tickets and the officer panel. That includes the Manrope type scale and maroon/plum palette, the PUPSPC Events Hub logo and icons, a mobile menu toggle for the public nav and the admin sidebar, a confirmation dialog before registering, and Upcoming / Past tabs on My registrations. A later review pass fixed admin layout issues and kept the multi-org text generic when two or more orgs are active.

**Still open:**

- Test the `.htaccess` protections on Apache and delete `htdocs/test-db.php` before deploying (audit X-05, X-11).
- The Figma QA report (7 December 2026) marks the Figma file itself as "revisions required": missing admin screens, prototype navigation and responsive variants. It reviews the design file, not this code.
- Deployed on InfinityFree with the demo accounts kept for the presentation. Run the Section 10 checklist on the live URL.

## Quick start

1. Import `database/explicit_events_hub.sql` into a MySQL database.
2. Copy `htdocs/config/config.example.php` to `htdocs/config/config.php` and fill in the database details and `BASE_URL`.
3. Serve the `htdocs/` folder with PHP 8 (XAMPP, or `php -S localhost:8000` from inside `htdocs/` for a quick look).

Full steps are in [docs/setup.md](docs/setup.md).

## Demo accounts

All demo data is fictional.

| Role | Email | Password |
|---|---|---|
| Super admin | `admin@explicit.test` | `Admin@12345` |
| Org admin (ARMS) | `arms.admin@explicit.test` | `OrgAdmin@12345` |
| Student | `student1@explicit.test` | `Student@12345` |
| Student | `student2@explicit.test` | `Student@12345` |

More accounts are listed in [docs/setup.md](docs/setup.md). Admins log in at `/admin/login.php`.

## Third-party code

Bundled as plain files (no CDN, no package manager):

| Library | Location | License |
|---|---|---|
| [qrcode.js](https://github.com/davidshimjs/qrcodejs) | `htdocs/assets/vendor/qrcodejs/` | MIT |
| [html5-qrcode](https://github.com/mebjas/html5-qrcode) 2.3.8 | `htdocs/assets/vendor/html5-qrcode/` | Apache 2.0 |
| [FPDF](http://www.fpdf.org) 1.9 | `htdocs/lib/fpdf/` | FPDF license (permissive) |
| [Manrope](https://github.com/googlefonts/manrope) (variable, Latin subset) | `htdocs/assets/fonts/` | SIL Open Font License 1.1 |

The FPDF folder is the official 1.9 release from fpdf.org: `fpdf.php`, `license.txt` and the 14 core font files in `font/`.

## Team

| Member | Role / Assigned area |
|---|---|
| Alba, Sean Dave R. | Project Manager |
| Eurescial, Eunice A. | Quality Assurance Tester |
| Imperial, Aaron Paul D. | UI/UX Designer |
| Lumbo, Marianne Nicole A. | Technical Documentation |
| Marcos, Karl Raphael B. | Front-end and Back-end Developer |
| Simon, Russell Shaun D. | Scrum Master |
| Tungol, Jaimie N. | Quality Assurance Tester |
