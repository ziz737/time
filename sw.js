var CACHE = 'school-timetable-v2';
var ASSETS = [
    './',
    './index.html',
    './admin.html',
    './manifest.json',
    './icon-192.png',
    './icon-512.png'
];

self.addEventListener('install', function(e) {
    e.waitUntil(
        caches.open(CACHE).then(function(c) { return c.addAll(ASSETS); })
    );
    self.skipWaiting();
});

self.addEventListener('activate', function(e) {
    e.waitUntil(
        caches.keys().then(function(ks) {
            return Promise.all(ks.filter(function(k) { return k !== CACHE; }).map(function(k) { return caches.delete(k); }));
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', function(e) {
    if (e.request.method !== 'GET') return;
    // لا تخزّن save-config.php حتى لا تحجب بيانات جديدة
    if (e.request.url.indexOf('save-config.php') !== -1) return;
    e.respondWith(
        fetch(e.request).then(function(r) {
            if (r && r.status === 200) {
                var cl = r.clone();
                caches.open(CACHE).then(function(c) { c.put(e.request, cl); });
            }
            return r;
        }).catch(function() {
            return caches.match(e.request);
        })
    );
});
