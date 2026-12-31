<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { everySecond } from '../shared/timers.js';
import BattleFrame from './BattleFrame.vue';
import { openFightInfo, statPercent, translate as t } from './battle-ui';

const props = defineProps({
    battle: { type: Object, required: true },
    player: { type: Object, required: true },
    pending: Boolean,
});

defineEmits(['leave']);

// Таймеры эффектов: сервер отдаёт остаток в секундах, дальше отсчитываем на клиенте.
const receivedAt = ref(Date.now());
const now = ref(Date.now());
let timer = null;
watch(() => props.battle, () => { receivedAt.value = Date.now(); now.value = receivedAt.value; });
onMounted(() => { timer = everySecond(() => { now.value = Date.now(); }); });
onBeforeUnmount(() => timer?.());

function remaining(effect) {
    if (effect.remaining === null || effect.remaining === undefined) return null;
    return Math.max(0, effect.remaining - Math.floor((now.value - receivedAt.value) / 1000));
}

function visibleEffects(enemy) {
    return (enemy.effects || []).filter((effect) => remaining(effect) !== 0);
}

function formatTime(seconds) {
    if (seconds === null) return '∞';
    if (seconds >= 3600) return `${Math.floor(seconds / 3600)}${t('ч')}`;
    if (seconds >= 60) return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
    return `${seconds}${t('с')}`;
}

// Время в тултипе — в формате тултипа эффектов героя («1м 5с»).
function formatLong(seconds) {
    if (seconds === null) return '∞';
    if (seconds >= 3600) return `${Math.floor(seconds / 3600)}${t('ч')} ${Math.floor((seconds % 3600) / 60)}${t('м')}`;
    if (seconds >= 60) return `${Math.floor(seconds / 60)}${t('м')} ${seconds % 60}${t('с')}`;
    return `${seconds}${t('с')}`;
}

// Тултип position: fixed — не обрезается рамкой панели; ставим над иконкой, в пределах окна.
function positionTooltip(event) {
    const item = event.currentTarget;
    const tip = item.querySelector('.bp-effect-tooltip');
    if (!tip) return;
    const padding = 6;
    const gap = 7;
    const icon = item.getBoundingClientRect();
    const width = tip.offsetWidth;
    const height = tip.offsetHeight;
    const left = Math.min(Math.max(padding, icon.left + (icon.width - width) / 2), Math.max(padding, window.innerWidth - width - padding));
    const top = icon.top - height - gap >= padding ? icon.top - height - gap : icon.bottom + gap;
    tip.style.left = `${left}px`;
    tip.style.top = `${Math.min(Math.max(padding, top), Math.max(padding, window.innerHeight - height - padding))}px`;
}

function hpColor(hp) {
    const percent = statPercent(hp);
    if (percent > 60) return 'hp-high';
    return percent > 30 ? 'hp-mid' : 'hp-low';
}
</script>

<template>
    <BattleFrame :title="t('Участники боя')">
        <div class="bp-wrap">
            <div class="bp-sec bp-sec-enemy">{{ t('Противники') }} ({{ battle.enemies.length }})</div>
            <div v-for="enemy in battle.enemies" :key="enemy.id" class="bp-unit"
                 :class="{ 'bp-unit-target': enemy.id === battle.target?.id }">
                <div class="bp-unit-name">
                    <span v-if="enemy.id === battle.target?.id" class="bp-target-arrow">►</span>
                    <a :href="enemy.url" :class="{ 'color-red': enemy.id === battle.target?.id }"
                       @click="openFightInfo">{{ enemy.name }}</a><span class="bp-unit-lvl">{{ enemy.level }}</span>
                </div>
                <div class="bp-hp-row">
                    <div class="bp-hp-bar" aria-hidden="true">
                        <div class="bp-hp-fill" :class="hpColor(enemy.hp)" :style="{ width: statPercent(enemy.hp) + '%' }"></div>
                    </div>
                    <span class="bp-hp-text">{{ enemy.hp.current }}/{{ enemy.hp.max }}</span>
                </div>
                <ul v-if="visibleEffects(enemy).length" class="bp-effects" :aria-label="t('Эффекты')">
                    <li v-for="effect in visibleEffects(enemy)" :key="effect.id" class="bp-effect"
                        :class="effect.positive ? 'bp-effect-buff' : 'bp-effect-debuff'" tabindex="0"
                        @mouseenter="positionTooltip" @focusin="positionTooltip">
                        <img v-if="effect.image" :src="effect.image" :alt="effect.name">
                        <span v-else class="bp-effect-noimg" aria-hidden="true">{{ effect.emoji || (effect.positive ? '+' : '−') }}</span>
                        <span v-if="effect.stacks > 1" class="bp-effect-stacks">{{ effect.stacks }}</span>
                        <span class="bp-effect-time">{{ formatTime(remaining(effect)) }}</span>
                        <span class="bp-effect-tooltip" role="tooltip">
                            <span class="bp-effect-tooltip-name">{{ effect.name }}<template v-if="effect.stacks > 1"> ×{{ effect.stacks }}</template></span>
                            <span class="bp-effect-tooltip-description" v-html="effect.description || t('Активный эффект.')"></span>
                            <span class="bp-effect-tooltip-duration">{{ t('Осталось:') }} {{ formatLong(remaining(effect)) }}</span>
                        </span>
                    </li>
                </ul>
                <a v-if="enemy.image && enemy.id === battle.target?.id" :href="enemy.url" class="bp-target-image" @click="openFightInfo">
                    <img :src="enemy.image" :alt="enemy.name">
                </a>
            </div>

            <div class="bp-sec bp-sec-ally">{{ t('Союзники') }} ({{ battle.allies.length }})</div>
            <div v-for="ally in battle.allies" :id="ally.me ? 'bp-unit-me' : undefined" :key="ally.id" class="bp-unit">
                <div class="bp-unit-name">
                    <b><a :href="ally.url" target="_blank" rel="noopener">{{ ally.name }}</a></b>
                    <span class="bp-unit-lvl">[{{ ally.level }}]</span><span class="bp-unit-time">{{ ally.time }}</span>
                </div>
                <div v-for="key in ['hp', 'mp']" :key="key" class="bp-hp-row">
                    <div class="bp-hp-bar" aria-hidden="true">
                        <div :class="key === 'hp' ? 'bp-hp-fill hp-ally' : 'bp-mp-fill'"
                             :style="{ width: statPercent(ally.me ? player[key] : ally[key]) + '%' }"></div>
                    </div>
                    <span class="bp-hp-text">{{ (ally.me ? player : ally)[key].current }}/{{ (ally.me ? player : ally)[key].max }}</span>
                </div>
            </div>

            <div class="bp-footer">
                <a :href="battle.urls.log" @click="openFightInfo">{{ t('История сражения') }} »</a>
                <template v-if="battle.urls.leave">
                    <div v-if="battle.hitsLeft !== null" class="bp-hits-card"
                         :class="battle.hitsLeft === 0 ? 'bp-hits-empty' : battle.hitsLeft <= 2 ? 'bp-hits-low' : 'bp-hits-ok'">
                        <span class="bp-hits-icon">⚔</span>
                        <span class="bp-hits-label">{{ t('Ударов осталось') }}</span>
                        <span class="bp-hits-value">{{ battle.hitsLeft }}</span>
                    </div>
                    <div class="bp-leave">
                        <b class="butt1 pointer"><b>
                            <button type="button" class="butt1" :disabled="pending" @click="$emit('leave')">{{ t('Выйти из боя') }}</button>
                        </b></b>
                    </div>
                </template>
            </div>
        </div>
    </BattleFrame>
</template>
