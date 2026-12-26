/* Keeps the interface, the photos already seen and the last menus on the phone.
   Pages of the team, accounts, orders and payments are never stored. */
const VERSION = 'v2';
const SHELL = `shell-${VERSION}`;
const PAGES = `pages-${VERSION}`;
const IMAGES = `images-${VERSION}`;
const OFFLINE = '/offline.html';
const PUBLIC_PAGES = [/^\/$/, /^\/r\/[^/]+(\/commander)?$/, /^\/menu\/[^/]+\/table\/[^/]+(\/[^/]+)?$/];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL).then((cache) => cache.addAll([OFFLINE, '/brand/logo-light.svg'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys()
        .then((names) => Promise.all(names.filter((name) => ![SHELL, PAGES, IMAGES].includes(name)).map((name) => caches.delete(name))))
        .then(() => self.clients.claim()));
});

async function store(name, request, response, limit) {
    const cache = await caches.open(name);
    await cache.put(request, response);
    const saved = await cache.keys();
    await Promise.all(saved.slice(0, Math.max(0, saved.length - limit)).map((old) => cache.delete(old)));
}

async function cacheFirst(event, name, limit) {
    const saved = await caches.match(event.request);
    if (saved) return saved;
    const response = await fetch(event.request);
    if (response.ok) event.waitUntil(store(name, event.request, response.clone(), limit));
    return response;
}

async function page(event, keep) {
    try {
        const response = await fetch(event.request);
        if (keep && response.ok && !response.redirected) event.waitUntil(store(PAGES, event.request, response.clone(), 12));
        return response;
    } catch {
        return (keep && await caches.match(event.request)) || caches.match(OFFLINE);
    }
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(page(event, !url.search && PUBLIC_PAGES.some((pattern) => pattern.test(url.pathname))));
    } else if (/^\/(build|brand)\//.test(url.pathname)) {
        event.respondWith(cacheFirst(event, SHELL, 60));
    } else if (/^\/storage\/(dishes|covers|logos)\//.test(url.pathname)) {
        event.respondWith(cacheFirst(event, IMAGES, 120));
    }
});
