<script setup>
import { ref } from 'vue';
import GameFrame from '../shared/GameFrame.vue';
import RepProgress from './RepProgress.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { money, t } from '../shop/display.js';
import './reputation.css';

const props = defineProps({ initialPage: { type: Object, required: true } });
const { page, busy, message, follow } = useGamePage(props.initialPage, {
    valid: (data) => data?.kind === 'list' || data?.kind === 'detail',
    applied(next) {
        document.title = next.title;
        if (next.stats) window.parent.sendToFrame?.('character-frame', next.stats, window.location.origin);
    },
    fallback: t('Не удалось загрузить репутацию.'),
});

// Подсказка медали в стиле игровых подсказок (#artifact_alt), как на старой странице.
const tooltip = ref(null);
const escapeHtml = (value) => {
    const element = document.createElement('div');
    element.textContent = value == null ? '' : String(value);

    return element.innerHTML;
};
function medalTooltipHtml(medal) {
    const row = (dark, label, value) => `<tr class="skill_list${dark ? ' list_dark' : ''}"><td>${escapeHtml(label)}</td><td class="b red" align="right">${escapeHtml(value)}</td></tr>`;
    let rows = row(true, t('Репутация'), page.value.title) + row(false, t('Условие'), medal.condition) + row(true, t('Статус'), medal.state);
    if (Number(medal.rating) > 0) rows += row(false, t('Рейтинг'), '+' + Number(medal.rating).toLocaleString('ru-RU'));
    if (medal.date) rows += row(true, t('Дата получения'), medal.date);
    if (medal.description) {
        rows += `<tr class="skill_list"><td colspan="2" style="padding-top:4px;padding-bottom:4px">${escapeHtml(medal.description)}</td></tr>`;
    }

    return '<table width="300" border="0" cellspacing="0" cellpadding="0" style="background-color:#FBD4A4" class="aa-table">'
        + '<tr><td width="14" class="aa-tl"><img src="/img/icon/d.gif" width="14" height="24"><br></td>'
        + `<td class="aa-t aa-table-t" align="center" style="vertical-align:middle"><b class="red">${escapeHtml(medal.name)}</b></td>`
        + '<td width="14" class="aa-tr"><img src="/img/icon/d.gif" width="14" height="24"><br></td></tr>'
        + '<tr><td class="aa-l" style="padding:0"></td><td style="padding:0">'
        + '<table width="275" style="margin:3px" border="0" cellspacing="0" cellpadding="0" class="aa-table-t"><tr>'
        + '<td align="center" valign="middle" width="72" height="71" style="background:url(/main/images/user-reward-frame.png) center/72px 71px no-repeat">'
        + `<img src="${escapeHtml(medal.image)}" alt="" width="60" height="60" border="0"></td>`
        + '<td valign="middle"><div><img src="/img/icon/tbl-shp_item-icon.gif" width="11" height="10" align="absmiddle">&nbsp;'
        + escapeHtml(t(medal.feat ? 'Медаль за подвиг' : 'Медаль репутации')) + '</div></td></tr></table>'
        + `<table class="aa-table-t" width="100%" cellpadding="0" cellspacing="0" border="0">${rows}</table>`
        + '</td><td class="aa-r" style="padding:0"></td></tr>'
        + '<tr><td class="aa-bl"></td><td class="aa-b"></td><td class="aa-br"></td></tr></table>';
}
function moveMedal(event) {
    const box = tooltip.value;
    if (!box) return;
    const spacing = 10;
    let x = event.clientX + spacing;
    let y = event.clientY + spacing;
    if (x + box.offsetWidth > window.innerWidth - spacing) x = event.clientX - box.offsetWidth - spacing;
    if (y + box.offsetHeight > window.innerHeight - spacing) y = event.clientY - box.offsetHeight - spacing;
    box.style.left = Math.max(7, x) + 'px';
    box.style.top = Math.max(7, y) + 'px';
}
function showMedal(medal, event) {
    const box = tooltip.value;
    if (!box) return;
    box.innerHTML = medalTooltipHtml(medal);
    box.style.display = 'block';
    moveMedal(event);
}
function hideMedal() {
    if (tooltip.value) tooltip.value.style.display = 'none';
}
</script>

