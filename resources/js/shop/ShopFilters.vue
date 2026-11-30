<script setup>
import { computed, ref, watch } from 'vue';
import ShopPanel from './ShopPanel.vue';
import ShopSelect from './ShopSelect.vue';
import { t } from './display.js';

const props = defineProps({
    filter: { type: Object, required: true },
    url: { type: String, required: true },
    categoryId: Number,
    busy: Boolean,
});
const emit = defineEmits(['navigate']);
const levelMode = ref(props.filter.levelMode);
const classId = ref(props.filter.classId ?? '');
const setId = ref(props.filter.setId ?? '');
const sort = ref(props.filter.sort);
watch(() => props.filter, value => {
    levelMode.value = value.levelMode;
    classId.value = value.classId ?? '';
    setId.value = value.setId ?? '';
    sort.value = value.sort;
});
const tags = computed(() => [
    { id: 'item_class', label: 'Класс', options: props.filter.classes, model: classId },
    { id: 'item_set', label: 'Комплект', options: props.filter.sets, model: setId },
]);
const levelOptions = computed(() => [
    { value: 'any', label: t('любой') },
    { value: 'mine', label: `${t('до моего')} (${props.filter.level})` },
    { value: 'range', label: t('диапазон') },
]);
const withAny = options => [{ value: '', label: t('любой') }, ...options.map(o => ({ value: o.id, label: o.name }))];

function apply(event) {
    const data = new URLSearchParams(new FormData(event.currentTarget));
    emit('navigate', props.url + '?' + data);
}

function reset() {
    const params = new URLSearchParams({ filter_reset: '1' });
    if (props.categoryId != null) params.set('category_id', props.categoryId);
    emit('navigate', props.url + '?' + params);
}
</script>

<template>
    <ShopPanel :title="t('Фильтры')">
        <form :key="filter" class="shop-filter" :action="url" method="get" @submit.prevent="apply">
            <input type="hidden" name="filter" value="1">
            <input v-if="categoryId != null" type="hidden" name="category_id" :value="categoryId">
            <fieldset :disabled="busy">
                <div class="shop-filter-row">
                    <div class="profile-input-wrap"><div class="profile-input-inner">
                        <input type="text" name="search" :value="filter.search" maxlength="50"
                               :placeholder="t('Поиск по названию')" :aria-label="t('Поиск по названию')">
                    </div></div>
                </div>
                <div class="shop-filter-row">
                    <label class="shop-filter-check"><input type="checkbox" name="available" value="1" :checked="filter.availableOnly">{{ t('Только доступные мне') }}</label>
                </div>
                <div class="shop-filter-row">
                    <div class="shop-filter-title">{{ t('Уровень') }}</div>
                    <ShopSelect v-model="levelMode" name="level_mode" :label="t('Уровень')" :options="levelOptions" />
                    <div v-show="levelMode === 'range'" class="shop-filter-range">
                        <span>{{ t('от') }}</span>
                        <div class="profile-input-wrap profile-input-wrap--num"><div class="profile-input-inner">
                            <input type="text" name="level_from" :value="filter.levelFrom" maxlength="3" inputmode="numeric" :aria-label="t('Уровень от')">
                        </div></div>
                        <span>{{ t('до') }}</span>
                        <div class="profile-input-wrap profile-input-wrap--num"><div class="profile-input-inner">
                            <input type="text" name="level_to" :value="filter.levelTo" maxlength="3" inputmode="numeric" :aria-label="t('Уровень до')">
                        </div></div>
                    </div>
                </div>
                <div class="shop-filter-row">
                    <div class="shop-filter-title">{{ t('Редкость') }}</div>
                    <div class="shop-filter-rarities">
                        <label v-for="option in filter.rarityOptions" :key="option.id" class="shop-filter-check" :style="{ color: option.color }">
                            <input type="checkbox" name="rarity[]" :value="option.id"
                                   :checked="!filter.rarities.length || filter.rarities.includes(option.id)">{{ option.name }}
                        </label>
                    </div>
                </div>
                <template v-for="tag in tags" :key="tag.id">
                    <div v-if="tag.options.length" class="shop-filter-row">
                        <div class="shop-filter-title">{{ t(tag.label) }}</div>
                        <ShopSelect v-model="tag.model.value" :name="tag.id" :label="t(tag.label)" :options="withAny(tag.options)" />
                    </div>
                </template>
                <div class="shop-filter-row">
                    <div class="shop-filter-title">{{ t('Сортировка') }}</div>
                    <ShopSelect v-model="sort" name="sort" :label="t('Сортировка')"
                                :options="filter.sortOptions.map(o => ({ value: o.id, label: o.name }))" />
                </div>
                <p v-if="filter.active" class="shop-filter-count">{{ t('Показано') }} {{ filter.shown }} {{ t('из') }} {{ filter.total }}</p>
                <div class="shop-filter-actions">
                    <b class="butt1 pointer"><b><input type="submit" :value="t('Применить')" class="grnn"></b></b>
                    <b v-if="filter.active" class="butt1 pointer"><b><input type="button" :value="t('Сбросить фильтры')" class="redd" @click="reset"></b></b>
                </div>
            </fieldset>
        </form>
    </ShopPanel>
</template>
