<script setup>
import { computed, reactive, watch } from 'vue';
import AuctionFormFrame from './AuctionFormFrame.vue';
import AuctionPagination from './AuctionPagination.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import { itemTooltip, money, t } from '../shop/display.js';
const props = defineProps({ page: Object, blocked: Boolean });
const emit = defineEmits(['act', 'follow', 'navigate']);
const form = reactive({ price: 0, count: 1, anonymous: false, super: false });
const filters = reactive({ name: '', type: '' });
const ordering = computed(() => props.page.kind === 'new_order');
let selectedKey;
watch(() => props.page, value => {
    const key = `${value.kind}-${value.selected?.itemId || ''}`;
    if (key !== selectedKey) {
        form.price = value.selected?.price ?? (value.selected ? value.selected.basePrice * (ordering.value ? 1 : value.selected.count) : 0);
        form.count = ordering.value ? 1 : (value.selected?.count || 1);
        form.anonymous = Boolean(value.selected?.anonymous);
        selectedKey = key;
    } else if (!ordering.value && value.selected) form.count = Math.min(Number(form.count) || 1, value.selected.count);
    Object.assign(filters, { name: '', type: '', ...value.filter });
}, { immediate: true });
const price = computed(() => Math.max(0, Number.parseInt(form.price, 10) || 0));
const count = computed(() => Math.max(1, Number.parseInt(form.count, 10) || 1));
const fee = computed(() => ordering.value ? 100 : (price.value > 0 ? Math.ceil(Math.pow(0.5, Math.log10(price.value) + 2) * price.value) : 0));
function changeCount(event) { if (!ordering.value && props.page.selected) { form.count = Math.min(count.value, props.page.selected.count); event.target.value = form.count; } }
function choose(item) { const url = new URL(props.page.url); url.searchParams.set(ordering.value ? 'siid' : 'iid', item.itemId); for (const [key, value] of Object.entries(props.page.filter)) if (value !== '' && value != null) url.searchParams.set(`filter[${key}]`, value); emit('navigate', url.href); }
function filter(reset = false) { const url = new URL(props.page.url); if (props.page.selected) url.searchParams.set(ordering.value ? 'siid' : 'iid', props.page.selected.itemId); if (!reset) for (const [key, value] of Object.entries(filters)) if (value) url.searchParams.set(`filter[${key}]`, value); emit('navigate', url.href); }
function submit() { if (!props.page.selected || props.blocked) return; emit('act', props.page.saveUrl, { 'form[price]': price.value, [`form[${ordering.value ? 'count' : 'amount'}]`]: count.value, [`form[${ordering.value ? 'share_item_id' : 'item_id'}]`]: props.page.selected.itemId, 'form[is_anonymous]': form.anonymous ? 1 : 0, 'form[super]': form.super ? 1 : 0 }); }
</script>
<template><table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr valign="top">
    <td width="50%"><AuctionFormFrame><br>
        <form method="post" :action="page.saveUrl" @submit.prevent="submit">
            <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr><td class="p6h" width="72" valign="top"><ItemIcon as="div" class="auction-selected-item" :id="page.selected?.itemId"
                              :framed="false" :tooltip="Boolean(page.selected)" :enhancements="page.tooltips?.[page.selected?.itemId]">
                        <template #image>
                            <img :src="page.selected?.image || '/img/bg/empty_slot.gif'" width="60" height="60" :alt="page.selected?.name || ''" class="auction-selected-item__image">
                            <img src="/main/images/user-reward-frame.png" width="72" height="71" alt="" aria-hidden="true" class="auction-selected-item__frame">
                        </template>
                    </ItemIcon></td><td valign="top">
                <table class="coll w100 p6h brd2-all auction-form-table" border="0" cellspacing="0" cellpadding="0"><colgroup><col width="100%"></colgroup><tbody>
                    <tr v-if="ordering"><td height="20" class="brd2-top brd2 b" colspan="2"><span v-if="page.selected" :data-id="page.selected.itemId" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ page.selected.name }}</span><template v-else>{{ t('Выберите предмет из списка справа') }}</template></td></tr>
                    <tr><td height="28" class="brd2-top brd2 b"><label for="auction-price">{{ t(ordering ? 'Цена за шт:' : 'Цена:') }}</label></td><td align="right"><input id="auction-price" v-model="form.price" name="form[price]" type="text" inputmode="numeric" required pattern="[0-9]+" maxlength="9" class="dbgl2 brd b small auction-form-input" :disabled="blocked"> <img src="/img/icon/m_game.gif" width="11" height="11" alt=""></td></tr>
                    <tr class="bg_l"><td height="28" class="brd2-top brd2 b"><label for="auction-amount">{{ t('Кол-во:') }}</label></td><td align="right"><input id="auction-amount" v-model="form.count" :name="ordering ? 'form[count]' : 'form[amount]'" type="text" inputmode="numeric" required pattern="[0-9]+" class="dbgl2 brd b small auction-form-input" :disabled="blocked" @input="changeCount"> {{ t('шт.') }}</td></tr>
                    <tr v-if="ordering"><td height="28" class="brd2-top brd2 b">{{ t('Эскроу:') }}</td><td align="right" style="padding-right:11px">{{ money(price * count) }} <img src="/img/icon/m_game.gif" width="11" height="11" alt=""></td></tr>
                    <tr v-if="!ordering"><td height="28" class="brd2-top brd2 b">{{ t('Налог:') }}</td><td align="right">{{ money(fee) }} <img src="/img/icon/m_game.gif" width="11" height="11" alt=""></td></tr>
                    <tr v-else class="bg_l"><td height="28" class="brd2-top brd2 b">{{ t('Итого спишется:') }}</td><td align="right" style="padding-right:11px">{{ money(fee + price * count) }} <img src="/img/icon/m_game.gif" width="11" height="11" alt=""></td></tr>
                    <tr class="bg_l"><td height="28" class="brd2-top brd2 b"><label for="auction-anonymous">{{ t(ordering ? 'Анонимно:' : 'Продать анонимно:') }}</label></td><td><input id="auction-anonymous" v-model="form.anonymous" type="checkbox" name="form[is_anonymous]" :disabled="blocked || !page.canAnonymous"></td></tr>
                    <tr v-if="!ordering"><td height="28" class="brd2-top brd2 b"><label for="auction-super">{{ t('Выделить заявку:') }}</label></td><td><input id="auction-super" v-model="form.super" type="checkbox" name="form[super]" :disabled="blocked"></td></tr>
                </tbody></table>
            </td></tr><tr><td colspan="2" align="center" style="padding:12px"><GameButton type="submit" :label="t(ordering ? 'Создать заявку' : page.kind === 'edit_lot' ? 'Сохранить' : 'Выставить')" :disabled="blocked || !page.selected" /></td></tr></tbody></table>
        </form>
        <template v-if="!ordering"><br>{{ t('При создании лота с Вас взимается налог, который зависит от гос. стоимости вещи.') }}<br>{{ t('При удачной продаже лота, с Вас будет взыскан налог в размере 1% от суммы сделки, о чем Вы получите подробный отчет по почте.') }}<br>{{ t('Сумма налога которую Вы заплатите при удачном окончании торгов всегда можно увидеть в разделе "Мои лоты" под суммой текущей ставки и ценой выкупа.') }}<br>{{ t('Внимание! В случае если вещь не была куплена, налог за создание лота не возвращается. Во избежание наказаний, внимательно ознакомьтесь с основаниями для наложения проклятий.') }}<br>{{ t('Деньги, а так же уведомления о сумме налога за проданные Вами вещи, и вещи, которые не были куплены за время торгов, а также перебитые ставки отправляются Вам почтой.') }}</template>
        <template v-if="ordering"><br>{{ t('Комиссия за создание заявки — фиксированные') }} <b>100 {{ t('монет') }}</b>.<br>{{ t('Деньги эскроу (цена × кол-во) замораживаются и выплачиваются продавцу при выполнении заявки.') }}<br>{{ t('При отмене заявки эскроу возвращается, комиссия 100 монет не возвращается.') }}<br>{{ t('Продавец платит налог при выполнении заявки по логарифмической формуле от суммы сделки.') }}</template>
    </AuctionFormFrame></td>
    <td width="50%"><AuctionFormFrame>
        <table v-if="!ordering" class="coll w100 p10h p2v brd2-all auction-capacity" border="0" cellspacing="0" cellpadding="0"><tbody><tr class="bg_l">
            <td nowrap><b>{{ t('Вместимость:') }}</b> <b class="redd">{{ page.bag.used }}/{{ page.bag.max }}</b></td>
            <td align="right" nowrap><b>{{ t('Деньги:') }}</b>&nbsp;<b class="redd"><span :title="t('Монет')"><img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle" alt=""></span>&nbsp;{{ money(page.money) }}</b>&nbsp;&nbsp;&nbsp;<b class="redd"><span :title="t('Бриллиант')"><img src="/img/icon/m_dmd.gif" width="11" height="11" align="absmiddle" alt=""></span>&nbsp;{{ money(page.diamonds) }}</b></td>
        </tr></tbody></table>
        <br v-if="ordering"><template v-if="page.kind !== 'edit_lot'">
        <form class="auction-filter" method="get" :action="page.url" @submit.prevent="filter()"><div class="auction-filter-controls"><input v-model="filters.name" type="search" class="auction-search" name="filter[name]" maxlength="100" :placeholder="t('Название')" :aria-label="t('Название')" :disabled="blocked"><select v-model="filters.type" name="filter[type]" :aria-label="t('Тип предмета')" :disabled="blocked"><option value="">{{ t('Все типы') }}</option><option v-for="type in page.types" :key="type.value" :value="type.value">{{ type.label }}</option></select><GameButton small type="submit" label="Найти" :disabled="blocked" /><GameButton small label="Сбросить" :disabled="blocked" @press="filter(true)" /></div></form>
        <div class="backpack_overflow lscroll"><ul class="backpack_list auction-order-items auction-selection-grid"><li v-for="item in page.items" :key="item.itemId"><ItemIcon as="button" type="button" class="auction-select-icon" :id="item.itemId" :image="item.image"
                      :name="item.name" :aria-label="item.name" :framed="false" :enhancements="page.tooltips?.[item.itemId]"
                      :disabled="blocked" @click="choose(item)">
                <div v-if="!ordering && item.count > 1" class="bpdig">{{ item.count }}</div>
            </ItemIcon></li></ul></div>
        <AuctionPagination :pagination="page.pagination" @follow="(event, url) => emit('follow', event, url)" />
    </template></AuctionFormFrame></td>
</tr></tbody></table></template>
