<script setup>
import { t } from '../shop/display.js';
import { useGathering } from './useGathering.js';
const props = defineProps({ page: Object });
const { nodes, professions, attempt, selectedId, selected, enabled, emptyMessage, lastResult, inventory, busy, modalVisible, modalError, progress, notice, field, pan, tooltip, tooltipId, tipNode, tipPosition, start, select, cancel, startPan, movePan, stopPan, showTooltip, positionTooltip } = useGathering(props.page);
function professionProgress(profession) {
    return Math.min(100, profession.levelExperience / Math.max(1, profession.levelExperienceRequired) * 100);
}
</script>
<template><main class="gathering-page">
    <div class="gathering-layout">
        <section class="gathering-frame gathering-frame--map">
            <div class="gathering-field-wrap">
                <div class="gathering-help">{{ t('Тяните карту или используйте прокрутку · двойной клик — начать добычу') }}</div>
                <div class="gathering-notice" id="gathering-notice" role="status" aria-live="polite" :class="notice.type" :style="{ display: notice.text ? 'block' : 'none' }">{{ notice.text }}</div>
                <div class="gathering-empty" id="gathering-empty" :hidden="enabled && nodes.length > 0">{{ emptyMessage || t('На карте нет доступных ресурсов.') }}</div>
                <div class="gathering-field" id="gathering-field" ref="field" :class="{ 'is-dragging': pan }" @pointerdown="startPan" @pointermove="movePan" @pointerup="stopPan" @pointercancel="stopPan" tabindex="0" :aria-label="t('Карта сбора ресурсов. Перемещайте её полосами прокрутки или перетаскиванием мышью.')">
                    <div class="gathering-canvas" id="gathering-canvas" :style="{ backgroundImage: `linear-gradient(to bottom,rgba(25,31,20,.08),rgba(25,31,20,.45)),url('${page.fieldImage || '/prototypes/map.png'}')` }">
                        <div id="gathering-nodes">
                            <button v-for="node in nodes" :key="node.id" type="button" class="gathering-node"
                                    :data-node-id="node.id" :class="{ 'is-active': attempt && Number(attempt.nodeId) === node.id, 'is-selected': selectedId === node.id, 'is-busy': node.busy }"
                                    :style="{ left: node.x+'%', top: node.y+'%', '--rarity': node.rarityColor }"
                                    :aria-label="node.name + (node.gatheringPlayersCount > 0 ? t(': сейчас добывают: ')+node.gatheringPlayersCount+'.' : (node.blockedReason ? ': '+node.blockedReason : ''))"
                                    @click="select(node.id)" @dblclick.prevent="start(node.id)" @keydown.enter.prevent="start(node.id)" @keydown.space.prevent="start(node.id)"
                                    @pointerenter="showTooltip($event,node)" @pointermove="positionTooltip" @pointerleave="tooltipId = null">
                                <span class="gathering-node-ring"><img class="gathering-node-icon" :src="node.image" :alt="node.name"></span>
                                <span class="gathering-node-gatherers" aria-hidden="true">{{ node.gatheringPlayersCount > 0 ? node.gatheringPlayersCount : '' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="gathering-modal-overlay" id="gathering-modal-overlay" :style="{ display: modalVisible ? 'block' : 'none' }"></div>
            <div class="gathering-modal" id="gathering-modal" :style="{ display: modalVisible ? 'block' : 'none' }" role="dialog" aria-modal="true" aria-labelledby="gathering-modal-title">
                <div class="popup_global_container">
                    <div class="popup-top-left">
                        <div class="popup-top-right">
                            <div class="popup-top-center">
                                <div class="popup_global_title" id="gathering-modal-title">{{ t('Добыча ресурса') }}</div>
                            </div>
                        </div>
                        <div class="popup_global_close_btn" id="gathering-modal-close" @click="cancel" @keydown.enter.prevent="cancel" @keydown.space.prevent="cancel" role="button" :aria-disabled="busy" tabindex="0" :aria-label="t('Отменить добычу')"></div>
                    </div>
                    <div class="popup-left-center">
                        <div class="popup-right-center">
                            <div class="popup_global_content" style="padding:8px 12px 3px;">
                                <div class="gathering-modal__content">
                                    <div class="gathering-modal__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="Math.round(progress)" :aria-label="t('Добыча ресурса')" id="gathering-modal-progress">
                                        <div class="gathering-modal__bar-bg"><div class="gathering-modal__bar-fill" id="gathering-modal-fill" :style="{ width: progress.toFixed(2)+'%' }"></div></div>
                                        <div class="gathering-modal__bar-border">
                                            <div class="gathering-modal__bar-left"></div>
                                            <div class="gathering-modal__bar-right"></div>
                                            <div class="gathering-modal__bar-center"></div>
                                        </div>
                                        <div class="gathering-modal__percent" id="gathering-modal-percent" aria-hidden="true">{{ Math.round(progress) }}%</div>
                                    </div>
                                    <div class="gathering-modal__error" id="gathering-modal-error" role="alert" aria-live="assertive" :style="{ display: modalError ? 'block' : 'none' }">{{ modalError }}</div>
                                    <div class="gathering-modal__actions">
                                        <span class="butt1 pointer"><span><input :value="t(attempt || !modalError ? 'Отменить' : 'Закрыть')" id="gathering-modal-cancel" @click="cancel" :disabled="busy" type="button" class="grnn"></span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="popup-left-bottom">
                        <div class="popup-right-bottom">
                            <div class="popup-bottom-center"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <aside class="gathering-sidebar">
            <section class="gathering-frame"><header class="gathering-frame-head"><span class="gathering-frame-title">{{ t('Выбранный ресурс') }}</span></header><div class="gathering-frame-foot"><div class="gathering-selection" :class="{ empty: !selected }" id="gathering-selection">
                    <template v-if="selected"><img :src="selected.image" alt=""><div><div class="gathering-selection-name">{{ selected.name }}</div><div class="gathering-selection-meta">{{ t('Требуется умение:') }} {{ selected.professionName || t('Ресурс') }} {{ selected.requiredLevel }} {{ t('ур.') }}</div></div></template>
                    <template v-else>{{ lastResult || t('Нажмите на ресурс на карте.') }}</template>
                </div></div></section>
            <section class="gathering-frame"><header class="gathering-frame-head"><span class="gathering-frame-title">{{ t('Мирные профессии') }}</span></header><div class="gathering-frame-foot" id="gathering-professions">
                <template v-if="professions.length"><div v-for="profession in professions" :key="profession.id" class="gathering-skill">
                    <div class="gathering-skill-row"><span>{{ profession.name }} <span class="gathering-skill-level">{{ profession.level }} {{ t('ур.') }}</span></span><span>{{ Math.round(professionProgress(profession)) }}%</span></div>
                    <div class="gathering-xp-track"><div class="gathering-xp-fill" :style="{ width: professionProgress(profession)+'%' }"></div></div>
                </div><div class="gathering-note">{{ t('Опыт начисляется только за успешно добытый ресурс.') }}</div></template>
                <div v-else class="gathering-note">{{ t('Профессии ещё не созданы. Выполните миграции.') }}</div>
            </div></section>
            <section class="gathering-frame"><header class="gathering-frame-head"><span class="gathering-frame-title">{{ t('Добыто за этот заход') }}</span></header><div class="gathering-frame-foot"><ul class="gathering-bag" id="gathering-bag"><li v-for="item in inventory" :key="item.shareItemId"><img :src="item.image" alt=""><span>{{ item.name }}</span><span class="gathering-bag-count">×{{ item.count }}</span></li><li v-if="!Object.keys(inventory).length" class="empty">{{ t('пока ничего') }}</li></ul></div></section>
            <section class="gathering-frame"><div class="gathering-frame-foot gathering-note">{{ t('Предмет выдаётся даже при переполненном рюкзаке. Пока рюкзак перегружен, персонаж не сможет перейти на другую локацию.') }}</div></section>
        </aside>
    </div>
</main>
<div class="gathering-tooltip" id="gathering-tooltip" ref="tooltip" :style="{ ...tipPosition, display: tipNode ? 'block' : 'none' }">
    <div v-if="tipNode" class="gathering-tooltip-inner"><div class="gathering-tooltip-head"><img class="gathering-tooltip-icon" :src="tipNode.image" alt=""><div><div class="gathering-tooltip-name">{{ tipNode.name }}</div><div class="gathering-tooltip-rarity" :style="{ color: tipNode.rarityColor }">{{ tipNode.rarityLabel }}</div></div></div>
        <div class="gathering-tooltip-row"><span>{{ t('Требуется умение') }}</span><span>{{ tipNode.professionName }} {{ tipNode.requiredLevel }} {{ t('ур.') }}</span></div>
        <div class="gathering-tooltip-row"><span>{{ t('Инструмент') }}</span><span>{{ tipNode.toolName }}</span></div>
        <div v-if="tipNode.blockedReason" class="gathering-tooltip-warning">{{ tipNode.blockedReason }}</div>
    </div>
</div>
</template>
