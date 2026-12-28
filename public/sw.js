const CACHE_NAME = 'webconvert-shell-v4';
const STATIC_ASSETS = [
    '/css/converter.css',
    '/js/theme-init.js',
    '/js/converter.js',
    '/icons/icon.svg',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {})
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Cache-first hanya untuk library vendor yang statis; network-first untuk CSS/JS/HTML agar update langsung muncul
    if (url.pathname.startsWith('/vendor/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(req).then((cached) => {
                if (cached) return cached;
                return fetch(req).then((resp) => {
                    if (resp && resp.status === 200) {
                        const copy = resp.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                    }
                    return resp;
                });
            })
        );
        return;
    }

    event.respondWith(
        fetch(req)
            .then((resp) => {
                if (resp && resp.status === 200 && (url.pathname.startsWith('/css/') || url.pathname.startsWith('/js/'))) {
                    const copy = resp.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                }
                return resp;
            })
            .catch(() => caches.match(req))
    );
});
