<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import ItemIcon from '../shared/ItemIcon.vue';

const props = defineProps({
    initialPage: { type: Object, required: true },
});

const t = window.gameTranslate;
const page = shallowRef(props.initialPage);
const message = ref(props.initialPage.message);
const pending = ref(false);
let refreshQueued = false;
const fallback = t('Не удалось выполнить действие.');

function updatePage(next) {
    window.hideItemTooltip?.();
    window.itemTooltip = next.tooltips;
    page.value = { ...next, backpackUrl: next.backpackUrl ?? page.value.backpackUrl };
    if (typeof next.money === 'number') {
        window.top.sendToFrame?.('character-frame', { money: next.money }, window.location.origin);
    }
}

function showTooltip(event, mode) {
    if (typeof showItemInfo === 'function' && event.currentTarget.dataset.id) {
        showItemInfo(event.currentTarget, event, mode);
    }
}

function openInfo(event) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=550,resizable=yes,scrollbars=yes');
}

function navigate(url) {
    const destination = window.GameActionRequest.sameOriginUrl(url);
    if (!destination) throw new Error(fallback);
    window.location.assign(destination.href);
}

async function read() {
    const response = await fetch(page.value.refreshUrl, {
        cache: 'no-store',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data?.items) throw new Error(data?.message || fallback);
    updatePage(data);
}

async function run(operation) {
    if (pending.value) return;
    pending.value = true;
    try {
        await operation();
    } catch (error) {
        message.value = error.message || fallback;
    } finally {
        pending.value = false;
        if (refreshQueued) {
            refreshQueued = false;
            refreshLocationLoot();
        }
    }
}

function refreshLocationLoot() {
    if (pending.value) {
        refreshQueued = true;
        return;
    }
    run(read);
}

function use(item) {
    if (pending.value) return;
    window.hideItemTooltip?.();

    if (item.action === 'view') {
        navigate(item.actionUrl);
        return;
    }
    if (item.action === 'lockpick') {
        if (typeof window.parent.openLockpickingModal === 'function') {
            window.parent.openLockpickingModal(item.actionUrl);
        } else {
            const destination = new URL(item.actionUrl, window.location.href);
            destination.searchParams.delete('modal');
            navigate(destination.href);
        }
        return;
    }

    run(async () => {
        const response = await window.GameActionRequest.request(item.actionUrl, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
            refreshWhenIdle: true,
        });
        const data = await response.json().catch(() => null);
        if (data?.godTreasury) {
            // Сундук зала Сокровищницы богов: добыча уже в рюкзаке — показываем её и обновляем список.
            const result = data.godTreasury;
            const items = (result.loot || []).map(loot => ({ id: loot.share_item_id, name: loot.name, image: loot.image, count: loot.count }));
            if (window.top.openGameMessageModal) {
                window.top.openGameMessageModal({ title: t('Сокровищница богов'), message: result.message, items });
            } else {
                message.value = result.message;
            }
            window.top.refreshHotbar?.();
            await read();
        } else if (data?.redirect_url) {
            navigate(data.redirect_url);
        } else if (data?.unavailable) {
            message.value = data.message;
            await read();
        } else if (response.ok && data?.items) {
            updatePage(data);
            message.value = data.message;
            if (data.messageModal && window.top.openGameMessageModal) {
                window.top.openGameMessageModal({ title: t('Сокровищница богов'), message: data.message });
            }
        } else {
            throw new Error(data?.message || fallback);
        }
    });
}

onMounted(() => {
    updatePage(page.value);
    window.refreshLocationLoot = refreshLocationLoot;
    if (typeof page.value.money === 'number') history.replaceState(null, '', page.value.refreshUrl);
});

onBeforeUnmount(() => {
    delete window.refreshLocationLoot;
});
</script>

