<script setup>
defineProps({ tabs: Array, active: String, exit: Object });
const emit = defineEmits(['follow']);
</script>

<template>
    <table class="game-page-tabs" border="0" cellspacing="0" cellpadding="0" width="100%"><tbody><tr height="21">
        <template v-for="tab in tabs" :key="tab.key">
            <td width="19"><img :src="`/img/bg/btn/btn-left${tab.key === active ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
            <td align="center" :style="{ backgroundImage: `url(/img/bg/btn/btn-cent${tab.key === active ? 2 : 1}.gif)` }">
                <a :href="tab.url" :class="tab.key === active ? 'btn_2' : 'btn_1'" :aria-current="tab.key === active ? 'page' : undefined" @click="emit('follow', $event, tab.url)">{{ tab.label }}</a>
            </td>
            <td width="19"><img :src="`/img/bg/btn/btn-right${tab.key === active ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
        </template>
        <td class="game-page-tabs__spacer"></td>
        <template v-if="exit">
            <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td>
            <td align="center" style="background-image:url(/img/bg/btn/btn-cent1.gif)"><a :href="exit.url" class="btn_1">{{ exit.label }}</a></td>
            <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
        </template>
    </tr></tbody></table>
</template>

<style>
.game-page-tabs { position: relative; top: 0; }
.game-page-tabs > tbody { display: block; }
.game-page-tabs > tbody > tr { display: flex; align-items: flex-start; }
.game-page-tabs > tbody > tr > td { display: block; flex: 0 0 auto; width: auto; white-space: nowrap; }
.game-page-tabs > tbody > tr > td.game-page-tabs__spacer { flex: 1 1 auto; }
.game-page-tabs img { display: block; }
.game-page-tabs > tbody > tr > td:has(> a) { box-sizing: border-box; height: 21px; padding: 3px 2px 4px !important; line-height: 14px; background-position: center top; background-repeat: repeat-x; }
.game-page-tabs > tbody > tr > td > a { display: block; line-height: 14px; text-decoration: none; }
</style>
