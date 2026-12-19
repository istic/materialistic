import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { iconGenerationPlugin } from './bin/icons/vite-plugin.js';

export default defineConfig({
    plugins: [
        iconGenerationPlugin(),
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/passkeys.js',
                'resources/js/charts.js',
                'resources/js/bookmarklet.js',
                // Static images go through Vite: the deploy only ships public/build/assets.
                'resources/images/gift-icon.png',
                'resources/images/sites/kickstarter.png',
                'resources/images/sites/indiegogo.png',
                'resources/images/sites/fig.png',
                'resources/icons/apple-touch-icon.png',
                'resources/icons/favicon-96x96.png',
                'resources/icons/favicon.ico',
                'resources/icons/favicon.svg',
                'resources/icons/web-app-manifest-192x192.png',
                'resources/icons/web-app-manifest-512x512.png',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
