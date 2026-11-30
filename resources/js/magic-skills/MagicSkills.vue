<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import SkillCard from './SkillCard.vue';

const props = defineProps({ page: { type: Object, required: true } });
const active = ref(props.page.active);
const saving = ref(false);
const busy = ref(new Set());
const targets = ref({});
const dragged = ref(null);
const now = ref(props.page.now);
const started = Date.now();
const t = text => props.page.labels[text] ?? text;
const sections = computed(() => [
    { id: 'combat-grid', title: 'Боевые заклинания', empty: 'Нет боевых заклинаний', skills: active.value.filter(s => !s.support) },
    { id: 'buff-grid', title: 'Баффы и исцеление', empty: 'Нет баффов', skills: active.value.filter(s => s.support) },
]);
function notify(message, html = false) {
    window.parent.showErrorIframe?.(message, { html });
}
function openInfo(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=550,resizable=yes,scrollbars=yes');
}
async function request(url, payload) {
    const response = await window.GameActionRequest.request(url, {
        method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(payload), refreshWhenIdle: true,
    });
    const data = await response.json();
    if (!response.ok || data.status === 'error') throw new Error(data.message || t('Ошибка при сохранении'));
    return data;
}
async function equip(skill, checked) {
    if (saving.value) return;
    const before = skill.equipped;
    skill.equipped = checked;
    saving.value = true;
    try {
        await request(props.page.urls.equip, { skills: active.value.filter(s => !s.support && s.equipped).map(s => s.id) });
    } catch (error) {
        skill.equipped = before;
        notify(error.message);
    } finally { saving.value = false; }
}
async function use(skill) {
    if (busy.value.has(skill.id) || skill.cooldownEnd > now.value) return;
    busy.value.add(skill.id);
    try {
        const data = await request(skill.useUrl, { target_player_id: targets.value[skill.id] || null });
        notify(data.message || t('Применено'), data.status === 'success');
        if (data.hp != null && data.mp != null) window.parent.sendToFrame?.('character-frame', { hp: data.hp, mp: data.mp });
        if (data.blessings?.length) window.parent.sendToFrame?.('character-frame', { appliedEffects: data.blessings });
        if (data.cooldown_until) skill.cooldownEnd = Number(data.cooldown_until);
    } catch (error) { notify(error.message || t('Ошибка при применении')); }
    finally { busy.value.delete(skill.id); }
}
async function drop(target) {
    const source = active.value.find(s => s.id === dragged.value);
    dragged.value = null;
    if (saving.value || !source || source.id === target.id || source.support !== target.support) return;
    const before = [...active.value];
    const next = active.value.filter(s => s.id !== source.id);
    next.splice(next.findIndex(s => s.id === target.id), 0, source);
    active.value = next;
    saving.value = true;
    try { await request(props.page.urls.order, { ids: next.filter(s => s.support === source.support).map(s => s.id) }); }
    catch (error) { active.value = before; notify(error.message); }
    finally { saving.value = false; }
}
let timer;
onMounted(() => {
    timer = setInterval(() => { now.value = props.page.now + (Date.now() - started) / 1000; }, 1000);
    if (props.page.message) notify(props.page.message);
});
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <div class="spellbook">
        <div class="spellbook-hero">
            <div class="spellbook-title-plate"><h1 class="spellbook-title">{{ t('Книга заклинаний') }}</h1></div>
            <p class="spellbook-subtitle">{{ t('Настройте боевые приёмы и управляйте магией в бою.') }}</p>
            <div class="spellbook-stats">
                <span class="spellbook-stat">{{ t('Боевых:') }} {{ sections[0].skills.length }}</span>
                <span class="spellbook-stat">{{ t('Поддержки:') }} {{ sections[1].skills.length }}</span>
                <span class="spellbook-stat">{{ t('Пассивных:') }} {{ page.passive.length + page.runes.length }}</span>
            </div>
        </div>
        <section v-for="section in sections" :key="section.id" class="spell-section">
            <div class="section-header"><span>{{ t(section.title) }}</span><span class="section-count">{{ section.skills.length }}</span></div>
            <div v-if="!section.skills.length" class="empty-state">{{ t(section.empty) }}</div>
            <div v-else :id="section.id" class="skill-grid" :aria-busy="saving">
                <SkillCard v-for="skill in section.skills" :key="skill.id" :skill="skill" :labels="page.labels"
                           :now="now" :saving="saving" :busy="busy.has(skill.id)" :allies="page.allies"
                           :target="targets[skill.id] || ''" @target="targets[skill.id] = $event"
                           @equip="equip(skill, $event)" @use="use(skill)" @open="openInfo"
                           @drag="dragged = skill.id" @drop="drop(skill)" @drag-end="dragged = null" />
            </div>
        </section>
        <section class="spell-section">
            <div class="section-header"><span>{{ t('Пассивные навыки') }}</span><span class="section-count">{{ page.passive.length }}</span></div>
            <div v-if="!page.passive.length" class="empty-state">{{ t('Нет пассивных навыков') }}</div>
            <div v-else class="passive-list">
                <div v-for="skill in page.passive" :key="skill.id" class="passive-card">
                    <a :href="skill.url" class="skill-icon skill-icon--buff passive-skill-icon" :title="skill.name" @click="openInfo">
                        <img v-if="skill.image" :src="skill.image" :alt="skill.name"><template v-else>✹</template>
                    </a>
                    <div><div><a :href="skill.url" class="passive-name" @click="openInfo">{{ skill.name }}</a> <span class="passive-desc">{{ skill.description }}</span></div>
                        <div v-if="skill.bonuses.length" class="passive-effects"><span v-for="(bonus, index) in skill.bonuses" :key="index" class="effect-badge">{{ bonus.label }} {{ bonus.value }}</span></div>
                    </div>
                </div>
            </div>
        </section>
        <section class="spell-section">
            <div class="section-header"><span>{{ t('Пассивки от рун') }}</span><span class="section-count">{{ page.runes.length }}</span></div>
            <div v-if="!page.runes.length" class="empty-state">{{ t('Нет активных пассивок от рун') }}</div>
            <div v-else class="passive-list">
                <div v-for="(rune, index) in page.runes" :key="index" class="passive-card">
                    <a :href="rune.passiveInfoUrl" class="skill-icon skill-icon--buff passive-skill-icon" :title="rune.label" @click="openInfo"><img v-if="rune.passiveImage" :src="rune.passiveImage" :alt="rune.label"><template v-else>✹</template></a>
                    <div><div><a :href="rune.passiveInfoUrl" class="passive-name" @click="openInfo">{{ rune.label }}</a> <span class="passive-desc">{{ rune.description }}</span></div><div class="passive-effects"><span class="effect-badge">{{ rune.runeName }} ({{ rune.itemName }})</span></div></div>
                </div>
            </div>
        </section>
    </div>
</template>
