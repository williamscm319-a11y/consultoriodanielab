const CACHE_NAME = 'consultoriodb-v1';
const PRECACHE_URLS = [
  '/',
  '/consultoriodb/assets/css/base.css',
  '/consultoriodb/assets/css/style.css',
  '/consultoriodb/assets/css/modules/appointments.css',
  '/consultoriodb/assets/js/appointments.js',
  '/?r=appointments/calendarEvents',
  'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css',
  'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js',
  'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/locales-all.min.js'
];

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      // Attempt to add all resources to cache. Some cross-origin requests may fail; ignore those failures.
      return Promise.all(PRECACHE_URLS.map(function(url){
        // Normalize the events URL to absolute for same-origin
        const req = (url.startsWith('/')) ? url : url;
        return fetch(req, { credentials: 'include' }).then(function(response){
          if (!response.ok) throw new Error('Bad response');
          return cache.put(req, response.clone());
        }).catch(function(err){
          // ignore individual failures
          console.warn('SW precache: fallo al añadir', url, err);
          return Promise.resolve();
        });
      }));
    })
  );
  // Activate immediately
  self.skipWaiting();
});

self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(keys){
      return Promise.all(keys.map(function(key){
        if (key !== CACHE_NAME) return caches.delete(key);
      }));
    }).then(function(){
      return self.clients.claim();
    })
  );
});

self.addEventListener('fetch', function(event) {
  const req = event.request;
  const url = new URL(req.url);

  // Special handling for the calendar events endpoint: network-first, fallback to cache
  if (url.searchParams && url.searchParams.get('r') === 'appointments/calendarEvents') {
    event.respondWith(
      fetch(req).then(function(networkResponse){
        // Update the cache with fresh data
        const copy = networkResponse.clone();
        caches.open(CACHE_NAME).then(function(cache){ cache.put(req, copy); });
        return networkResponse;
      }).catch(function(){
        return caches.match(req).then(function(cached){
          if (cached) return cached;
          return new Response(JSON.stringify([]), { headers: { 'Content-Type': 'application/json' } });
        });
      })
    );
    return;
  }

  // For navigation requests and documents, try network first then cache
  if (req.mode === 'navigate' || (req.method === 'GET' && req.headers.get('accept') && req.headers.get('accept').includes('text/html'))) {
    event.respondWith(
      fetch(req).then(function(resp){
        // Put in cache for offline
        const copy = resp.clone();
        caches.open(CACHE_NAME).then(function(cache){ cache.put(req, copy); });
        return resp;
      }).catch(function(){
        return caches.match('/').then(function(r){ return r || caches.match(req); });
      })
    );
    return;
  }

  // For other GET requests: try cache first, fallback to network
  if (req.method === 'GET') {
    event.respondWith(
      caches.match(req).then(function(resp){
        return resp || fetch(req).then(function(networkResp){
          // cache the new resource
          caches.open(CACHE_NAME).then(function(cache){
            try { cache.put(req, networkResp.clone()); } catch(e) { /* ignore */ }
          });
          return networkResp;
        }).catch(function(){
          // final fallback: return a generic Response for images or empty
          if (req.destination === 'image') {
            return new Response('', { status: 404, statusText: 'Not found' });
          }
          return new Response('', { status: 404, statusText: 'Not found' });
        });
      })
    );
    return;
  }

  // Default: let browser handle
});
