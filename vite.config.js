import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ command }) => ({
    // `npm run dev` serves the CSS from its own address: /fonts and /images have to be found there too.
    publicDir: command === 'serve' ? 'public' : false,
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/home.css',
                'resources/js/app.js',
                'resources/js/home.js',
                'resources/js/coin-chart.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
}));
