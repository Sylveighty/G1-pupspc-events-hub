# EXPLICIT Events Hub

Event management and registration website for **EXPLICIT**, the BSIT student organization of PUP. Students browse and register for org events, receive QR tickets, check in at the venue, and download e-certificates. Officers manage everything from an admin panel. Built to support other orgs (ARMS, GEMS, GEMMA, JPIA, JPMAP and more) later.

**Stack:** PHP 8, MySQL, HTML, CSS, JavaScript. Hosted on InfinityFree.

- Full requirements and build plan: [REQUIREMENTS.md](REQUIREMENTS.md)
- Setup (XAMPP and InfinityFree): [docs/setup.md](docs/setup.md)
- Notes for the frontend team: [docs/frontend-handoff.md](docs/frontend-handoff.md)
- Documentation outline for submission: [docs/documentation-outline.md](docs/documentation-outline.md)
- Database diagram: [docs/erd.md](docs/erd.md)
- Live site: _TBA_

## Status

All build stages in REQUIREMENTS.md Section 9 are implemented, including the multi-organization extension (Stage 13). The optional announcements feature (Section 5.9) and dashboard chart are not built. The frontend is intentionally bare: plain HTML with a minimal stylesheet, ready for the design team.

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

FPDF's built-in font metric files (`htdocs/lib/fpdf/font/*.json`) were generated from the metric-compatible Liberation fonts, since the original files could not be downloaded in the build environment. They contain character widths only.

## Team

| Member | Role / Assigned area |
|---|---|
| | |
| | |
| | |
| | |
