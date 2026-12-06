<script setup>
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    mode: { type: String, required: true },
    page: { type: Object, required: true },
    actionUrl: { type: String, required: true },
    infoBaseUrl: { type: String, required: true },
    initialMessage: { type: String, default: '' },
});

const page = ref(props.page);
const notice = ref(props.initialMessage);
const busy = ref(false);
const counts = reactive({});
const activeResource = ref(null);
const gambleDialog = ref(null);
const isGamble = computed(() => props.mode === 'gamble');

function availableCount(item) {
    return Math.max(0, Number(item.availableCount) || 0);
}

function countFor(item) {
    if (!(item.id in counts)) counts[item.id] = 1;
    return Math.min(Math.max(1, Number(counts[item.id]) || 1), Math.max(1, availableCount(item)));
}

function changeCount(item, amount) {
    const maximum = Math.max(1, availableCount(item));
    counts[item.id] = Math.min(maximum, Math.max(1, countFor(item) + amount));
}

function normalizeCount(item) {
    counts[item.id] = countFor(item);
}

function canExchange(item) {
    return item.isCurrentBracket && availableCount(item) > 0 && !busy.value;
}

function imageUrl(path) {
    return new URL(path, window.location.origin).href;
}

function itemInfoUrl(id) {
    return `${props.infoBaseUrl.replace(/\/$/, '')}/${id}`;
}

