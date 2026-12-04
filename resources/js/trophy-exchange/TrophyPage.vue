<script setup>
import { reactive, ref, nextTick } from 'vue';
import KnowledgeFrame from '../secret-knowledge/KnowledgeFrame.vue';

const props = defineProps({
    data: { type: Object, required: true },
});

const { labels, urls } = props.data;
const page = ref(props.data.page);
const message = ref(props.data.initialMessage || '');
const failure = ref(false);
const busy = ref(false);
const dialog = ref(null);
const received = ref(null);
const counts = reactive({});
const number = new Intl.NumberFormat('ru-RU');
const initialTab = '/img/bg/btn/btn-left2.gif';
const initialTabEnd = '/img/bg/btn/btn-right2.gif';
const exitTab = '/img/bg/btn/btn-left1.gif';
const exitTabEnd = '/img/bg/btn/btn-right1.gif';

const fmt = (value) => number.format(value).replace(/ /g, ' ');

function owned(item) {
    return Math.max(0, Number(item.owned) || 0);
}

function countFor(item) {
    const max = Math.max(1, owned(item));
    return Math.min(max, Math.max(1, Number(counts[item.shareItemId] ?? max) || 1));
}

function setCount(item, value) {
    counts[item.shareItemId] = Math.min(Math.max(1, owned(item)), Math.max(1, Number.parseInt(value, 10) || 1));
}

function onInput(item, event) {
    const digits = event.currentTarget.value.replace(/[^0-9]/g, '');
    event.currentTarget.value = digits;
    if (digits !== '') setCount(item, digits);
}

function itemUrl(id) {
    return `${props.data.infoBaseUrl.replace(/\/$/, '')}/${id}`;
}

function openItem(event) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=700,resizable=yes,scrollbars=yes');
}

function tooltip(event, mode) {
    if (typeof window.showItemInfo === 'function') window.showItemInfo(event.currentTarget, event, mode);
}