<template>
    <section class="reputation-vue" :class="{ 'is-detail': page.kind === 'detail' }" :aria-busy="busy">
        <div id="artifact_alt" ref="tooltip" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0; top: 0"></div>
        <GameFrame :title="page.kind === 'detail' ? page.title : undefined">
            <p v-if="page.kind === 'list' && (message || page.message)" class="rep-message" :class="{ grnn: !message && page.messageType === 'success' }"
               role="status">{{ message || page.message }}</p>
            <template v-if="page.kind === 'list'">
                <div class="rep-rating-summary">
                    <img src="/main/images/data/rating/rat_rep.png" width="20" height="16" alt="">
                    {{ t('Репутационный рейтинг:') }} <b>{{ money(page.rating) }}</b>
                </div>
                <div class="rep-list">
                    <article v-for="card in page.cards" :key="card.id" class="rep-card">
                        <div class="rep-card-header"><a :href="card.url" @click="follow($event, card.url)">{{ card.name }}</a></div>
                        <div class="rep-card-body">
                            <div class="rep-emblem"><img :src="card.emblem || '/img/bg/empty_slot.gif'" alt=""></div>
                            <div v-if="card.description" class="rep-description" :title="card.description">{{ card.description }}</div>
                            <div class="rep-divider" aria-hidden="true"></div>
                            <div class="rep-progress-title">{{ t('Прогресс репутации') }}</div>
                            <RepProgress :percent="card.percent" :hint="`${card.points} ${t('из')} ${card.max ?? '∞'}`" />
                            <div class="rep-points"><b>{{ card.points }}</b> / {{ card.max ?? '∞' }}</div>
                            <div class="rep-status">
                                <div class="rep-status-current">{{ card.rank }}</div>
                                <div class="rep-status-next">{{ card.hasNext ? t('Следующий ранг:') + ' ' + (card.nextRank || '') : t('Достигнут высший ранг') }}</div>
                                <div v-if="card.npc" class="rep-npc">{{ t('Наставник:') }} {{ card.npc }}</div>
                            </div>
                            <div class="rep-btn"><a class="rep-link" :href="card.url" @click="follow($event, card.url)">{{ t('Подробнее') }}</a></div>
                        </div>
                    </article>
                    <p v-if="!page.cards.length">{{ t('Репутации не найдены.') }}</p>
                </div>
            </template>
            <template v-else>
                <table class="coll w100 p6h p2v brd2-all rep-detail"><tbody>
                    <tr v-if="message || page.message"><td colspan="3" :class="!message && page.messageType === 'success' ? 'msg-success' : 'msg-error'">{{ message || page.message }}</td></tr>

                    <tr class="bg_l"><td class="brd2-top brd2-bt" colspan="3" style="padding: 6px 10px;">
                        <div class="reputation-progress-summary">
                            <b>{{ t('Очки репутации') }}: {{ page.points }}</b>
                            &nbsp;|&nbsp;<b>{{ t('Репутационный рейтинг:') }} {{ money(page.rating) }}</b>
                            <template v-if="page.rank !== null">
                                &nbsp;—&nbsp;<span style="color:#461C0B;">{{ page.rank }}</span>
                                <RepProgress :percent="page.percent" :hint="page.progressHint" />
                                <small style="color:#555;">{{ page.next ? `${t('до')} «${page.next.name}»: ${page.next.remaining}` : t('(максимальный уровень)') }}</small>
                            </template>
                            <small v-else style="color:#888;">{{ t('Нет доступного уровня') }}</small>
                        </div>
                    </td></tr>

                    <tr v-if="page.perks.length" class="bg_l"><td class="brd2-top brd2-bt" colspan="3" style="padding: 6px 10px;">
                        <div class="reputation-medals__heading">{{ t('Бонусы рангов') }}</div>
                        <table class="rep-perks" cellspacing="0" cellpadding="0" width="100%"><tbody>
                            <tr><th align="left">{{ t('Ранг') }}</th><th>{{ t('Скидка у торговцев Нейрина') }}</th><th>{{ t('Благословение стражи') }}</th></tr>
                            <tr v-for="perk in page.perks" :key="perk.minPoints" :class="{ 'is-current': perk.current }">
                                <td>{{ perk.name }} <small>({{ perk.minPoints }})</small></td>
                                <td align="center">−{{ perk.discount }}%</td>
                                <td align="center">+{{ perk.blessing }}% {{ t('урона') }}, −{{ perk.blessing }}% {{ t('входящего урона') }}</td>
                            </tr>
                        </tbody></table>
                        <small style="color:#555;">{{ t('Благословение действует в боях с монстрами. Скидка — на товары за монеты в обычных лавках Нейрина.') }}</small>
                    </td></tr>

                    <tr v-if="page.medals.length" class="bg_l"><td class="brd2-top brd2-bt" colspan="3" style="padding: 0;">
                        <div class="reputation-medals">
                            <div class="reputation-medals__heading">{{ t('Медали') }}</div>
                            <div class="reputation-medals__grid">
                                <div v-for="medal in page.medals" :key="medal.id"
                                     :class="['reputation-medal', { 'is-earned': medal.earned, 'is-locked': !medal.earned, 'is-feat': medal.feat }]"
                                     @mouseover="showMedal(medal, $event)" @mousemove="moveMedal($event)" @mouseout="hideMedal">
                                    <div class="reputation-medal__icon"><img :src="medal.image" alt=""></div>
                                    <div class="reputation-medal__details">
                                        <div class="reputation-medal__name">{{ medal.name }} <span v-if="medal.rating > 0" class="medal-rating">+{{ medal.rating }}</span></div>
                                        <div class="reputation-medal__type">{{ t(medal.feat ? 'Медаль за подвиг' : 'Медаль репутации') }}</div>
                                        <div class="reputation-medal__condition">{{ medal.condition }}</div>
                                        <div class="reputation-medal__state">{{ medal.state }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td></tr>

                    <tr v-if="page.quest" class="bg_l">
                        <td class="brd2-top brd2-bt" width="1%" style="padding: 4px 8px;"><img src="/img/icon/qst_start_ro.gif" width="46" height="28" alt=""></td>
                        <td class="brd2-top brd2-bt" style="padding: 4px 8px;">
                            <b>{{ page.quest.title }}</b>
                            <template v-for="objective in page.quest.objectives" :key="objective.id">
                                <br><small :style="{ color: objective.done >= objective.required ? '#2a7a2a' : '#555' }">{{ objective.description }} — {{ objective.done }}/{{ objective.required }}</small>
                            </template>
                        </td>
                        <td class="brd2-top brd2-bt" align="right" style="padding: 4px 8px;"><span style="color:#888; font-size:10px;">{{ t('В процессе') }}</span></td>
                    </tr>
                    <tr v-else-if="page.cooldown" class="bg_l">
                        <td class="brd2-top brd2-bt" width="1%" style="padding: 4px 8px;"><img src="/img/icon/qst_start.gif" width="46" height="28" style="opacity:0.45;" alt=""></td>
                        <td class="brd2-top brd2-bt" style="color:#888; padding: 4px 8px;">{{ t('Задание на перезарядке') }}<br><small style="color:#999;">{{ t('Доступно через:') }} {{ page.cooldown }}</small></td>
                        <td class="brd2-top brd2-bt" align="right" style="padding: 4px 8px;"><span style="color:#aaa; font-size:10px;">{{ t('Перезарядка') }}</span></td>
                    </tr>

                    <tr class="bg_l rep-back-row" @click="follow($event, page.back)">
                        <td class="brd2-top brd2-bt" width="1%" height="28"></td>
                        <td class="brd2-top brd2-bt"><a class="rep-back-link" :href="page.back" @click.stop="follow($event, page.back)">« {{ t('Все репутации') }}</a></td>
                        <td class="brd2-top brd2-bt" align="right"></td>
                    </tr>
                </tbody></table>
            </template>
        </GameFrame>
    </section>
</template>

<style>
.reputation-vue { font: 12px Tahoma, sans-serif; }
.reputation-vue.is-detail { font-size: 14px; }
.reputation-vue .rep-link { color:#461c0b; font-weight:bold; }
.reputation-vue .rep-message { padding:4px 10px; color:#a00000; }
.reputation-vue .rep-message.grnn { color:#2a7a2a; }
.reputation-vue .msg-success { color: #2a7a2a; font-weight: bold; padding: 4px 6px; }
.reputation-vue .msg-error { color: #a00000; font-weight: bold; padding: 4px 6px; }
.reputation-vue .rep-detail .bg_l { background-image: url(/img/bg/info/bg_l.gif); }
.reputation-vue .rep-detail .rep-back-row { cursor: pointer; }
.reputation-vue .rep-detail .rep-back-row:hover { background-image: url(/img/bg/info/bg_l2.gif); }
.reputation-vue .rep-back-link { color: #000; text-decoration: none; }
.reputation-vue .rep-back-link:hover { color: #353434; }
</style>
