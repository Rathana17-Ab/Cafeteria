self.addEventListener('push', function (event) {
    if (!event.data) {
        return;
    }

    let payload = {};
    try {
        payload = event.data.json();
    } catch (_) {
        payload = {
            title: 'Campus Dining',
            body: event.data.text(),
            url: '/notifications',
        };
    }

    const title = payload.title || 'Campus Dining';
    const options = {
        body: payload.body || 'You have a new Campus Dining update.',
        icon: payload.icon || '/favicon.svg',
        badge: payload.icon || '/favicon.svg',
        tag: payload.category || 'campusbite-notification',
        data: {
            url: payload.url || '/notifications',
        },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url) || '/notifications';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
            for (const client of windowClients) {
                if (client.url.startsWith(self.location.origin) && 'focus' in client) {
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
