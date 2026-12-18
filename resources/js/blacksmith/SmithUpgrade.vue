<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import SmithList from './SmithList.vue';
import GoldFrame from '../shared/GoldFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import { money, t } from '../shop/display.js';
const props = defineProps({ page: Object, blocked: Boolean });
const emit = defineEmits(['act', 'working']);
function saved(key) { try { return Number(localStorage.getItem(key)) || null; } catch { return null; } }
const itemId = ref(saved('upgrade_selected_item'));
const baseId = ref(saved('upgrade_selected_base_scroll'));
const bonusId = ref(null);
const progress = ref(null);
let timer;
const item = computed(() => props.page.items.find(entry => entry.id === itemId.value));
const base = computed(() => props.page.baseScrolls.find(entry => entry.id === baseId.value));
const bonus = computed(() => props.page.bonusScrolls.find(entry => entry.id === bonusId.value));
const chance = computed(() => bonus.value?.bonusType === 'lucky' ? item.value?.successChanceLucky : item.value?.successChance);
const mismatch = computed(() => base.value && item.value && ((item.value.requiredScrollRarity && base.value.rarity !== item.value.requiredScrollRarity) || base.value.scrollType !== item.value.requiredScrollType));
function select(key, id) { cancel(); if (key === 'item') itemId.value = id; else if (key === 'base') baseId.value = id; else bonusId.value = id; try { if (key !== 'bonus') localStorage.setItem(`upgrade_selected_${key === 'item' ? 'item' : 'base_scroll'}`, String(id || '')); } catch {} }
function cancel() { clearInterval(timer); progress.value = null; emit('working', false); }
function start() {
    if (props.blocked || !item.value || item.value.isMax || progress.value !== null) return;
    if (!base.value || mismatch.value) { window.parent.systemInfo?.(t('Для заточки необходимо выбрать подходящий свиток заточки.'), t('Внимание')); return; }
    progress.value = 0; emit('working', true);
    const started = Date.now();
    timer = setInterval(() => {
        progress.value = Math.min(100, Math.round((Date.now() - started) / 2500 * 100));
        if (progress.value < 100) return;
        cancel();
        emit('act', props.page.actions['upgrade.process'], { item_id: itemId.value, base_scroll_id: baseId.value, bonus_scroll_id: bonusId.value });
    }, 40);
}
watch(() => props.page, () => { cancel(); if (!props.page.items.some(entry => entry.id === itemId.value)) itemId.value = null; });
onBeforeUnmount(cancel);
</script>
<template><table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr valign="top">
    <td width="31%"><SmithList title="Ваши предметы" :items="page.items" :selected="itemId" :blocked="blocked" empty="Нет предметов для заточки" @select="select('item', $event)" /></td><td width="3%"></td>
    <td width="31%"><GoldFrame title="Заточка"><div class="smith-center">
        <template v-if="item"><ItemIcon :id="item.id" :enhancements="page.tooltips?.[item.id]" :image="item.image" :name="item.name" /><br><b>{{ item.name }}</b><br>
            <div v-if="item.isMax" class="lvl-max">{{ t('Максимальный уровень') }} +{{ page.maxUpgradeLevel }}<br>{{ t('Заточка невозможна.') }}</div>
            <template v-else><span>{{ t('Уровень:') }} <b class="lvl-badge">+{{ item.level }}</b> → <b class="lvl-badge">+{{ item.level + 1 }}</b></span><br><br>
                <span>{{ t('Шанс успеха:') }} <b>{{ Number(chance).toFixed(0) }}%</b></span>
                <div class="rep-progress-bar"><div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: Math.min(chance, 100) + '%' }"></div></div><div class="rep-progress-bar__border"><div class="rep-progress-bar__border-left"></div><div class="rep-progress-bar__border-right"></div><div class="rep-progress-bar__border-center"></div></div><div class="rep-progress-bar__text">{{ Number(chance).toFixed(0) }}%</div></div>
                <span v-if="item.destroyChance > 0" style="color:#c00">{{ t('Шанс уничтожения:') }} <b>{{ item.destroyChance }}%</b></span><br>
                <template v-if="item.level < 15"><span v-if="item.failStreak >= 10" style="color:#489200">⚡ {{ t('Гарантированный успех!') }}</span><span v-else-if="item.pity > 0" style="color:#888">Pity: +{{ item.pity * 2 }}%</span></template><br>
                <span>{{ t('Стоимость:') }} <img src="/img/icon/m_game.gif" width="10" height="10" alt=""> <b>{{ money(item.cost) }}</b></span>
                <div style="margin:6px 0 2px;color:#666">{{ t('Свиток:') }} <b v-if="base">{{ base.name }}</b><span v-else style="color:#c00">— {{ t('не выбран') }} —</span></div>
                <div v-if="item.requiredScrollLabel" :style="{ color: mismatch ? '#c00' : '#666' }">{{ mismatch ? t('Свиток не подходит!') : '' }} {{ t('Нужен:') }} <b>{{ item.requiredScrollTypeLabel }}</b> ({{ item.requiredScrollLabel }})</div>
                <div style="margin-bottom:4px;color:#666">{{ t('Доп. свиток:') }} {{ bonus?.name || '—' }}<br><span style="font-size:10px">{{ bonus?.description }}</span></div>
                <template v-if="progress !== null">
                    <div class="rep-progress-bar upgrade-progress-wrap" style="display:block" role="progressbar"
                         :aria-label="t('Выполняется заточка')" :aria-valuenow="progress">
                        <div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: progress + '%' }"></div></div>
                        <div class="rep-progress-bar__border" aria-hidden="true">
                            <div class="rep-progress-bar__border-left"></div>
                            <div class="rep-progress-bar__border-right"></div>
                            <div class="rep-progress-bar__border-center"></div>
                        </div>
                        <div class="rep-progress-bar__text" aria-hidden="true">{{ progress }}%</div>
                    </div>
                    <GameButton label="Отмена" @press="cancel" />
                </template>
                <GameButton v-else label="Заточить" :disabled="blocked" @press="start" />
            </template>
        </template><span v-else style="color:#888">{{ t('Выберите предмет') }}</span>
    </div></GoldFrame></td><td width="3%"></td>
    <td width="31%"><SmithList :tooltips="page.tooltips" title="Свитки заточки" :items="page.baseScrolls" :selected="baseId" :blocked="blocked" @select="select('base', $event)" /><SmithList :tooltips="page.tooltips" title="Дополнительные свитки" :items="page.bonusScrolls" :selected="bonusId" :blocked="blocked" none="Без доп. свитка" @select="select('bonus', $event)" /></td>
</tr></tbody></table></template>
