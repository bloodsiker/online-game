<script setup>
import { useGamePage } from '../shared/useGamePage.js';
import { itemTooltip, t } from '../shop/display.js';
const props = defineProps({ initialPage: Object });
const { page, busy, message, follow } = useGamePage(props.initialPage, {
    valid: data => Array.isArray(data?.items) && data.pagination,
    fallback: t('Не удалось обновить список.'),
});
</script>
<template><main class="gifts-page" :aria-busy="busy">
    <h1>{{ page.title }}</h1>
    <div class="gifts-page__back"><a :href="page.backUrl">{{ page.backLabel }}</a></div>
    <p v-if="message" role="status" style="text-align:center">{{ message }}</p>
    <p v-if="!page.items.length" style="text-align:center">{{ page.emptyLabel }}</p>
    <template v-else>
        <div class="player-gifts"><span v-for="gift in page.items" :key="gift.id" class="player-gift" :data-id="gift.tooltipId"
                                       @mouseenter="itemTooltip($event,true)" @mouseleave="itemTooltip($event,false)"><img :src="gift.image" width="60" height="60" :alt="gift.name"></span></div>
        <nav v-if="page.pagination.visible"><nav><ul class="pagination">
            <li v-if="!page.pagination.previousUrl" class="disabled" aria-disabled="true"><span>{{ page.pagination.previousLabel }}</span></li>
            <li v-else><a :href="page.pagination.previousUrl" rel="prev" @click="follow($event,page.pagination.previousUrl)">{{ page.pagination.previousLabel }}</a></li>
            <li v-if="page.pagination.nextUrl"><a :href="page.pagination.nextUrl" rel="next" @click="follow($event,page.pagination.nextUrl)">{{ page.pagination.nextLabel }}</a></li>
            <li v-else class="disabled" aria-disabled="true"><span>{{ page.pagination.nextLabel }}</span></li>
        </ul></nav></nav>
    </template>
</main></template>
