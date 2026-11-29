# Frontend Handoff

The backend is complete. The pages use plain, semantic HTML and one small stylesheet (`htdocs/assets/css/style.css`) that only keeps them readable on phones and desktops. The visual design is yours to build.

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
```

Variables a page sets before including a layout:

| Variable | Used by | Meaning |
|---|---|---|
| `$pageTitle` | both layouts | browser tab title (admin layout also prints it as the `<h1>`) |
| `$activeNav` | public layout | which nav link gets `aria-current="page"` |
| `$adminNav` | admin layout | same, for the admin nav |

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

The mobile menu toggle and the admin sidebar from the earlier design were removed; the nav is now a plain list that wraps. Add your own menu script if the new design needs one.

---

## Class hooks in the templates

The current stylesheet styles these. Rename them if you like, but update the PHP that prints them in the same change.

| Class | Meaning |
|---|---|
| `container` | page width wrapper (`<main class="container">` in both layouts) |
| `site-header`, `site-name`, `site-nav`, `site-footer` | layout parts |
| `btn`, `btn-primary`, `btn-danger`, `btn-sm`, `link-button` | buttons; `link-button` is a `<button>` that looks like a link (logout) |
| `form`, `form-group`, `input`, `select`, `textarea`, `check`, `form-hint`, `form-actions`, `filter-bar`, `inline-form` | forms |
| `is-invalid`, `field-error`, `required` | validation state (printed by the form helpers) |
| `alert alert-success / -error / -info / -warning` | flash and page messages |
| `badge badge-{status}` | status labels: `pending`, `approved`, `rejected`, `cancelled`, `attended`, `draft`, `published`, `completed`, `full`, `closed`, `org` |
| `table-wrap`, `table`, `num`, `actions`, `nowrap` | data tables (`table-wrap` scrolls sideways on phones) |
| `pagination`, `is-disabled` | page links from `pagination_links()` (current page has `aria-current="page"`) |
| `event-list`, `event-card` | event lists and cards |
| `detail-list` | label/value `<dl>` lists |
| `empty-state` | "nothing here yet" boxes |
| `stats`, `stat` | dashboard numbers |
| `ticket`, `qr-box`, `ticket-code` | ticket page |
| `muted`, `small`, `mono`, `cluster`, `visually-hidden`, `skip-link` | small helpers |

Status badge names come straight from the database values, so a status is always `badge-` plus the value.

---

## Page map

| Page | Who | Notes |
|---|---|---|
| `index.php` | everyone | up to 8 upcoming events |
| `events.php` | everyone | search, filters (org filter only with 2+ active orgs), 9 per page |
| `event.php?id=` | everyone | details and the register button in all its states |
| `organizations.php`, `org.php?slug=` | everyone | Organizations nav link only shows with 2+ active orgs |
| `about.php` | everyone | static text |
| `login.php`, `register.php`, `logout.php` | guests / users | |
| `my-registrations.php`, `ticket.php?id=`, `certificate.php?id=`, `profile.php`, `change-password.php` | logged-in users | `certificate.php` returns a PDF |
| `admin/login.php` | admins | stand-alone page (no admin layout) |
| `admin/index.php` | admins | dashboard |
| `admin/events/` | admins | list, create, edit, delete |
| `admin/registrations.php`, `checkin.php`, `certificates.php` | admins | without `?event_id=` they show an event picker |
| `admin/export.php?event_id=` | admins | CSV download |
| `admin/organizations/`, `categories/`, `venues/`, `users/` | super admins | |

The certificate PDF layout is drawn in PHP (`includes/certificates.php`, function `output_certificate_pdf()`), not HTML. Change positions and fonts there if the design needs it; the built-in fonts are Helvetica and Times.

---

## Testing your changes

1. Follow `docs/setup.md` to run the site locally with the demo data.
2. Check every page at 360px, 768px and 1280px wide.
3. Run through REQUIREMENTS.md Section 10 for the pages you touched, especially forms (errors still show, typed values stay) and the ticket and check-in pages (QR code still draws, scanner still starts).
