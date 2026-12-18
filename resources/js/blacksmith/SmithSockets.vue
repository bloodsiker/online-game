<script setup>
import { computed, reactive, ref, watch } from 'vue';
import SmithList from './SmithList.vue';
import GoldFrame from '../shared/GoldFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import GameModal from '../shared/GameModal.vue';
import { money, t } from '../shop/display.js';
const props = defineProps({ page: Object, blocked: Boolean });
const emit = defineEmits(['act']);
const runic = computed(() => props.page.kind === 'runes');
const storageKey = runic.value ? 'rune_selected_item' : 'gem_selected_item';
function restore() { try { return Number(localStorage.getItem(storageKey)) || null; } catch { return null; } }
const selectedId = ref(restore());
const reagentId = ref(null);
const keyId = ref(null);
const slotIndex = ref(-1);
const risk = ref(false);
const locks = reactive({});
const removal = ref(null);
const item = computed(() => props.page.items.find(entry => entry.id === selectedId.value));
// Руны показываем только подходящие выбранному предмету: боевые — оружию и щитам, «вместимости» — сумкам.
const reagents = computed(() => runic.value ? props.page.runes.filter(rune => !item.value || !rune.target || rune.target === item.value.runeTarget) : props.page.gems);
const maxRuneSlots = computed(() => item.value?.maxRuneSlots ?? props.page.maxRuneSlots);
const keys = computed(() => runic.value ? props.page.runeKeys : props.page.mounts);
const reagent = computed(() => reagents.value.find(entry => entry.id === reagentId.value));
const key = computed(() => keys.value.find(entry => entry.id === keyId.value));
const slotCount = computed(() => item.value ? (runic.value ? item.value.runeSlotCount : item.value.socketCount) : 0);
const slots = computed(() => Array.from({ length: slotCount.value }, (_, index) => ({ index, filled: (runic.value ? item.value.runes : item.value.gems).find(entry => (runic.value ? entry.slot_index : entry.socket_index) === index) })));
const emptySelected = computed(() => slots.value.some(entry => entry.index === slotIndex.value && !entry.filled));
const statLabels = { attack: 'Атака', armor: 'Защита', hp_max: 'Макс. HP', mp_max: 'Макс. MP', strength: 'Сила', agility: 'Ловкость', intelligence: 'Интеллект', critical: 'Крит. удар', dodge: 'Уворот', bag_slot: 'Мест в рюкзаке', left_min_dmg: 'Мин. урон (Л)', left_max_dmg: 'Макс. урон (Л)', right_min_dmg: 'Мин. урон (П)', right_max_dmg: 'Макс. урон (П)' };
function select(id) { selectedId.value = id; slotIndex.value = -1; reagentId.value = null; Object.keys(locks).forEach(key => delete locks[key]); try { localStorage.setItem(storageKey, String(id)); } catch {} }
function toggleLock(slot, index) { const key = `${selectedId.value}-${slot}`; locks[key] ||= []; const list = locks[key]; const at = list.indexOf(index); if (at === -1) list.push(index); else list.splice(at, 1); }
function locked(slot) { return locks[`${selectedId.value}-${slot}`] || []; }
function act(action, data) { if (!props.blocked) emit('act', props.page.actions[action], { item_id: selectedId.value, ...data }); }
function remove() { const index = removal.value; removal.value = null; act(runic.value ? 'runes.remove' : 'gems.remove', { [runic.value ? 'slot_index' : 'socket_index']: index }); }
watch(() => props.page, () => { if (!props.page.items.some(entry => entry.id === selectedId.value)) select(null); if (!reagents.value.some(entry => entry.id === reagentId.value)) reagentId.value = null; if (!keys.value.some(entry => entry.id === keyId.value)) keyId.value = null; Object.keys(locks).forEach(key => delete locks[key]); });
</script>
<template><table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr valign="top">
    <td width="31%"><SmithList title="Ваши предметы" :items="page.items" :selected="selectedId" :blocked="blocked" @select="select" /></td><td width="3%"></td>
    <td width="31%"><GoldFrame :title="runic ? 'Руны' : 'Камни'"><div class="smith-center">
        <template v-if="item"><ItemIcon :id="item.id" :enhancements="page.tooltips?.[item.id]" :image="item.image" :name="item.name" /><br><b>{{ item.name }}</b><br><span style="color:#888">{{ t(runic ? 'Рунных слотов:' : 'Сокетов:') }} {{ slotCount }}/{{ runic ? maxRuneSlots : page.maxSockets }}</span>
            <div :class="runic ? '' : 'socket-list'">
                <template v-for="slot in slots" :key="slot.index">
                    <div v-if="runic" class="rune-slot" :class="{ empty: !slot.filled, 'active-empty': !slot.filled && slotIndex === slot.index }" @click="!blocked && !slot.filled && (slotIndex = slot.index)">
                        <template v-if="slot.filled"><div class="rune-slot-header"><img :src="slot.filled.img" width="24" height="24" alt=""><span class="rune-slot-title"><span :class="`rarity-${slot.filled.rarity}`">{{ slot.filled.rarity_label }}</span> {{ slot.filled.name }}</span><button type="button" class="rune-remove-btn" :disabled="blocked" :aria-label="t('Удалить руну')" @click="removal = slot.index">✕</button></div>
                            <div v-for="(stat, index) in slot.filled.stats" :key="index" class="rune-stat" :class="{ 'is-locked': locked(slot.index).includes(index) }"><span class="rune-stat-name">{{ t(statLabels[stat.type] || stat.type) }}</span><span><span class="rune-stat-val">+{{ stat.value }}{{ stat.is_percent ? '%' : '' }}</span>&nbsp;<button v-if="!slot.filled.fixed" type="button" class="rune-stat-locked" :aria-pressed="locked(slot.index).includes(index)" :disabled="blocked" :title="t(locked(slot.index).includes(index) ? 'Снять блокировку' : 'Заблокировать')" @click="toggleLock(slot.index, index)">{{ locked(slot.index).includes(index) ? '🔒' : '🔓' }}</button></span></div>
                            <div v-if="slot.filled.passive_skill" class="rune-passive">✦ {{ slot.filled.passive_skill.description }}</div>
                            <div v-if="!slot.filled.fixed" class="reroll-section"><span class="reroll-cost">{{ t('Переброс:') }} {{ money(slot.filled.reroll_cost + locked(slot.index).length * slot.filled.lock_cost) }} {{ t('золота') }}</span> <span v-if="locked(slot.index).length" style="color:#888">({{ locked(slot.index).length }} {{ t('заблок.') }})</span> <GameButton label="Перебросить" :disabled="blocked" @press="act('runes.reroll', { slot_index: slot.index, locked_indices: locked(slot.index) })" /></div>
                        </template><div v-else style="color:#888;text-align:center;padding:4px 0">◇ {{ t('Слот') }} {{ slot.index + 1 }} — {{ t('пустой. Нажмите для выбора') }}</div>
                    </div>
                    <div v-else class="socket-slot" :class="{ filled: slot.filled, active: !slot.filled && slotIndex === slot.index }" @click="!blocked && !slot.filled && (slotIndex = slot.index)">
                        <img v-if="slot.filled" :src="slot.filled.img" class="gem-img" :title="slot.filled.name" alt=""><div v-else class="socket-empty-icon"></div>
                        <span class="socket-label">{{ slot.filled?.name || `${t('Сокет')} ${slot.index + 1} — ${t('пустой')}` }}</span><button v-if="slot.filled" type="button" class="socket-remove-btn" :aria-label="t('Извлечь камень')" :disabled="blocked" @click="removal = slot.index">✕</button>
                    </div>
                </template>
            </div>
            <div v-if="slotCount === 0" style="color:#888;margin:8px 0">{{ t(runic ? 'Нет рунных слотов' : 'Нет сокетов') }}</div>
            <div v-if="emptySelected && reagent" style="margin-top:8px"><div style="margin-bottom:4px"><img :src="reagent.image" width="24" height="24" style="vertical-align:middle" alt=""> {{ reagent.name }} → {{ t(runic ? 'Слот' : 'Сокет') }} {{ slotIndex + 1 }}</div>
                <template v-if="runic && !reagent.fixed"><div class="mode-tabs"><button type="button" class="mode-tab" :class="{ active: !risk }" @click="risk = false">{{ t('Безопасный') }}</button><button type="button" class="mode-tab risk" :class="{ active: risk }" @click="risk = true">{{ t('Риск') }}</button></div><div class="mode-desc">{{ t(risk ? 'Шанс провала — руна уничтожается. При успехе более высокие значения статов.' : 'Гарантированное вплавление. Статы случайные.') }}</div></template>
                <GameButton :label="t(runic ? 'Вплавить руну' : 'Вставить камень')" :disabled="blocked" @press="act(runic ? 'runes.imbue' : 'gems.insert', { [runic ? 'rune_id' : 'gem_id']: reagentId, [runic ? 'slot_index' : 'socket_index']: slotIndex, ...(runic ? { risk_mode: risk && !reagent.fixed ? 1 : 0 } : {}) })" />
            </div>
            <div v-if="key && (!runic || slotCount < maxRuneSlots)" class="reroll-section" style="text-align:center">
                <template v-if="!runic"><div style="margin:4px 0;color:#666;font-size:11px">{{ key.name }} ({{ key.rarity }})<br>{{ t('Сокетов:') }} {{ key.socketMin }}–{{ key.socketMax }} · {{ t('Стоимость:') }} {{ money(key.openCost) }}</div><div v-if="slotCount > 0" style="margin-bottom:4px;color:#c05030;font-size:10px">{{ t('Если выпадет меньше сокетов — оправа и золото будут потрачены впустую.') }}</div></template>
                <GameButton :label="t(runic ? 'Открыть рунный слот' : (slotCount > 0 ? 'Улучшить оправу' : 'Установить оправу'))" :disabled="blocked" @press="act(runic ? 'runes.open_slot' : 'gems.open_socket', { [runic ? 'key_id' : 'mount_id']: keyId })" />
            </div>
        </template><span v-else style="color:#888">{{ t('Выберите предмет') }}</span>
    </div></GoldFrame></td><td width="3%"></td>
    <td width="31%"><SmithList :tooltips="page.tooltips" :title="runic ? 'Руны' : 'Камни в рюкзаке'" :items="reagents" :selected="reagentId" :blocked="blocked" :none="runic ? 'Без руны' : 'Без камня'" @select="reagentId = $event"><template #default="{ entry }">{{ entry.name }} <span v-if="entry.count > 1" style="color:#888">({{ entry.count }})</span><span v-if="entry.rarity_label" :class="`rarity-${entry.rarity}`"> {{ entry.rarity_label }}</span><div v-if="entry.stats?.length"><span v-for="(stat, index) in entry.stats" :key="index" class="gem-stats-hint">+{{ stat.value }}{{ stat.is_percent ? '%' : '' }} {{ stat.stat }} </span></div></template></SmithList><SmithList :tooltips="page.tooltips" :title="runic ? 'Рунные ключи' : 'Оправы'" :items="keys" :selected="keyId" :blocked="blocked" :none="runic ? 'Без ключа' : 'Без оправы'" @select="keyId = $event" /></td>
</tr></tbody></table>
<GameModal v-if="removal !== null" :title="t(runic ? 'Удаление руны' : 'Извлечение камня')" @close="removal = null"><div class="redd" style="margin-bottom:14px">{{ t(runic ? 'Удалить руну? Руна будет уничтожена безвозвратно.' : 'Извлечь камень из сокета? Камень вернётся в рюкзак.') }}</div><GameButton :label="t(runic ? 'Удалить' : 'Извлечь')" :disabled="blocked" @press="remove" />&nbsp;<GameButton label="Отмена" @press="removal = null" /></GameModal>
</template>
