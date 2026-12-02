<script setup>
import { onMounted } from 'vue';
const props = defineProps({ page: Object });
onMounted(() => {
    const { hp, mp, experience, lvl, currentLocationId } = props.page;
    window.parent.sendToFrame?.('character-frame', { hp, mp, experience, lvl });
    window.parent.sendToFrame?.('map-frame', { currentLocationId });
});
</script>
<template><table class="main-table" cellspacing="0" cellpadding="10" width="100%" height="100%"><tbody><tr valign="top"><td>
    Вы подошли к алтарю и, возложив на него руки, почувствовали, как энергия алтаря наполняет вас. Вы восстановили <b>{{ page.healHp }}</b> единиц здоровья
    <template v-if="page.healMp"> и <b>{{ page.healMp }}</b> единиц маны </template>
    ...
    <p>« <a :href="page.backUrl">Описание местности</a></p>
</td></tr></tbody></table></template>
