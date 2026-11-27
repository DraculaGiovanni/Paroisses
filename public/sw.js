/* Service worker de l'application paroissiale. */
const CACHE_NAME = 'paroisses-v1';

self.addEventListener('install', () => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)),
      ),
    ).then(() => self.clients.claim()),
  );
});

/* Réseau d'abord, cache uniquement en secours (données paroissiales jamais figées). */
self.addEventListener('fetch', (event) => {
  const request = event.request;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin || url.pathname.startsWith('/p/') === false && url.pathname.startsWith('/build/') === false) {
    return;
  }

  event.respondWith(
    caches.open(CACHE_NAME).then(async (cache) => {
      try {
        const response = await fetch(request);
        if (response.ok) {
          await cache.put(request, response.clone());
        }
        return response;
      } catch (error) {
        const cached = await cache.match(request);
        return cached || Response.error();
      }
    }),
  );
});

self.addEventListener('push', (event) => {
  let payload = {};

  if (event.data) {
    try {
      payload = event.data.json();
    } catch (error) {
      payload = { body: event.data.text() };
    }
  }

  const title = payload.title || 'Actualité de votre paroisse';
  const options = {
    body: payload.body || '',
    icon: payload.icon || '/icons/icon-192.png',
    badge: '/icons/badge-72.png',
    tag: payload.tag || 'paroisse-annonce',
    lang: 'fr',
    data: { url: payload.url || '/' },
  };

  /* Rappels de l'agenda : notification persistante avec vibration. */
  if (Array.isArray(payload.vibrate)) {
    options.vibrate = payload.vibrate;
  }
  if (payload.requireInteraction === true) {
    options.requireInteraction = true;
    options.renotify = true;
  }

  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const url = (event.notification.data && event.notification.data.url) || '/';

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      for (const client of clients) {
        if ('focus' in client) {
          if (client.url !== url && 'navigate' in client) {
            client.navigate(url);
          }
          return client.focus();
        }
      }

      return self.clients.openWindow(url);
    }),
  );
});