function openItemInfo(id) {
    window.open(itemInfoUrl(id), '', 'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
}

function showItemTooltip(event) {
    window.showItemInfo?.(event.currentTarget, event, 2);
}

function hideItemTooltip(event) {
    window.showItemInfo?.(event.currentTarget, event, 0);
}

function showNotice(message) {
    notice.value = message;
    if (message) window.parent?.showErrorIframe?.(message);
}

async function submit(body) {
    if (busy.value) return;

    busy.value = true;
    notice.value = '';
    try {
        const response = await window.GameActionRequest.request(props.actionUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body: new URLSearchParams(body),
            cache: 'no-store',
            refreshWhenIdle: true,
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            const firstError = data?.errors && Object.values(data.errors).flat()[0];
            throw new Error(firstError || data?.message || 'Не удалось выполнить обмен.');
        }

        page.value = data.page.page;
        Object.keys(counts).forEach((id) => {
            const item = page.value.items?.find((entry) => String(entry.id) === String(id));
            if (item) counts[id] = Math.min(countFor(item), Math.max(1, availableCount(item)));
        });
        closeGambleOptions();
        showNotice(data.message);
    } catch (error) {
        showNotice(error.message || 'Не удалось выполнить обмен.');
    } finally {
        busy.value = false;
    }
}

function submitLinear(item) {
    if (!canExchange(item)) return;
    submit({ share_item_id: item.shareItemId, count: countFor(item) });
}

function openGambleOptions(resource) {
    activeResource.value = resource;
    window.hideItemTooltip?.();
    gambleDialog.value?.showModal();
}

function closeGambleOptions() {
    if (gambleDialog.value?.open) gambleDialog.value.close();
    activeResource.value = null;
}

function submitGamble(option) {
    if (busy.value || !option.canAfford || page.value.offeringCooldown) return;
    submit({ option_id: option.id });
}

function chanceClass(chance) {
    if (chance >= 80) return 'high';
    if (chance >= 40) return 'mid';
    return 'low';
}

const progress = computed(() => Math.max(0, Math.min(100, Number(page.value.progressPercent) || 0)));
</script>

<template>
    <table class="exchange-frame" width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
        <tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" align="left"></td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg exchange-frame__content" valign="top" align="left">
                <table class="coll w100 p10h p2v brd2-all" border="0" width="100%">
                    <tbody><tr class="bg_l"><td align="left" width="50%" nowrap>
                        <b>Репутация «{{ page.reputationName }}»:</b>
                        <b class="redd">{{ Number(page.currentPoints).toLocaleString('ru-RU') }}</b>
                        <div class="rep-progress-bar rep-progress-bar--small" :title="page.progressTitle" role="progressbar" aria-label="Прогресс репутации" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progress">
                            <div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: `${progress}%` }"></div></div>
                            <div class="rep-progress-bar__border"><div class="rep-progress-bar__border-left"></div><div class="rep-progress-bar__border-right"></div><div class="rep-progress-bar__border-center"></div></div>
                            <div class="rep-progress-bar__text">{{ progress }}%</div>
                        </div>
                    </td></tr></tbody>
                </table>

                <p v-if="notice" class="exchange-notice" role="status" aria-live="polite">{{ notice }}</p>

                <template v-if="!isGamble">
                    <table class="exchange-list" width="100%" border="0" cellspacing="0" cellpadding="0">
                        <tbody>
                        <template v-for="item in page.items" :key="item.id">
                            <tr class="relic-row"><td colspan="3">
                                <table class="coll w100 p10h p6v brd2-all"><tbody><tr class="bg_l">
                                    <td width="72"><div class="relic-frame">
                                        <img :src="imageUrl(item.image)" class="relic-img" :alt="item.name" :data-id="item.shareItemId" @mouseover="showItemTooltip" @mouseout="hideItemTooltip" @click="openItemInfo(item.shareItemId)">
                                    </div></td>
                                    <td>
                                        <div class="exchange-item-name"><a :href="itemInfoUrl(item.shareItemId)" class="relic-name" :style="{ color: item.rarityColor }" :data-id="item.shareItemId" @mouseover="showItemTooltip" @mouseout="hideItemTooltip" @click.prevent="openItemInfo(item.shareItemId)">{{ item.name }}</a></div>
                                        <div v-if="item.maxReputation < 1000000000" class="text-muted exchange-requirement">Репутация {{ item.minReputation }}–{{ item.maxReputation }}</div>
                                        <div v-else-if="item.minReputation > 0" class="text-muted exchange-requirement">Репутация от {{ item.minReputation }}</div>
                                        <span class="relic-badge" :class="item.isCurrentBracket ? 'active' : 'inactive'">{{ item.isCurrentBracket ? 'принимается сейчас' : 'не подходит для текущей репутации' }}</span>
                                    </td>
                                    <td align="center" width="90"><div>За 1 шт.: <b>+{{ item.points }}</b></div><div>У вас: <b class="redd">{{ item.availableCount }}</b> шт.</div></td>
                                    <td align="center" width="110">
                                        <div class="cart-amount-sell-price" :class="{ disabled: !canExchange(item) }">
                                            <span class="cart-amount-input-cont"><span class="b-input"><span class="b-input__inner">
                                                <span class="arrow left" :class="{ 'left-disabled': !canExchange(item) || countFor(item) <= 1 }" title="Уменьшить кол-во" @click="canExchange(item) && changeCount(item, -1)"></span>
                                                <span class="arrow right" :class="{ 'right-disabled': !canExchange(item) || countFor(item) >= availableCount(item) }" title="Увеличить кол-во" @click="canExchange(item) && changeCount(item, 1)"></span>
                                                <input v-model="counts[item.id]" type="text" :data-max="availableCount(item)" :disabled="!canExchange(item)" autocomplete="off" aria-label="Количество реликтов" @focus="countFor(item)" @input="countFor(item)" @blur="normalizeCount(item)">
                                            </span></span></span>
                                        </div>
                                        <div>= <b class="redd">{{ item.points * countFor(item) }}</b> реп.</div>
                                    </td>
                                    <td align="right" width="80"><form @submit.prevent="submitLinear(item)">
                                        <span class="butt1 pointer relic-exchange-btn" :class="{ disabled: !canExchange(item) }"><span><button class="butt1" type="submit" :disabled="!canExchange(item) || busy">Обменять</button></span></span>
                                    </form></td>
                                </tr></tbody></table>
                            </td></tr>
                            <tr><td colspan="3"><img src="/img/bg/blank.gif" height="5" alt=""></td></tr>
                        </template>
                        </tbody>
                    </table>
                </template>

                <template v-else>
                    <p class="gamble-intro">Выберите ресурс, затем — один из вариантов обмена. Ресурс расходуется в любом случае, независимо от исхода.</p>
                    <table v-if="page.offeringCooldown" class="coll w100 p10h p6v brd2-all" border="0" width="100%"><tbody><tr class="bg_l"><td align="left" class="redd"><b>Подношение уже сделано.</b> Следующее будет доступно через: {{ page.offeringCooldown }}.</td></tr></tbody></table>
                    <table class="exchange-list" width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <template v-for="resource in page.resources" :key="resource.shareItemId">
                            <tr class="gamble-resource-row" :data-resource-name="resource.name" @click="openGambleOptions(resource)"><td colspan="3">
                                <table class="coll w100 p10h p6v brd2-all"><tbody><tr class="bg_l">
                                    <td width="72"><div class="relic-frame"><img :src="imageUrl(resource.image)" class="relic-img" :alt="resource.name" :data-id="resource.shareItemId" @mouseover="showItemTooltip" @mouseout="hideItemTooltip" @click.stop="openGambleOptions(resource)"></div></td>
                                    <td><div class="exchange-item-name"><span class="relic-name" :style="{ color: resource.rarityColor }">{{ resource.name }}</span></div><div>У вас: <b class="redd">{{ resource.availableCount }}</b> шт.</div></td>
                                    <td align="right" width="80">
                                        <span class="butt1 pointer"><span>
                                            <input type="button" value="Выбрать" @click.stop="openGambleOptions(resource)">
                                        </span></span>
                                    </td>
                                </tr></tbody></table>
                            </td></tr>
                            <tr><td colspan="3"><img src="/img/bg/blank.gif" height="5" alt=""></td></tr>
                        </template>
                    </tbody></table>
                </template>
            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
        </tbody>
    </table>

    <dialog v-if="isGamble" ref="gambleDialog" class="gamble-modal" aria-labelledby="gamble-modal-title" @click.self="closeGambleOptions">
        <div class="popup_global_container">
            <div class="popup-top-left"><div class="popup-top-right"><div class="popup-top-center"><div id="gamble-modal-title" class="popup_global_title">{{ activeResource?.name || 'Варианты сдачи' }}</div></div></div><button type="button" class="popup_global_close_btn" aria-label="Закрыть" @click="closeGambleOptions"></button></div>
            <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content">
                <div v-if="activeResource" class="gamble-modal-options">
                    <form v-for="option in activeResource.options" :key="option.id" class="gamble-option-form" @submit.prevent="submitGamble(option)">
                        <div class="gamble-option" :class="{ disabled: !option.canAfford || page.offeringCooldown }">
                            <div class="gamble-option__head">Обмен</div><div class="gamble-option__body">
                                <div class="chance" :class="chanceClass(option.successChance)">{{ option.successChance }}%</div><div class="gamble-option__divider"></div>
                                <div class="gamble-option__row">Отдать: <b>{{ option.resourceCost }}</b> шт.</div><div class="gamble-option__row">Награда: <b class="redd">+{{ option.rewardPoints }}</b> реп.</div>
                                <div class="gamble-option__footer"><b class="butt1 pointer"><b><button class="butt1" type="submit" :disabled="busy || !option.canAfford || page.offeringCooldown">Обменять</button></b></b></div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="gamble-modal__actions">
                    <span class="butt1 pointer"><span>
                        <input type="button" value="Закрыть" @click="closeGambleOptions">
                    </span></span>
                </div>
            </div></div></div>
            <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
        </div>
    </dialog>
