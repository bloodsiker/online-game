<script setup>
import { t } from '../shop/display.js';
import { openInfo } from './actions.js';
import ClanPanel from './ClanPanel.vue';
import ClanInset from './ClanInset.vue';

defineProps({ page: { type: Object, required: true }, busy: Boolean });

function tooltip(event, visible) {
    window.showSkillEffectInfo?.(event.currentTarget, event, visible ? 2 : 0);
}
</script>

<template>
    <ClanPanel :title="t('Навыки клана')">
        <div class="skill-hall-note">{{ t('Изучение навыков клана производится в Зале клановых наставлений.') }}</div>
        <table class="coll w100 p10h brd2-all clan-skill-summary" cellspacing="0" cellpadding="0"><tbody><tr class="bg_l">
            <td><b>{{ t('Клан') }}:</b> {{ page.name }} &nbsp; <b>{{ t('Уровень') }}:</b> {{ page.level }}</td>
            <td align="right"><b>{{ t('Бонусные очки') }}:</b> <b class="req-ok">{{ page.points }}</b></td>
        </tr></tbody></table>
        <ClanInset v-for="skill in page.skills" :key="skill.id" class="skill-card">
            <div class="clan-skill-row">
                <a v-if="skill.spell" :href="skill.spell.url" target="_blank" rel="noopener"
                   data-tooltip-container="skill_effect_alt" :data-tooltip-type="t('Заклинание')"
                   :data-tooltip-name="skill.spell.name" :data-tooltip-image="skill.icon" :data-tooltip-description="skill.spell.description"
                   :data-tooltip-meta="JSON.stringify(skill.spell.meta)"
                   @mouseenter="tooltip($event, true)" @mouseleave="tooltip($event, false)" @click="openInfo($event, 730, 550)">
                    <img :src="skill.icon" class="skill-spell-icon" :alt="skill.spell.name">
                </a>
                <img v-else :src="skill.icon" class="skill-spell-icon" :alt="skill.name">
                <div>
                    <b class="skill-name">{{ skill.name }}</b> &nbsp; <span class="skill-level">{{ t('Ур.') }} {{ skill.level }} / {{ skill.maxLevel }}</span>
                    <span v-if="skill.spell" class="skill-kind" :class="skill.spell.passive ? 'passive' : 'active'">
                        {{ t(skill.spell.passive ? 'Пассивный' : 'Активный') }}
                    </span>
                    <template v-for="(effect, index) in skill.effects" :key="index">&nbsp;—&nbsp; <span class="effect-tag">{{ effect }}</span></template>
                    <div class="skill-desc">{{ skill.description }}</div>
                    <span v-if="!skill.level" class="muted">{{ t('Не изучен') }}</span>
                </div>
            </div>
        </ClanInset>
        <p v-if="!page.skills.length" class="clan-empty"><b>{{ t('Навыки клана пока не добавлены.') }}</b></p>
    </ClanPanel>
</template>
