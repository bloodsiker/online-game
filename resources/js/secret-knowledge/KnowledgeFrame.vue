<script setup>
const props = defineProps({
    variant: { type: String, default: 'card' },
});

const inner = props.variant === 'inner';
const inset = props.variant === 'inset';
const prefix = inset ? 'common-inset' : inner ? 'common-inner-block' : 'gp-frame';
const width = inset ? 12 : inner ? 10 : 8;
const height = inset ? 12 : 10;
const blank = inset ? '/main/images/blank.gif' : '/img/bg/blank.gif';
</script>

<template>
    <table :class="inset ? 'knowledge-inset' : inner ? 'knowledge-container' : 'knowledge-card'" border="0" cellspacing="0" cellpadding="0" role="presentation">
        <tbody>
            <tr>
                <td :width="width" :height="height" :class="prefix + '-tl'"></td>
                <td :height="height" :class="prefix + '-t'"></td>
                <td :width="width" :height="height" :class="prefix + '-tr'"></td>
            </tr>
            <tr>
                <td :class="prefix + '-l'"><img :src="blank" :width="width" alt=""></td>
                <td :class="prefix + '-bg'"><slot /></td>
                <td :class="prefix + '-r'"><img :src="blank" :width="width" alt=""></td>
            </tr>
            <tr>
                <td :width="width" :height="height" :class="prefix + '-bl'"></td>
                <td :height="height" :class="prefix + '-b'"></td>
                <td :width="width" :height="height" :class="prefix + '-br'"></td>
            </tr>
        </tbody>
    </table>
</template>