async function exchange(item) {
    if (busy.value || owned(item) < 1) return;
    busy.value = true;
    message.value = '';
    try {
        const response = await window.GameActionRequest.request(urls.apply, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ share_item_id: item.shareItemId, count: countFor(item) }),
            cache: 'no-store',
            refreshWhenIdle: true,
        });
        const result = await response.json().catch(() => null);
        if (!response.ok || !result) {
            const firstError = result?.errors && Object.values(result.errors).flat()[0];
            throw new Error(firstError || result?.message || labels.error);
        }
        page.value = result.page.page;
        delete counts[item.shareItemId];
        failure.value = result.success === false;
        if (result.success !== false && result.received) {
            received.value = result.received;
            await nextTick();
            if (dialog.value && !dialog.value.open) dialog.value.showModal();
        } else {
            message.value = result.message;
        }
    } catch (error) {
        failure.value = true;
        message.value = error.message || labels.error;
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" role="presentation">
        <tbody>
            <tr height="22">
                <td width="20" class="tbl-shp-sml lt"><b></b></td>
                <td class="tbl-shp-sml tt">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0" role="presentation">
                        <tbody><tr height="21">
                            <td width="19"><img :src="initialTab" width="19" height="21" alt=""></td>
                            <td width="130" align="center" class="knowledge-tab-current"><a :href="urls.index" class="btn_2">{{ labels.tab }}</a></td>
                            <td width="19"><img :src="initialTabEnd" width="19" height="21" alt=""></td>
                            <td></td>
                            <td width="19"><img :src="exitTab" width="19" height="21" alt=""></td>
                            <td width="2%" align="center" class="knowledge-tab-exit"><a :href="urls.exit" class="btn_1">{{ labels.exit }}</a></td>
                            <td width="19"><img :src="exitTabEnd" width="19" height="21" alt=""></td>
                        </tr></tbody>
                    </table>
                </td>
                <td width="20" class="tbl-shp-sml rt"><b></b></td>
            </tr>
            <tr>
                <td class="tbl-shp-sides ls">&nbsp;</td>
                <td class="tbl-usi_bg knowledge-body" valign="top">
                    <table class="coll brd2-all bg_l p10h p2v knowledge-summary" width="100%">
                        <tbody><tr>
                            <td align="left"><b>{{ page.reputationName }}</b></td>
                            <td align="right" style="color:#955c4a;">
                                <b>{{ labels.reputation }}:</b>&nbsp;
                                <b class="redd">{{ fmt(page.points) }}<template v-if="page.nextRankPoints !== null"> / {{ fmt(page.nextRankPoints) }}</template></b>
                                &nbsp;&nbsp;<b>{{ labels.bonus }}:</b> <b class="redd">+{{ page.bonusPercent }}%</b>
                            </td>
                        </tr></tbody>
                    </table>

                    <div class="knowledge-message" role="status">
                        <div v-if="message" class="message" :class="{ fail: failure }">{{ message }}</div>
                    </div>

                    <KnowledgeFrame variant="inner">
                        <div class="knowledge-hint">{{ labels.hint.replace(':reward', page.rewardName) }}</div>
                        <div class="knowledge-section">{{ labels.section }}</div>

                        <KnowledgeFrame v-for="item in page.items" :key="item.shareItemId">
                            <div class="knowledge-card__title">{{ item.name }}</div>
                            <div class="knowledge-card__row">
                                <div class="knowledge-card__operand">
                                    <a class="upgrade-icon" :href="itemUrl(item.shareItemId)" :data-id="item.shareItemId"
                                       @mouseenter="tooltip($event, 2)" @mouseleave="tooltip($event, 0)" @click="openItem">
                                        <img :src="item.image" :alt="item.name">
                                    </a>
                                    <span class="knowledge-card__count">×{{ item.owned }}</span>
                                </div>
                                <span class="knowledge-card__symbol" aria-hidden="true">→</span>
                                <div class="knowledge-card__operand">
                                    <a class="upgrade-icon" :href="itemUrl(page.rewardShareItemId)" :data-id="page.rewardShareItemId"
                                       @mouseenter="tooltip($event, 2)" @mouseleave="tooltip($event, 0)" @click="openItem">
                                        <img :src="page.rewardImage" :alt="page.rewardName">
                                    </a>
                                    <span class="knowledge-card__count">×{{ fmt(item.amount) }}</span>
                                </div>
                                <div class="knowledge-card__text">
                                    <div>{{ labels.trophy }}: <b>{{ item.name }}</b></div>
                                    <div>{{ labels.per_one }}: <b>{{ fmt(item.amount) }} × {{ page.rewardName }}</b></div>
                                    <div class="knowledge-card__desc">{{ labels.grows }}</div>
                                </div>
                                <div class="knowledge-card__action">
                                    <form @submit.prevent="exchange(item)" :aria-busy="busy">
                                        <span v-if="owned(item) > 1" class="cart-amount-input-cont shop-amount">
                                            <span class="b-input"><span class="b-input__inner">
                                                <button type="button" class="arrow" :class="countFor(item) <= 1 ? 'left-disabled' : 'left'"
                                                        :disabled="busy || countFor(item) <= 1" :aria-label="labels.decrease" :title="labels.decrease"
                                                        @click="setCount(item, countFor(item) - 1)"></button>
                                                <button type="button" class="arrow" :class="countFor(item) >= owned(item) ? 'right-disabled' : 'right'"
                                                        :disabled="busy || countFor(item) >= owned(item)" :aria-label="labels.increase" :title="labels.increase"
                                                        @click="setCount(item, countFor(item) + 1)"></button>
                                                <input type="text" :value="countFor(item)" class="cart_amount_sell_input" inputmode="numeric"
                                                       autocomplete="off" :aria-label="labels.quantity" :disabled="busy"
                                                       @input="onInput(item, $event)" @blur="setCount(item, $event.currentTarget.value)">
                                            </span></span>
                                        </span>
                                        <span class="butt1 pointer" :class="{ disabled: owned(item) < 1 || busy }"><span>
                                            <input type="submit" class="grnn" :value="labels.give" :disabled="owned(item) < 1 || busy">
                                        </span></span>
                                    </form>
                                    <span v-if="owned(item) < 1" class="req-fail">{{ labels.none }}</span>
                                </div>
                            </div>
                        </KnowledgeFrame>
                        <div v-if="!page.items.length" class="empty-list"><b>{{ labels.empty }}</b></div>
                    </KnowledgeFrame>
                </td>
                <td class="tbl-shp-sides rs">&nbsp;</td>
            </tr>
            <tr height="18">
                <td width="20" class="tbl-shp-sml lb"><b></b></td>
                <td class="tbl-shp-sml bb">&nbsp;</td>
                <td width="20" class="tbl-shp-sml rb"><b></b></td>
            </tr>
        </tbody>
    </table>

    <dialog ref="dialog" class="study-modal" aria-labelledby="trophy-done-title">
        <div class="study-modal__body popup_global_container">
            <div class="popup-top-left">
                <div class="popup-top-right">
                    <div class="popup-top-center">
                        <div id="trophy-done-title" class="popup_global_title">{{ labels.modal_title }}</div>
                    </div>
                </div>
                <button type="button" class="popup_global_close_btn" :aria-label="labels.close" autofocus @click="dialog.close()"></button>
            </div>
            <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content" style="padding:8px 12px 3px;">
                <div v-if="received" class="study-modal__content">
                    <div class="study-modal__item"><img :src="received.image" width="60" height="60" :alt="received.name"></div>
                    <div class="study-modal__message" role="status">{{ labels.received }}: {{ received.name }} ×{{ fmt(received.amount) }}</div>
                    <div class="study-modal__actions">
                        <span class="butt1 pointer"><span>
                            <input type="button" class="grnn" :value="labels.close" @click="dialog.close()">
                        </span></span>
                    </div>
                </div>
            </div></div></div>
            <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
        </div>
    </dialog>
</template>
