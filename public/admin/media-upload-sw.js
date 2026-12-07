/* Stops the previous background uploader. One file is uploaded from the page itself. */
self.addEventListener('install', function (event) {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        self.clients.claim().then(function () {
            try { indexedDB.deleteDatabase('media-upload'); } catch (e) {}
            return self.registration.unregister();
        })
    );
});
