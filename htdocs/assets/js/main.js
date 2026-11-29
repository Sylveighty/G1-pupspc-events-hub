(function () {
    'use strict';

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

    // Check-in scanner (admin/checkin.php). A scanned code fills the ticket field and
    // submits the form. The camera restarts after each scan until Stop is pressed.
    window.addEventListener('load', function () {
        var reader = document.getElementById('qr-reader');
        var form = document.getElementById('checkin-form');
        if (!reader || !form || typeof window.Html5Qrcode === 'undefined') { return; }
        var input = document.getElementById(reader.getAttribute('data-scan-target'));
        var startBtn = document.querySelector('[data-scanner-start]');
        var stopBtn = document.querySelector('[data-scanner-stop]');
        var status = document.querySelector('[data-scanner-status]');
        var scanner = new window.Html5Qrcode('qr-reader');
        var busy = false;
        var remember = function (on) {
            try { sessionStorage.setItem('scannerOn', on ? '1' : '0'); } catch (e) { /* storage blocked */ }
        };
        var setRunning = function (on) {
            startBtn.hidden = on;
            stopBtn.hidden = !on;
        };
        var start = function () {
            status.textContent = 'Starting camera...';
            scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, function (text) {
                if (busy) { return; }
                busy = true;
                input.value = text;
                status.textContent = 'Ticket read. Checking in...';
                scanner.stop().finally(function () { form.submit(); });
            }).then(function () {
                setRunning(true);
                remember(true);
                status.textContent = 'Point the camera at a ticket QR code.';
            }).catch(function () {
                setRunning(false);
                remember(false);
                status.textContent = 'The camera could not start. Allow camera access (the site must use HTTPS or localhost), or type the code below.';
            });
        };
        startBtn.addEventListener('click', start);
        stopBtn.addEventListener('click', function () {
            remember(false);
            scanner.stop().finally(function () {
                setRunning(false);
                status.textContent = 'Camera stopped.';
            });
        });
        var wasOn = false;
        try { wasOn = sessionStorage.getItem('scannerOn') === '1'; } catch (e) { /* storage blocked */ }
        if (wasOn) { start(); }
    });
})();
