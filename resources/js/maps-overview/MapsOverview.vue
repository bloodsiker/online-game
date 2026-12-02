<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import MapNode from './MapNode.vue';
import { t } from '../shop/display.js';
defineProps({ page: Object });
let pending;
async function openCatalog(node, kind) {
    const host = window.parent;
    const open = kind === 'monsters' ? host.openMapMonstersModal : host.openMapResourcesModal;
    if (typeof open !== 'function') return;
    pending?.abort();
    const request = new AbortController();
    pending = request;
    open({ map: node.name });
    const modal = host.document.getElementById('pts-modal');
    const mode = `map-${kind}`;
    function stillOpen() {
        return pending === request && !request.signal.aborted
            && (!modal || modal.dataset.mode === mode && modal.style.display !== 'none');
    }
    try {
        const response = await fetch(kind === 'monsters' ? node.monstersUrl : node.resourcesUrl, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: request.signal,
        });
        if (!response.ok) throw new Error('catalog');
        const data = await response.json();
        if (stillOpen()) open({ map: data.map, [kind]: data[kind] || [] });
    } catch (error) {
        if (error.name !== 'AbortError' && stillOpen()) {
            open({ map: node.name, error: t(kind === 'monsters' ? 'Не удалось загрузить список монстров.' : 'Не удалось загрузить список ресурсов.') });
        }
    }
}
function dismiss(event) {
    if (event.key !== 'Escape') return;
    pending?.abort();
    window.parent.closeMapCatalogModal?.();
}
onMounted(() => document.addEventListener('keydown', dismiss));
onBeforeUnmount(() => {
    pending?.abort();
    document.removeEventListener('keydown', dismiss);
});
</script>
<template><main class="map-tree-page">
    <header class="map-tree-header">
        <h1>{{ t('Карты мира') }}</h1>
        <div class="map-tree-stats">
            <span class="map-tree-stat">{{ page.mapsCount }} {{ t('карт') }}</span>
            <span class="map-tree-stat">{{ page.locationsCount }} {{ t('локаций') }}</span>
        </div>
    </header>
    <ul v-if="page.roots.length" class="map-tree"><MapNode v-for="node in page.roots" :key="node.id" :node="node" @catalog="openCatalog" /></ul>
    <div v-else class="map-tree-empty">{{ t('Карты пока не созданы.') }}</div>
</main></template>
