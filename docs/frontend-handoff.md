# Frontend Handoff

The backend is complete. The pages use semantic HTML and one stylesheet (`htdocs/assets/css/style.css`) that follows the Figma prototype: Manrope, plum and maroon tokens, poster-style cards and an admin sidebar shell. Design tokens (colors, spacing, radii, type sizes) are CSS custom properties at the top of the stylesheet.

This note explains how the templates are put together and what must stay the same so nothing breaks.

---

## How a page is built

Each page is one PHP file. The top half is logic (guards, queries, form handling); the bottom half, after `require ... header.php`, is the HTML. Restyle and restructure the HTML freely, but leave the PHP logic above it alone.

```
htdocs/
  index.php, events.php, ...       public pages (logic on top, HTML below)
  admin/...                        admin pages, same pattern
  actions/                         POST-only handlers, no HTML
  includes/header.php, footer.php  public layout (nav, flash messages)
  includes/admin_header.php,
           admin_footer.php        admin layout (nav, page <h1>, flash messages)
  includes/event_card.php          one event in an event list (Home, Events, org pages)
  includes/flash.php               success / error / info messages
  includes/error_page.php          403 / 404 / 500 page
  includes/admin/*.php             shared admin forms and the event picker
  assets/css/style.css             the only stylesheet
  assets/js/main.js                the only site script
  assets/vendor/                   qrcode.js and html5-qrcode (do not edit)
  assets/fonts/                    Manrope variable font (woff2) and its OFL licence
  assets/img/                      logo.png (full lockup), logo-mark.png (header mark),
                                   favicon.ico, favicon-32.png, apple-touch-icon.png,
                                   art-workshop.webp and
                                   art-seminar.webp (fallback event banners by category)
```

Variables a page sets before including a layout:

| Variable | Used by | Meaning |
|---|---|---|
| `$pageTitle` | both layouts | browser tab title (admin layout also prints it as the `<h1>`) |
| `$activeNav` | public layout | which nav link gets `aria-current="page"` |
| `$adminNav` | admin layout | same, for the admin nav |

The public `<main id="main" class="site-main">` has no width wrapper: each page wraps its own sections in `.container`, so bands (`.band`, `.band-plum`) can run edge to edge. The admin layout prints `<main id="main" class="admin-main">` inside `.admin-shell`, next to the sidebar.

Layout helpers in `includes/helpers.php`:

| Helper | Returns |
|---|---|
| `brand_lines()` | `APP_NAME` split at its first space, for the two header lines (`PUPSPC` / `Events Hub`) |
| `brand_logo($org)` | the home org's uploaded logo, else `assets/img/logo-mark.png` |
| `event_image($event)` | the event banner, else `art-seminar.webp` for seminar categories and `art-workshop.webp` for the rest |

`APP_CAMPUS` (config) is the campus line in the footer; it defaults to "PUP San Pedro Campus".

Inside templates, every variable that holds data is listed at the top of the file where it is queried. Partials document what they expect in their header comment.

---

## Rules that must not change

These are security and behavior requirements (REQUIREMENTS.md Section 7). Breaking them breaks the site or opens a hole.

1. **Escape every value** with `e()`: `<?= e($event['title']) ?>`. Never `<?= $something ?>` for data. Also use `e()` inside attributes.
2. **Build links with `url()`**: `<?= e(url('events.php')) ?>`. It adds `BASE_URL`, so the site works in a subfolder and on the live domain.
3. **Every POST form keeps `<?= csrf_field() ?>`**, its `method="post"`, its `action`, and its field `name`s. Hidden inputs (`event_id`, `registration_id`, `id`, `return_query`, `action`) must stay.
4. **Buttons with `name="action"`** (admin registrations, org admins) send their `value`; keep both.
5. **Logout stays a POST form** (in both layouts), never a plain link.
6. **Keep the form helpers** on inputs: `input_class($errors, 'field')`, `error_attrs($errors, 'field')`, `field_error($errors, 'field')` and `value="<?= e(old('field')) ?>"`. They show field errors and keep typed values after a failed submit.
7. **Keep `<html class="no-js">` and the one-line script after the stylesheet** in the layouts; it switches the class to `js` so `.js-only` elements hide without JavaScript.

---

## JavaScript hooks (`assets/js/main.js`)

All behavior is attached with `data-*` attributes and a few IDs, so classes can be renamed freely.

| Hook | Where | What it does |
|---|---|---|
| `data-confirm="Message"` on a `<form>` or `<a>` | delete / cancel buttons | asks for confirmation before submitting |
| any `method="post"` form | everywhere | disables the submit button after the first click (double-submit protection); add `data-allow-resubmit` to opt out |
| `data-qr="CODE"` | ticket page | draws the QR code inside that element (needs `assets/vendor/qrcodejs/qrcode.min.js` on the page) |
| `data-print` | ticket page | prints the page |
| `#qr-reader`, `#checkin-form`, `#ticket_code`, `data-scanner-start`, `data-scanner-stop`, `data-scanner-status` | admin check-in | camera scanner; a scanned code fills `#ticket_code` and submits `#checkin-form` (needs `assets/vendor/html5-qrcode/html5-qrcode.min.js`) |
| `.js-only` | ticket, check-in | hidden when JavaScript is off |
| `.no-print` | ticket | hidden when printing |
| `data-nav-toggle` with `aria-controls="id"` | public header, admin sidebar | Menu button on small screens; toggles `is-open` on the closest `[data-nav-root]` or else on the controlled element, and Escape closes it |
| `data-nav-root` | admin sidebar | the element that receives `is-open` |
| `data-confirm-dialog="dialog-id"` on a `<form>` | event register form | opens that `<dialog>` instead of submitting; the dialog's own form does the POST. Without JavaScript the outer form submits directly |
| `data-dialog-close` | inside a `<dialog>` | closes the dialog |

