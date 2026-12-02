<script setup>
defineProps({ title: String });
defineOptions({ inheritAttrs: false });
</script>
<template>
    <div v-if="title" class="game-panel-title"><table border="0" cellspacing="0" cellpadding="0" style="margin:0 auto"><tbody><tr height="22"><td width="27" class="tbl-usi-hdr lc"><b></b></td><td align="center" class="tbl-usi-hdr mbg">{{ title }}</td><td width="27" class="tbl-usi-hdr rc"><b></b></td></tr></tbody></table></div>
    <table v-bind="$attrs" width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
        <tr><td width="8" height="10" class="gp-frame-tl"></td><td height="10" class="gp-frame-t"></td><td width="8" height="10" class="gp-frame-tr"></td></tr>
        <tr><td width="8" class="gp-frame-l"><img src="/img/bg/blank.gif" width="8" alt=""></td><td class="gp-frame-bg"><slot /></td><td width="8" class="gp-frame-r"><img src="/img/bg/blank.gif" width="8" alt=""></td></tr>
        <tr><td width="8" height="10" class="gp-frame-bl"></td><td height="10" class="gp-frame-b"></td><td width="8" height="10" class="gp-frame-br"></td></tr>
    </tbody></table>
</template>
