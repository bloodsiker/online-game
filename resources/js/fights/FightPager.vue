<script setup>
import { computed } from 'vue';

const props = defineProps({ current: { type: Number, required: true }, last: { type: Number, required: true } });
const emit = defineEmits(['go']);
const t = (key) => window.gameTranslate(key);

// Окно ±5 страниц вокруг текущей, края — отдельными ссылками.
const from = computed(() => Math.max(1, props.current - 5));
const to = computed(() => Math.min(props.last, props.current + 5));
const pages = computed(() => Array.from({ length: to.value - from.value + 1 }, (_, i) => from.value + i));
</script>

<template>
    <table border="0" cellpadding="0" cellspacing="0" class="pg w100">
        <tbody>
        <tr>
            <td class="b" width="1%" nowrap><nobr>{{ t('Страницы:') }}&nbsp;</nobr></td>
            <template v-if="from > 1">
                <td class="pg-inact" width="1%" nowrap><a href="#" class="pg-inact_lnk" @click.prevent="emit('go', 1)">1</a></td>
                <td v-if="from > 2" class="b" width="1%" nowrap style="padding:0 2px">…</td>
            </template>
            <td v-for="page in pages" :key="page" :class="page === current ? 'pg-act' : 'pg-inact'" width="1%" nowrap>
                <a href="#" :class="page === current ? 'pg-act_lnk' : 'pg-inact_lnk'" @click.prevent="emit('go', page)">{{ page }}</a>
            </td>
            <template v-if="to < last">
                <td v-if="to < last - 1" class="b" width="1%" nowrap style="padding:0 2px">…</td>
                <td class="pg-inact" width="1%" nowrap><a href="#" class="pg-inact_lnk" @click.prevent="emit('go', last)">{{ last }}</a></td>
            </template>
            <td style="text-align: left;"></td>
            <td width="1%" style="text-align:right" nowrap>
                <img v-if="current <= 1" src="/img/bg/p-left-gray.gif" border="0" width="29" height="17" :title="t('Предыдущая')" alt="">
                <a v-else href="#" @click.prevent="emit('go', current - 1)"><img src="/img/bg/p-left-red.gif" border="0" width="29" height="17" :title="t('Предыдущая')" alt=""></a>
                <img src="/img/bg/pg-act.gif" border="0" width="17" height="17" alt="">
                <a v-if="current < last" href="#" @click.prevent="emit('go', current + 1)"><img src="/img/bg/p-right-red.gif" border="0" width="29" height="17" :title="t('Следующая')" alt=""></a>
                <img v-else src="/img/bg/p-right-gray.gif" border="0" width="29" height="17" :title="t('Следующая')" alt="">
            </td>
        </tr>
        </tbody>
    </table>
</template>
