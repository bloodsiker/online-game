<script setup>
import { onBeforeUnmount, watch } from 'vue';
import { money, t } from '../shop/display.js';
import ClanPanel from './ClanPanel.vue';
import ItemIcon from '../shared/ItemIcon.vue';

const props = defineProps({ page: { type: Object, required: true } });

watch(() => props.page.tooltips, tooltips => { window.itemTooltip = tooltips; }, { immediate: true });
onBeforeUnmount(() => window.hideItemTooltip?.());

function tooltip(event, show) {
    if (show && typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, 2);
    else window.hideItemTooltip?.();
}
</script>

<template>
    <ClanPanel v-if="page.message || !page.warehouses.length" :title="t('Предметы в хранилище')">
        <p class="warehouse-empty" :class="{ redd: page.message }">{{ page.message || t('Хранилище клана пусто') }}</p>
    </ClanPanel>
    <ClanPanel v-for="warehouse in page.warehouses" :key="warehouse.id" :title="warehouse.title">
        <table class="warehouse-table">
            <thead><tr>
                <th scope="col">{{ t('Предмет') }}</th>
                <th scope="col" class="warehouse-depositor">{{ t('Положил') }}</th>
                <th scope="col" class="warehouse-count">{{ t('К-во') }}</th>
            </tr></thead>
            <tbody>
                <tr v-for="item in warehouse.items" :key="item.id">
                    <td>
                        <a class="warehouse-entry" :href="item.url" :data-id="item.itemId" target="_blank" rel="noopener"
                           @mouseenter="tooltip($event, true)" @mouseleave="tooltip($event, false)">
                            <ItemIcon class="warehouse-entry-frame" :framed="false" :tooltip="false"
                                      :enhancements="page.tooltips?.[item.itemId]">
                                <template #image><img v-if="item.image" :src="item.image" width="48" height="48" alt=""></template>
                            </ItemIcon>
                            <b>{{ item.name }}</b>
                        </a>
                    </td>
                    <td class="warehouse-depositor">
                        <a v-if="item.depositor" :href="item.depositor.url" target="_blank" rel="noopener">{{ item.depositor.name }}</a>
                        <span v-else>—</span>
                    </td>
                    <td class="warehouse-count"><b>{{ money(item.count) }}</b></td>
                </tr>
            </tbody>
        </table>
    </ClanPanel>
</template>

<style scoped>
.warehouse-empty { margin: 6px 0; text-align: center; }
.warehouse-table {
    width: 100%;
    border: 1px solid #d5ae7d;
    border-collapse: collapse;
    color: #482314;
}
.warehouse-table th,
.warehouse-table td { padding: 5px 10px; border-bottom: 1px solid #e8cda8; text-align: left; }
.warehouse-table th { background: #f3d6b7 url(/img/bg/info/bg_l.gif) repeat; color: #79412f; }
.warehouse-table tbody tr { background: #fff8e5; }
.warehouse-table tbody tr:nth-child(even) { background: #faebd0; }
.warehouse-table tbody tr:hover { background: #f7e0b9; }
.warehouse-entry { display: inline-flex; align-items: center; gap: 9px; color: #673b25; }
.warehouse-entry-frame { position: relative; display: grid; place-items: center; flex: 0 0 58px; height: 57px; }
.warehouse-entry-frame::after {
    content: '';
    position: absolute;
    inset: 0;
    background: url(/main/images/user-reward-frame.png) center / 100% 100% no-repeat;
    pointer-events: none;
}
.warehouse-entry img { object-fit: contain; }
.warehouse-depositor { width: 26%; overflow-wrap: anywhere; }
.warehouse-table .warehouse-count { width: 70px; text-align: center; white-space: nowrap; }
</style>
