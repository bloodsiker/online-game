<script setup>
import { computed, nextTick, onMounted, ref, shallowRef, watch } from 'vue';

const { page } = defineProps({ page: { type: Object, required: true } });
const pickerOnly = page.pickSlot > 0;
const labels = page.labels;
const slots = shallowRef(page.slots);
const activeSlot = ref(pickerOnly ? page.pickSlot : null);
const search = ref('');
const query = computed(() => search.value.trim().toLocaleLowerCase());
const sections = computed(() => [
    { type: 'item', id: 'item_list', target: '#hotbar-picker-items', entries: matching(page.items), empty: labels.noItems },
    { type: 'skill', id: 'skill_list', target: '#hotbar-picker-skills', entries: matching(page.skills), empty: labels.noSkills },
]);
const searchField = ref(null);
const pending = ref(false);
const error = ref('');
const skillTip = shallowRef(null);
const skillTooltip = ref(null);
const tipPosition = ref({});
const popup = document.getElementById('artifactsPopup');
let slotTrigger;

function matching(entries) {
    return entries.filter(entry => entry.name.toLocaleLowerCase().includes(query.value));
}

function openPicker(slot, event) {
    error.value = '';
    slotTrigger = event.currentTarget;
    activeSlot.value = slot;
    nextTick(() => searchField.value?.focus());
}

function closePicker() {
    hideTooltips();
    activeSlot.value = null;
    error.value = '';
    if (pickerOnly) {
        window.parent?.closeHotbarPicker?.();
    } else {
        slotTrigger?.focus();
    }
}

function hideTooltips() {
    skillTip.value = null;
    window.hideItemTooltip?.();
}

watch(activeSlot, slot => { popup.hidden = slot === null; });
watch(search, hideTooltips);
onMounted(() => {
    if (pickerOnly) searchField.value?.focus();
});

function resetSearch() {
    search.value = '';
    searchField.value?.focus();
}

function moveSkillTooltip(event) {
    const tooltip = skillTooltip.value;
    if (!tooltip) return;

    const gap = 12;
    const left = event.clientX + gap + tooltip.offsetWidth <= window.innerWidth - 8
        ? event.clientX + gap : event.clientX - tooltip.offsetWidth - gap;
    const top = event.clientY + gap + tooltip.offsetHeight <= window.innerHeight - 8
        ? event.clientY + gap : event.clientY - tooltip.offsetHeight - gap;

    tipPosition.value = { left: `${Math.max(8, left)}px`, top: `${Math.max(8, top)}px` };
}

function showTooltip(type, entry, event) {
    if (type === 'item') {
        if (typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, 2);
        return;
    }

    skillTip.value = entry;
    nextTick(() => moveSkillTooltip(event));
}

async function changeSlot(slot, entry, type) {
    if (pending.value) return;
    pending.value = true;
    error.value = '';

    try {
        const response = await window.GameActionRequest.request(entry ? page.setUrl : `${page.clearBaseUrl}/${slot}`, {
            method: entry ? 'POST' : 'DELETE',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: entry ? JSON.stringify({ slot, entity_type: type, entity_id: entry.id }) : undefined,
        });
        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
            error.value = result.message || labels.error;
            if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
            return;
        }
    } catch {
        error.value = labels.error;
        return;
    } finally {
        pending.value = false;
    }

    slots.value = slots.value.map(current => current.slot === slot
        ? { slot, empty: !entry, name: entry?.name, image: entry?.image }
        : current);
    window.parent?.refreshHotbar?.();
    if (entry && activeSlot.value === slot) closePicker();
}
</script>

