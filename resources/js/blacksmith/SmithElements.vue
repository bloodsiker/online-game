<script setup>
import { computed, ref, watch } from 'vue';
import SmithList from './SmithList.vue';
import GoldFrame from '../shared/GoldFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import GameModal from '../shared/GameModal.vue';
import { money, t } from '../shop/display.js';
const props = defineProps({ page: Object, blocked: Boolean });
const emit = defineEmits(['act']);
const storageKey = 'element_selected_item';
function restore() { try { return Number(localStorage.getItem(storageKey)) || null; } catch { return null; } }
const selectedId = ref(restore());
const stoneId = ref(null);
const resetting = ref(false);
const item = computed(() => props.page.items.find(entry => entry.id === selectedId.value));
const stones = computed(() => props.page.stones ?? []);
const stone = computed(() => stones.value.find(entry => entry.id === stoneId.value));
// На оружии одна стихия: камень другой стихии кузнец не примет, пока стихию не сбросят.
const mismatch = computed(() => Boolean(item.value?.isWeapon && item.value.element && stone.value && stone.value.element.value !== item.value.element.value));
const full = computed(() => Boolean(item.value && item.value.total >= item.value.cap));
function select(id) { selectedId.value = id; try { localStorage.setItem(storageKey, String(id)); } catch {} }
function act(action, data) { if (!props.blocked) emit('act', props.page.actions[action], { item_id: selectedId.value, ...data }); }
function reset() { resetting.value = false; act('elements.reset'); }
watch(() => props.page, () => {
    if (!props.page.items.some(entry => entry.id === selectedId.value)) select(null);
    if (!stones.value.some(entry => entry.id === stoneId.value)) stoneId.value = null;
});
</script>
<template><table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr valign="top">
    <td width="31%"><SmithList title="Ваши предметы" :tooltips="page.tooltips" :items="page.items" :selected="selectedId" :blocked="blocked" @select="select">
        <template #default="{ entry }">{{ entry.name }} <span v-if="entry.upgradeLevel" class="lvl-badge">+{{ entry.upgradeLevel }}</span>
            <div style="font-size:10px">
                <span v-if="entry.element" :style="{ color: entry.element.color }">{{ entry.element.label }} {{ entry.element.amount }}</span>
                <span v-for="resist in entry.resists" :key="resist.value" :style="{ color: resist.color }">{{ resist.label }} {{ resist.amount }} </span>
                <span style="color:#888"> {{ entry.total }}/{{ entry.cap }}</span>
            </div>
        </template>
    </SmithList></td><td width="3%"></td>
    <td width="31%"><GoldFrame title="Стихии"><div class="smith-center">
        <template v-if="item">
            <ItemIcon :id="item.id" :enhancements="page.tooltips?.[item.id]" :image="item.image" :name="item.name" /><br><b>{{ item.name }}</b><br>
            <span style="color:#888">{{ t(item.isWeapon ? 'Стихия атаки:' : 'Защита от стихий:') }} {{ item.total }}/{{ item.cap }}</span>
            <div style="margin:6px 0">
                <div v-if="item.element" :style="{ color: item.element.color, fontWeight: 'bold' }">{{ item.element.label }} {{ item.element.amount }}</div>
                <div v-for="resist in item.resists" :key="resist.value" :style="{ color: resist.color, fontWeight: 'bold' }">{{ resist.label }} {{ resist.amount }}</div>
                <div v-if="!item.element && !item.resists.length" style="color:#888">{{ t('Стихии нет') }}</div>
            </div>
            <div v-if="full" style="color:#2E8B1F;margin:6px 0">{{ t('Достигнут предел стихии') }}</div>
            <template v-else-if="stone">
                <div style="margin:6px 0"><img :src="stone.image" width="24" height="24" style="vertical-align:middle" alt=""> <span :style="{ color: stone.element.color }">{{ stone.name }}</span> → +5</div>
                <div v-if="mismatch" style="color:#c05030;margin-bottom:6px">{{ t('У оружия другая стихия. Сначала сбросьте её.') }}</div>
                <template v-else>
                    <div style="margin-bottom:6px">{{ t('Шанс:') }} <b>{{ item.chance }}%</b> · {{ t('Цена:') }} <b>{{ money(item.cost) }}</b></div>
                    <div v-if="item.chance < 100" style="color:#c05030;font-size:10px;margin-bottom:6px">{{ t('При неудаче камень и золото пропадут, стихия не изменится.') }}</div>
                    <GameButton label="Вплавить" :disabled="blocked" @press="act('elements.infuse', { stone_id: stoneId })" />
                </template>
            </template>
            <div v-else-if="!full" style="color:#888;margin:6px 0">{{ t('Выберите камень стихии') }}</div>
            <div v-if="item.total > 0" class="reroll-section" style="text-align:center;margin-top:8px">
                <GameButton :label="`${t('Сбросить стихию')} (${money(item.resetCost)})`" :disabled="blocked" @press="resetting = true" />
            </div>
        </template><span v-else style="color:#888">{{ t('Выберите предмет') }}</span>
    </div></GoldFrame></td><td width="3%"></td>
    <td width="31%"><SmithList title="Камни стихий" :tooltips="page.tooltips" :items="stones" :selected="stoneId" :blocked="blocked" none="Без камня" empty="Нет камней стихий" @select="stoneId = $event">
        <template #default="{ entry }"><span :style="{ color: entry.element.color }">{{ entry.name }}</span> <span v-if="entry.count > 1" style="color:#888">({{ entry.count }})</span></template>
    </SmithList></td>
</tr></tbody></table>
<GameModal v-if="resetting" :title="t('Сброс стихии')" @close="resetting = false"><div class="redd" style="margin-bottom:14px">{{ t('Сбросить стихию предмета? Все значения обнулятся, камни не вернутся.') }}</div><GameButton label="Сбросить" :disabled="blocked" @press="reset" />&nbsp;<GameButton label="Отмена" @press="resetting = false" /></GameModal>
</template>
