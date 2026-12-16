const version = 'fit90-public-v2';
const offline = '/offline.html';
const files = [offline, '/icons/fit90-192-v2.png', '/icons/fit90-512-v2.png', '/icons/maskable-512-v2.png'];
self.addEventListener('install', event => {
    event.waitUntil((async () => {
        const cache = await caches.open(version);
        await cache.addAll(files.map(path => new Request(path, {
            credentials: 'omit', cache: 'reload', redirect: 'error'
        })));
        await self.skipWaiting();
    })());
});
self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        for (const name of await caches.keys()) {
            if (name.startsWith('fit90-public-') && name !== version) await caches.delete(name);
        }
        await self.clients.claim();
    })());
});
self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== location.origin) return;
    if (!url.search && files.includes(url.pathname)) {
        event.respondWith(caches.match(url.pathname, {cacheName: version}).then(hit => hit || fetch(request)));
    } else if (request.mode === 'navigate' && !/^\/(api|livewire|storage|build)(\/|$)/.test(url.pathname)
        && !url.pathname.endsWith('/photo')) {
        event.respondWith(fetch(request).catch(async () => {
            const page = await caches.match(offline, {cacheName: version});
            return new Response(page?.body || 'FIT90 offline', {
                status: 503, headers: {'Content-Type': 'text/html; charset=UTF-8', 'Cache-Control': 'no-store'}
            });
        }));
    }
});
