// S3-23 MovieApplication service worker: static files only, never private pages or data (BR-1).
// Bump the version when app.css or the icons change (BR-2).
const CACHE = 'movieapp-static-v4';
const PRECACHE = ['/offline', '/css/app.css', '/images/icons/icon-192.png', '/images/icons/icon-512.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('movieapp-') && key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return; // POST, PUT, DELETE: network only
    }

    // Pages: network only; the cached offline page when the network fails.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline')));
        return;
    }

    const url = new URL(request.url);
    const isFont = url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com';
    const isStatic = url.origin === self.location.origin && /^\/(css|images|fonts)\//.test(url.pathname);
    if (!isFont && !isStatic) {
        return; // HTML fragments, TMDB data, API calls: network only
    }

    // CSS, images and fonts: cache first.
    event.respondWith(
        caches.match(request).then((cached) => cached || fetch(request).then((response) => {
            if (response.ok) {
                const copy = response.clone();
                caches.open(CACHE).then((cache) => cache.put(request, copy));
            }
            return response;
        })),
    );
});
