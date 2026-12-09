const CACHE_NAME = 'offline-cache-v1';
const urlsToCache = [
    '/',
    '/fca/dis.php',
    '/assets/bootstrap/css/bootstrap.min.css',
    '/assets/bootstrap/js/bootstrap.bundle.min.js',
    '/assets/js/main.js',
    '/assets/images/logo-white.png'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
        .then(cache => {
            return Promise.allSettled(
                urlsToCache.map(url => fetch(url).then(res => res.ok && cache.put(url,res.clone())))
            );
        }).then(()=>self.skipWaiting())
        .catch(err=>console.error('Cache install failed:', err))
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys.filter(key => key!==CACHE_NAME).map(key=>caches.delete(key))
            )
        ).then(()=>self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    event.respondWith(
        fetch(event.request)
        .catch(()=>caches.match(event.request).then(resp=>resp || caches.match('/')))
    );
});
