import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        // Абсолютные пути (/img/...) — файлы из public/, Vite не должен импортировать их как модули.
        vue({ template: { transformAssetUrls: { includeAbsolute: false } } }),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/homepage.js',
                'resources/js/mini-app/game.js', 'resources/js/mini-app/chat-realtime.js', 'resources/js/mini-app/link-modal.js',
                'resources/js/item-container/app.js', 'resources/js/backpack/bag.js', 'resources/js/backpack/equip.js',
                'resources/js/stat-points/app.js', 'resources/js/hotbar-slots/app.js', 'resources/js/character-stats/app.js',
                'resources/js/shop/app.js', 'resources/js/trade/app.js', 'resources/js/clan/app.js', 'resources/js/location/app.js', 'resources/js/chest/app.js',
                'resources/js/secret-knowledge/app.js', 'resources/js/location-loot/app.js', 'resources/js/who/app.js', 'resources/js/tool-workshop/app.js',
                'resources/js/chat/shell.js', 'resources/js/chat/feed.js', 'resources/js/chat/input.js',
                'resources/js/location-events/app.js', 'resources/js/map-frame/app.js', 'resources/js/reputation-exchange/app.js',
                'resources/js/magic-skills/app.js', 'resources/js/fights/app.js', 'resources/js/battle/app.js', 'resources/js/hero/app.js'],
            refresh: true,
        }),
    ],
});
