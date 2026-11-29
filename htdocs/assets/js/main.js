(function () {
    'use strict';

    // Public nav: menu toggle on small screens.
    var navToggle = document.querySelector('.nav-toggle');
    var siteNav = document.getElementById('site-nav');
    if (navToggle && siteNav) {
        var setNav = function (open) {
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            siteNav.classList.toggle('is-open', open);
        };
        navToggle.addEventListener('click', function () {
            setNav(navToggle.getAttribute('aria-expanded') !== 'true');
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && siteNav.classList.contains('is-open')) {
                setNav(false);
                navToggle.focus();
            }
        });
        // Close the menu if the window grows past the mobile breakpoint.
        window.matchMedia('(min-width: 1024px)').addEventListener('change', function (mq) {
            if (mq.matches) { setNav(false); }
        });
    }

    // Admin sidebar: off-canvas on small screens.
    var sidebarToggle = document.querySelector('.sidebar-toggle');
    var sidebar = document.getElementById('admin-sidebar');
    var overlay = document.querySelector('.admin-overlay');
    if (sidebarToggle && sidebar) {
        var setSidebar = function (open) {
            sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            sidebar.classList.toggle('is-open', open);
            if (overlay) { overlay.hidden = !open; }
        };
        sidebarToggle.addEventListener('click', function () {
            setSidebar(sidebarToggle.getAttribute('aria-expanded') !== 'true');
        });
        if (overlay) {
            overlay.addEventListener('click', function () { setSidebar(false); });
        }
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && sidebar.classList.contains('is-open')) {
                setSidebar(false);
                sidebarToggle.focus();
            }
        });
        window.matchMedia('(min-width: 1024px)').addEventListener('change', function (mq) {
            if (mq.matches) { setSidebar(false); }
        });
    }

    // Dismissible flash messages.
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.alert-close');
        if (btn) { btn.closest('.alert').remove(); }
    });

    // Confirmation prompt: <form data-confirm="Delete this event?"> or <a data-confirm="...">.
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        var msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            ev.preventDefault();
            return;
        }
        // Double-submit protection: disable the submit button and show a loading state.
        if (form.method.toLowerCase() === 'post' && !form.hasAttribute('data-allow-resubmit')) {
            if (form.dataset.submitting === '1') {
                ev.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            var button = ev.submitter || form.querySelector('[type="submit"]');
            if (button) {
                // Keep the clicked button's name/value in the submission before disabling it.
                if (button.name) {
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = button.name;
                    hidden.value = button.value;
                    form.appendChild(hidden);
                }
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                window.setTimeout(function () { button.disabled = true; }, 0);
            }
        }
    });
    document.addEventListener('click', function (ev) {
        var link = ev.target.closest('a[data-confirm]');
        if (link && !window.confirm(link.getAttribute('data-confirm'))) {
            ev.preventDefault();
        }
    });

    // Pages restored from the back/forward cache should not stay in the loading state.
    window.addEventListener('pageshow', function (ev) {
        if (!ev.persisted) { return; }
        document.querySelectorAll('form[data-submitting]').forEach(function (form) {
            delete form.dataset.submitting;
            form.querySelectorAll('.is-loading').forEach(function (b) {
                b.classList.remove('is-loading');
                b.removeAttribute('aria-busy');
                b.disabled = false;
            });
        });
    });

    // QR codes: <div data-qr="TICKETCODE">. Rendered by the bundled qrcode.js when present.
    window.addEventListener('load', function () {
        if (typeof window.QRCode === 'undefined') { return; }
        document.querySelectorAll('[data-qr]').forEach(function (box) {
            new window.QRCode(box, {
                text: box.getAttribute('data-qr'),
                width: 200,
                height: 200,
                colorDark: '#1f1b1a',
                colorLight: '#ffffff',
                correctLevel: window.QRCode.CorrectLevel.M
            });
            // qrcode.js sets a title tooltip with the raw text; the box already has an aria-label.
            box.removeAttribute('title');
        });
    });

    // Print buttons: <button data-print>.
    document.addEventListener('click', function (ev) {
        if (ev.target.closest('[data-print]')) { window.print(); }
    });
})();
