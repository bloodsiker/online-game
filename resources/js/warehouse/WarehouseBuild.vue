<script setup>
import { computed, nextTick, ref, shallowRef } from 'vue';
import ShopAmount from '../shop/ShopAmount.vue';
import SettingsSelect from '../settings/SettingsSelect.vue';
import { money, itemTooltip } from '../shop/display.js';

const props = defineProps({ build: { type: Object, default: null }, blocked: Boolean });
const emit = defineEmits(['contribute', 'upgrade', 'navigate']);
const t = key => props.build?.labels?.[key] || key;
const dialog = ref(null);
const selected = shallowRef(null);
const quantity = ref(1);

const rows = computed(() => (props.build?.requirements || []).map(row => {
    const remaining = Math.max(0, row.required - row.contributed);
    return { ...row, remaining, available: Math.min(remaining, row.owned), percent: row.required ? Math.min(100, row.contributed * 100 / row.required) : 100 };
}));
const percent = value => `${Number(value).toLocaleString('ru-RU', { maximumFractionDigits: 2 })}%`;
const amount = (row, value) => row.money ? money(value) : Number(value).toLocaleString('ru-RU');

async function choose(row) {
    if (props.blocked || !props.build?.isCurrent || row.available <= 0) return;
    window.hideItemTooltip?.();
    selected.value = row;
    quantity.value = row.available;
    await nextTick();
    dialog.value.showModal();
    // Не ставим курсор в поле количества: фокус на самом окне (Esc и Tab продолжают работать).
    dialog.value.focus();
}
function submit() {
    const row = selected.value;
    if (props.blocked || !row) return;
    const count = Math.max(1, Math.min(row.available, Number.parseInt(quantity.value, 10) || 1));
    emit('contribute', new URLSearchParams({ [`amount[${row.key}]`]: String(count) }));
    dialog.value.close();
}
function upgrade() {
    if (props.blocked || !props.build?.canUpgrade) return;
    emit('upgrade', new URLSearchParams({ action: 'upgrade' }));
}
function selectLevel(value) {
    const level = props.build.levels.find(item => String(item.value) === String(value));
    if (level) emit('navigate', level.url);
}
</script>

