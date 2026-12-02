<script setup>
import GameFrame from '../shared/GameFrame.vue';
defineProps({ title: String });
</script>
<template><GameFrame class="post-panel"><template #header><table border="0" cellspacing="0" cellpadding="0" style="margin:0 auto"><tbody><tr height="22"><td width="27" class="tbl-usi-hdr lc"><b></b></td><td align="center" class="tbl-usi-hdr mbg"><b style="color:#ffe9ba">{{ title }}</b></td><td width="27" class="tbl-usi-hdr rc"><b></b></td></tr></tbody></table></template><slot /></GameFrame></template>
