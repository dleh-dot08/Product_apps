self.addEventListener('push', (event) => {
  if (!event.data) return;

  let payload = {
    title: 'AQPA Driver',
    body: 'Ada pembaruan tugas baru.',
    url: '/driver-pwa/',
  };

  try {
    const data = event.data.json();
    payload = {
      title: data.title || payload.title,
      body: data.body || data.message || payload.body,
      url: data.url || (data.task_id ? `/driver-pwa/tasks/${data.task_id}` : payload.url),
    };
  } catch {
    payload.body = event.data.text() || payload.body;
  }

  const options = {
    body: payload.body,
    icon: '/driver-pwa/pwa-192x192.png',
    badge: '/driver-pwa/pwa-192x192.png',
    vibrate: [200, 100, 200],
    data: { url: payload.url },
  };

  event.waitUntil(self.registration.showNotification(payload.title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = event.notification.data?.url || '/driver-pwa/';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url.includes('/driver-pwa') && 'focus' in client) {
          client.navigate(targetUrl);
          return client.focus();
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});
