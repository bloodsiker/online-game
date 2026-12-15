<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import InsetFrame from '../influence/InsetFrame.vue';

const { page } = defineProps({ page: { type: Object, required: true } });
const { labels } = page;
const root = ref(null);
const grid = ref(null);
const items = shallowRef(page.items);
const recipes = shallowRef(page.recipes ?? []);
const showRecipes = ref(false);
const selection = ref([]);
const search = ref('');
const busy = ref(false);
const error = ref('');
const result = shallowRef(null);
let observer;

window.itemTooltip = page.tooltips;

const visibleItems = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();
    return items.value.filter(item => item.name.toLocaleLowerCase().includes(query));
});
const selected = (id) => selection.value.some(entry => entry.item.id === id);

const quantityDialog = ref(null);
const picking = shallowRef(null);
const pickCount = ref(1);

function canAdd(item) {
    return !busy.value && !selected(item.id) && selection.value.length < page.slots;
}

function put(item, count) {
    if (!canAdd(item)) return;
    selection.value.push({ item, count: Math.min(item.count, Math.max(1, Math.trunc(Number(count)) || 1)) });
    error.value = '';
    result.value = null;
}

// Стопку из нескольких штук добавляем через маленькое окно «сколько положить», одиночный предмет — сразу.
async function add(item) {
    if (!canAdd(item)) return;
    if (!recipes.value.some(recipe => recipe.components.some(component => component.shareItemId === item.shareItemId))) {
        window.hideItemTooltip?.();
        error.value = labels.not_in_recipe;
        return;
    }
    if (item.count <= 1) return put(item, 1);
    window.hideItemTooltip?.();
    picking.value = item;
    pickCount.value = 1;
    await nextTick();
    quantityDialog.value.showModal();
}

// Раскладка рецепта по стопкам рюкзака: берём из стопок нужного предмета, пока не наберём количество.
function recipeSelection(recipe) {
    const entries = [];
    for (const component of recipe.components) {
        let need = component.count;
        for (const item of items.value) {
            if (need <= 0) break;
            if (item.shareItemId !== component.shareItemId) continue;
            const count = Math.min(item.count, need);
            entries.push({ item, count });
            need -= count;
        }
        if (need > 0) return null;
    }
    return entries.length <= page.slots ? entries : null;
}

function fillRecipe(recipe) {
    const entries = recipeSelection(recipe);
    if (busy.value || !entries) return;
    selection.value = entries;
    error.value = '';
    result.value = null;
    showRecipes.value = false;
}

function confirmPick() {
    put(picking.value, pickCount.value);
    quantityDialog.value.close();
}

function remove(index) {
    selection.value.splice(index, 1);
    error.value = '';
}

function tooltip(event, show) {
    if (typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, show ? 2 : 0);
}

async function gatherIngredients() {
    if (!grid.value || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const center = grid.value.children[4].getBoundingClientRect();
    const animations = Array.from(grid.value.querySelectorAll('button'), button => {
        const start = button.getBoundingClientRect();
        const x = center.left + center.width / 2 - start.left - start.width / 2;
        const y = center.top + center.height / 2 - start.top - start.height / 2;
        return button.animate([
            { transform: 'none', opacity: 1 },
            { transform: `translate(${x}px, ${y}px) scale(.25)`, opacity: 0 },
        ], { duration: 520, easing: 'ease-in', fill: 'forwards' }).finished;
    });
    await Promise.allSettled(animations);
}

async function transform() {
    if (busy.value || !selection.value.length) return;
    busy.value = true;
    error.value = '';
    result.value = null;
    try {
        const response = await window.GameActionRequest.request(page.action, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ingredients: selection.value.map(entry => ({ id: entry.item.id, count: entry.count })),
            }),
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data?.result || !data.state) {
            if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
            error.value = Object.values(data?.errors ?? {}).flat()[0] || data?.message || labels.error;
            return;
        }
        window.hideItemTooltip?.();
        items.value = data.state.items;
        recipes.value = data.state.recipes ?? [];
        window.itemTooltip = data.state.tooltips;
        await gatherIngredients();
        selection.value = [];
        result.value = data.result;

        try {
            window.top.refreshHotbar?.();
            await window.top.refreshGameFrameAfterContainer?.();
        } catch { /* The transformation already succeeded. */ }
    } catch {
        error.value = labels.error;
    } finally {
        busy.value = false;
    }
}