</template>

<style>
.exchange-frame__content { padding: 10px 6px; }
.exchange-list { margin-top: 16px; }
.exchange-item-name { margin-bottom: 3px; }
.exchange-requirement { margin-bottom: 3px; }
.exchange-notice { margin: 7px 4px; padding: 6px 9px; border: 1px solid #db9f73; background: #fff2d8; color: #704423; }
.relic-frame { box-sizing: content-box; }
.cart-amount-sell-price .arrow { border: 0; padding: 0; }
.gamble-intro { padding: 0 4px; }
.gamble-modal .popup_global_close_btn { border: 0; padding: 0; }
.gamble-option-form { display: inline-block; margin: 0; }
.gamble-option .chance { margin: 2px 0 6px; font-size: 22px; font-weight: 700; text-shadow: 0 1px 0 #fff4d6; }
.gamble-option .chance.high { color: #2a7a2a; }
.gamble-option .chance.mid { color: #a06a00; }
.gamble-option .chance.low { color: #ba0000; }
.gamble-option__divider { position: relative; width: 88%; height: 11px; margin: 4px auto 8px; }
.gamble-option__divider::before { position: absolute; top: 5px; right: 0; left: 0; height: 1px; background: linear-gradient(90deg, transparent, #9a704f 18%, #9a704f 82%, transparent); content: ''; }
.gamble-option__divider::after { position: absolute; top: 2px; left: 50%; width: 7px; height: 7px; border: 1px solid #895936; background: #d4aa70; content: ''; transform: translateX(-50%) rotate(45deg); }
.gamble-option__row { padding: 1px 4px; color: #5c4433; }
.gamble-option__footer { margin-top: 8px; }
.gamble-option__head { position: relative; z-index: 2; display: table; width: fit-content; max-width: calc(100% - 52px); height: 22px; margin: 8px auto 0; padding: 0 24px; box-sizing: border-box; background: url('/img/bg/info/tbl-usi_label-center.gif') repeat-x; color: #ffe9ba; font-weight: bold; font-size: 11px; line-height: 20px; text-align: center; text-shadow: 0 1px 1px #4b160c; }
.gamble-option__head::before, .gamble-option__head::after { position: absolute; top: 0; width: 27px; height: 22px; content: ''; }
.gamble-option__head::before { left: -23px; background: url('/img/bg/info/tbl-usi_label-left.gif') no-repeat; }
.gamble-option__head::after { right: -23px; background: url('/img/bg/info/tbl-usi_label-right.gif') no-repeat; }
.gamble-option__body { padding: 10px 10px 12px; }
.gamble-option { position: relative; display: inline-block; width: 150px; margin: 8px 10px 4px 0; vertical-align: top; border: 1px solid #b99a7c; box-shadow: 0 1px 0 #fff inset, 0 1px 3px rgba(67, 37, 17, .25); background: #ead8ba url('/img/bg/common-bg.png') repeat; overflow: hidden; text-align: center; }
.gamble-option.disabled { opacity: .5; }
.gamble-modal { width: 600px; max-width: calc(100vw - 24px); max-height: calc(100vh - 24px); margin: auto; padding: 0; border: 0; background: transparent; color: #461c0b; }
.gamble-modal::backdrop { background: rgba(0, 0, 0, .45); }
.gamble-modal .popup_global_container { width: 100%; }
.gamble-modal .popup_global_content { padding: 10px 18px; max-height: calc(100vh - 120px); overflow-y: auto; text-align: center; }
.gamble-modal__actions { margin: 10px 0 4px; }
</style>
