<script setup>
import { reactive } from 'vue';
import { useGamePage } from '../shared/useGamePage.js';
import GameTabs from '../shared/GameTabs.vue';
import GameFrame from '../shared/GameFrame.vue';
import QuestObjectiveTargets from './QuestObjectiveTargets.vue';

const props = defineProps({ initialPage: { type: Object, required: true }, initialMessage: String });
const folded = reactive({});
const { page, busy, stale, message, failed, notice, follow, mutate, refresh } = useGamePage(props.initialPage, {
    valid: data => Array.isArray(data?.entries) && Array.isArray(data?.tabs),
    fallback: props.initialPage.labels['Не удалось обновить квесты.'],
});
notice(props.initialMessage);
const t = key => page.value.labels[key] || key;
const prefix = () => page.value.clan ? 'clan_quests_' : 'quests_';
function cookie(name) {
    const value = document.cookie.split('; ').find(row => row.startsWith(name + '='))?.slice(name.length + 1);
    try { return decodeURIComponent(value ?? ''); } catch { return ''; }
}
function isFolded(entry) {
    const key = `${prefix()}${entry.id}`;
    if (key in folded) return folded[key];
    const all = cookie(prefix() + 'expand_all');
    return all ? all === '0' : cookie(prefix() + 'list').split(',').includes(String(entry.id));
}
function saveFolding() {
    const ids = new Set(cookie(prefix() + 'list').split(',').filter(Boolean));
    for (const entry of page.value.entries) {
        if (isFolded(entry)) ids.add(String(entry.id));
        else ids.delete(String(entry.id));
    }
    document.cookie = `${prefix()}expand_all=; path=/; SameSite=Lax`;
    document.cookie = `${prefix()}list=${encodeURIComponent([...ids].join(','))}; max-age=2678400; path=/; SameSite=Lax`;
}
function toggle(entry) {
    folded[`${prefix()}${entry.id}`] = !isFolded(entry);
    saveFolding();
}
function toggleAll() {
    const collapse = page.value.entries.some(entry => !isFolded(entry));
    page.value.entries.forEach(entry => { folded[`${prefix()}${entry.id}`] = collapse; });
    saveFolding();
}
function cancel(entry) {
    if (busy.value || stale.value || !entry.cancelUrl) return;
    const prompt = t(page.value.clan ? 'Вы действительно хотите отменить клановый квест?' : 'Вы действительно хотите отказаться от квеста?');
    const submit = () => mutate(entry.cancelUrl, new URLSearchParams());
    if (typeof window.top.systemConfirm === 'function') window.top.systemConfirm(prompt, t('Действие'), false, submit);
    else if (window.confirm(prompt)) submit();
}
function openNpc(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=800,location=no,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
}
</script>

