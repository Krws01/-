const CACHE_NAME = 'flow-control-shell-v1';
const PRECACHE_URLS = [
    '/offline.html',
    '/css/brand.css',
    '/images/flow-control-pwa-180.png',
    '/images/flow-control-pwa-192.png',
    '/images/flow-control-pwa-512.png',
];
const CACHEABLE_ASSETS = new Set([
    '/css/brand.css',
    '/images/flow-control-pwa-180.png',
    '/images/flow-control-pwa-192.png',
    '/images/flow-control-pwa-512.png',
]);

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(keys
                .filter(key => key.startsWith('flow-control-shell-') && key !== CACHE_NAME)
                .map(key => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    if (!CACHEABLE_ASSETS.has(url.pathname)) return;

    event.respondWith(
        caches.match(request).then(cached => cached || fetch(request).then(response => {
            if (response.ok && response.type === 'basic') {
                const copy = response.clone();
                caches.open(CACHE_NAME).then(cache => cache.put(request, copy));
            }

            return response;
        })),
    );
});
