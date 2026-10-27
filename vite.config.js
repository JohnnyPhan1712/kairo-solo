import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/kairo.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    // Cổng riêng để chạy song song với bản của nhóm (5173)
    server: { port: 5174, strictPort: true },
});
