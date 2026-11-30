import { createApp } from 'vue';
import CharacterStats from './CharacterStats.vue';

const mountPoint = document.getElementById('character-stats-app');
const page = window.characterStatsPage;

if (mountPoint && page) {
    const stats = createApp(CharacterStats, { page }).mount(mountPoint);
    window.updateCharacterStats = stats.applySnapshot;
    document.querySelectorAll('[data-character-fallback]').forEach(element => element.remove());
}
