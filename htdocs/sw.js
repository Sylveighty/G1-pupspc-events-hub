/*
 * Service worker: keeps the site's CSS, JS, fonts and images, and the tickets a
 * student has opened, so tickets still show at the door without a connection.
 *
 * Only two signed-in pages are ever stored: my-registrations.php and ticket.php,
 * both of which only show the signed-in student's own data. They are refreshed
 * from the network whenever it is reachable, and deleted when the page reports
 * a different (or no) signed-in user, which covers logging out.
 */
'use strict';

var STATIC_CACHE = 'eeh-static-v1';
var PAGE_CACHE = 'eeh-pages';
var META_CACHE = 'eeh-meta';
var BASE = new URL('./', self.location).pathname;
var OFFLINE_URL = BASE + 'offline.html';
var PRECACHE = [OFFLINE_URL, BASE + 'assets/css/style.css', BASE + 'assets/img/logo.png', BASE + 'assets/img/favicon.ico'];
var SAVED_PAGES = [BASE + 'ticket.php', BASE + 'my-registrations.php'];

self.addEventListener('install', function (ev) {
    ev.waitUntil(caches.open(STATIC_CACHE).then(function (c) { return c.addAll(PRECACHE); }).then(function () {
        return self.skipWaiting();
    }));
});

self.addEventListener('activate', function (ev) {
    ev.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (k) {
            return k.indexOf('eeh-static-') === 0 && k !== STATIC_CACHE;
        }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); }));
});

// Assets are versioned with ?v=, so a stored copy never goes stale. When a new
// version is stored, older copies of the same file are dropped.
function fromCacheFirst(req) {
    return caches.open(STATIC_CACHE).then(function (cache) {
        return cache.match(req).then(function (hit) {
            if (hit) { return hit; }
            return fetch(req).then(function (res) {
                if (res.ok && res.type === 'basic') {
                    var path = new URL(req.url).pathname;
                    cache.keys().then(function (keys) {
                        keys.forEach(function (k) {
                            if (new URL(k.url).pathname === path && k.url !== req.url) { cache.delete(k); }
                        });
                    });
                    cache.put(req, res.clone());
                }
                return res;
            }).catch(function () {
                // Offline and this version is not stored: any stored copy of the
                // same file (such as the precached style.css) is better than none.
                return cache.match(req, { ignoreSearch: true }).then(function (any) {
                    return any || new Response('', { status: 504, statusText: 'Offline' });
                });
            });
        });
    });
}

function offlinePage() {
    return caches.match(OFFLINE_URL).then(function (res) {
        return res || new Response('You are offline.', { status: 503, headers: { 'Content-Type': 'text/plain' } });
    });
}

self.addEventListener('fetch', function (ev) {
    var req = ev.request;
    if (req.method !== 'GET') { return; }
    var url = new URL(req.url);
    if (url.origin !== self.location.origin || url.pathname.indexOf(BASE) !== 0) { return; }

    if (url.pathname.indexOf(BASE + 'assets/') === 0) {
        ev.respondWith(fromCacheFirst(req));
        return;
    }
    if (req.mode !== 'navigate') { return; }

    if (SAVED_PAGES.indexOf(url.pathname) !== -1) {
        ev.respondWith(fetch(req).then(function (res) {
            // A redirect means the session ended (sent to the login page): keep nothing.
            if (res.ok && !res.redirected && res.type === 'basic') {
                var copy = res.clone();
                caches.open(PAGE_CACHE).then(function (c) { c.put(url.href, copy); });
            }
            return res;
        }).catch(function () {
            return caches.open(PAGE_CACHE).then(function (c) { return c.match(url.href); }).then(function (hit) {
                return hit || offlinePage();
            });
        }));
        return;
    }
    ev.respondWith(fetch(req).catch(offlinePage));
});

// Pages post {type: 'user', user: '<key or empty>'} on load and {type: 'clear'} on logout.
self.addEventListener('message', function (ev) {
    var data = ev.data || {};
    if (data.type === 'clear') {
        ev.waitUntil(caches.delete(PAGE_CACHE));
        return;
    }
    if (data.type !== 'user') { return; }
    var user = String(data.user || '');
    var key = BASE + '__user';
    ev.waitUntil(caches.open(META_CACHE).then(function (meta) {
        return meta.match(key).then(function (res) { return res ? res.text() : null; }).then(function (stored) {
            if (stored === user) { return null; }
            return caches.delete(PAGE_CACHE).then(function () {
                return meta.put(key, new Response(user));
            });
        });
    }));
});
