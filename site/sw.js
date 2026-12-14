// Service worker: cache static assets, network-first for pages with an offline fallback.
// Never caches POST requests, API responses, account, admin or payment pages.
const V = 'bs-v1';
const SCOPE = new URL(self.registration.scope).pathname;
const OFFLINE = SCOPE + 'offline';

self.addEventListener('install', e => {
  e.waitUntil(caches.open(V).then(c => c.addAll([OFFLINE, SCOPE + 'assets/css/app.css', SCOPE + 'assets/fonts/Vazirmatn.woff2', SCOPE + 'assets/fonts/Estedad.woff2']).catch(() => {})).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== V).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin) return;
  const p = u.pathname.slice(SCOPE.length - 1);
  if (/^\/(admin|account|api|pay|payment|cart|checkout|login|auth|b\/|c\/|rx\/|waitlist|review|booking)/.test(p)) return;
  if (p.endsWith('.js')) return; // scripts always come fresh from the server (revalidated)
  if (p.startsWith('/assets/') || p.startsWith('/uploads/')) {
    e.respondWith(caches.match(r).then(hit => hit || fetch(r).then(res => {
      if (res.ok) { const copy = res.clone(); caches.open(V).then(c => c.put(r, copy)); }
      return res;
    })));
    return;
  }
  if (r.mode === 'navigate') {
    e.respondWith(fetch(r).catch(() => caches.match(OFFLINE)));
  }
});
