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
                'resources/js/item-container/app.js', 'resources/js/combo-cube/app.js', 'resources/js/backpack/bag.js', 'resources/js/backpack/equip.js',
                'resources/js/stat-points/app.js', 'resources/js/hotbar-slots/app.js', 'resources/js/character-stats/app.js', 'resources/js/character-tutorial/app.js',
                'resources/js/shop/app.js', 'resources/js/trade/app.js', 'resources/js/clan/app.js', 'resources/js/location/app.js', 'resources/js/location/admin-visuals.js', 'resources/js/chest/app.js',
                'resources/js/secret-knowledge/app.js', 'resources/js/location-loot/app.js', 'resources/js/who/app.js', 'resources/js/tool-workshop/app.js', 'resources/js/warehouse/app.js', 'resources/js/blacksmith/app.js', 'resources/js/auction/app.js', 'resources/js/post/app.js', 'resources/js/player-trade/app.js', 'resources/js/quests/app.js', 'resources/js/settings/app.js',
                'resources/js/chat/shell.js', 'resources/js/chat/feed.js', 'resources/js/chat/input.js',
                'resources/js/location-events/app.js', 'resources/js/map-frame/app.js', 'resources/js/reputation-exchange/app.js', 'resources/js/trophy-exchange/app.js',
                'resources/js/npc-dialogue/app.js',
                'resources/js/npc/app.js',
                'resources/js/bank/app.js',
                'resources/js/stock/app.js', 'resources/js/rating/app.js', 'resources/js/reputation/app.js', 'resources/js/prison/app.js',
                'resources/js/professions/app.js', 'resources/js/influence/app.js', 'resources/js/influence-shop/app.js', 'resources/js/events/app.js',
                'resources/js/premium/app.js', 'resources/js/premium/topup.js', 'resources/js/premium/order.js',
                'resources/js/clan-structures/app.js',
                'resources/js/gifts/app.js', 'resources/js/holiday-gifts/app.js', 'resources/js/healing/app.js', 'resources/js/gathering/app.js', 'resources/js/maps-overview/app.js', 'resources/js/festival/app.js', 'resources/js/referral/app.js', 'resources/js/referral/frame.js',
                'resources/js/friends/app.js', 'resources/js/friends/frame.js',
                'resources/js/party/app.js', 'resources/js/mage-trainer/app.js',
                'resources/js/magic-skills/app.js', 'resources/js/fights/app.js', 'resources/js/battle/app.js', 'resources/js/hero/app.js'],
            refresh: true,
        }),
    ],
});
