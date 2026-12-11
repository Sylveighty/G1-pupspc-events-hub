(function () {
    'use strict';

    // Event images: <img data-fallback="url">. If the uploaded banner fails to load,
    // show the category art instead of a broken image. The error event does not
    // bubble, so listen in the capture phase; this also covers cards added later.
    var useFallback = function (img) {
        var fallback = img.getAttribute('data-fallback');
        if (!fallback) { return; }
        img.removeAttribute('data-fallback');
        img.alt = '';
        img.src = fallback;
    };
    document.addEventListener('error', function (ev) {
        if (ev.target.tagName === 'IMG') { useFallback(ev.target); }
    }, true);
    // Images that failed before this script ran.
    document.querySelectorAll('img[data-fallback]').forEach(function (img) {
        if (img.complete && img.naturalWidth === 0) { useFallback(img); }
    });

    // Menu toggles: <button data-nav-toggle aria-controls="id">. The open class goes on the
    // closest [data-nav-root] (admin sidebar) or on the controlled element (public nav).
    document.querySelectorAll('[data-nav-toggle]').forEach(function (btn) {
        var target = btn.closest('[data-nav-root]') || document.getElementById(btn.getAttribute('aria-controls'));
        if (!target) { return; }
        var set = function (open) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            target.classList.toggle('is-open', open);
        };
        btn.addEventListener('click', function () {
            set(btn.getAttribute('aria-expanded') !== 'true');
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
                set(false);
                btn.focus();
            }
        });
    });

    // Confirmation dialog: <form data-confirm-dialog="dialog-id">. With JavaScript the
    // dialog opens instead of submitting; its own form does the POST. Without
    // JavaScript (or without <dialog> support) the outer form submits directly.
    document.addEventListener('submit', function (ev) {
        var id = ev.target.getAttribute && ev.target.getAttribute('data-confirm-dialog');
        var dialog = id ? document.getElementById(id) : null;
        if (dialog && typeof dialog.showModal === 'function') {
            ev.preventDefault();
            ev.stopImmediatePropagation();
            dialog.showModal();
        }
    }, true);
    document.addEventListener('click', function (ev) {
        var closer = ev.target.closest('[data-dialog-close]');
        if (closer) { closer.closest('dialog').close(); }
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
        if (form.method.toLowerCase() === 'post' && !form.hasAttribute('data-allow-resubmit') && !form.hasAttribute('data-ajax')) {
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
                colorDark: '#0a0a0a',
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

    var body = document.body;
    var BASE = body.getAttribute('data-base') || '/';
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var idle = null;

    // ---------- Theme switch ----------
    // Buttons with data-theme-set="auto|light|dark" (includes/theme_switch.php).
    // Auto follows the device. The choice is kept in localStorage; the head
    // script applies it on load so the page never flashes the wrong theme.
    (function () {
        var buttons = document.querySelectorAll('[data-theme-set]');
        var root = document.documentElement;
        var device = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
        var choices = ['auto', 'light', 'dark'];
        var saved = function () {
            var t = null;
            try { t = localStorage.getItem('theme'); } catch (e) { /* storage blocked */ }
            return choices.indexOf(t) !== -1 ? t : 'auto';
        };
        var apply = function (choice) {
            var dark = choice === 'dark' || (choice === 'auto' && device && device.matches);
            root.setAttribute('data-theme', dark ? 'dark' : 'light');
            document.querySelectorAll('meta[name="theme-color"]').forEach(function (m) {
                m.setAttribute('content', dark ? '#18181b' : '#ffffff');
            });
            buttons.forEach(function (b) {
                b.setAttribute('aria-pressed', b.getAttribute('data-theme-set') === choice ? 'true' : 'false');
            });
        };
        buttons.forEach(function (b) {
            b.addEventListener('click', function () {
                var choice = b.getAttribute('data-theme-set');
                try { localStorage.setItem('theme', choice); } catch (e) { /* storage blocked */ }
                withTransition(function () { apply(choice); });
            });
        });
        if (device && device.addEventListener) {
            device.addEventListener('change', function () { if (saved() === 'auto') { apply('auto'); } });
        }
        // Other tabs follow a change made here.
        window.addEventListener('storage', function (ev) { if (ev.key === 'theme') { apply(saved()); } });
        apply(saved());
    })();

    // Run a DOM change inside a view transition where the browser supports it.
    var withTransition = function (change) {
        if (document.startViewTransition && !reduceMotion && !document.hidden) {
            var vt = document.startViewTransition(change);
            // A skipped transition rejects these promises; the change itself still runs.
            vt.ready.catch(function () {});
            vt.finished.catch(function () {});
        } else {
            change();
        }
    };

    // ---------- Toasts ----------
    // Flash messages show as toasts in the corner. Success and info messages leave
    // after a few seconds (not while hovered or focused); errors stay until dismissed.
    // Without JavaScript they stay as alerts at the top of the page.
    var toastRegion = null;
    var dismissToast = function (el) {
        if (!el.parentNode || el.classList.contains('is-leaving')) { return; }
        el.classList.add('is-leaving');
        window.setTimeout(function () { el.remove(); }, reduceMotion ? 0 : 180);
    };
    var makeToast = function (el) {
        if (!toastRegion) {
            toastRegion = document.createElement('div');
            toastRegion.className = 'toast-region';
            body.appendChild(toastRegion);
        }
        el.classList.add('toast');
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Dismiss message');
        close.innerHTML = '&times;';
        close.addEventListener('click', function () { dismissToast(el); });
        el.appendChild(close);
        toastRegion.appendChild(el);
        if (el.classList.contains('alert-success') || el.classList.contains('alert-info')) {
            var timer = null;
            var startTimer = function () { timer = window.setTimeout(function () { dismissToast(el); }, 6000); };
            var stopTimer = function () { window.clearTimeout(timer); };
            el.addEventListener('mouseenter', stopTimer);
            el.addEventListener('mouseleave', startTimer);
            el.addEventListener('focusin', stopTimer);
            el.addEventListener('focusout', startTimer);
            startTimer();
        }
    };
    var toast = function (message, type) {
        var el = document.createElement('div');
        el.className = 'alert alert-' + type;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        var text = document.createElement('span');
        text.textContent = message;
        el.appendChild(text);
        makeToast(el);
    };
    document.querySelectorAll('.flash-area').forEach(function (area) {
        if (area.closest('.auth-card')) { return; }
        area.querySelectorAll('.alert').forEach(makeToast);
        area.remove();
    });

    // ---------- Tables as cards on small screens ----------
    // Each cell gets its column name as data-label, which the CSS shows as a label
    // when the table is stacked into cards.
    var enhanceTables = function (root) {
        root.querySelectorAll('table.table').forEach(function (table) {
            var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
                return th.textContent.trim();
            });
            if (!heads.length) { return; }
            table.classList.add('table-cards');
            table.querySelectorAll('tbody tr').forEach(function (tr) {
                Array.prototype.forEach.call(tr.children, function (cell, i) {
                    if (!cell.hasAttribute('data-label') && heads[i] !== undefined) {
                        cell.setAttribute('data-label', heads[i]);
                    }
                });
            });
        });
    };
    enhanceTables(document);

    // ---------- Partial page updates ----------
    // Elements with data-live-region and an id are replaced by the same element
    // from a freshly fetched copy of the page.
    var fetchPage = function (href) {
        return fetch(href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'page' } }).then(function (res) {
            if (!res.ok || res.redirected) { throw new Error('page'); }
            if (idle) { idle.reset(); }
            return res.text();
        }).then(function (html) {
            return new DOMParser().parseFromString(html, 'text/html');
        });
    };
    var swapRegions = function (doc) {
        document.querySelectorAll('[data-live-region][id]').forEach(function (region) {
            var hadFocus = region.contains(document.activeElement);
            var fresh = doc.getElementById(region.id);
            region.innerHTML = fresh ? fresh.innerHTML : '';
            if (hadFocus && !region.contains(document.activeElement)) {
                region.setAttribute('tabindex', '-1');
                region.focus({ preventScroll: true });
            }
        });
        enhanceTables(document);
        if (doc.title) { document.title = doc.title; }
    };

    // The form's URL. (form.action is shadowed when a button is named "action".)
    var formTarget = function (form) {
        return new URL(form.getAttribute('action') || window.location.href, window.location.href).href;
    };

    // ---------- Forms sent in the background ----------
    // <form data-ajax> posts with fetch and the server answers with JSON. Without
    // JavaScript, or if the answer is not JSON, the form submits normally.
    // The answer can carry the form's updated table row ("row": HTML, or null when
    // the row should go) and new HTML for live regions ("regions": {id: html}).
    // Those are applied directly; otherwise the page is fetched again and redrawn.
    var applyAnswer = function (data, form) {
        var row = form.closest('tr[data-row-id]');
        if (!('row' in data) && !data.regions) { return false; }
        if ('row' in data && !row) { return false; }
        var tbody = row ? row.parentNode : null;
        if (row && data.row === null && tbody.children.length === 1) { return false; } // last row: redraw for the empty state
        withTransition(function () {
            if (row && 'row' in data) {
                if (data.row === null) {
                    row.remove();
                    var table = tbody.closest('table');
                    if (table) { table.setAttribute('tabindex', '-1'); table.focus({ preventScroll: true }); }
                } else {
                    var holder = document.createElement('tbody');
                    holder.innerHTML = data.row.trim();
                    var fresh = holder.firstElementChild;
                    row.replaceWith(fresh);
                    enhanceTables(document);
                    var next = fresh.querySelector('button, a');
                    if (next) { next.focus({ preventScroll: true }); }
                }
            }
            Object.keys(data.regions || {}).forEach(function (id) {
                var region = document.getElementById(id);
                if (region) { region.innerHTML = data.regions[id]; }
            });
        });
        return true;
    };
    var ajaxHandlers = {
        refresh: function (data, form) {
            toast(data.message, data.ok ? 'success' : 'error');
            if (applyAnswer(data, form)) { return null; }
            return fetchPage(window.location.href).then(function (doc) {
                withTransition(function () { swapRegions(doc); });
            });
        }
    };
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (ev.defaultPrevented || !form.hasAttribute || !form.hasAttribute('data-ajax') || !window.fetch || !window.FormData) {
            return;
        }
        ev.preventDefault();
        if (form.dataset.submitting === '1') { return; }
        form.dataset.submitting = '1';
        var button = ev.submitter || null;
        var data = new FormData(form);
        if (button && button.name) { data.append(button.name, button.value); }
        if (button) {
            button.classList.add('is-loading');
            button.setAttribute('aria-busy', 'true');
        }
        var done = function () {
            delete form.dataset.submitting;
            if (button) {
                button.classList.remove('is-loading');
                button.removeAttribute('aria-busy');
            }
        };
        var handler = ajaxHandlers[form.getAttribute('data-ajax')] || ajaxHandlers.refresh;
        fetch(formTarget(form), {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' }
        }).then(function (res) {
            if ((res.headers.get('Content-Type') || '').indexOf('application/json') === -1) { throw new Error('not json'); }
            return res.json();
        }).then(function (json) {
            if (idle) { idle.reset(); }
            // The action went through; if redrawing fails, reload instead of posting again.
            return Promise.resolve(handler(json, form)).catch(function () { window.location.reload(); }).then(done);
        }, function () {
            done();
            if (button && button.name) {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = button.name;
                hidden.value = button.value;
                form.appendChild(hidden);
            }
            HTMLFormElement.prototype.submit.call(form);
        });
    });

    // ---------- Filters that update as you type ----------
    // <form data-live-filter> (GET): selects apply at once, search applies after a
    // short pause, and only the results are replaced. The URL stays shareable.
    document.querySelectorAll('form[data-live-filter]').forEach(function (form) {
        if (!window.fetch || !window.URLSearchParams || !window.DOMParser) { return; }
        var timer = null;
        var seq = 0;
        var status = document.createElement('p');
        status.className = 'visually-hidden';
        status.setAttribute('role', 'status');
        form.parentNode.insertBefore(status, form.nextSibling);
        var run = function () {
            var params = new URLSearchParams();
            new FormData(form).forEach(function (value, key) {
                if (String(value).trim() !== '') { params.append(key, value); }
            });
            var query = params.toString();
            var href = formTarget(form).split('?')[0] + (query ? '?' + query : '');
            var mine = ++seq;
            var regions = document.querySelectorAll('[data-live-region]');
            form.setAttribute('aria-busy', 'true');
            regions.forEach(function (r) { r.classList.add('is-updating'); });
            fetchPage(href).then(function (doc) {
                if (mine !== seq) { return; }
                withTransition(function () { swapRegions(doc); });
                window.history.replaceState(null, '', href);
                var summary = doc.querySelector('#results .empty-state h2, #results .empty-state h3')
                    || doc.querySelector('#results-summary, #results p.muted');
                status.textContent = summary ? summary.textContent.trim() : 'Results updated.';
            }).catch(function () {
                window.location.assign(href);
            }).then(function () {
                if (mine !== seq) { return; }
                form.removeAttribute('aria-busy');
                document.querySelectorAll('[data-live-region].is-updating').forEach(function (r) { r.classList.remove('is-updating'); });
            });
        };
        form.addEventListener('input', function (ev) {
            window.clearTimeout(timer);
            if (ev.target.tagName === 'SELECT') {
                run();
            } else {
                timer = window.setTimeout(run, 350);
            }
        });
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            window.clearTimeout(timer);
            run();
        });
    });

    // ---------- Event form helpers ----------
    (function () {
        // Picking a start time fills an empty end time (2 hours later) and
        // registration deadline (a day before, or the start if that has passed).
        var start = document.getElementById('start_at');
        var end = document.getElementById('end_at');
        var deadline = document.getElementById('registration_deadline');
        if (start && end && deadline && start.type === 'datetime-local') {
            var note = document.createElement('p');
            note.className = 'form-hint';
            note.setAttribute('aria-live', 'polite');
            start.parentNode.appendChild(note);
            var pad = function (n) { return (n < 10 ? '0' : '') + n; };
            var format = function (d) {
                return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
            };
            [end, deadline].forEach(function (field) {
                if (!field.value) { field.dataset.autofill = '1'; }
                field.addEventListener('input', function () { delete field.dataset.autofill; });
            });
            start.addEventListener('change', function () {
                var s = new Date(start.value);
                if (!start.value || isNaN(s.getTime())) { return; }
                var filled = [];
                if (end.dataset.autofill) {
                    end.value = format(new Date(s.getTime() + 2 * 3600 * 1000));
                    filled.push('end time');
                }
                if (deadline.dataset.autofill) {
                    var d = new Date(s.getTime() - 24 * 3600 * 1000);
                    deadline.value = format(d < new Date() ? s : d);
                    filled.push('registration deadline');
                }
                note.textContent = filled.length ? 'Filled in the ' + filled.join(' and ') + ' from the start time. Change them if needed.' : '';
            });
        }

        // The venue's maximum shows next to the capacity field and becomes its limit.
        var venue = document.getElementById('venue_id');
        var capacity = document.getElementById('capacity');
        var hint = document.getElementById('capacity-hint');
        if (venue && capacity && hint) {
            var out = document.createElement('span');
            out.setAttribute('aria-live', 'polite');
            hint.appendChild(document.createTextNode(' '));
            hint.appendChild(out);
            var update = function () {
                var option = venue.options[venue.selectedIndex];
                var max = option ? parseInt(option.getAttribute('data-max'), 10) : NaN;
                if (isNaN(max)) {
                    out.textContent = '';
                    capacity.setAttribute('max', '100000');
                    return;
                }
                capacity.setAttribute('max', String(max));
                var over = parseInt(capacity.value, 10) > max;
                out.textContent = 'This venue holds up to ' + max + '.' + (over ? ' Lower the capacity to ' + max + ' or less.' : '');
                out.classList.toggle('text-error', over);
            };
            venue.addEventListener('change', update);
            capacity.addEventListener('input', update);
            update();
        }
    })();

    // ---------- Check-in ----------
    // The manual form and the scanner check tickets in the background. The result
    // shows in a large banner with a sound and vibration, and the counter and the
    // latest check-ins update without reloading, so the camera keeps running.
    (function () {
        var result = document.querySelector('[data-checkin-result]');
        if (!result) { return; }
        var count = document.querySelector('[data-checkin-count]');
        var recent = document.querySelector('[data-checkin-recent]');
        var empty = document.querySelector('[data-checkin-empty]');
        var audio = null;
        var unlockAudio = function () {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!audio && Ctx) {
                try { audio = new Ctx(); } catch (e) { audio = null; }
            }
            if (audio && audio.state === 'suspended') { audio.resume(); }
        };
        document.addEventListener('pointerdown', unlockAudio);
        document.addEventListener('keydown', unlockAudio);
        var signal = function (ok) {
            if (audio && audio.state === 'running') {
                var osc = audio.createOscillator();
                var gain = audio.createGain();
                osc.type = ok ? 'sine' : 'square';
                osc.frequency.value = ok ? 880 : 220;
                gain.gain.value = 0.06;
                osc.connect(gain);
                gain.connect(audio.destination);
                osc.start();
                osc.stop(audio.currentTime + (ok ? 0.12 : 0.35));
            }
            if (navigator.vibrate) { navigator.vibrate(ok ? 80 : [120, 80, 120]); }
        };
        ajaxHandlers.checkin = function (data, form) {
            result.hidden = false;
            result.className = 'checkin-result js-only ' + (data.ok ? 'is-ok' : 'is-error');
            void result.offsetWidth; // restart the highlight animation
            result.classList.add('is-fresh');
            result.innerHTML = '';
            var title = document.createElement('strong');
            title.textContent = data.ok ? 'Checked in' : 'Not checked in';
            var detail = document.createElement('span');
            detail.textContent = data.ok ? data.name + ' (' + data.student_no + ')' : data.message;
            result.appendChild(title);
            result.appendChild(detail);
            signal(data.ok);
            if (typeof data.checked_in === 'number' && count) { count.textContent = data.checked_in; }
            if (data.ok && recent) {
                var item = document.createElement('li');
                item.textContent = data.name + ' (' + data.student_no + '), ' + data.time;
                recent.insertBefore(item, recent.firstChild);
                while (recent.children.length > 10) { recent.removeChild(recent.lastChild); }
                recent.hidden = false;
                if (empty) { empty.hidden = true; }
            }
            var input = form.querySelector('[name="ticket_code"]');
            if (input) {
                input.value = '';
                if (!form.hasAttribute('data-scanning')) { input.focus(); }
            }
        };
    })();

    // Scanner: a read code fills the ticket field and submits the form. The camera
    // keeps running; the same code is ignored for a few seconds so one ticket held
    // in front of the camera is not sent again and again.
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
        var lastCode = '';
        var lastAt = 0;
        var remember = function (on) {
            try { sessionStorage.setItem('scannerOn', on ? '1' : '0'); } catch (e) { /* storage blocked */ }
        };
        var setRunning = function (on) {
            startBtn.hidden = on;
            stopBtn.hidden = !on;
            form.toggleAttribute('data-scanning', on);
        };
        var onScan = function (text) {
            var now = Date.now();
            if (busy || (text === lastCode && now - lastAt < 4000)) { return; }
            busy = true;
            lastCode = text;
            lastAt = now;
            input.value = text;
            status.textContent = 'Ticket read. Checking in...';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                // No requestSubmit: post the page the old way and restart the camera after the reload.
                scanner.stop().finally(function () { HTMLFormElement.prototype.submit.call(form); });
                return;
            }
            window.setTimeout(function () {
                busy = false;
                status.textContent = 'Ready for the next ticket.';
            }, 1500);
        };
        var start = function () {
            status.textContent = 'Starting camera...';
            scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, onScan).then(function () {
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

    // ---------- Idle sign-out warning ----------
    // The server signs a user out after data-idle-timeout seconds without a request.
    // Shortly before that, a dialog offers to stay signed in. Activity in another
    // tab counts too: the server is asked how much time is really left.
    idle = (function () {
        var timeout = parseInt(body.getAttribute('data-idle-timeout'), 10);
        if (!timeout || !window.fetch) { return null; }
        var warnAt = Math.min(120, Math.floor(timeout / 3));
        var endpoint = BASE + 'actions/session.php';
        var warnTimer = null;
        var tickTimer = null;
        var deadline = 0;
        var dialog = null;
        var ask = function (keepAlive) {
            return fetch(endpoint + (keepAlive ? '' : '?peek=1'), {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'X-Requested-With': 'fetch' }
            }).then(function (res) { return res.json(); });
        };
        var schedule = function (secondsLeft) {
            window.clearTimeout(warnTimer);
            warnTimer = window.setTimeout(check, Math.max(0, secondsLeft - warnAt) * 1000);
        };
        var closeDialog = function () {
            window.clearInterval(tickTimer);
            if (dialog && dialog.open) { dialog.close(); }
        };
        var signedOut = function () {
            window.clearInterval(tickTimer);
            build();
            dialog.querySelector('h2').textContent = 'You were signed out';
            dialog.querySelector('p').textContent = 'Nothing happened for a while, so you were signed out to keep your account safe.';
            var stay = dialog.querySelector('[data-idle-stay]');
            stay.textContent = 'Sign in again';
            stay.onclick = function () { window.location.reload(); };
            var other = dialog.querySelector('[data-idle-logout]');
            other.hidden = true;
            if (!dialog.open) { dialog.showModal(); }
        };
        var tick = function () {
            var left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
            dialog.querySelector('[data-idle-left]').textContent = Math.floor(left / 60) + ':' + (left % 60 < 10 ? '0' : '') + (left % 60);
            if (left <= 0) {
                window.clearInterval(tickTimer);
                // The server ends the session only once the timeout has fully passed,
                // so ask a moment after the deadline.
                window.setTimeout(function () {
                    ask(false).then(function (data) {
                        if (data.logged_in && data.remaining > 0) {
                            closeDialog();
                            schedule(data.remaining);
                        } else {
                            signedOut();
                        }
                    }, signedOut);
                }, 2500);
            }
        };
        var build = function () {
            if (dialog) { return; }
            dialog = document.createElement('dialog');
            dialog.className = 'dialog';
            dialog.setAttribute('aria-labelledby', 'idle-title');
            dialog.innerHTML = '<h2 id="idle-title">Still there?</h2>'
                + '<p>You will be signed out in <strong data-idle-left></strong> because nothing has happened for a while.</p>'
                + '<button class="btn btn-primary" type="button" data-idle-stay>Stay signed in</button>'
                + '<button class="btn" type="button" data-idle-logout>Log out now</button>';
            body.appendChild(dialog);
            dialog.querySelector('[data-idle-stay]').onclick = function () {
                ask(true).then(function (data) {
                    closeDialog();
                    if (data.logged_in) {
                        schedule(data.remaining);
                        toast('You are still signed in.', 'success');
                    } else {
                        signedOut();
                    }
                }, closeDialog);
            };
            var logoutForm = document.querySelector('form[action$="logout.php"]');
            var logoutBtn = dialog.querySelector('[data-idle-logout]');
            if (logoutForm) {
                logoutBtn.onclick = function () { closeDialog(); logoutForm.submit(); };
            } else {
                logoutBtn.hidden = true;
            }
        };
        var check = function () {
            ask(false).then(function (data) {
                if (!data.logged_in) { signedOut(); return; }
                if (data.remaining > warnAt + 5) { schedule(data.remaining); return; }
                build();
                if (typeof dialog.showModal !== 'function') { return; }
                deadline = Date.now() + data.remaining * 1000;
                tick();
                window.clearInterval(tickTimer);
                tickTimer = window.setInterval(tick, 1000);
                if (!dialog.open) { dialog.showModal(); }
            }, function () {
                // Offline or the server did not answer: try again shortly.
                window.clearTimeout(warnTimer);
                warnTimer = window.setTimeout(check, 30000);
            });
        };
        schedule(timeout);
        return { reset: function () { schedule(timeout); } };
    })();

    // ---------- Home page featured events ----------
    // Each [data-rotate] in .stage (the images and the posters) holds one child per
    // upcoming event, in the same order; the first starts .is-active. Advance them
    // together, pausing while the pointer or focus is in .stage or the tab is
    // hidden. Reduced motion keeps the first event in place.
    (function () {
        var stage = document.querySelector('.stage');
        if (!stage || reduceMotion) { return; }
        var groups = Array.prototype.map.call(stage.querySelectorAll('[data-rotate]'), function (g) { return g.children; });
        var count = groups.length ? groups[0].length : 0;
        if (count < 2) { return; }
        var current = 0;
        var hovering = false;
        var focused = false;
        window.setInterval(function () {
            if (hovering || focused || document.hidden) { return; }
            var next = (current + 1) % count;
            groups.forEach(function (items) {
                if (items[current]) { items[current].classList.remove('is-active'); }
                if (items[next]) { items[next].classList.add('is-active'); }
            });
            current = next;
        }, 6000);
        stage.addEventListener('mouseenter', function () { hovering = true; });
        stage.addEventListener('mouseleave', function () { hovering = false; });
        stage.addEventListener('focusin', function () { focused = true; });
        stage.addEventListener('focusout', function () { focused = false; });
    })();

    // ---------- Banner crop for event cards ----------
    // The event form's [data-banner-crop] shows the banner in a 16:7 frame (the
    // event card shape). Dragging, arrow keys and the zoom slider pick the part
    // to keep; it is drawn to a canvas and put in the hidden banner_card file
    // input, which the server stores next to the full banner. A card image is
    // only sent for a new banner or when the officer moves the crop.
    (function () {
        var box = document.querySelector('[data-banner-crop]');
        if (!box || !window.DataTransfer || !window.HTMLCanvasElement || !HTMLCanvasElement.prototype.toBlob) { return; }
        var form = box.closest('form');
        var fileInput = form.querySelector('input[name="banner"]');
        var removeBox = form.querySelector('input[name="remove_banner"]');
        var cardInput = box.querySelector('input[name="banner_card"]');
        var frame = box.querySelector('.banner-crop-frame');
        var img = frame.querySelector('img');
        var zoomInput = box.querySelector('input[type="range"]');
        var existing = box.getAttribute('data-src');
        var OUT_W = 1200;
        var OUT_H = 525;
        var cx = 0;
        var cy = 0;
        var zoom = 1;
        var ready = false;
        var objectUrl = null;
        var exportToken = 0;
        var keyTimer = null;

        // Screen pixels per image pixel: "cover" the frame, times the zoom.
        var scale = function () {
            return Math.max(frame.clientWidth / img.naturalWidth, frame.clientHeight / img.naturalHeight) * zoom;
        };
        // cx/cy is the image point at the frame's centre; keep the frame inside the image.
        var render = function () {
            if (!ready) { return; }
            var s = scale();
            var halfW = frame.clientWidth / s / 2;
            var halfH = frame.clientHeight / s / 2;
            cx = Math.min(Math.max(cx, halfW), img.naturalWidth - halfW);
            cy = Math.min(Math.max(cy, halfH), img.naturalHeight - halfH);
            img.style.width = img.naturalWidth * s + 'px';
            img.style.height = img.naturalHeight * s + 'px';
            img.style.transform = 'translate(' + (frame.clientWidth / 2 - cx * s) + 'px, ' + (frame.clientHeight / 2 - cy * s) + 'px)';
        };
        var exportCard = function () {
            if (!ready) { return; }
            var sw = frame.clientWidth / scale();
            var sh = sw * OUT_H / OUT_W;
            var canvas = document.createElement('canvas');
            canvas.width = OUT_W;
            canvas.height = OUT_H;
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, OUT_W, OUT_H);
            ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(img, cx - sw / 2, cy - sh / 2, sw, sh, 0, 0, OUT_W, OUT_H);
            var token = ++exportToken;
            var store = function (blob) {
                if (token !== exportToken || !blob) { return; }
                var dt = new DataTransfer();
                dt.items.add(new File([blob], blob.type === 'image/webp' ? 'card.webp' : 'card.jpg', { type: blob.type }));
                cardInput.files = dt.files;
            };
            // WebP where the browser can encode it, otherwise JPEG.
            canvas.toBlob(function (blob) {
                if (blob && blob.type === 'image/webp') { store(blob); } else { canvas.toBlob(store, 'image/jpeg', 0.85); }
            }, 'image/webp', 0.85);
        };
        var clearCard = function () {
            exportToken++;
            cardInput.value = '';
        };
        var load = function (src, sendCard) {
            ready = false;
            clearCard();
            img.onload = function () {
                ready = true;
                cx = img.naturalWidth / 2;
                cy = img.naturalHeight / 2;
                zoom = 1;
                zoomInput.value = '1';
                box.hidden = false;
                render();
                if (sendCard) { exportCard(); }
            };
            img.src = src;
        };

        if (existing) { load(existing, false); }

        fileInput.addEventListener('change', function () {
            if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
            var file = fileInput.files && fileInput.files[0];
            if (file && /^image\/(jpeg|png|webp)$/.test(file.type)) {
                objectUrl = URL.createObjectURL(file);
                load(objectUrl, true);
            } else if (existing) {
                load(existing, false);
            } else {
                ready = false;
                clearCard();
                box.hidden = true;
            }
        });
        if (removeBox) {
            removeBox.addEventListener('change', function () {
                if (fileInput.files && fileInput.files.length) { return; }
                box.hidden = removeBox.checked;
                if (removeBox.checked) { clearCard(); } else { render(); }
            });
        }

        var drag = null;
        frame.addEventListener('pointerdown', function (ev) {
            if (!ready) { return; }
            drag = { x: ev.clientX, y: ev.clientY };
            frame.setPointerCapture(ev.pointerId);
            frame.classList.add('is-dragging');
        });
        frame.addEventListener('pointermove', function (ev) {
            if (!drag) { return; }
            var s = scale();
            cx -= (ev.clientX - drag.x) / s;
            cy -= (ev.clientY - drag.y) / s;
            drag.x = ev.clientX;
            drag.y = ev.clientY;
            render();
        });
        var endDrag = function () {
            if (!drag) { return; }
            drag = null;
            frame.classList.remove('is-dragging');
            exportCard();
        };
        frame.addEventListener('pointerup', endDrag);
        frame.addEventListener('pointercancel', endDrag);
        // Arrow keys move the image 10 screen pixels, like dragging it.
        frame.addEventListener('keydown', function (ev) {
            var moves = { ArrowLeft: [1, 0], ArrowRight: [-1, 0], ArrowUp: [0, 1], ArrowDown: [0, -1] };
            var m = moves[ev.key];
            if (!m || !ready) { return; }
            ev.preventDefault();
            var step = 10 / scale();
            cx += m[0] * step;
            cy += m[1] * step;
            render();
            window.clearTimeout(keyTimer);
            keyTimer = window.setTimeout(exportCard, 200);
        });
        zoomInput.addEventListener('input', function () {
            zoom = parseFloat(zoomInput.value) || 1;
            render();
        });
        zoomInput.addEventListener('change', exportCard);
        window.addEventListener('resize', render);
    })();

    // ---------- Installable app and saved tickets ----------
    // The service worker keeps tickets a student opened so they work offline. Each
    // page tells it who is signed in; it deletes saved pages when that changes.
    if ('serviceWorker' in navigator && window.isSecureContext) {
        var tellWorker = function (message) {
            navigator.serviceWorker.ready.then(function (reg) {
                if (reg.active) { reg.active.postMessage(message); }
            });
        };
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(BASE + 'sw.js', { scope: BASE }).catch(function () { /* not supported here */ });
        });
        tellWorker({ type: 'user', user: body.getAttribute('data-user') || '' });
        document.addEventListener('submit', function (ev) {
            var action = ev.target.getAttribute && ev.target.getAttribute('action');
            if (action && /logout\.php$/.test(action.split('?')[0])) { tellWorker({ type: 'clear' }); }
        });
    }
})();