<template>
    <table class="loot-frame" role="presentation" border="0" cellspacing="0" cellpadding="0">
        <tbody>
            <tr>
                <td width="20" class="tbl-shp-sml lt"></td>
                <td class="tbl-shp-sml tt"></td>
                <td width="20" class="tbl-shp-sml rt"></td>
            </tr>
            <tr>
                <td class="tbl-shp-sides ls"></td>
                <td class="loot-surface">
                    <section class="loot-board">
                        <header class="loot-header">
                            <span class="loot-emblem" aria-hidden="true"></span>
                            <div class="loot-heading">
                                <div class="loot-kicker">{{ t('Найденная добыча') }}</div>
                                <div class="loot-title">{{ t('Предметы на локации') }}</div>
                                <div class="loot-subtitle">{{ t('Выберите предмет, который хотите забрать с собой') }}</div>
                            </div>
                            <div class="loot-total" :title="t('Количество найденных позиций')">{{ page.count }}</div>
                        </header>
                        <div v-if="page.items.length" class="loot-grid" :aria-busy="pending">
                            <article v-for="(item, index) in page.items" :key="item.actionUrl" class="loot-card">
                                <ItemIcon as="div" class="loot-icon" :id="item.itemId" :image="item.image"
                                          :name="item.name" :framed="false" :enhancements="page.tooltips?.[item.itemId]">
                                    <span v-if="item.quantity > 1" class="loot-quantity">×{{ item.quantity }}</span>
                                </ItemIcon>
                                <div class="loot-card-content">
                                    <div>
                                        <div class="loot-item-name" :style="{ color: item.color }">
                                            <a v-if="item.infoUrl" :href="item.infoUrl" :data-id="item.itemId"
                                               :title="t('Открыть информацию о предмете')" @click="openInfo"
                                               @mouseenter="showTooltip($event, 2)" @mouseleave="showTooltip($event, 0)">{{ item.name }}</a>
                                            <template v-else>{{ item.name }}</template>
                                        </div>
                                        <div class="loot-item-hint">
                                            {{ t(item.action === 'pickup' ? 'Предмет можно забрать в рюкзак' : 'Сундук можно открыть и осмотреть') }}
                                        </div>
                                    </div>
                                    <div class="loot-card-action">
                                        <form :method="item.action === 'view' || item.action === 'lockpick' ? 'get' : 'post'"
                                              :action="item.actionUrl" :aria-label="item.name" @submit.prevent="use(item)">
                                            <b class="butt2 pointer"><b>
                                                <input :id="index === 0 ? 'weapon-attack' : undefined" :disabled="pending" type="submit"
                                                       :value="item.actionLabel" :title="index === 0 ? item.actionLabel + ' ' + t('первый предмет (Q)') : undefined">
                                            </b></b>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        </div>
                        <div v-else class="loot-empty">
                            <div class="loot-empty-title">{{ t('Добыча уже собрана') }}</div>
                            <div class="loot-empty-text">{{ t(page.backpackUrl ? 'На земле больше ничего нет.' : 'Вы не нашли здесь ничего стоящего.') }}</div>
                        </div>
                        <div class="loot-state" role="status"><div v-if="message" class="loot-message">{{ message }}</div></div>
                        <footer class="loot-footer">
                            <b class="butt2 pointer"><b><input type="button" :disabled="pending" :value="t('« Описание местности')" @click="navigate(page.locationUrl)"></b></b>
                            <b v-if="page.backpackUrl" class="butt2 pointer"><b><input type="button" :disabled="pending" :value="t('Рюкзак')" @click="navigate(page.backpackUrl)"></b></b>
                        </footer>
                    </section>
                </td>
                <td class="tbl-shp-sides rs"></td>
            </tr>
            <tr>
                <td width="20" class="tbl-shp-sml lb"></td>
                <td class="tbl-shp-sml bb"></td>
                <td width="20" class="tbl-shp-sml rb"></td>
            </tr>
        </tbody>
    </table>
</template>
