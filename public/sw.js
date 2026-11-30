self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    let payload = {};

    if (event.data) {
        try {
            payload = event.data.json();
        } catch (_err) {
            payload = {
                title: 'SIGMA LAZ Al-Azhar',
                body: event.data.text(),
            };
        }
    }

    const title = payload.title || 'SIGMA LAZ Al-Azhar';
    const options = {
        body: payload.body || 'Ada pembaruan pengajuan di SIGMA.',
        icon: '/favicon.png',
        badge: '/favicon.png',
        tag: payload.tag || 'sigma-notification',
        requireInteraction: Boolean(payload.require_interaction),
        data: {
            url: payload.url || '/dashboard',
            type: payload.type || 'info',
        },
    };

    const tasks = [self.registration.showNotification(title, options)];

    if (typeof payload.unread_count === 'number' && self.navigator) {
        if (payload.unread_count > 0 && typeof self.navigator.setAppBadge === 'function') {
            tasks.push(
                Promise.resolve(self.navigator.setAppBadge(payload.unread_count)).catch(() => {})
            );
        } else if (payload.unread_count === 0 && typeof self.navigator.clearAppBadge === 'function') {
            tasks.push(
                Promise.resolve(self.navigator.clearAppBadge()).catch(() => {})
            );
        }
    }

    event.waitUntil(Promise.all(tasks));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url) || '/dashboard';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clientList) => {
            const fallbackTarget = new URL('/dashboard', self.location.origin).href;
            let resolvedTarget = fallbackTarget;
            try {
                const parsedTarget = new URL(targetUrl, self.location.origin);
                if (parsedTarget.origin === self.location.origin) {
                    resolvedTarget = parsedTarget.href;
                }
            } catch (_err) {
                resolvedTarget = fallbackTarget;
            }

            for (const client of clientList) {
                try {
                    const clientOrigin = new URL(client.url).origin;
                    if (clientOrigin === self.location.origin) {
                        if ('navigate' in client && typeof client.navigate === 'function') {
                            await client.navigate(resolvedTarget);
                        }
                        if ('focus' in client && typeof client.focus === 'function') {
                            return client.focus();
                        }
                    }
                } catch (_err) {
                    // Ignore malformed client URL and try next
                }
            }

            if (self.clients.openWindow) {
                return self.clients.openWindow(resolvedTarget);
            }

            return undefined;
        })
    );
});
