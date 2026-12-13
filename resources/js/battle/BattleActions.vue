<script setup>
import BattleFrame from './BattleFrame.vue';
import { statPercent, translate as t } from './battle-ui';

defineProps({
    spells: { type: Array, required: true },
    player: { type: Object, required: true },
    canFlee: Boolean,
    pending: Boolean,
});

defineEmits(['attack', 'flee']);
</script>

<template>
    <BattleFrame :title="t('Ваш ход')">
        <div class="fight-body" :aria-busy="pending">
            <div v-if="player.arrowCount != null" class="fight-act">
                {{ t('Стрел в колчане:') }} <b>{{ player.arrowCount }}</b>
            </div>
            <div class="fight-act">
                <b class="butt1 pointer"><b>
                    <button id="weapon-attack" type="button" class="butt1" data-q-repeat="true"
                            :title="t('Атаковать оружием (Q)')" @click="$emit('attack', 0)">
                        ⚔ {{ t('Атаковать оружием') }}
                    </button>
                </b></b>
            </div>
            <div v-if="spells.length" class="fight-spell-label">{{ t('Сотворить заклинание:') }}</div>
            <div v-for="(spell, index) in spells" :key="spell.id" class="fight-act">
                <b class="butt1 pointer"><b>
                    <button :id="'s' + index" type="button" class="butt1" :data-magic-skill-id="spell.id" data-q-repeat="true"
                            :title="spell.key ? spell.name + ' (' + spell.key + ')' : undefined"
                            @click="$emit('attack', spell.id)">
                        {{ spell.name }} <span class="fight-mana">{{ spell.mana }}</span>
                        <span v-if="spell.key" class="fight-key">{{ spell.key }}</span>
                    </button>
                </b></b>
            </div>
            <div v-if="canFlee" class="fight-act fight-act-flee">
                <b class="butt1 pointer"><b>
                    <button type="button" class="butt1" :disabled="pending" @click="$emit('flee')">← {{ t('Убежать') }}</button>
                </b></b>
            </div>
            <div class="act-stats">
                <div v-for="[key, label] in [['hp', 'Здоровье:'], ['mp', 'Энергия:']]" :key="key" class="act-stat-row">
                    <span class="act-stat-label">{{ t(label) }}</span>
                    <div class="act-stat-bar" aria-hidden="true">
                        <div :class="'act-stat-' + key" :style="{ width: statPercent(player[key]) + '%' }"></div>
                    </div>
                    <span class="act-stat-val">{{ player[key].current }}/{{ player[key].max }}</span>
                </div>
            </div>
        </div>
    </BattleFrame>
</template>
