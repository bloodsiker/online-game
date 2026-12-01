<script setup>
defineProps({ title: { type: String, required: true } });
</script>

<template>
    <table class="bag-section__heading" border="0" cellspacing="0" cellpadding="0" role="presentation">
        <tbody><tr height="22">
            <td width="27" class="tbl-usi-hdr lc"><b></b></td>
            <td align="center" class="tbl-usi-hdr mbg">{{ title }}</td>
            <td width="27" class="tbl-usi-hdr rc"><b></b></td>
        </tr></tbody>
    </table>
</template>
