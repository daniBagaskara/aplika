const CACHE_NAME = 'aplika-static-v4';
const STATIC_ASSETS = [
  '/assets/vendor/bootstrap/bootstrap.min.css',
  '/assets/vendor/bootstrap/bootstrap.bundle.min.js',
  '/assets/vendor/bootstrap-icons/bootstrap-icons.min.css',
  '/assets/vendor/html5-qrcode/html5-qrcode.min.js',
  '/assets/images/aplika-logo.jpg',
  '/assets/images/icon-192.png?v=2',
  '/assets/images/icon-512.png?v=2',
  '/assets/images/icon-maskable-192.png?v=2',
  '/assets/images/icon-maskable-512.png?v=2',
  '/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS))
      .catch(() => null)
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  // Never cache or intercept dynamic QR, scanner, private media, file downloads, or auth endpoints
  if (
    url.searchParams.get('download') === '1' ||
    url.pathname.includes('/qr') ||
    url.pathname.includes('/scanner') ||
    url.pathname.includes('/photo') ||
    url.pathname.includes('/attachment') ||
    url.pathname.includes('/lampiran') ||
    url.pathname.includes('/export') ||
    url.pathname.endsWith('/pdf') ||
    url.pathname.includes('-pdf') ||
    url.pathname.includes('/bukti/') ||
    url.pathname.startsWith('/logout')
  ) {
    return;
  }

  // App CSS & JS: Stale-While-Revalidate so UI updates roll out immediately
  if (url.pathname.startsWith('/assets/css/') || url.pathname.startsWith('/assets/js/')) {
    event.respondWith(
      caches.open(CACHE_NAME).then((cache) =>
        cache.match(request).then((cached) => {
          const networkPromise = fetch(request)
            .then((response) => {
              if (response && response.status === 200) {
                cache.put(request, response.clone());
              }
              return response;
            })
            .catch(() => cached);
          return cached || networkPromise;
        })
      )
    );
    return;
  }

  // Immutable vendor & image assets: Cache-First
  if (url.pathname.startsWith('/assets/') || url.pathname === '/manifest.webmanifest') {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) {
          return cached;
        }
        return fetch(request).then((response) => {
          if (response && response.status === 200) {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
          }
          return response;
        });
      })
    );
    return;
  }

  // HTML navigations: Network-First with offline fallback
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() =>
        new Response(
          '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline — Aplika</title><style>body{font-family:system-ui,-apple-system,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8fafc;color:#0f172a;padding:24px;text-align:center}.card{max-width:360px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;box-shadow:0 4px 16px rgba(15,23,42,.06)}h1{font-size:18px;margin:0 0 8px}p{font-size:14px;color:#475569;margin:0 0 18px}button{background:#0d9488;color:#fff;border:0;border-radius:10px;padding:10px 18px;font-weight:600;cursor:pointer}</style></head><body><div class="card"><h1>Sedang Offline</h1><p>Koneksi internet terputus. Pastikan jaringan aktif lalu muat ulang halaman.</p><button onclick="location.reload()">Coba Lagi</button></div></body></html>',
          { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        )
      )
    );
  }
});