<template>
    <div class="quest-page" :aria-busy="busy">
        <GameTabs :tabs="page.tabs" :active="page.tab" :exit="page.exit" @follow="follow" />
        <div class="quest-page-content">
            <div class="quest-fold-all"><span class="butt1 pointer"><span><input :value="t('Свернуть/Развернуть')" type="button" @click="toggleAll"></span></span></div>
            <div v-if="message || (stale && !busy)" class="quest-list-notice" :class="{ 'is-error': failed }" role="status">{{ message }} <b v-if="stale && !busy" class="butt2 pointer"><b><input type="button" :value="t('Обновить')" :disabled="busy" @click="refresh"></b></b></div>
            <GameFrame :title="page.title">
                <table class="coll w100 p6h p2v brd2-all" cellspacing="0" cellpadding="0"><tbody>
                    <template v-for="entry in page.entries" :key="entry.id">
                        <tr class="bg_l quest-list-header">
                            <td class="brd2-top" width="1"><button type="button" class="quest-list-toggle" :aria-expanded="!isFolded(entry)" :aria-controls="`quest-${entry.id}`" :aria-label="entry.title" @click="toggle(entry)"><img :src="`/img/icon/qst_${isFolded(entry) ? 'plus' : 'minus'}.gif`" width="9" height="9" alt=""></button></td>
                            <td class="brd2-top b"><button type="button" class="quest-list-title" :aria-expanded="!isFolded(entry)" :aria-controls="`quest-${entry.id}`" @click="toggle(entry)">{{ entry.title }}</button><span v-if="entry.takenBy" class="quest-list-by"> — {{ t('взял:') }} {{ entry.takenBy }}</span></td>
                            <td class="brd2-top" align="right">
                                <form v-if="entry.cancelUrl" :action="entry.cancelUrl" method="post" @submit.prevent="cancel(entry)"><b class="butt2 pointer"><b><input type="submit" :value="t(page.clan ? 'Отменить' : 'Отказаться')" :disabled="busy || stale"></b></b></form>
                                <span v-else-if="entry.cooldown" class="quest-list-status--waiting">{{ t('Доступен через') }} {{ entry.cooldown }}</span>
                                <span v-else-if="entry.completed" class="quest-list-status">{{ t('Выполнен') }}</span>
                                <span v-else-if="entry.progress && page.clan" class="quest-list-status--progress">{{ t('В процессе') }}</span>
                            </td>
                        </tr>
                        <tr v-show="!isFolded(entry)" :id="`quest-${entry.id}`" class="bg_l"><td></td><td colspan="2">
                            <!-- Rich descriptions are authored by administrators; the server supplies the same HTML as the Blade page. -->
                            <div v-for="(html, index) in entry.descriptions" :key="index" class="ajustify b quest-description" v-html="html"></div>
                            <template v-if="!page.clan"><img src="/img/bg/blank.gif" width="1" height="6" alt=""><br></template>
                            <template v-if="entry.hasStages">
                                <template v-for="stage in entry.stages" :key="stage.id">
                                    <div class="quest-list-stage" :class="{ 'is-done': stage.done }">{{ stage.done ? '✓ ' : '' }}{{ t('Этап') }} {{ stage.order }}{{ stage.title ? ': ' + stage.title : '' }}</div>
                                    <div v-if="stage.descriptionHtml" class="quest-stage-description" :class="{ 'is-done': stage.done }" v-html="stage.descriptionHtml"></div>
                                    <div class="quest-stage-objectives"><div v-for="(objective, index) in stage.objectives" :key="objective.id" class="quest-objectives" :class="{ 'is-done': stage.done }">
                                        <span v-if="index === 0 && !page.clan">{{ t('Цель:') }} </span>{{ objective.description }} ({{ objective.done }}/{{ objective.required }})
                                        <QuestObjectiveTargets v-if="!page.clan" :info="objective.targets" :labels="page.labels" />
                                    </div></div>
                                </template>
                            </template>
                            <div v-else><div v-for="(objective, index) in entry.objectives" :key="objective.id" class="redd b">
                                <span v-if="index === 0 && !page.clan">{{ t('Текущая цель:') }} </span>{{ objective.description }} ({{ objective.done }}/{{ objective.required }})
                                <QuestObjectiveTargets v-if="!page.clan" :info="objective.targets" :labels="page.labels" />
                            </div></div>
                            <template v-for="[label, npc] in [['Сдать:', entry.turnIn], ['Выдал квест:', entry.giver]]" :key="label">
                                <div v-if="npc" class="quest-turn-in"><b>{{ t(label) }}</b> <a :href="npc.url" @click="openNpc">{{ npc.name }}</a><template v-if="npc.map"> (<a :href="npc.map.url" target="_blank" rel="noopener">{{ npc.map.name }}</a>)</template></div>
                            </template>
                            <table v-if="entry.rewards.length" class="coll quest-rewards" cellspacing="0" cellpadding="0"><tbody><tr v-for="(reward, index) in entry.rewards" :key="index" class="b"><td nowrap>{{ index === 0 ? t('Награда:') : '' }}</td><td>{{ reward }}</td></tr></tbody></table>
                        </td></tr>
                    </template>
                    <tr v-if="!page.entries.length"><td colspan="3" class="quest-list-empty">{{ t(page.clan ? 'Нет клановых квестов' : 'Нет квестов в этой категории') }}</td></tr>
                </tbody></table>
                <div v-if="page.pagination" class="pagination-wrap">
                    <a v-if="page.pagination.previous" :href="page.pagination.previous" @click="follow($event, page.pagination.previous)">«</a><span v-else class="disabled">«</span>
                    <template v-for="(url, number) in page.pagination.pages" :key="number"><span v-if="Number(number) === page.pagination.current" class="current">{{ number }}</span><a v-else :href="url" @click="follow($event, url)">{{ number }}</a></template>
                    <a v-if="page.pagination.next" :href="page.pagination.next" @click="follow($event, page.pagination.next)">»</a><span v-else class="disabled">»</span>
                </div>
            </GameFrame>
        </div>
    </div>
</template>
