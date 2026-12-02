// Lightweight PWA Service Worker for Portal SMA Negeri Benlutu
// Network-first passthrough so CSRF tokens & live attendance data are never stale.
const SW_VERSION = 'smanben-pwa-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    // Only handle GET same-origin requests; let the network serve live Laravel responses.
    if (event.request.method !== 'GET') return;
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) return;
    event.respondWith(fetch(event.request));
});
