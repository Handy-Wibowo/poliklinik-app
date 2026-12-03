import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        // host: true membuat Vite menulis alamat wildcard [::] ke public/hot,
        // yang tidak bisa dibuka browser. hmr.host memaksa alamat yang valid.
        // Untuk akses dari perangkat lain: VITE_HMR_HOST=192.168.x.x npm run dev
        host: true,
        hmr: {
            host: process.env.VITE_HMR_HOST || 'localhost',
        },
        port: 5173,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
