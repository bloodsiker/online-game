<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, shallowRef } from 'vue';
import GameHeading from './GameHeading.vue';
import InventoryList from './InventoryList.vue';
import ItemActionDialog from './ItemActionDialog.vue';
import { changeEquipment, hideTooltip, postItemAction, readBackpackPage, showError, translate as t } from './request';

const props = defineProps({ initialPage: { type: Object, required: true } });
const page = shallowRef(props.initialPage);
const busy = ref(false);
const selected = shallowRef(null);
const menu = ref(null);
const dialog = ref(null);
const usePopover = typeof HTMLElement.prototype.showPopover === 'function';
const tabs = [
    ['main', 'Вещи'], ['misc', 'Разное'], ['key', 'Ключи'],
    ['quest', 'Квесты'], ['artifact', 'Артефакты'], ['gift', 'Подарки'],
];
let read;
let pageUrl = window.location.href;

const menuLabels = computed(() => ({
    info: t('Информация'), equip: t('Надеть'), unequip: t('Снять'),
    use: selected.value?.useLabel ?? t(['chest', 'holidayGift', 'lockpick'].includes(selected.value?.useMode) ? 'Открыть' : 'Использовать'),
    quiver: t('Пополнить колчан'), learn: t('Изучить'), chat: t('Отправить в чат'), drop: t('Выкинуть'),
    ...page.value.labels,
}));

function tabUrl(group) {
    const url = new URL(pageUrl);
    url.search = new URLSearchParams({ group });
    return url.href;
}

function closeMenu() {
    if (usePopover) menu.value?.hidePopover();
    selected.value = null;
}

async function openMenu(item, event) {
    if (busy.value) return;
    hideTooltip();
    selected.value = item;
    const anchor = event.currentTarget.getBoundingClientRect();
    const x = event.detail || event.type === 'contextmenu' ? event.clientX : anchor.left;
    const y = event.detail || event.type === 'contextmenu' ? event.clientY : anchor.bottom;
    await nextTick();
    if (!selected.value) return;
    const popup = menu.value;
    if (usePopover && !popup.matches(':popover-open')) popup.showPopover();
    popup.style.left = Math.max(0, Math.min(x, window.innerWidth - popup.offsetWidth)) + 'px';
    popup.style.top = Math.max(0, Math.min(y, window.innerHeight - popup.offsetHeight)) + 'px';
    if (!event.detail && event.type !== 'contextmenu') popup.querySelector('button')?.focus();
}

function applyPage(result) {
    closeMenu();
    hideTooltip();
    window.itemTooltip = result.tooltips;
    page.value = result;
}

async function refresh(url = pageUrl) {
    read?.abort();
    const request = new AbortController();
    read = request;
    try {
        const result = await readBackpackPage(url, request.signal);
        if (!request.signal.aborted) applyPage(result);
        return true;
    } catch {
        return request.signal.aborted;
    }
}

async function switchTab(event, group) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const url = tabUrl(group);
    if (busy.value || url === pageUrl) return;
    busy.value = true;
    const previous = pageUrl;
    pageUrl = url;
    try {
        if (!await refresh()) {
            pageUrl = previous;
            showError(t('Ошибка'));
            return;
        }
        history.pushState(null, '', pageUrl);
    } finally { busy.value = false; }
}

function historyChanged() {
    pageUrl = window.location.href;
    void refresh();
}

function tellPlayer(data) {
    const state = {};
    if (data.hp_now != null && data.mp_now != null) {
        state.hp = { current: data.hp_now, max: data.hp_max };
        state.mp = { current: data.mp_now, max: data.mp_max };
    }
    for (const key of ['experience', 'lvl', 'diamond']) {
        if (data[key] !== undefined) state[key] = data[key];
    }
    if (data.blessings?.length) state.appliedEffects = data.blessings;
    if (data.removed_effects?.length) state.removedEffects = data.removed_effects;
    if (Object.keys(state).length) window.top.sendToFrame?.('character-frame', state);
}

async function refreshAfterAction(includeEquipment) {
    const results = await Promise.allSettled([refresh(), ...(includeEquipment ? [window.parent.reloadEquip?.()] : [])]);
    if (results.some(result => result.status === 'rejected' || result.value === false)) showError(t('Ошибка'));
}

