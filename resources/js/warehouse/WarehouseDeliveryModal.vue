<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef, useId } from 'vue';
import ShopAmount from '../shop/ShopAmount.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import { itemTooltip, money } from '../shop/display.js';
import { createDeliveryModalHost } from './modalHost.js';
import modalStyles from './delivery-modal.css?inline';

const props = defineProps({ items: Array, tooltips: Object, labels: Object, speedOptions: Array, busy: Boolean, error: String });
const emit = defineEmits(['send']);
const dialog = ref(null);
const speedInput = ref(null);
const speedTrackWidth = ref(0);
const portalTarget = shallowRef(null);
const selected = reactive({});
const counts = reactive({});
const speedLevel = ref(1);
const titleId = 'warehouse-delivery-' + useId();
let requestId;
let tooltipHome;
let speedResizeObserver;
const t = key => props.labels[key] || key;
const selection = computed(() => Object.fromEntries(props.items.filter(item => selected[item.id]).map(item => [
    item.id, Math.max(1, Math.min(item.count, Number.parseInt(counts[item.id], 10) || 1)),
])));
const baseFee = computed(() => Math.ceil(props.items.reduce((sum, item) => sum + (selected[item.id] ? Math.max(0, Number(item.price) || 0) * selection.value[item.id] : 0), 0) / 10));
const selectedSpeed = computed(() => props.speedOptions?.find(option => Number(option.level) === speedLevel.value) ?? props.speedOptions?.[0] ?? { level: 1, durationSeconds: 600, feePermille: 1000 });
const fee = computed(() => Math.ceil(baseFee.value * Number(selectedSpeed.value.feePermille || 1000) / 1000));
function durationLabel(seconds) {
    const minutes = Math.floor(seconds / 60);
    const remainder = seconds % 60;
    return remainder ? `${minutes} ${t('м')} ${remainder} ${t('с')}` : `${minutes} ${t('м')}`;
}
function multiplierLabel(permille) { return `${Number(permille) / 1000}×`; }
function updateSpeedTrackWidth() {
    speedTrackWidth.value = speedInput.value?.getBoundingClientRect().width ?? 0;
}
function speedOptionStyle(index) {
    const count = props.speedOptions?.length ?? 0;
    const inset = 8.5;
    const distance = Math.max(0, speedTrackWidth.value - inset * 2);
    const position = count > 1 ? inset + distance * index / (count - 1) : speedTrackWidth.value / 2;

    return { left: `${position}px` };
}

async function open() {
    for (const key of Object.keys(selected)) delete selected[key];
    for (const key of Object.keys(counts)) delete counts[key];
    props.items.forEach(item => { counts[item.id] = item.count; });
    speedLevel.value = 1;
    requestId = crypto.randomUUID();
    await nextTick();
    const tooltip = dialog.value.ownerDocument.getElementById('artifact_alt') || document.getElementById('artifact_alt');
    if (tooltip) {
        tooltipHome = { element: tooltip, parent: tooltip.parentNode, next: tooltip.nextSibling };
        dialog.value.append(tooltip);
    }
    dialog.value.showModal();
    dialog.value.ownerDocument.defaultView.requestAnimationFrame(updateSpeedTrackWidth);
}
function restoreTooltip() {
    window.hideItemTooltip?.();
    if (!tooltipHome) return;
    const { element, parent, next } = tooltipHome;
    parent.insertBefore(element, next?.parentNode === parent ? next : null);
    tooltipHome = null;
}
function close() { dialog.value?.close(); restoreTooltip(); }
function submit() {
    if (!props.busy && Object.keys(selection.value).length) emit('send', { items: selection.value, requestId, speedLevel: speedLevel.value });
}
defineExpose({ open, close });
function mountPortal() {
    if (!portalTarget.value?.isConnected) portalTarget.value = createDeliveryModalHost(window, modalStyles);
}
function cleanupPortal() {
    close();
    portalTarget.value?.remove();
}
onMounted(async () => {
    mountPortal();
    await nextTick();
    updateSpeedTrackWidth();
    const ResizeObserverConstructor = dialog.value?.ownerDocument.defaultView?.ResizeObserver ?? window.ResizeObserver;
    if (speedInput.value && ResizeObserverConstructor) {
        speedResizeObserver = new ResizeObserverConstructor(updateSpeedTrackWidth);
        speedResizeObserver.observe(speedInput.value);
    }
    window.addEventListener('pagehide', cleanupPortal);
    window.addEventListener('pageshow', mountPortal);
});
onBeforeUnmount(() => {
    speedResizeObserver?.disconnect();
    window.removeEventListener('pagehide', cleanupPortal);
    window.removeEventListener('pageshow', mountPortal);
    cleanupPortal();
});
</script>

