self.addEventListener('push', (event) => {
    event.waitUntil(
        self.registration.showNotification('Masih ada yang belum menyala', {
            body: 'Nyalakan sebelum hari berganti.',
            icon: '/icons/icon-192.png',
            tag: 'reminder',
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(
        self.clients.matchAll({ type: 'window' }).then(async (windows) => {
            if (!windows.length) {
                return self.clients.openWindow('/');
            }

            const client = await windows[0].focus();

            return client.navigate('/').catch(() => client);
        }),
    );
});