function openExistingModal(url, callback) {
    if (typeof window.top[callback] !== 'function') {
        window.location.assign(url);
        return;
    }
    const modalUrl = new URL(url, window.location.href);
    modalUrl.searchParams.set('modal', '1');
    window.top[callback](modalUrl.href);
}

async function perform(action, item, payload) {
    const url = item.actions[action];
    if (action === 'equip' || action === 'unequip') {
        await changeEquipment(url, () => refreshAfterAction(true));
        return;
    }
    if (action === 'gift') {
        const result = await postItemAction(page.value.urls.gift, payload);
        await refreshAfterAction(false);
        if (result.message) showError(result.message);
        return;
    }

    const result = await postItemAction(url, payload);
    if (action === 'use' && item.useMode !== 'chest') {
        tellPlayer(result);
        window.top.refreshHotbar?.();
    }

    if (result.redirect_url) {
        if (action === 'use' && item.useMode === 'chest' && new URL(result.redirect_url, location.href).pathname.includes('/items/lockpick/')) {
            openExistingModal(result.redirect_url, 'openLockpickingModal');
        } else {
            window.location.assign(result.redirect_url);
        }
        return;
    }

    if (result.message) {
        const isChest = action === 'use' && item.useMode === 'chest';
        const title = action === 'quiver' ? t('Колчан') : (isChest ? t('Сундук открыт') : t('Предмет использован'));
        if ((action === 'use' || action === 'quiver') && window.top.openGameMessageModal) {
            const contents = (item.useMode === 'holidayGift' || isChest) && result.items?.length;
            window.top.openGameMessageModal({
                title,
                message: contents ? result.itemsLabel : result.message,
                items: contents ? result.items : undefined,
                itemTooltips: contents ? result.itemTooltips : undefined,
            });
        } else {
            showError(result.message);
        }
    }

    const destination = result.teleport_url || result.open_url;
    if (destination) {
        if (window.top.toLocation) window.top.toLocation(destination);
        else window.location.assign(destination);
        return;
    }

    await refreshAfterAction(action === 'use' || action === 'quiver');
}

async function run(action, item, payload, done) {
    if (busy.value) {
        done?.(t('Ошибка'));
        return;
    }
    busy.value = true;
    try {
        await perform(action, item, payload);
        done?.();
    } catch (error) {
        const message = error.message || t('Ошибка');
        if (done) done(message);
        else showError(message);
    } finally { busy.value = false; }
}

function choose(action) {
    const item = selected.value;
    closeMenu();
    if (!item || busy.value) return;

    if (action === 'info') {
        window.open(item.actions.info, '', 'width=730,height=550,resizable=yes,scrollbars=yes');
    } else if (action === 'chat') {
        const chat = window.top.document.getElementById('chat-frame')?.contentDocument;
        chat?.getElementById('bottom-frame')?.contentWindow?.postMessage({
            type: 'insertItem', code: '[[item_' + item.id + ']] ',
        }, window.location.origin);
    } else if (action === 'container') {
        openExistingModal(item.actions.container, 'openItemContainerModal');
    } else if (action === 'cube') {
        openExistingModal(item.actions.cube, 'openComboCubeModal');
    } else if (action === 'drop' || action === 'gift') {
        dialog.value.open(action, item);
    } else if (action === 'use') {
        const mode = item.useMode;
        const certificate = { rename: 'openRenameModal', race: 'openRaceChangeModal', avatar: 'openAvatarChangeModal' }[mode];
        if (certificate) {
            if (window.top[certificate]) window.top[certificate](item.id);
            else showError(t('Ошибка'));
        } else if (mode === 'lockpick') {
            openExistingModal(item.actions.use, 'openLockpickingModal');
        } else if (mode === 'target' && !page.value.targets.length) {
            showError(t('В этой локации нет другого активного игрока.'));
        } else if (mode === 'bulk' || mode === 'target' || mode === 'charge') {
            dialog.value.open(mode, item);
        } else {
            void run(action, item);
        }
    } else {
        void run(action, item);
    }
}

function confirm(mode, item, payload, done) {
    const action = ['bulk', 'target', 'charge'].includes(mode) ? 'use' : mode;
    void run(action, item, payload, done);
}

async function sort(ids) {
    if (busy.value) return;
    busy.value = true;
    try {
        await postItemAction(page.value.urls.order, { ids });
        if (!await refresh()) showError(t('Ошибка'));
    } catch (error) {
        showError(error.message);
    } finally { busy.value = false; }
}

