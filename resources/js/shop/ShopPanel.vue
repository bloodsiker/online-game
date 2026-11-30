<script setup>
defineProps({ title: { type: String, default: '' } });
</script>

<template>
    <table class="shop-panel" cellspacing="0" cellpadding="0">
        <tbody>
            <tr class="shop-panel-head">
                <td class="tbl-shp-sml lt"><b></b></td>
                <td class="tbl-shp-sml tt">
                    <h2 v-if="title" class="shop-panel-heading"><span>{{ title }}</span></h2>
                </td>
                <td class="tbl-shp-sml rt"><b></b></td>
            </tr>
            <tr>
                <td class="tbl-shp-sides ls">&nbsp;</td>
                <td class="tbl-usi_bg shop-panel-body"><slot /></td>
                <td class="tbl-shp-sides rs">&nbsp;</td>
            </tr>
            <tr class="shop-panel-foot">
                <td class="tbl-shp-sml lb"><b></b></td>
                <td class="tbl-shp-sml bb">&nbsp;</td>
                <td class="tbl-shp-sml rb"><b></b></td>
            </tr>
        </tbody>
    </table>
</template>
