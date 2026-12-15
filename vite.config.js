import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(() => {
    return {
        // The app is served from the document root, so assets are addressed
        // relative to the host rather than to a fixed domain. Baking an
        // absolute URL in here would hardcode whichever APP_URL happened to be
        // in .env at build time and break every lazy-loaded route chunk on any
        // other host (localhost, staging, ticketclub.my).
        base: '/build/',
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.jsx'],
                refresh: true,
            }),
        ],
        esbuild: {
            jsx: 'automatic',
        },
    };
});