function handleMessage(event) {
    if (event.origin !== window.location.origin || event.source !== window.parent || !event.data?.backpack_update) return;
    void refresh();
}

function handleKey(event) {
    if (event.key === 'Escape' && selected.value) closeMenu();
}

onMounted(() => {
    window.itemTooltip = page.value.tooltips;
    const flash = page.value.flash;
    if (flash?.message) showError(flash.message);
    if (flash?.hotbar_refresh) window.top.refreshHotbar?.();
    if (flash?.equip_changed) void window.parent.reloadEquip?.();
    window.refreshBackpackItems = () => refresh();
    window.addEventListener('message', handleMessage);
    window.addEventListener('popstate', historyChanged);
    window.addEventListener('keydown', handleKey);
    if (!usePopover) window.addEventListener('click', closeMenu);
});
onUnmounted(() => {
    read?.abort();
    delete window.refreshBackpackItems;
    window.removeEventListener('message', handleMessage);
    window.removeEventListener('popstate', historyChanged);
    window.removeEventListener('keydown', handleKey);
    window.removeEventListener('click', closeMenu);
});
</script>

<template>
    <table id="backpack-layout" cellspacing="0" cellpadding="10" width="100%" height="100%" role="presentation">
        <tbody><tr valign="top"><td>
            <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" role="presentation">
                <tbody>
                    <tr height="22">
                        <td width="20" class="tbl-shp-sml lt"><b></b></td>
                        <td class="tbl-shp-sml tt" align="center" valign="top">
                            <nav class="backpack-tabs">
                                <a v-for="[group, label] in tabs" :key="group" :href="tabUrl(group)"
                                   :class="page.group === group ? 'btn_2' : 'btn_1'"
                                   :aria-current="page.group === group ? 'page' : undefined"
                                   @click="switchTab($event, group)"><span>{{ t(label) }}</span></a>
                            </nav>
                        </td>
                        <td width="20" class="tbl-shp-sml rt"><b></b></td>
                    </tr>
                    <tr>
                        <td class="tbl-shp-sides ls">&nbsp;</td>
                        <td class="tbl-usi_bg backpack-inner" valign="top">
                            <div class="backpack-inventory">
                                <table class="coll w100 p10h p2v brd2-all">
                                    <tbody><tr class="bg_l">
                                        <td nowrap><b>{{ t('Вместимость:') }}</b> &nbsp;<b class="redd"><span id="artifact_amount">{{ page.used }}</span>/<span id="artifact_amount_max">{{ page.capacity }}</span></b></td>
                                        <td align="right" nowrap>
                                            <b>{{ t('Монет:') }}</b>
                                            &nbsp;<b class="redd"><img src="/img/icon/m_game.gif" width="11" height="11" :alt="t('Золотой')"> {{ page.money }}</b>
                                            &nbsp;&nbsp;&nbsp;<b class="redd"><img src="/img/icon/m_dmd.gif" width="11" height="11" :alt="t('Бриллиант')"> {{ page.diamond }}</b>
                                        </td>
                                    </tr></tbody>
                                </table>
                                <div id="item_list" class="backpack_overflow lscroll" :aria-busy="busy">
                                    <div class="backpack-categories">
                                        <section v-for="section in page.sections" :key="section.id" :id="'bag_section_' + section.id"
                                                 class="bag_section" :aria-label="section.title || undefined">
                                            <GameHeading v-if="section.title" :title="section.title" />
                                            <InventoryList :items="section.items" :busy="busy" @select="openMenu" @sort="sort" />
                                        </section>
                                    </div>
                                </div>
                            </div>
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
        </td></tr></tbody>
    </table>

    <div id="item-ctx-menu" ref="menu" :popover="usePopover ? 'auto' : undefined"
         :hidden="!usePopover && !selected" @click.stop>
        <template v-if="selected">
            <template v-for="(url, action) in selected.actions" :key="action">
                <button v-if="url" type="button" class="ctx-item" :class="{ 'ctx-danger': action === 'drop' }"
                        :id="'ctx-' + action" @click="choose(action)">{{ menuLabels[action] }}</button>
            </template>
        </template>
    </div>
    <ItemActionDialog ref="dialog" :labels="page.labels" :targets="page.targets" @confirm="confirm" />
</template>
