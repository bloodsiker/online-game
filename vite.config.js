import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        vue(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/homepage.js',
                'resources/js/mini-app/game.js', 'resources/js/mini-app/chat-realtime.js', 'resources/js/mini-app/link-modal.js',
                'resources/js/item-container/app.js', 'resources/js/world-event-widget/app.js',
                'resources/js/stat-points/app.js', 'resources/js/hotbar-slots/app.js', 'resources/js/character-stats/app.js',
                'resources/js/shop/app.js'],
            refresh: true,
        }),
    ],
});