The Menu buttons only show when JavaScript is on (`.js .btn.nav-toggle`); without it the nav is always visible.

---

## Class hooks in the templates

The current stylesheet styles these. Rename them if you like, but update the PHP that prints them in the same change.

| Class | Meaning |
|---|---|
| `container` | page width wrapper, used inside each section |
| `site-header`, `header-bar`, `brand`, `brand-mark`, `brand-name`, `brand-sub`, `site-nav`, `nav-list`, `nav-account`, `nav-toggle`, `site-footer` | public layout parts |
| `admin-shell`, `admin-sidebar`, `admin-brand`, `admin-role`, `admin-nav`, `admin-nav-plain`, `admin-main`, `admin-crumb` | admin layout parts |
| `page-head`, `section`, `section-tight`, `section-head`, `band`, `band-plum`, `panel`, `prose`, `flash-area` | page sections and boxes |
| `hero`, `stage`, `stage-art`, `stage-card`, `poster`, `steps`, `cta` | home page |
| `chips`, `chip` | category and tab pills (current one has `is-active` or `aria-current`) |
| `event-hero`, `event-body`, `register-panel`, `dialog` | event details and the register confirmation |
| `auth`, `auth-card`, `auth-logo`, `auth-alt`, `auth-hint` | login, register, password and error cards |
| `reg-list`, `reg-card` | My registrations |
| `ticket-page` | ticket layout around `.ticket` |
| `checkin-grid`, `scanner`, `checkin-count` | admin check-in |
| `btn`, `btn-primary`, `btn-outline`, `btn-danger`, `btn-sm`, `btn-block`, `link-button` | buttons; `link-button` is a `<button>` that looks like a link (logout) |
| `form`, `form-group`, `input`, `select`, `textarea`, `check`, `form-hint`, `form-actions`, `filter-bar`, `inline-form` | forms |
| `is-invalid`, `field-error`, `required` | validation state (printed by the form helpers) |
| `alert alert-success / -error / -info / -warning` | flash and page messages |
| `badge badge-{status}` | status labels: `pending`, `approved`, `waitlisted`, `rejected`, `cancelled`, `attended`, `draft`, `published`, `completed`, `full`, `closed`, `org` |
| `table-wrap`, `table`, `num`, `actions`, `nowrap` | data tables (`table-wrap` scrolls sideways on phones) |
| `pagination`, `is-disabled` | page links from `pagination_links()` (current page has `aria-current="page"`) |
| `event-list`, `event-list-3`, `event-card`, `event-media`, `date-chip`, `event-meta`, `event-card-foot` | event lists and cards (`event-list-3` goes to 3 columns at 1200px) |
| `detail-list` | label/value `<dl>` lists |
| `empty-state` | "nothing here yet" boxes |
| `stats`, `stat` | dashboard numbers |
| `bar-chart`, `bar-item`, `bar`, `bar-value`, `bar-label`, `chart-table` | dashboard "Registrations per month" chart (plain HTML and CSS, with a table view) |
| `announcement-list`, `announcement`, `announcement-meta` | announcements on the home and org pages |
| `ticket`, `qr-box`, `ticket-code` | ticket page |
| `muted`, `small`, `mono`, `cluster`, `text-body`, `h3-size`, `visually-hidden`, `skip-link` | small helpers |

Status badge names come straight from the database values, so a status is always `badge-` plus the value.

---

## Page map

| Page | Who | Notes |
|---|---|---|
| `index.php` | everyone | hero, the next event as a poster, up to 4 upcoming events |
| `events.php` | everyone | search, filters (org filter only with 2+ active orgs), 9 per page |
| `event.php?id=` | everyone | details and the register button in all its states, including "Join the waitlist" when full |
| `event-calendar.php?id=` | everyone | "Add to calendar" `.ics` download |
| `organizations.php`, `org.php?slug=` | everyone | Organizations nav link only shows with 2+ active orgs |
| `about.php` | everyone | static text |
| `login.php`, `register.php`, `logout.php` | guests / users | |
| `my-registrations.php?show=upcoming\|past`, `ticket.php?id=`, `certificate.php?id=`, `profile.php`, `change-password.php` | logged-in users | `certificate.php` returns a PDF |
| `admin/login.php` | admins | stand-alone page (no admin layout) |
| `admin/index.php` | admins | dashboard |
| `admin/events/` | admins | list, create, edit, delete |
| `admin/registrations.php`, `checkin.php`, `certificates.php` | admins | without `?event_id=` they show an event picker |
| `admin/export.php?event_id=` | admins | CSV download |
| `admin/announcements/` | admins | list, create, edit, delete (org admins: own orgs only) |
| `admin/organizations/`, `categories/`, `venues/`, `users/` | super admins | |

The certificate PDF layout is drawn in PHP (`includes/certificates.php`, function `output_certificate_pdf()`), not HTML. Change positions and fonts there if the design needs it; the built-in fonts are Helvetica, Times and Courier.

---

## Testing your changes

1. Follow `docs/setup.md` to run the site locally with the demo data.
2. Check every page at 360px, 768px and 1280px wide.
3. Run through REQUIREMENTS.md Section 10 for the pages you touched, especially forms (errors still show, typed values stay) and the ticket and check-in pages (QR code still draws, scanner still starts).
