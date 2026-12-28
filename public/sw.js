const CACHE_NAME = 'rashi-shell-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)))
        )
    );
    self.clients.claim();
});

// Only the web app is answered here, so that it opens its saved card without
// internet. The dashboard and every other page are left to the browser.
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== location.origin) return;

    const base = new URL('./', location.href).pathname;
    // Always the network first; the cache, which app.js fills, is only for offline.
    const orSaved = (saved, options) => fetch(request).catch(async () => (await caches.match(saved, options)) || Response.error());

    if (request.mode === 'navigate' && url.pathname === `${base}app`) {
        // A weak signal can hang rather than fail, so the saved page takes over after a while.
        const saved = () => caches.match(`${base}webapp/offline.html`);
        const network = fetch(request);
        const tooSlow = new Promise((done) => setTimeout(done, 8000)).then(async () => (await saved()) || network);
        event.respondWith(Promise.race([network, tooSlow]).catch(async () => (await saved()) || Response.error()));
    } else if (url.pathname.startsWith(`${base}webapp/`)) {
        event.respondWith(orSaved(request, { ignoreSearch: true }));
    }
});
