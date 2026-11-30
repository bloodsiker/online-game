<script setup>
const props = defineProps({
    variant: { type: String, default: 'card' },
});

const inner = props.variant === 'inner';
const prefix = inner ? 'common-inner-block' : 'gp-frame';
const width = inner ? 10 : 8;
const blank = '/img/bg/blank.gif';
</script>

<template>
    <table :class="inner ? 'knowledge-container' : 'knowledge-card'" border="0" cellspacing="0" cellpadding="0" role="presentation">
        <tbody>
            <tr>
                <td :width="width" height="10" :class="prefix + '-tl'"></td>
                <td height="10" :class="prefix + '-t'"></td>
                <td :width="width" height="10" :class="prefix + '-tr'"></td>
            </tr>
            <tr>
                <td :class="prefix + '-l'"><img :src="blank" :width="width" alt=""></td>
                <td :class="prefix + '-bg'"><slot /></td>
                <td :class="prefix + '-r'"><img :src="blank" :width="width" alt=""></td>
            </tr>
            <tr>
                <td :width="width" height="10" :class="prefix + '-bl'"></td>
                <td height="10" :class="prefix + '-b'"></td>
                <td :width="width" height="10" :class="prefix + '-br'"></td>
            </tr>
        </tbody>
    </table>
</template>
