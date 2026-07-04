// Define un nombre y versión para tu caché
const CACHE_NAME = 'pizzaon-cache-v1';

// Lista de URLs (el "App Shell") que se deben cachear al instalar
const URLS_TO_CACHE = [
  '/pizzaon/',
  '/pizzaon/index.php',
  '/pizzaon/pizzaon.php',
  '/pizzaon/personalizar.php',
  '/pizzaon/pizzaon.js',
  '/pizzaon/pizzaon.css',
  '/pizzaon/img/assets/pizzaon.json',
  '/pizzaon/img/assets/fondo_info.png',
  '/pizzaon/img/assets/nuestramasa.png',
  '/pizzaon/manifest.json'
  // No satures el caché inicial con todas las fotos de pizzas,
  // se cachearán la primera vez que se pidan (en el evento 'fetch').
];
// Evento 'install': Se dispara cuando el SW se instala por primera vez.
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => {
        console.log('Cache abierto. Cacheando el App Shell...');
        return cache.addAll(URLS_TO_CACHE);
      })
      .then(() => {
        // Forza al nuevo Service Worker a activarse inmediatamente
        return self.skipWaiting();
      })
  );
});

// Evento 'activate': Se dispara cuando el SW se activa.
// Aquí limpiamos cachés viejos si la versión (CACHE_NAME) cambió.
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cacheName) => {
          if (cacheName !== CACHE_NAME) {
            console.log('Borrando caché antiguo:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => {
        // Toma control de todas las pestañas abiertas
        return self.clients.claim();
    })
  );
});

// Evento 'fetch': Se dispara cada vez que la PWA pide un recurso (JS, CSS, HTML, img)
self.addEventListener('fetch', (event) => {
  const url = new URL(event.request.url);

  // Estrategia: Stale-While-Revalidate (Rápido y actualizado)
  // Para las páginas PHP y la ruta principal:
  // 1. Responde desde el CACHÉ (rápido).
  // 2. En paralelo, busca en la RED la versión nueva.
  // 3. Si la encuentra, la guarda en caché para la *próxima* visita.
  if (url.pathname.endsWith('.php') || url.pathname === '/pizzaon/') {
    event.respondWith(
      caches.open(CACHE_NAME).then((cache) => {
        return cache.match(event.request).then((cachedResponse) => {
          const fetchPromise = fetch(event.request).then((networkResponse) => {
            if (networkResponse.ok) {
              cache.put(event.request, networkResponse.clone());
            }
            return networkResponse;
          });
          // Devuelve lo del caché si existe, si no, espera a la red.
          return cachedResponse || fetchPromise;
        });
      })
    );
  }
  
  // Estrategia: Cache-First (Primero caché)
  // Para todos los demás assets (JS, CSS, imágenes, JSONs, fuentes):
  // 1. Busca en el CACHÉ.
  // 2. Si está, lo devuelve.
  // 3. Si no está, lo busca en la RED, lo guarda en caché y lo devuelve.
  else {
    event.respondWith(
      caches.match(event.request).then((response) => {
        return response || fetch(event.request).then((networkResponse) => {
          if (networkResponse.ok) {
            let responseToCache = networkResponse.clone();
            caches.open(CACHE_NAME).then((cache) => {
              cache.put(event.request, responseToCache);
            });
          }
          return networkResponse;
        });
      })
    );
  }
});