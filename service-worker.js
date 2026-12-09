const CACHE_NAME = 'mafar-dist-cache-v1';
const urlsToCache = [
  'dis.php',
  'process_distribution.php',
  'assets/bootstrap/css/bootstrap.min.css',
  'assets/bootstrap/js/bootstrap.bundle.min.js',
  'assets/icons/icon-192.png',
  'assets/icons/icon-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(urlsToCache))
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
    )
  );
});

self.addEventListener('fetch', (event) => {
  event.respondWith(
    caches.match(event.request).then(response => response || fetch(event.request))
      .catch(() => new Response('Offline: Resource not available'))
  );
});
