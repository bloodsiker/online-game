<script setup>
import { computed } from 'vue';
import { t } from '../shop/display.js';
const props = defineProps({ pagination: Object });
defineEmits(['follow']);
const pages = computed(() => Object.entries(props.pagination?.pages || {}));
</script>
<template><table v-if="pagination" class="pg w100 auction-item-pagination" border="0" cellspacing="0" cellpadding="0" :aria-label="t('Страницы')"><tbody><tr>
    <td width="1%" nowrap><table class="auction-page-list" border="0" cellspacing="0" cellpadding="0"><tbody><tr><td class="b" nowrap>{{ t('Страницы') }}:&nbsp;</td>
        <td v-if="Number(pages[0]?.[0]) > 1" class="pg-inact"><a :href="pagination.firstUrl" class="pg-inact_lnk" @click="$emit('follow', $event, pagination.firstUrl)">1</a></td><td v-if="Number(pages[0]?.[0]) > 2">…</td>
        <td v-for="[number, url] in pages" :key="number" :class="Number(number) === pagination.current ? 'pg-act' : 'pg-inact'"><a :href="url" :class="Number(number) === pagination.current ? 'pg-act_lnk' : 'pg-inact_lnk'" @click="$emit('follow', $event, url)">{{ number }}</a></td>
        <td v-if="Number(pages.at(-1)?.[0]) < pagination.last - 1">…</td><td v-if="Number(pages.at(-1)?.[0]) < pagination.last" class="pg-inact"><a :href="pagination.lastUrl" class="pg-inact_lnk" @click="$emit('follow', $event, pagination.lastUrl)">{{ pagination.last }}</a></td>
    </tr></tbody></table></td>
    <td v-if="$slots.controls" class="pagination-controls"><slot name="controls" /></td>
    <td width="100%" align="right" nowrap><a v-if="pagination.previous" :href="pagination.previous" rel="prev" @click="$emit('follow', $event, pagination.previous)"><img src="/img/bg/p-left-red.gif" width="29" height="17" :alt="t('Предыдущая')"></a><img v-else src="/img/bg/p-left-gray.gif" width="29" height="17" alt=""><img src="/img/bg/pg-act.gif" width="17" height="17" alt=""><a v-if="pagination.next" :href="pagination.next" rel="next" @click="$emit('follow', $event, pagination.next)"><img src="/img/bg/p-right-red.gif" width="29" height="17" :alt="t('Следующая')"></a><img v-else src="/img/bg/p-right-gray.gif" width="29" height="17" alt=""></td>
</tr></tbody></table></template>
