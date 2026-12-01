<script setup>
import { t } from '../shop/display.js';

defineProps({ pagination: { type: Object, required: true } });
</script>

<template>
    <nav v-if="pagination.last > 1" class="clan-pagination" :aria-label="t('Страницы:')">
        <b>{{ t('Страницы:') }}</b>
        <template v-for="(page, index) in pagination.pages" :key="page.number">
            <span v-if="index && page.number > pagination.pages[index - 1].number + 1">…</span>
            <a :href="page.url" data-clan-navigation :class="page.number === pagination.current ? 'pg-act' : 'pg-inact'"
               :aria-current="page.number === pagination.current ? 'page' : undefined">{{ page.number }}</a>
        </template>
        <span class="clan-pagination-arrows">
            <a v-if="pagination.prev" :href="pagination.prev" data-clan-navigation>
                <img src="/img/bg/p-left-red.gif" width="29" height="17" :alt="t('Предыдущая')">
            </a>
            <img v-else src="/img/bg/p-left-gray.gif" width="29" height="17" alt="">
            <img src="/img/bg/pg-act.gif" width="17" height="17" alt="">
            <a v-if="pagination.next" :href="pagination.next" data-clan-navigation>
                <img src="/img/bg/p-right-red.gif" width="29" height="17" :alt="t('Следующая')">
            </a>
            <img v-else src="/img/bg/p-right-gray.gif" width="29" height="17" alt="">
        </span>
    </nav>
</template>
