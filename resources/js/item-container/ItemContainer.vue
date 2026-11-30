<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import ItemContainerRow from './ItemContainerRow.vue';

const { page } = defineProps({ page: { type: Object, required: true } });
const state = shallowRef(page.state);
const status = shallowRef(page.status);
const busy = ref(false);
let statusTimer;
let modalSizeObserver;

window.itemTooltip = state.value.tooltips;

function showStatus(text, error = false) {
    window.clearTimeout(statusTimer);
    status.value = { text, error };
    statusTimer = window.setTimeout(() => { status.value = { text: '', error }; }, error ? 5000 : 2500);
}

function updateGameFrames(refreshHotbar) {
    if (refreshHotbar) {
        window.top.refreshHotbar?.();
    }
    return window.top.refreshGameFrameAfterContainer?.();
}

async function moveItem(item, quantity, deposit) {
    if (busy.value) return;
    busy.value = true;

    try {
        const payload = deposit ? { item_id: item.id, quantity } : { quantity };
        const response = await window.GameActionRequest.request(item.actionUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });
        const data = await response.json().catch(() => null);

        if (!response.ok || !data?.ok || !data.state) {
            if (response.status === 401 || response.status === 419) {
                window.gameSessionGuard?.check();
            }
            const [error] = Object.values(data?.errors ?? {}).flat();
            showStatus(error || data?.message || page.labels.requestError, true);
            return;
        }

        window.hideItemTooltip?.();
        window.itemTooltip = data.state.tooltips;
        state.value = data.state;
        showStatus(data.message);

        // The transfer has already succeeded even if a game frame is unavailable.
        await Promise.resolve().then(() => updateGameFrames(data.hotbar_refresh)).catch(() => {});
    } catch {
        showStatus(page.labels.requestError, true);
    } finally {
        busy.value = false;
    }
}

onMounted(() => {
    if (!page.modal) return;
    const root = document.getElementById('item-container-root');
    modalSizeObserver = new ResizeObserver(() => {
        const height = Math.ceil(root.getBoundingClientRect().height) + 24;
        window.parent.resizeItemContainerModal?.(height);
    });
    modalSizeObserver.observe(root);
});

onBeforeUnmount(() => {
    modalSizeObserver?.disconnect();
    window.clearTimeout(statusTimer);
});
</script>

<template>
    <Teleport to="#item-container-capacity">{{ state.capacity }}</Teleport>

    <Teleport to="#item-container-message">
        <p class="item-container__status"
           :class="[status.error ? 'redd' : 'grnn', { 'is-visible': status.text }]"
           role="status" aria-live="polite">{{ status.text }}</p>
    </Teleport>

    <Teleport v-for="(panel, id) in state.panels" :key="id" :to="`#item-container-${id}`">
        <ul class="item-container__list" :aria-busy="busy">
            <ItemContainerRow v-for="item in panel.items" :key="item.id" :item="item"
                              :labels="page.labels" :action-label="panel.button" :busy="busy"
                              @move="moveItem(item, $event, id === 'backpack')" />
            <li v-if="panel.items.length === 0">{{ panel.empty }}</li>
        </ul>
    </Teleport>
</template>
