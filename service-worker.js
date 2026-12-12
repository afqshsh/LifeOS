'use strict';

const CACHE_NAME = 'lifeos-static-v1';
const APP_ROOT = new URL('./', self.location.href);
const OFFLINE_URL = new URL('offline.html', APP_ROOT);
const MANIFEST_URL = new URL('manifest.webmanifest', APP_ROOT);
const PRECACHE_URLS = [
    'assets/css/app.css',
    'assets/js/app.js',
    'assets/icons/icon-192.png',
    'assets/icons/icon-512.png',
    'manifest.webmanifest',
    'offline.html',
].map((path) => new URL(path, APP_ROOT).href);

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key.startsWith('lifeos-static-') && key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET' || new URL(request.url).origin !== self.location.origin) {
        return;
    }

    const url = new URL(request.url);
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    if (url.pathname === MANIFEST_URL.pathname) {
        event.respondWith(
            caches.match(MANIFEST_URL).then((cached) => cached || fetch(request))
        );
        return;
    }

    const assetPrefix = new URL('assets/', APP_ROOT).pathname;
    if (
        url.pathname.startsWith(assetPrefix)
        && ['style', 'script', 'image', 'font'].includes(request.destination)
    ) {
        event.respondWith(
            caches.match(request, { ignoreSearch: true }).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }
                    return response;
                });
            })
        );
    }
});
