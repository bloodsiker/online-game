<script setup>
defineProps({ page: Object, t: Function });
const emit = defineEmits(['follow']);
</script>
<template><table border="0" cellspacing="0" cellpadding="0" width="100%" style="position:relative;top:0"><tbody><tr height="21">
<template v-for="tab in [{ key:'index', url:page.indexUrl, label:t('festival.title'), width:190 }, { key:'rules', url:page.rulesUrl, label:t('festival.tab_rules'), width:90 }]" :key="tab.key">
<td width="19"><img :src="`/img/bg/btn/btn-left${page.kind === tab.key ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
<td :width="tab.width" align="center" style="background-position:center top;background-repeat:repeat-x;padding:0 2px 4px;white-space:nowrap" :style="{ backgroundImage: `url(/img/bg/btn/btn-cent${page.kind === tab.key ? 2 : 1}.gif)` }"><a :href="tab.url" :class="page.kind === tab.key ? 'btn_2' : 'btn_1'" @click="emit('follow', $event, tab.url)">{{ tab.label }}</a></td>
<td width="19"><img :src="`/img/bg/btn/btn-right${page.kind === tab.key ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
</template><td></td>
<td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td><td width="2%" align="center" style="background:url(/img/bg/btn/btn-cent1.gif) center top repeat-x;padding:0 2px 4px"><a :href="page.exitUrl" class="btn_1">{{ t('Выход') }}</a></td><td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
</tr></tbody></table></template>
