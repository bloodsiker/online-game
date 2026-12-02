<script setup>
import { computed, ref } from 'vue';
const props = defineProps({ skill: Object, labels: Object, now: Number, saving: Boolean, busy: Boolean, allies: Array, target: [String, Number] });
const emit = defineEmits(['equip', 'use', 'open', 'target', 'drag', 'drop', 'drag-end']);
const card = ref(null);
const t = text => props.labels[text] ?? text;
const kind = computed(() => props.skill.support ? (props.skill.type === 'heal' ? 'heal' : 'buff') : 'attack');
const remaining = computed(() => Math.max(0, Math.ceil(props.skill.cooldownEnd - props.now)));
function startDrag(event) {
    if (props.saving || !event.dataTransfer || !card.value) {
        event.preventDefault();
        return;
    }
    const bounds = card.value.getBoundingClientRect();
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(props.skill.id));
    event.dataTransfer.setDragImage(card.value, event.clientX - bounds.left, event.clientY - bounds.top);
    emit('drag');
}
</script>
<template>
    <div ref="card" class="skill-card" :data-id="skill.id" @dragover.prevent @drop.prevent="$emit('drop')">
        <div class="skill-card-header">
            <span class="skill-icon" :class="'skill-icon--' + kind"><img v-if="skill.image" :src="skill.image" alt=""><template v-else>{{ kind === 'attack' ? '✦' : kind === 'heal' ? '✚' : '✹' }}</template></span>
            <span class="drag-handle" :title="t('Перетащить')" :draggable="!saving" @dragstart="startDrag" @dragend="$emit('drag-end')">⠿</span>
            <a :href="skill.url" class="skill-card-name" :title="skill.name" @click="$emit('open', $event)">{{ skill.name }}</a>
            <div class="skill-card-meta"><span v-if="skill.mana > 0" class="mana-badge">{{ skill.mana }} MP</span><span class="skill-type-badge" :class="'badge-' + kind">{{ t(kind === 'attack' ? 'Атака' : kind === 'heal' ? 'Лечение' : 'Бафф') }}</span></div>
        </div>
        <div class="skill-card-body">
            <div v-if="!skill.support && (skill.minDamage > 0 || skill.maxDamage > 0)" class="skill-dmg"><span class="skill-dmg-label">{{ t('Урон:') }}</span><span class="skill-dmg-value">{{ skill.minDamage }} – {{ skill.maxDamage }}</span></div>
            <div v-if="skill.support && skill.healing > 0" class="skill-dmg"><span class="skill-dmg-label">{{ t('Лечение:') }}</span><span class="skill-dmg-value" style="color:#1a6e1a">+{{ skill.healing }} HP</span></div>
            <div class="skill-desc">{{ skill.description }}</div>
            <div v-html="skill.effectsHtml"></div>
            <div v-if="!skill.support" class="skill-equip-row"><label class="equip-label" :class="{ 'is-saving': saving }" :for="'chk_skill_' + skill.id"><input :id="'chk_skill_' + skill.id" type="checkbox" class="input-custom combo-in-fight" :value="skill.id" :checked="skill.equipped" :disabled="saving" @change="$emit('equip', $event.target.checked)"><span class="custom-checkbox"></span>{{ t('Показывать в бою') }}</label></div>
            <template v-else>
                <div v-if="skill.cooldown" class="skill-cooldown-info">⏱ {{ t('Кулдаун:') }} {{ skill.cooldown }}</div>
                <div class="skill-use-row">
                    <select v-if="allies.length && skill.targetType === 'all'" :value="target" :aria-label="t('— Себе —')" @change="$emit('target', $event.target.value)"><option value="">{{ t('— Себе —') }}</option><option v-for="ally in allies" :key="ally.id" :value="ally.id">{{ ally.name }}</option></select>
                    <button :id="'btn-skill-' + skill.id" type="button" class="btn-use" :class="{ 'on-cooldown': remaining > 0 }" :disabled="busy || remaining > 0" @click="$emit('use')">{{ remaining ? remaining + t('с') : t('Применить') }}</button>
                </div>
            </template>
        </div>
    </div>
</template>
