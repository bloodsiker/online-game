<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useGamePage } from '../shared/useGamePage.js';
import GameTabs from '../shared/GameTabs.vue';
import GameButton from '../shared/GameButton.vue';
import GameModal from '../shared/GameModal.vue';
import AuctionPagination from '../auction/AuctionPagination.vue';
import PostPanel from './PostPanel.vue';
import { t as translate, itemTooltip } from '../shop/display.js';
const props = defineProps({ initialPage: Object, initialMessage: String, initialError: Boolean });
const t = key => props.initialPage.labels?.[key] ?? translate(key);
const selected = reactive({});
const draft = reactive({ nick: '', subject: '', text: '', money: 0 });
const administration = reactive({ subject: '', text: '' });
const confirmAction = ref(null);
let lastKey;
let sending;
const { page, busy, stale, message, failed, notice, follow, navigate, mutate, refresh } = useGamePage(props.initialPage, {
    valid: value => value?.mode && Array.isArray(value.letters) && Array.isArray(value.tabs), fallback: t('Не удалось обновить почту.'),
    result(data) { if (data.success && sending === 'administration') administration.text = ''; if (data.success && sending === 'letter') { draft.text = ''; draft.subject = ''; draft.money = 0; } },
    applied(value) { Object.keys(selected).forEach(key => delete selected[key]); window.parent.sendToFrame?.('character-frame', { money: value.money, diamond: value.diamonds }, window.location.origin); },
});
notice(props.initialMessage, props.initialError);
const blocked = computed(() => busy.value || stale.value);
const allSelected = computed(() => page.value.letters.length > 0 && page.value.letters.every(letter => selected[letter.id]));
const inbox = computed(() => page.value.mode === 'inbox');
const letter = computed(() => page.value.letter);
watch(page, value => {
    const key = `${value.mode}-${value.thread?.id || ''}`;
    if (key !== lastKey) { Object.assign(draft, value.draft); administration.subject = value.thread?.subject || ''; administration.text = ''; lastKey = key; }
}, { immediate: true });
watch(message, value => { if (value && failed.value) window.top.systemInfo?.(value, t('Ошибка')); });
function act(url, values = {}, type) { if (blocked.value) return; sending = type; const body = new URLSearchParams(); for (const [key, value] of Object.entries(values)) { if (Array.isArray(value)) value.forEach(entry => body.append(key + '[]', entry)); else body.set(key, value); } return mutate(url, body); }
function bulk(action) { const ids = page.value.letters.filter(letter => selected[letter.id]).map(letter => letter.id); if (!ids.length) { notice(t('Выберите письма.'), true); return; } const request = { url: page.value.routes.bulk, values: { ids, action, from: page.value.mode } }; if (action === 'claim') act(request.url, request.values); else confirmAction.value = { ...request, question: t('Удалить выбранные письма?') }; }
function remove() { confirmAction.value = { url: letter.value.deleteUrl, values: { from: page.value.mode }, question: `${t('Удалить письмо')} «${letter.value.subject}»?` }; }
function confirm() { const action = confirmAction.value; confirmAction.value = null; if (action) act(action.url, action.values); }
</script>
<template><div class="post-page" :aria-busy="busy">
    <GameTabs :tabs="page.tabs" :active="letter ? '' : page.mode" :exit="page.exit" @follow="follow" />
    <div class="post-page-content">
        <div v-if="message || (stale && !busy)" :class="failed ? 'post-flash-err' : 'post-flash-ok'" role="status">{{ message }} <GameButton v-if="stale && !busy" small label="Обновить" @press="refresh" /></div>
        <table class="coll w100" width="100%" border="0" cellspacing="0" cellpadding="0" style="height:100%"><tbody><tr>
            <td width="49%" valign="top">
                <PostPanel v-if="['inbox', 'outpost'].includes(page.mode)" :title="t(inbox ? 'Входящие сообщения' : 'Отправленные сообщения')">
                    <div v-if="inbox" class="post-capacity tbl-sts_bg-light">{{ t('Вместимость:') }} <span class="rdd">{{ page.used }}</span> /{{ page.capacity }}</div>
                    <div v-if="!page.letters.length" align="center" class="black" style="padding-top:10px"><b>{{ t(inbox ? 'У Вас нет писем!' : 'У Вас нет отправленных писем!') }}</b></div>
                    <form v-else class="post-form" method="post" :action="page.routes.bulk" @submit.prevent="bulk('claim')">
                        <table class="coll w100 p10h p4v brd2-all" border="0" cellspacing="0" cellpadding="0"><colgroup><col width="20"><col><col><col width="80"><col v-if="inbox" width="60"></colgroup><tbody>
                            <tr class="bg_l black"><td class="brd2-top brd2-bt">&nbsp;</td><td class="brd2-top brd2-bt"><b>{{ t('Тема') }}</b></td><td class="brd2-top brd2-bt"><b>{{ t(inbox ? 'Отправитель' : 'Получатель') }}</b></td><td class="brd2-top brd2-bt"><b>{{ t('Дата') }}</b></td><td v-if="inbox" class="brd2-top brd2-bt"><b>{{ t('Хранение') }}</b></td></tr>
                            <tr v-for="entry in page.letters" :key="entry.id" class="bg_l" :class="[entry.isRead ? 'post-read' : (inbox ? 'post-unread' : ''), { 'post-row-active': letter?.id === entry.id }]">
                                <td class="brd2-top" align="center"><input v-model="selected[entry.id]" type="checkbox" name="ids[]" :value="entry.id" :aria-label="entry.subject" :disabled="blocked"></td>
                                <td class="brd2-top"><a :href="entry.url" :class="{ rdd: inbox && !entry.isRead }" @click="follow($event, entry.url)"><component :is="entry.isRead ? 'span' : 'b'">{{ entry.subject }}</component></a> <span v-if="entry.money > 0 && (!inbox || !entry.moneyClaimed)" :title="t('К письму приложены деньги')"><img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle" alt=""></span> <img v-if="inbox && entry.item && !entry.itemClaimed" :src="entry.item.image" :title="entry.item.name" width="14" height="14" style="object-fit:contain" alt=""><span v-if="!inbox && entry.isRead" class="grn" :title="t('Прочитано получателем')">✓</span></td>
                                <td class="brd2-top">{{ inbox ? entry.sender : entry.recipient }}</td><td class="brd2-top" nowrap>{{ entry.date }}</td><td v-if="inbox" class="brd2-top" nowrap>{{ entry.storageLeft }}</td>
                            </tr>
                        </tbody></table>
                        <div style="padding:4px 2px"><label class="pointer"><input type="checkbox" :checked="allSelected" :disabled="blocked" @change="page.letters.forEach(entry => selected[entry.id] = $event.target.checked)"> {{ t('выделить все') }}</label></div>
                        <div style="padding-top:4px"><GameButton v-if="inbox" label="Забрать ценности" :disabled="blocked" @press="bulk('claim')" /> <GameButton label="Удалить" color="redd" :disabled="blocked" @press="bulk('delete')" /> <GameButton v-if="inbox" label="Забрать и удалить" :disabled="blocked" @press="bulk('claim_delete')" /></div>
                    </form>
                </PostPanel>
                <PostPanel v-else-if="page.mode === 'outbox'" :title="t('Новое письмо')">
                    <form class="post-form" method="post" :action="page.routes.send" @submit.prevent="act(page.routes.send, draft, 'letter')">
                        <table class="coll w100 post-compose-grid" width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr><td width="50" class="black" nowrap><label for="post-subject"><b>{{ t('Тема:') }}</b></label></td><td><input id="post-subject" v-model="draft.subject" type="text" name="subject" maxlength="64" required class="post-input" :disabled="blocked"></td><td width="50" class="black" nowrap><label for="post-nick"><b>{{ t('Кому:') }}</b></label></td><td><input id="post-nick" v-model="draft.nick" type="text" name="nick" required class="post-input" :disabled="blocked"></td></tr></tbody></table>
                        <div style="padding:6px 0"><textarea v-model="draft.text" name="text" rows="12" required class="post-input" style="width:98%;resize:vertical" :aria-label="t('Текст письма')" :disabled="blocked"></textarea></div>
                        <table class="coll w100 p10h p4v brd2-all" border="0" cellspacing="0" cellpadding="0"><tbody><tr class="bg_l"><td class="brd2-top brd2-rgt black" width="150" nowrap><label for="post-money"><b>{{ t('Отправляемая сумма:') }}</b></label></td><td align="right"><input id="post-money" v-model="draft.money" name="money" type="text" inputmode="numeric" maxlength="6" class="post-input" style="width:50px;text-align:right" :disabled="blocked"> <img src="/img/icon/m_game.gif" width="11" height="11" alt=""></td></tr><tr class="bg_l"><td class="brd2-top brd2-rgt black"><b>{{ t('Налог:') }}</b></td><td align="right">{{ page.tax }} <img src="/img/icon/m_game.gif" width="11" height="11" alt=""></td></tr></tbody></table>
                        <div align="center" style="padding:10px 0 6px"><GameButton type="submit" label="Отправить" color="redd" :disabled="blocked" /></div>
                    </form>
                    <div style="padding-top:6px">{{ t('Вы можете отправить письмо любому персонажу, если его почтовый ящик не переполнен.') }} {{ t('К письму можно приложить деньги.') }}<br>{{ t('Стоимость отправки письма фиксированная') }} — {{ page.tax }} <img src="/img/icon/m_game.gif" width="11" height="11" alt="">.<br>{{ t('Приложенная сумма списывается при отправке; получатель забирает её кнопкой «Забрать» в письме.') }}<br><b class="rdd">{{ t('Внимание!') }}</b> {{ t('Если получатель не заберёт деньги из письма до окончания срока его хранения — письмо будет удалено вместе с приложенной суммой.') }}</div>
                </PostPanel>
                <PostPanel v-else :title="t('post.write_administration')"><p>{{ t('post.hint') }}</p><p><a :href="page.routes.newAdministration" @click="follow($event, page.routes.newAdministration)"><b>{{ t('post.new') }}</b></a></p>
                    <form method="post" :action="page.routes.administration" @submit.prevent="act(page.routes.administration, { subject: administration.subject, text: administration.text, ...(page.thread ? { thread_id: page.thread.id } : {}) }, 'administration')"><label for="administration-subject"><b>{{ t('post.subject') }}</b></label><br><input id="administration-subject" v-model="administration.subject" class="post-input" name="subject" maxlength="64" required style="width:95%;box-sizing:border-box" :readonly="!!page.thread" :disabled="blocked"><br><br><label for="administration-text"><b>{{ t('post.text') }}</b></label><br><textarea id="administration-text" v-model="administration.text" name="text" class="post-input" rows="12" maxlength="10000" required style="width:95%;box-sizing:border-box" :disabled="blocked"></textarea><div style="text-align:center;padding:12px"><GameButton type="submit" :label="t('post.send')" :disabled="blocked" /></div></form>
                </PostPanel>
            </td><td width="2%">&nbsp;</td>
            <td width="49%" valign="top">
                <PostPanel v-if="page.mode === 'administration'" :title="t('post.history')"><template v-if="page.thread"><b>{{ page.thread.subject }}</b><template v-for="entry in page.messages" :key="entry.id"><p><b>{{ entry.sender }}</b> — {{ entry.date }}</p><div class="post-letter-text black" style="min-height:0">{{ entry.text }}</div></template></template><template v-else><table class="coll w100 p10h p4v brd2-all" cellspacing="0" cellpadding="0"><tbody><tr v-for="entry in page.threads" :key="entry.id"><td><a :href="entry.url" @click="follow($event, entry.url)"><b>{{ entry.subject }}</b></a></td><td>{{ entry.status }}<br>{{ entry.date }}</td></tr><tr v-if="!page.threads.length"><td>{{ t('post.empty') }}</td></tr></tbody></table><AuctionPagination :pagination="page.pagination" @follow="follow" /></template></PostPanel>
                <PostPanel v-else-if="letter" :title="t('Письмо')">
                    <div v-if="letter.money > 0 || letter.item" class="post-capacity tbl-sts_bg-light"><template v-if="letter.money > 0">{{ t('Деньги:') }} {{ letter.money }} <img src="/img/icon/m_game.gif" width="11" height="11" alt=""><span v-if="letter.moneyClaimed" class="grn"> — {{ t(letter.isRecipient ? 'получены' : 'получены адресатом') }}</span><template v-else-if="!letter.isRecipient"> — {{ t('ещё не получены адресатом') }}</template></template>
                        <template v-if="letter.item">{{ letter.money > 0 ? ' | ' : '' }}{{ t('Предмет:') }} <b>{{ letter.item.name }}</b> {{ letter.item.count > 1 ? letter.item.count + t('шт') : '' }}<span v-if="letter.itemClaimed" class="grn"> — {{ t(letter.isRecipient ? 'получен' : 'получен адресатом') }}</span><template v-else-if="!letter.isRecipient"> — {{ t('ещё не получен адресатом') }}</template></template> <GameButton v-if="letter.canClaim" small label="Забрать" :disabled="blocked" @press="act(letter.claimUrl)" />
                    </div>
                    <table class="coll w100 p10h p4v brd2-all" border="0" cellspacing="0" cellpadding="0"><tbody><tr class="bg_l"><td class="brd2-top"><b class="rdd">{{ t('Тема:') }}</b></td><td class="brd2-top black">{{ letter.subject }}</td><td class="brd2-top"><b class="rdd">{{ t(letter.isRecipient ? 'От кого:' : 'Кому:') }}</b></td><td class="brd2-top black">{{ letter.isRecipient ? letter.sender : letter.recipient }}</td></tr></tbody></table>
                    <div class="post-letter-text black">{{ letter.text }}</div><div v-if="letter.item" style="padding-top:8px"><div class="post-letter-attachment"><template v-if="!letter.itemClaimed || !letter.isRecipient"><span :data-id="letter.item.id" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"><img :src="letter.item.image" :alt="letter.item.name"><div v-if="letter.item.count > 1" class="bpdig">{{ letter.item.count }}</div></span></template></div></div>
                    <div align="center" style="padding-top:10px"><GameButton v-if="letter.replyUrl" label="Ответить" :disabled="blocked" @press="navigate(letter.replyUrl)" /> <GameButton label="Удалить" color="redd" :disabled="blocked" @press="remove" /></div>
                </PostPanel>
                <PostPanel v-else :title="t('Письмо')"><div class="black">{{ t('Если Ваш ящик переполнен — другие игроки не смогут отправить Вам почту.') }} {{ t('Системные письма приходят в Ваш почтовый ящик вне зависимости от его вместимости.') }}</div><div class="black" style="padding-top:10px"><b>{{ t('Сроки хранения различных типов писем:') }}</b></div><div style="padding-top:6px">- {{ t('Непрочитанное письмо — удаляется через') }} <b class="rdd">30</b> {{ t('дней') }}<br>- {{ t('Прочитанное письмо — удаляется через') }} <b class="rdd">3</b> {{ t('дня') }}<br>- {{ t('Письмо с приложенными деньгами хранится на тех же условиях: если не открыть его вовремя, деньги пропадут вместе с письмом') }}</div></PostPanel>
            </td>
        </tr></tbody></table>
    </div>
    <GameModal v-if="confirmAction" :title="t('Действие')" @close="confirmAction = null"><p>{{ confirmAction.question }}</p><GameButton label="Удалить" color="redd" :disabled="blocked" @press="confirm" /> <GameButton label="Отмена" @press="confirmAction = null" /></GameModal>
</div></template>
