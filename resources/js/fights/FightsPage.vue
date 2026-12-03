<script setup>
import { onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import FightCard from './FightCard.vue';
import FightPager from './FightPager.vue';
import FightsPanel from './FightsPanel.vue';

const props = defineProps({ initialPage: { type: Object, required: true } });
const { urls, years, months, chatTime } = props.initialPage.static;
const timezone = chatTime?.mode === 'local' ? chatTime.timezone : 'UTC';
const t = (key) => window.gameTranslate(key);

const TABS = [
    { mode: 'running', label: 'Текущие бои' },
    { mode: 'finished', label: 'Завершенные бои' },
    { mode: 'all', label: 'Все бои' },
];
const days = Array.from({ length: 31 }, (_, i) => i + 1);

const page = shallowRef(props.initialPage);
const loading = ref(false);
const error = ref('');
const form = reactive(formFrom(props.initialPage.filter));
// Применённый поиск (параметры form[...]): сохраняется при листании, сбрасывается сменой вкладки.
let appliedSearch = searchFromUrl(window.location.search);
let requestNumber = 0;

function formFrom(filter) {
    return {
        title: filter.title, nick: filter.nick,
        start_dd: filter.from.day, start_mm: filter.from.month, start_yy: filter.from.year,
        end_dd: filter.to.day, end_mm: filter.to.month, end_yy: filter.to.year,
    };
}

function searchFromUrl(search) {
    const params = new URLSearchParams(search);
    return [...params].filter(([key]) => key.startsWith('form['));
}

function buildQuery(mode, pageNumber, search) {
    const params = new URLSearchParams({ mode });
    search.forEach(([key, value]) => params.append(key, value));
    if (pageNumber > 1) params.set('page', String(pageNumber));
    return params.toString();
}

async function load(mode, pageNumber, search, { push = true } = {}) {
    const query = buildQuery(mode, pageNumber, search);
    const current = ++requestNumber;
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(`${urls.fights}?${query}`, {
            credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const data = await response.json();
        if (current !== requestNumber) return;
        appliedSearch = search;
        page.value = { ...data, static: props.initialPage.static };
        Object.assign(form, formFrom(data.filter));
        if (push) window.history.pushState({ query }, '', `${urls.fights}?${query}`);
        window.scrollTo(0, 0);
    } catch {
        if (current === requestNumber) error.value = t('Не удалось загрузить список боев.');
    } finally {
        if (current === requestNumber) loading.value = false;
    }
}

const selectTab = (mode) => load(mode, 1, []);
const goToPage = (pageNumber) => load(page.value.mode, pageNumber, appliedSearch);
const search = () => load(page.value.mode, 1, Object.entries(form).map(([key, value]) => [`form[${key}]`, String(value)]));

function onPopState() {
    const params = new URLSearchParams(window.location.search);
    load(params.get('mode') || 'running', Number(params.get('page') || 1), searchFromUrl(window.location.search), { push: false });
}

// Лог боя и инфо о персонаже/существе — в отдельном окне браузера.
function openWindow(url, width) {
    window.open(url, '', `width=${width},height=700,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no`);
}

// Стрелка у игрока — вставляет to[NAME] в поле чата.
function insertPrivate(name) {
    try {
        const bottomFrame = window.parent.document.getElementById('chat-frame').contentDocument.getElementById('bottom-frame');
        bottomFrame.contentWindow.postMessage({ type: 'insertName', name }, window.location.origin);
    } catch { /* страница открыта без оболочки игры */ }
}

function goBack() {
    window.parent.sendDataToGame?.(urls.location);
}

onMounted(() => window.addEventListener('popstate', onPopState));
onBeforeUnmount(() => window.removeEventListener('popstate', onPopState));
</script>

<template>
    <table class="coll w100 h100">
        <tbody>
        <tr>
            <td valign="top">
                <!-- Вкладки: Текущие / Завершенные / Все бои и «Вернуться» -->
                <table border="0" cellspacing="0" cellpadding="0" width="100%" style="position: relative; top: 0px;">
                    <tbody>
                    <tr height="21">
                        <template v-for="tab in TABS" :key="tab.mode">
                            <td width="19"><img :src="`/img/bg/btn/btn-left${page.mode === tab.mode ? 2 : 1}.gif`" width="19" height="21" alt=""><br></td>
                            <td align="center" nowrap :style="{ background: `url(/img/bg/btn/btn-cent${page.mode === tab.mode ? 2 : 1}.gif) center top repeat-x`, padding: '0px 2px 5px' }">
                                <a :href="`${urls.fights}?mode=${tab.mode}`" :class="page.mode === tab.mode ? 'btn_2' : 'btn_1'"
                                   @click.prevent="selectTab(tab.mode)">{{ t(tab.label) }}</a>
                            </td>
                            <td width="19"><img :src="`/img/bg/btn/btn-right${page.mode === tab.mode ? 2 : 1}.gif`" width="19" height="21" alt=""><br></td>
                        </template>
                        <td width="100%"></td>
                        <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""><br></td>
                        <td align="center" nowrap style="background: url(/img/bg/btn/btn-cent1.gif) center top repeat-x; padding: 0px 2px 5px;">
                            <a href="#" class="btn_1" @click.prevent="goBack">{{ t('Вернуться') }}</a>
                        </td>
                        <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""><br></td>
                    </tr>
                    </tbody>
                </table>

                <div style="padding: 10px 6px;">
                    <table cellspacing="0" cellpadding="0" width="100%">
                        <tbody>
                        <tr valign="top">
                            <!-- Левая панель: список боев -->
                            <td width="54%" valign="top" :class="{ 'fights-loading': loading }">
                                <FightsPanel :title="t('Список боев')">
                                    <div class="dim" style="padding-bottom: 6px;">{{ page.mode === 'all' ? t('Все бои на сервере') : t('Бои на этой локации') }}</div>
                                    <div v-if="error" class="redd" style="padding-bottom: 6px;">{{ error }}</div>
                                    <div v-if="!page.fights.length" class="brd-top brd-bt" style="padding: 1px 0px 1px 0px;">{{ t('Список пуст!') }}</div>
                                    <template v-else>
                                        <template v-for="(fight, index) in page.fights" :key="fight.id">
                                            <FightCard :fight="fight" :timezone="timezone" @open="openWindow" @private="insertPrivate" />
                                            <template v-if="index < page.fights.length - 1"><img src="/main/images/d.gif" width="1" height="4" alt=""><br></template>
                                        </template>
                                        <FightPager v-if="page.pagination.last > 1" :current="page.pagination.current" :last="page.pagination.last" @go="goToPage" />
                                    </template>
                                </FightsPanel>
                            </td>
                            <td width="10"><img src="/main/images/d.gif" width="10" height="1" alt=""></td>

                            <!-- Правая панель: поиск -->
                            <td width="46%" valign="top">
                                <FightsPanel :title="t('Поиск')" center>
                                    <form :action="urls.fights" method="get" @submit.prevent="search">
                                        <table width="96%" border="0" cellspacing="0" cellpadding="4">
                                            <tbody>
                                            <tr>
                                                <td colspan="100">
                                                    <table class="coll p0 w100">
                                                        <tbody>
                                                        <tr><td><b>{{ t('Название боя') }}</b></td></tr>
                                                        <tr><td class="brd-top brd-bt"><input v-model="form.title" type="text" maxlength="16" class="w100"></td></tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <table class="coll p0 w100">
                                                        <tbody>
                                                        <tr><td><b>{{ t('Ник персонажа') }}</b></td></tr>
                                                        <tr><td class="brd-top brd-bt"><input v-model="form.nick" type="text" maxlength="16" style="width:140px"></td></tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                                <td width="99%"></td>
                                            </tr>
                                            <tr>
                                                <td colspan="100">
                                                    <table v-for="side in ['start', 'end']" :key="side" class="coll p0">
                                                        <tbody>
                                                        <tr><td><b>{{ side === 'start' ? t('От') : t('До') }}</b></td></tr>
                                                        <tr>
                                                            <td class="brd-top brd-bt" nowrap><select v-model.number="form[`${side}_dd`]">
                                                                <option v-for="day in days" :key="day" :value="day">{{ String(day).padStart(2, '0') }}</option>
                                                            </select><select v-model.number="form[`${side}_mm`]">
                                                                <option v-for="(month, index) in months" :key="index" :value="index + 1">{{ month }}</option>
                                                            </select><select v-model.number="form[`${side}_yy`]">
                                                                <option v-for="year in years" :key="year" :value="year">{{ year }}</option>
                                                            </select></td>
                                                        </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="100" align="center">
                                                    <b class="butt1 pointer"><b><input :value="t('Поиск')" type="submit" :disabled="loading"></b></b><br>
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </form>
                                </FightsPanel>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </td>
        </tr>
        </tbody>
    </table>
</template>