<template>
    <template v-if="!pickerOnly">
        <Teleport to="#hotbar-slot-list-host">
            <ul id="hotbar-slot-list" class="lscroll backpack_list connected-sortable clearfix" role="list" :aria-busy="pending">
                <li v-for="slot in slots" :key="slot.slot" :data-slot="slot.slot" :class="{ 'hotbar-filled-slot': !slot.empty }">
                    <button v-if="slot.empty" type="button" class="user-effects-set__add"
                            :class="{ 'user-effects-set-active': activeSlot === slot.slot }" :disabled="pending"
                            :aria-label="`${labels.add} (${slot.slot})`" :title="`${labels.add} (${slot.slot})`"
                            @click="openPicker(slot.slot, $event)"></button>
                    <template v-else>
                        <img class="hotbar-slot-picture" :src="slot.image || page.emptyImage" :alt="slot.name || ''" :title="slot.name">
                        <button type="button" class="hotbar-slot-remove" :title="labels.remove" :disabled="pending"
                                :aria-label="`${labels.remove} (${slot.slot})`" @click="changeSlot(slot.slot)">×</button>
                        <div class="hotbar-slot-number">{{ slot.slot }}</div>
                    </template>
                </li>
            </ul>
        </Teleport>
        <Teleport to="#hotbar-slot-error">
            <div v-if="activeSlot === null && error" class="hotbar-picker-error" role="alert">{{ error }}</div>
        </Teleport>
    </template>

    <Teleport to="#hotbar-picker-close">
        <button type="button" class="popup_global_close_btn" :aria-label="labels.close" :title="labels.close"
                @click="closePicker"></button>
    </Teleport>

    <Teleport to="#hotbar-picker-search">
        <div class="hotbar-picker-search">
            <div class="b-filter">
                <span class="b-filter__icon" aria-hidden="true"></span>
                <button v-if="search" type="button" class="b-filter__reset" :aria-label="labels.reset" :title="labels.reset"
                        @click="resetSearch"></button>
                <div class="ff__input-wrap">
                    <div class="ff__input-wrap-inner">
                        <div class="ff__input-wrap-input">
                            <input id="filterField" ref="searchField" v-model="search" type="text" autocomplete="off"
                                   :aria-label="labels.search" :placeholder="labels.searchPlaceholder">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>

    <Teleport v-for="section in sections" :key="section.type" :to="section.target">
        <ul :id="section.id" class="lscroll backpack_list connected-sortable clearfix user-effects-set__items" role="list"
            :aria-busy="pending">
            <li v-for="entry in section.entries" :key="entry.id" class="item hotbar-pickable">
                <button type="button" :data-id="entry.id" :aria-label="entry.name" :disabled="pending || activeSlot === null"
                        @click="changeSlot(activeSlot, entry, section.type)" @mouseenter="showTooltip(section.type, entry, $event)"
                        @mousemove="section.type === 'skill' && moveSkillTooltip($event)" @mouseleave="hideTooltips">
                    <img class="hotbar-slot-picture" :src="entry.image || page.emptyImage" alt="">
                    <span v-if="entry.count > 1" class="bpdig" aria-hidden="true">{{ entry.count }}</span>
                    <span v-if="entry.mana > 0" class="hotbar-spell-mana" :title="labels.mana">{{ entry.mana }}</span>
                </button>
            </li>
            <li v-if="section.entries.length === 0" class="hotbar-picker-empty">{{ query ? labels.notFound : section.empty }}</li>
        </ul>
    </Teleport>

    <Teleport to="#hotbar-picker-error">
        <div v-if="activeSlot !== null && error" class="hotbar-picker-error" role="alert">{{ error }}</div>
    </Teleport>

    <div v-if="skillTip" ref="skillTooltip" class="hotbar-skill-tooltip" role="tooltip" :style="tipPosition">
        <div class="hotbar-skill-tooltip__name">{{ skillTip.name }}</div>
        <div class="hotbar-skill-tooltip__kind">{{ skillTip.kind }}</div>
        <div>{{ skillTip.description || labels.noDescription }}</div>
        <div v-if="skillTip.mana || skillTip.cooldown || skillTip.damage || skillTip.healing" class="hotbar-skill-tooltip__stats">
            <div v-if="skillTip.mana">{{ labels.mana }}: <b>{{ skillTip.mana }}</b></div>
            <div v-if="skillTip.cooldown">{{ labels.cooldown }} <b>{{ skillTip.cooldown }} {{ labels.seconds }}</b></div>
            <div v-if="skillTip.damage">{{ labels.damage }} <b>{{ skillTip.damage }}</b></div>
            <div v-if="skillTip.healing">{{ labels.healing }} <b>{{ skillTip.healing }}</b></div>
        </div>
        <!-- Rendered by the existing escaped Blade partial for skill effects. -->
        <div v-if="skillTip.effectsHtml" class="hotbar-skill-tooltip__effects" v-html="skillTip.effectsHtml"></div>
    </div>
</template>
