<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { everySecond } from '../shared/timers.js';
import SkillCard from './SkillCard.vue';
import { reorderSkills } from './skill-order.js';

const props = defineProps({ page: { type: Object, required: true } });
const active = ref(props.page.active);
const foldingCookie = 'magic_skills_folded';
const sectionIds = ['combat-grid', 'buff-grid', 'passive-list', 'rune-passive-list'];
function readFolding() {
    try {
        const value = document.cookie.split('; ').find(row => row.startsWith(foldingCookie + '='))?.slice(foldingCookie.length + 1);
        return new Set(decodeURIComponent(value || '').split(',').filter(id => sectionIds.includes(id)));
    } catch { return new Set(); }
}
const folded = ref(readFolding());
function saveFolding(id, event) {
    const closed = !event.currentTarget.open;
    if (folded.value.has(id) === closed) return;
    const next = new Set(folded.value);
    if (closed) next.add(id);
    else next.delete(id);
    folded.value = next;
    document.cookie = `${foldingCookie}=${encodeURIComponent([...next].join(','))}; max-age=2678400; path=/; SameSite=Lax`;
}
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
    const next = reorderSkills(active.value, source.id, target.id);
    if (!next) return;
    active.value = next;
    saving.value = true;
    try { await request(props.page.urls.order, { ids: next.filter(s => s.support === source.support).map(s => s.id) }); }
    catch (error) { active.value = before; notify(error.message); }
    finally { saving.value = false; }
}
let timer;
onMounted(() => {
    timer = everySecond(() => { now.value = props.page.now + (Date.now() - started) / 1000; });
    if (props.page.message) notify(props.page.message);
});
onUnmounted(() => timer?.());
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
        <details v-for="section in sections" :key="section.id" class="spell-section" :open="!folded.has(section.id)" @toggle="saveFolding(section.id, $event)">
            <summary class="section-header"><span class="spell-section-arrow" :class="{ 'is-open': !folded.has(section.id) }" aria-hidden="true"></span><span>{{ t(section.title) }}</span><span class="section-count">{{ section.skills.length }}</span></summary>
            <div v-if="!section.skills.length" class="empty-state">{{ t(section.empty) }}</div>
            <div v-else :id="section.id" class="skill-grid" :aria-busy="saving">
                <SkillCard v-for="skill in section.skills" :key="skill.id" :skill="skill" :labels="page.labels"
                           :now="now" :saving="saving" :busy="busy.has(skill.id)" :allies="page.allies"
                           :target="targets[skill.id] || ''" @target="targets[skill.id] = $event"
                           @equip="equip(skill, $event)" @use="use(skill)" @open="openInfo"
                           @drag="dragged = skill.id" @drop="drop(skill)" @drag-end="dragged = null" />
            </div>
        </details>
        <details class="spell-section" :open="!folded.has('passive-list')" @toggle="saveFolding('passive-list', $event)">
            <summary class="section-header"><span class="spell-section-arrow" :class="{ 'is-open': !folded.has('passive-list') }" aria-hidden="true"></span><span>{{ t('Пассивные навыки') }}</span><span class="section-count">{{ page.passive.length }}</span></summary>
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
        </details>
        <details class="spell-section" :open="!folded.has('rune-passive-list')" @toggle="saveFolding('rune-passive-list', $event)">
            <summary class="section-header"><span class="spell-section-arrow" :class="{ 'is-open': !folded.has('rune-passive-list') }" aria-hidden="true"></span><span>{{ t('Пассивки от рун') }}</span><span class="section-count">{{ page.runes.length }}</span></summary>
            <div v-if="!page.runes.length" class="empty-state">{{ t('Нет активных пассивок от рун') }}</div>
            <div v-else class="passive-list">
                <div v-for="(rune, index) in page.runes" :key="index" class="passive-card">
                    <a :href="rune.passiveInfoUrl" class="skill-icon skill-icon--buff passive-skill-icon" :title="rune.label" @click="openInfo"><img v-if="rune.passiveImage" :src="rune.passiveImage" :alt="rune.label"><template v-else>✹</template></a>
                    <div><div><a :href="rune.passiveInfoUrl" class="passive-name" @click="openInfo">{{ rune.label }}</a> <span class="passive-desc">{{ rune.description }}</span></div><div class="passive-effects"><span class="effect-badge">{{ rune.runeName }} ({{ rune.itemName }})</span></div></div>
                </div>
            </div>
        </details>
    </div>
</template>
