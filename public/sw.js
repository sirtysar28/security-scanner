/**
 * Website Security Scanner — Service Worker (PWA)
 *
 * Strategi:
 *  - Aset build (Vite) & ikon  : cache-first  (stale-while-revalidate)
 *  - Halaman HTML              : network-first, fallback ke cache, lalu offline.html
 *  - POST/API/captcha          : selalu network (tidak di-cache)
 */
const VERSION = 'wss-v1';
const STATIC_CACHE = `${VERSION}-static`;
const PAGE_CACHE = `${VERSION}-pages`;

const PRECACHE = [
    '/offline.html',
    '/images/icon-192.png',
    '/images/icon-512.png',
    '/images/logo.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

// Aset yang boleh di-cache penuh
const isCacheableAsset = (url) =>
    url.pathname.startsWith('/build/') ||
    url.pathname.startsWith('/images/') ||
    url.pathname.endsWith(('.css')) ||
    url.pathname.endsWith('.js') ||
    url.pathname.endsWith('.woff2');

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Hanya handle GET same-origin
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Jangan cache: API, auth, captcha, live data scan
    if (
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/captcha') ||
        url.pathname.startsWith('/login') ||
        url.pathname.startsWith('/logout') ||
        url.pathname === '/manifest.webmanifest' ||
        url.pathname === '/sw.js'
    ) return;

    // 1) Aset statis: stale-while-revalidate
    if (isCacheableAsset(url)) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(async (cache) => {
                const cached = await cache.match(request);
                const network = fetch(request)
                    .then((res) => {
                        if (res.ok) cache.put(request, res.clone());
                        return res;
                    })
                    .catch(() => cached);
                return cached || network;
            })
        );
        return;
    }

    // 2) Navigasi halaman: network-first
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((res) => {
                    const copy = res.clone();
                    caches.open(PAGE_CACHE).then((cache) => cache.put(request, copy));
                    return res;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    return cached || caches.match('/offline.html');
                })
        );
    }
});

// Pesan dari client: skip waiting saat update versi
self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') self.skipWaiting();
});
