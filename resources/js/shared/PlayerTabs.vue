<script setup>
defineProps({ tabs: { type: Array, required: true } });
const image = (side, active) => `/img/bg/btn/btn-${side}${active ? 2 : 1}.gif`;
</script>

<template>
    <table border="0" cellspacing="0" cellpadding="0" class="player-tabs"><tbody>
        <tr height="21">
            <template v-for="tab in tabs" :key="tab.group">
                <td width="19"><img :src="image('left', tab.active)" width="19" height="21" alt=""></td>
                <td align="center" :style="{ background: `url(${image('cent', tab.active)}) center top repeat-x`, padding: '0px 2px 3px' }">
                    <a :href="tab.url" :class="tab.active ? 'btn_2' : 'btn_1'">{{ tab.label }}</a>
                </td>
                <td width="19"><img :src="image('right', tab.active)" width="19" height="21" alt=""></td>
            </template>
        </tr>
    </tbody></table>
</template>

<style>
.player-tabs { position: relative; top: -2px; }
.player-tabs td:has(> img[src*="bg/btn/btn-left"]) > img { display: block; margin-left: auto; }
.player-tabs td:has(> img[src*="bg/btn/btn-right"]) > img { display: block; margin-right: auto; }
.player-tabs td[style*="bg/btn/btn-cent"] { white-space: nowrap; }
</style>