<template>
    <div v-if="!build" class="warehouse-build-empty">{{ t('Постройка хранилища пока недоступна.') }}</div>
    <div v-else class="warehouse-build">
        <div v-if="build.levels.length > 1" class="warehouse-build-head">
            <div class="warehouse-remote warehouse-build-levels">
                <SettingsSelect id="warehouse-build-level" name="warehouse-build-level" :model-value="build.viewLevel"
                                :options="build.levels.map(level => ({ value: level.value, label: level.label }))"
                                :disabled="blocked" :label="t('Уровень')" @update:model-value="selectLevel" />
            </div>
        </div>

        <table class="w100 warehouse-build-inset" width="100%" border="0" cellpadding="0" cellspacing="0"><tbody>
            <tr height="12"><td width="12" class="common-inset-tl"></td><td class="common-inset-t"></td><td width="12" class="common-inset-tr"></td></tr>
            <tr><td class="common-inset-l"></td><td class="common-inset-bg" valign="top">
                <div class="warehouse-build-progress-wrap">
                    <div>
                        <b>{{ t('Уровень') }} {{ build.viewLevel }}</b> — {{ t('вместимость') }} <b>{{ build.capacity }}</b>
                        <span v-if="build.isBuilt" class="warehouse-build-done"> ({{ t('построен') }})</span>
                    </div>
                    <div class="rep-progress-bar rep-progress-bar--small" role="progressbar" :aria-label="t('Прогресс постройки')" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="build.percent">
                        <div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: Math.min(100, build.percent) + '%' }"></div></div>
                        <div class="rep-progress-bar__border" aria-hidden="true">
                            <div class="rep-progress-bar__border-left"></div>
                            <div class="rep-progress-bar__border-right"></div>
                            <div class="rep-progress-bar__border-center"></div>
                        </div>
                        <div class="rep-progress-bar__text" aria-hidden="true">{{ percent(build.percent) }}</div>
                    </div>
                </div>
            </td><td class="common-inset-r"></td></tr>
            <tr height="12"><td class="common-inset-bl"></td><td class="common-inset-b"></td><td class="common-inset-br"></td></tr>
        </tbody></table>

        <div v-if="build.canUpgrade" class="warehouse-build-upgrade">
            <span>{{ t('Все ресурсы собраны. Поднимите уровень хранилища.') }}</span>
            <b class="butt2 pointer"><b><input type="button" :value="t('Поднять уровень')" :disabled="blocked" @click="upgrade"></b></b>
        </div>

        <h4 class="warehouse-build-title warehouse-build-title--center">{{ t('Ресурсы для постройки') }}</h4>
        <div class="wb-list" role="list">
            <article v-for="row in rows" :key="row.key" class="wb-card" :class="{ 'is-done': !row.remaining }" role="listitem">
                <div class="wb-card-body">
                    <button type="button" class="wb-emblem" :data-id="row.tooltipId" :aria-label="row.name" :disabled="blocked" @click="choose(row)" @mouseenter="row.tooltipId && itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"><img :src="row.image" alt=""></button>
                    <div class="wb-name" :style="{ color: row.color }">{{ row.name }}</div>
                    <div class="wb-divider" aria-hidden="true"></div>
                    <div class="wb-progress-title">{{ t('Собрано') }}</div>
                    <div class="wb-progress-bar" role="progressbar" :aria-label="row.name" :aria-valuenow="Math.floor(row.percent)" aria-valuemin="0" aria-valuemax="100">
                        <div class="wb-progress-bar__bg"><div class="wb-progress-bar__fill" :style="{ width: row.percent + '%' }"></div></div>
                        <div class="wb-progress-bar__border" aria-hidden="true">
                            <div class="wb-progress-bar__border-left"></div>
                            <div class="wb-progress-bar__border-right"></div>
                            <div class="wb-progress-bar__border-center"></div>
                        </div>
                        <div class="wb-progress-bar__text" aria-hidden="true">{{ percent(row.percent) }}</div>
                    </div>
                    <div class="wb-points"><b>{{ amount(row, row.contributed) }}</b> / {{ amount(row, row.required) }}</div>
                    <div v-if="build.isCurrent" class="wb-owned">{{ t('У вас') }}: <b>{{ amount(row, row.owned) }}</b></div>
                    <div v-if="build.isCurrent" class="wb-btn">
                        <span v-if="!row.remaining" class="warehouse-build-done">{{ t('собрано') }}</span>
                        <b v-else-if="row.available > 0" class="butt1 pointer"><b><input type="button" class="redd" :value="t('Сдать')" :disabled="blocked" @click="choose(row)"></b></b>
                        <span v-else class="warehouse-build-missing">{{ t('Нет в рюкзаке') }}</span>
                    </div>
                </div>
            </article>
        </div>

        <h4 class="warehouse-build-title">{{ t('Вклад игроков') }}</h4>
        <div class="warehouse-build-scroll">
            <table class="coll w100 brd2-all" border="0" cellspacing="0" cellpadding="0">
                <tbody>
                    <tr height="17" class="bg_l">
                        <td class="brd2 p6h" align="center"><b>{{ t('Игрок') }}</b></td>
                        <td v-for="row in rows" :key="row.key" class="brd2 p6h" align="center" :title="row.tooltipId ? null : row.name"><span :data-id="row.tooltipId" @mouseenter="row.tooltipId && itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"><img :src="row.image" :alt="row.name" class="warehouse-log-image"></span></td>
                        <td class="brd2 p6h" align="center"><b>{{ t('Вклад') }}</b></td>
                    </tr>
                    <tr v-for="contributor in build.contributors" :key="contributor.name" class="brd2-top" :class="{ 'warehouse-build-me': contributor.isMe }">
                        <td class="brd2 p6h">{{ contributor.name }}</td>
                        <td v-for="row in rows" :key="row.key" class="brd2 p6h" align="center">{{ amount(row, contributor.amounts[row.key] || 0) }}</td>
                        <td class="brd2 p6h" align="center"><b>{{ percent(contributor.percent) }}</b></td>
                    </tr>
                    <tr v-if="!build.contributors.length"><td :colspan="rows.length + 2" align="center" style="padding:10px">{{ t('Пока никто ничего не сдал') }}</td></tr>
                </tbody>
            </table>
        </div>

        <dialog ref="dialog" tabindex="-1" class="shop-sell-dialog warehouse-build-dialog" aria-labelledby="warehouse-build-title" @close="selected = null; itemTooltip($event, false)" @click.self="dialog.close()">
            <form v-if="selected" method="post" autocomplete="off" @submit.prevent="submit">
                <div class="popup_global_container">
                    <div class="popup-top-left"><div class="popup-top-right"><div class="popup-top-center">
                        <div class="popup_global_title" id="warehouse-build-title">{{ t('Сдача на постройку') }}</div>
                    </div></div><button type="button" class="popup_global_close_btn" :aria-label="t('Закрыть')" @click="dialog.close()"></button></div>
                    <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content">
                        <div class="sell-dialog__question redd">{{ t('Сколько сдать на постройку хранилища?') }}</div>
                        <div class="sell-dialog__item">
                            <span class="sell-dialog__frame" :data-id="selected.tooltipId" @mouseenter="selected.tooltipId && itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"><img :src="selected.image" :alt="selected.name"></span>
                            <div>
                                <div class="sell-dialog__name" :style="{ color: selected.color }">{{ selected.name }}</div>
                                <div>{{ t('Осталось собрать:') }} <b>{{ amount(selected, selected.remaining) }}</b></div>
                                <div>{{ t('У вас') }}: <b>{{ amount(selected, selected.owned) }}</b></div>
                            </div>
                        </div>
                        <div class="sell-dialog__qty" :class="{ 'is-money': selected.money }">
                            <b>{{ t('Количество:') }}</b>
                            <ShopAmount v-model="quantity" :max="selected.available" />
                            <span>{{ t('из') }} {{ amount(selected, selected.available) }}</span>
                            <b class="butt1 pointer"><b><input type="button" :value="t('Все')" class="redd" style="width:60px" @click="quantity = selected.available"></b></b>
                        </div>
                        <div class="sell-dialog__actions">
                            <b class="butt1 pointer"><b><input type="submit" :value="t('Сдать')" class="redd" style="width:100px" :disabled="blocked"></b></b>
                            <b class="butt1 pointer"><b><input type="button" :value="t('Отмена')" class="redd" style="width:100px" @click="dialog.close()"></b></b>
                        </div>
                    </div></div></div>
                    <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
                </div>
            </form>
        </dialog>
    </div>
</template>