onMounted(() => {
    if (!page.modal) return;
    observer = new ResizeObserver(() => window.parent.resizeItemContainerModal?.(root.value.offsetHeight + 24));
    observer.observe(root.value);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div ref="root" class="combo-cube">
        <p class="combo-cube__hint">{{ labels.hint }}</p>
        <div class="combo-cube__panels">
            <InsetFrame class="combo-cube__panel">
            <form class="combo-cube__panel-content" @submit.prevent="transform">
                <h2>{{ showRecipes ? labels.recipes : labels.ingredients }}</h2>
                <template v-if="!showRecipes">
                <div ref="grid" class="combo-cube__grid">
                    <div v-for="index in page.slots" :key="index" class="combo-cube__slot">
                        <div class="combo-cube__tile" :class="{ 'combo-cube__tile--empty': !selection[index - 1] && !(index === 5 && result) }">
                            <button v-if="selection[index - 1]" type="button" :disabled="busy"
                                    :aria-label="labels.remove + ': ' + selection[index - 1].item.name + ' ×' + selection[index - 1].count"
                                    :data-id="selection[index - 1].item.itemId"
                                    @mouseenter="tooltip($event, true)" @mouseleave="tooltip($event, false)"
                                    @click="remove(index - 1)">
                                <img :src="selection[index - 1].item.image" alt="" draggable="false">
                                <span v-if="selection[index - 1].count > 1" class="combo-cube__count" aria-hidden="true">{{ selection[index - 1].count }}</span>
                            </button>
                            <template v-else-if="index === 5 && result">
                                <a class="combo-cube__reward" :href="result.url" target="_blank" rel="noopener">
                                    <img :src="result.image" :alt="result.name">
                                    <span v-if="result.count > 1" class="combo-cube__count">{{ result.count }}</span>
                                </a>
                                <span class="combo-cube__burst" aria-hidden="true">
                                    <i v-for="spark in 16" :key="spark" :style="{ '--angle': (spark * 22.5) + 'deg' }"></i>
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="combo-cube__action">
                    <b class="butt1 pointer"><b><button class="butt1" type="submit" :disabled="busy || !selection.length">{{ labels.transform }}</button></b></b>
                </div>
                <div class="combo-cube__action">
                    <b class="butt1 pointer"><b><button class="butt1" type="button" :disabled="busy" @click="showRecipes = true">{{ labels.recipes }} ({{ recipes.length }})</button></b></b>
                </div>
                </template>
                <template v-else>
                    <div class="combo-cube__action combo-cube__action--top">
                        <b class="butt1 pointer"><b><button class="butt1" type="button" @click="showRecipes = false">{{ labels.back }}</button></b></b>
                    </div>
                    <ul v-if="recipes.length" class="combo-cube__recipes">
                        <li v-for="recipe in recipes" :key="recipe.id" class="combo-cube__recipe">
                            <span v-if="recipe.random" class="combo-cube__mini combo-cube__mini--reward combo-cube__mini--random"
                                  :title="labels.random_reward">?</span>
                            <span v-else class="combo-cube__mini combo-cube__mini--reward" :data-id="'s' + recipe.rewards[0].shareItemId"
                                  @mouseenter="tooltip($event, true)" @mouseleave="tooltip($event, false)">
                                <img :src="recipe.rewards[0].image" alt="">
                                <span v-if="recipe.rewards[0].count > 1" class="combo-cube__count">{{ recipe.rewards[0].count }}</span>
                            </span>
                            <div class="combo-cube__recipe-body">
                                <b class="combo-cube__recipe-name">{{ recipe.name }}</b>
                                <div v-if="recipe.random" class="combo-cube__recipe-pool">
                                    <span>{{ labels.random_reward }}:</span>
                                    <span v-for="item in recipe.rewards" :key="item.shareItemId" class="combo-cube__mini" :data-id="'s' + item.shareItemId"
                                          @mouseenter="tooltip($event, true)" @mouseleave="tooltip($event, false)"><img :src="item.image" :alt="item.name"></span>
                                </div>
                                <ul class="combo-cube__recipe-parts">
                                    <li v-for="part in recipe.components" :key="part.shareItemId"
                                        :class="{ 'combo-cube__recipe-part--missing': part.owned < part.count }">
                                        <span class="combo-cube__mini" :data-id="'s' + part.shareItemId"
                                              @mouseenter="tooltip($event, true)" @mouseleave="tooltip($event, false)"><img :src="part.image" :alt="part.name"></span>
                                        <span class="combo-cube__recipe-need" :title="labels.need_owned">{{ part.count }}/{{ part.owned }}</span>
                                    </li>
                                </ul>
                            </div>
                            <b class="butt2 pointer" :class="{ disabled: busy || !recipeSelection(recipe) }"><b><button type="button"
                                    :disabled="busy || !recipeSelection(recipe)"
                                    :title="recipeSelection(recipe) ? labels.add_to_cube : labels.not_enough"
                                    :aria-label="labels.add_to_cube + ': ' + recipe.name" @click="fillRecipe(recipe)">{{ labels.add }}</button></b></b>
                        </li>
                    </ul>
                    <p v-else class="combo-cube__hint">{{ labels.no_recipes }}</p>
                </template>
            </form>
            </InsetFrame>

            <InsetFrame class="combo-cube__panel">
            <section class="combo-cube__panel-content">
                <h2>{{ labels.inventory }}</h2>
                <div class="hotbar-picker-search">
                    <div class="b-filter">
                        <span class="b-filter__icon" aria-hidden="true"></span>
                        <div class="ff__input-wrap">
                            <div class="ff__input-wrap-inner">
                                <div class="ff__input-wrap-input">
                                    <input id="filterField" v-model="search" type="text" autocomplete="off"
                                           :placeholder="labels.search" :aria-label="labels.search">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <ul class="combo-cube__items">
                    <li v-for="item in visibleItems" :key="item.id" class="combo-cube__tile">
                        <button type="button" :data-id="item.itemId" :aria-label="item.name + (item.count > 1 ? ' ×' + item.count : '')"
                                :disabled="busy || selected(item.id) || selection.length >= page.slots"
                                @mouseenter="tooltip($event, true)" @mouseleave="tooltip($event, false)" @click="add(item)">
                            <img :src="item.image" alt="" draggable="false">
                            <span v-if="item.count > 1" class="combo-cube__count" aria-hidden="true">{{ item.count }}</span>
                        </button>
                    </li>
                </ul>
                <p v-if="!visibleItems.length">{{ labels.empty }}</p>
            </section>
            </InsetFrame>
        </div>
        <dialog ref="quantityDialog" class="combo-cube__dialog" aria-labelledby="combo-cube-dialog-title" @close="picking = null">
            <form v-if="picking" class="popup_global_container" @submit.prevent="confirmPick">
                <div class="popup-top-left"><div class="popup-top-right"><div class="popup-top-center">
                    <h1 id="combo-cube-dialog-title" class="popup_global_title">{{ labels.add_title }}</h1>
                </div></div>
                    <button type="button" class="popup_global_close_btn" :aria-label="labels.close" :title="labels.close" @click="quantityDialog.close()"></button>
                </div>
                <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content">
                    <div class="combo-cube__dialog-item"><img :src="picking.image" alt=""><b>{{ picking.name }}</b></div>
                    <label class="combo-cube__dialog-label" for="combo-cube-quantity">{{ labels.how_many }}</label>
                    <div class="combo-cube__dialog-quantity">
                        <button type="button" class="combo-cube__step" :disabled="pickCount <= 1" :aria-label="'−1'" @click="pickCount--"><span>−</span></button>
                        <div class="ff__input-wrap combo-cube__dialog-input"><div class="ff__input-wrap-inner"><div class="ff__input-wrap-input">
                            <input id="combo-cube-quantity" v-model.number="pickCount" type="number" min="1" :max="picking.count" required autofocus>
                        </div></div></div>
                        <button type="button" class="combo-cube__step" :disabled="pickCount >= picking.count" :aria-label="'+1'" @click="pickCount++"><span>+</span></button>
                        <span class="combo-cube__dialog-total">/ {{ picking.count }}</span>
                        <button type="button" class="combo-cube__step" @click="pickCount = picking.count"><span>{{ labels.all }}</span></button>
                    </div>
                    <div class="combo-cube__dialog-buttons">
                        <b class="butt1 pointer"><b><button class="butt1" type="submit">{{ labels.add }}</button></b></b>
                        <b class="butt1 pointer"><b><button class="butt1" type="button" @click="quantityDialog.close()">{{ labels.cancel }}</button></b></b>
                    </div>
                </div></div></div>
                <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
            </form>
        </dialog>
        <p v-if="error" class="combo-cube__error" role="alert">{{ error }}</p>
        <div v-if="result" class="combo-cube__result" role="status">
            <b>{{ labels.received }} {{ (result.rewards ?? [result]).map(item => item.name + ' ×' + item.count).join(', ') }}</b>
        </div>
    </div>
</template>