<template>
    <Teleport :to="portalTarget || 'body'" :disabled="!portalTarget">
    <dialog ref="dialog" class="warehouse-delivery-modal" :aria-labelledby="titleId" @close="restoreTooltip">
        <form class="popup_global_container" @submit.prevent="submit">
            <div class="popup-top-left"><div class="popup-top-right"><div class="popup-top-center">
                <h1 :id="titleId" class="popup_global_title">{{ t('Доставить предметы') }}</h1>
            </div></div>
                <button type="button" class="popup_global_close_btn" :aria-label="t('Закрыть')" @click="close"></button>
            </div>
            <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content">
            <p class="warehouse-delivery-description">{{ t('Срок доставки зависит от расстояния между городами.') }} {{ t('Базовая стоимость — 10% от цены выбранных предметов с учётом количества. Ускорение сокращает время и увеличивает стоимость.') }}</p>
            <div class="warehouse-delivery-speed">
                <label :for="`${titleId}-speed`"><b>{{ t('Скорость доставки:') }}</b></label>
                <input :id="`${titleId}-speed`" ref="speedInput" v-model.number="speedLevel" type="range" min="1" :max="speedOptions?.length || 5" step="1" :disabled="busy || !Object.keys(selection).length" :aria-valuetext="`${durationLabel(selectedSpeed.durationSeconds)}, ${multiplierLabel(selectedSpeed.feePermille)}`">
                <div class="warehouse-delivery-speed-options">
                    <button v-for="(option, index) in speedOptions" :key="option.level" type="button" :style="speedOptionStyle(index)"
                            :class="{ 'is-selected': speedLevel === Number(option.level) }"
                            :aria-pressed="speedLevel === Number(option.level)"
                            :aria-label="`${durationLabel(option.durationSeconds)}, ${multiplierLabel(option.feePermille)}`"
                            :disabled="busy || !Object.keys(selection).length"
                            @click="speedLevel = Number(option.level)">
                        <span>{{ durationLabel(option.durationSeconds) }}</span>
                        <span>{{ multiplierLabel(option.feePermille) }}</span>
                    </button>
                </div>
                <p class="warehouse-delivery-speed-summary">{{ t('Время доставки:') }} <b>{{ durationLabel(selectedSpeed.durationSeconds) }}</b></p>
            </div>
            <section class="item-container__panel" :aria-labelledby="`${titleId}-items`">
                <table class="w100 item-container__panel-frame" border="0" cellpadding="0" cellspacing="0"><tbody>
                    <tr><td width="12" height="12" class="common-inset-tl"></td><td height="12" class="common-inset-t"></td><td width="12" height="12" class="common-inset-tr"></td></tr>
                    <tr>
                        <td width="12" class="common-inset-l"><img src="/main/images/blank.gif" width="12" alt=""></td>
                        <td class="common-inset-bg" valign="top" style="padding:0"><div class="item-container__panel-content">
                            <h2 :id="`${titleId}-items`">{{ t('Предметы в хранилище') }}</h2>
                            <ul class="item-container__list" :aria-busy="busy">
                                <li v-for="(item, index) in items" :key="item.id" class="item-container__item">
                                    <label class="sell-item-checkbox warehouse-delivery-check" :for="`${titleId}-item-${item.id}`">
                                        <input :id="`${titleId}-item-${item.id}`" v-model="selected[item.id]" type="checkbox" class="input-custom" :name="`items[${item.id}][selected]`" :aria-label="item.name" :disabled="busy" :autofocus="index === 0">
                                        <span class="custom-checkbox"></span>
                                    </label>
                                    <ItemIcon as="a" class="item-container__picture" :href="item.infoUrl" target="_blank" rel="noopener"
                                              :id="item.itemId" :image="item.image" :name="item.name" :framed="false"
                                              :enhancements="tooltips?.[item.itemId]" @mousemove="itemTooltip($event, true)" />
                                    <span class="item-container__name">{{ item.name }}<template v-if="item.count > 1"> ×{{ item.count }}</template></span>
                                    <div class="item-container__actions"><ShopAmount :model-value="counts[item.id] ?? item.count" :max="item.count" :disabled="busy" @update:model-value="counts[item.id] = $event" /></div>
                                </li>
                            </ul>
                        </div></td>
                        <td width="12" class="common-inset-r"><img src="/main/images/blank.gif" width="12" alt=""></td>
                    </tr>
                    <tr><td width="12" height="12" class="common-inset-bl"></td><td height="12" class="common-inset-b"></td><td width="12" height="12" class="common-inset-br"></td></tr>
                </tbody></table>
            </section>
            <p class="warehouse-delivery-price"><b>{{ t('Стоимость доставки:') }}</b> <img src="/img/icon/m_game.gif" width="11" height="11" alt=""> {{ money(fee) }}</p>
            <p v-if="error" class="warehouse-notice--error" role="alert">{{ error }}</p>
            <div class="warehouse-delivery-buttons"><span class="butt1 pointer"><span><input type="submit" :value="t('Отправить')" :disabled="busy || !Object.keys(selection).length"></span></span>
                <span class="butt1 pointer"><span><input type="button" :value="t('Отмена')" @click="close"></span></span></div>
            </div></div></div>
            <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
        </form>
    </dialog>
    </Teleport>
</template>
