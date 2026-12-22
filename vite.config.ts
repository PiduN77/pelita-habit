import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            refresh: true,
        }),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
        VitePWA({
            // Scope harus `/`, asetnya tetap di `public/build`.
            outDir: 'public',
            buildBase: '/',
            scope: '/',
            registerType: 'autoUpdate',
            injectRegister: null,
            includeManifestIcons: false,
            integration: {
                // Manifest ada di /build; tanpa ini precache 404.
                beforeBuildServiceWorker(options) {
                    for (const entry of options.workbox
                        .additionalManifestEntries ?? []) {
                        if (
                            typeof entry !== 'string' &&
                            entry.url === 'manifest.webmanifest'
                        ) {
                            entry.url = 'build/manifest.webmanifest';
                        }
                    }
                },
            },
            manifest: {
                id: '/',
                name: 'Pelita by Nusarerea',
                short_name: 'Pelita',
                description:
                    'Pelacak kebiasaan harian dengan streak dan heatmap.',
                lang: 'id',
                start_url: '/',
                scope: '/',
                display: 'standalone',
                theme_color: '#1b1b8a',
                background_color: '#f9fafb',
                icons: [
                    {
                        src: '/icons/icon-192.png',
                        sizes: '192x192',
                        type: 'image/png',
                    },
                    {
                        src: '/icons/icon-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                    },
                    {
                        src: '/icons/maskable-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'maskable',
                    },
                ],
            },
            workbox: {
                globDirectory: 'public',
                globPatterns: [
                    'build/assets/*.{js,css,woff2}',
                    'offline.html',
                    'icons/icon-192.png',
                ],
                dontCacheBustURLsMatching: /^build\/assets\//,
                importScripts: ['/push.js'],
                navigateFallback: null,
                cleanupOutdatedCaches: true,
                runtimeCaching: [
                    {
                        urlPattern: ({ request }) =>
                            request.mode === 'navigate',
                        handler: 'NetworkFirst',
                        options: {
                            cacheName: 'pages',
                            cacheableResponse: { statuses: [200] },
                            expiration: { maxEntries: 30 },
                            precacheFallback: { fallbackURL: '/offline.html' },
                        },
                    },
                    {
                        urlPattern: /^https:\/\/fonts\.bunny\.net\//,
                        handler: 'StaleWhileRevalidate',
                        options: {
                            cacheName: 'fonts',
                            expiration: { maxEntries: 20 },
                        },
                    },
                ],
            },
        }),
    ],
});
