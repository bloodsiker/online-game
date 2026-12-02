<script setup>
import PlayerTabs from './PlayerTabs.vue';

defineProps({ title: String });

// Вкладки персонажа (данные от сервера, рисует Vue) лежат в верхней планке рамки, а заголовок — отдельной строкой в теле,
// как на прежних страницах. Без вкладок заголовок остаётся в планке.
function readTabs() {
    try {
        const tabs = JSON.parse(document.getElementById('game-page-navigation')?.textContent ?? 'null');

        return Array.isArray(tabs) && tabs.length ? tabs : null;
    } catch {
        return null;
    }
}
const navigation = typeof document === 'undefined' ? null : readTabs();
</script>

<template>
    <div class="game-frame-root" :class="{ 'game-frame-nav-padding': navigation }" :style="navigation ? { padding: '10px' } : null">
    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" :align="title && !navigation ? 'center' : 'left'">
                <PlayerTabs v-if="navigation" :tabs="navigation" />
                <slot v-else name="header">
                    <table v-if="title" border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                        <td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td>
                        <td align="center" class="tbl-usi_label-center">{{ title }}</td>
                        <td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td>
                    </tr></tbody></table>
                </slot>
            </td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg game-page-frame-content" valign="top" align="left">
                <table v-if="navigation && title" width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22"><td align="center">
                    <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                        <td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td>
                        <td align="center" class="tbl-usi_label-center">{{ title }}</td>
                        <td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td>
                    </tr></tbody></table>
                </td></tr></tbody></table>
                <slot />
            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18">
            <td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td>
            <td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td>
            <td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td>
        </tr>
    </tbody></table>
    </div>
</template>
