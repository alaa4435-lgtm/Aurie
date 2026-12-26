import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/learner.css',
                // Our own copies of the fonts, one stylesheet per kind of page (resources/fonts)
                'resources/fonts/app.css',
                'resources/fonts/mono.css',
                'resources/fonts/welcome.css',
                'resources/fonts/legal-ar.css',
                'resources/fonts/legal-en.css',
                'resources/fonts/logo.css',
            ],
            refresh: true,
        }),
    ],
});
