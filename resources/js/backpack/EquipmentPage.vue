<script setup>
import { onMounted, onUnmounted, ref, shallowRef } from 'vue';
import { everySecond } from '../shared/timers.js';
import EquippedItem from './EquippedItem.vue';
import GameHeading from './GameHeading.vue';
import { changeEquipment, hideTooltip, readBackpackPage, showError, translate as t } from './request';

const props = defineProps({ initialPage: { type: Object, required: true } });
const page = shallowRef(props.initialPage);
const busy = ref(false);
const now = ref(Math.floor(Date.now() / 1000));
const topSlots = ['earring1', 'necklace1', 'helmet', 'necklace2', 'earring2'];
const bodySlots = [
    ['shoulder', 'forearm'], ['hand_left', 'hand_right'],
    ['armor', 'legging'], ['chain_armor', 'shoes'],
];
const jewelry = ['ring1', 'ring2', 'ring3', 'ring4', 'ring5'];
const accessoryRows = [
    ['belt_first', 'belt_second', 'bag_first', 'bag_second'],
    ['cloak', 'quiver'],
];
let timer;
let read;

function enhancementsFor(item) {
    return page.value.tooltips?.[item?.id];
}

function applyPage(next) {
    hideTooltip();
    window.itemTooltip = next.tooltips;
    page.value = next;
    window.top.sendToFrame?.('character-frame', next.hpMp);
}

async function refresh() {
    read?.abort();
    const request = new AbortController();
    read = request;
    try {
        const result = await readBackpackPage(window.location.href, request.signal);
        if (!request.signal.aborted) applyPage(result);
        return true;
    } catch {
        return request.signal.aborted;
    }
}

async function remove(url) {
    if (busy.value) return;
    hideTooltip();
    busy.value = true;
    try {
        await changeEquipment(url, async () => {
            const results = await Promise.allSettled([refresh(), window.parent.reloadBag?.()]);
            if (results.some(result => result.status === 'rejected' || result.value === false)) showError(t('Ошибка'));
        });
    } catch (error) {
        showError(error.message || t('Ошибка'));
    } finally {
        busy.value = false;
    }
}

function tick() {
    const previous = now.value;
    now.value = Math.floor(Date.now() / 1000);
    if (Object.values(page.value.slots).some(({ injury }) => injury && previous < injury.expires && now.value >= injury.expires)) {
        void refresh();
    }
}

onMounted(() => {
    applyPage(page.value);
    const flash = page.value.flash;
    if (flash?.message) showError(flash.message);
    if (flash?.hotbar_refresh) window.top.refreshHotbar?.();
    if (flash?.equip_changed) void window.parent.reloadBag?.();
    window.refreshEquipment = refresh;
    timer = everySecond(tick);
});
onUnmounted(() => {
    read?.abort();
    delete window.refreshEquipment;
    timer?.();
});
</script>

<template>
    <table cellspacing="0" cellpadding="10" width="100%" height="100%" id="item_list" role="presentation" :aria-busy="busy">
        <tbody><tr valign="top"><td width="270">
            <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" role="presentation">
                <tbody>
                    <tr>
                        <td v-for="slot in topSlots" :key="slot" class="item-hero" align="center">
                            <EquippedItem v-bind="page.slots[slot]" :enhancements="enhancementsFor(page.slots[slot].item)" :now="now" :busy="busy" @remove="remove" />
                        </td>
                    </tr>
                    <tr v-for="([left, right], index) in bodySlots" :key="left">
                        <td class="item-hero"><EquippedItem v-bind="page.slots[left]" :enhancements="enhancementsFor(page.slots[left].item)" :now="now" :busy="busy" @remove="remove" /></td>
                        <td v-if="index === 0" class="profile-avatar-cell" align="center" rowspan="4" colspan="3">
                            <div class="profile-avatar-frame">
                                <img class="profile-avatar-frame__image" :src="page.avatar" :alt="page.name">
                            </div>
                        </td>
                        <td class="item-hero"><EquippedItem v-bind="page.slots[right]" :enhancements="enhancementsFor(page.slots[right].item)" :now="now" :busy="busy" @remove="remove" /></td>
                    </tr>
                    <tr>
                        <td v-for="slot in jewelry" :key="slot" class="item-hero" align="center">
                            <EquippedItem v-bind="page.slots[slot]" :enhancements="enhancementsFor(page.slots[slot].item)" :busy="busy" @remove="remove" />
                        </td>
                    </tr>
                    <tr v-for="row in accessoryRows" :key="row[0]">
                        <td colspan="5" align="center" class="equipment-accessories">
                            <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" role="presentation">
                                <tbody><tr>
                                    <td v-for="slot in row" :key="slot" class="item-hero">
                                        <EquippedItem v-bind="page.slots[slot]" :enhancements="enhancementsFor(page.slots[slot].item)" :now="now" :busy="busy" @remove="remove" />
                                    </td>
                                </tr></tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
            <section v-if="page.artifacts.length" class="equipment-artifacts">
                <GameHeading :title="t('Артефакты')" />
                <div class="artifact-grid">
                    <div v-for="item in page.artifacts" :key="item.id" class="item-hero">
                        <EquippedItem :item="item" :enhancements="enhancementsFor(item)" :busy="busy" @remove="remove" />
                    </div>
                </div>
            </section>
            <section v-if="page.souvenirs?.length" class="equipment-artifacts">
                <GameHeading :title="t('Сувениры')" />
                <div class="artifact-grid">
                    <div v-for="item in page.souvenirs" :key="item.id" class="item-hero">
                        <EquippedItem :item="item" :enhancements="enhancementsFor(item)" :busy="busy" @remove="remove" />
                    </div>
                </div>
            </section>
        </td></tr></tbody>
    </table>
</template>
