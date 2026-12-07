/* WearDay Storefront Service Worker for FCM HTTP v1 Web Push Notifications */

self.addEventListener("push", (event) => {
  if (!event.data) return;

  let payload = {};
  try {
    payload = event.data.json();
  } catch {
    payload = { notification: { title: "WearDay", body: event.data.text() } };
  }

  const notification = payload.notification || {};
  const data = payload.data || {};
  const title = notification.title || data.title || "WearDay Notification";
  const body = notification.body || data.body || "";
  const link = data.link || (payload.fcmOptions && payload.fcmOptions.link) || "/account/notifications";

  const options = {
    body,
    icon: "/android-chrome-192x192.png",
    badge: "/favicon-32x32.png",
    tag: data.notification_id || undefined,
    data: {
      link,
      type: data.type || "info",
      notification_id: data.notification_id || null,
    },
  };

  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener("notificationclick", (event) => {
  event.notification.close();

  const rawLink = event.notification?.data?.link || "/account/notifications";
  const targetUrl = new URL(rawLink, self.location.origin).href;

  event.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url === targetUrl && "focus" in client) {
          return client.focus();
        }
      }
      if (self.clients.openWindow) {
        return self.clients.openWindow(targetUrl);
      }
      return undefined;
    })
  );
});
