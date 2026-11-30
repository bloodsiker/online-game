<script setup>
import BattleFrame from './BattleFrame.vue';
import { openFightInfo, statPercent, translate as t } from './battle-ui';

defineProps({
    battle: { type: Object, required: true },
    player: { type: Object, required: true },
    pending: Boolean,
});

defineEmits(['leave']);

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
