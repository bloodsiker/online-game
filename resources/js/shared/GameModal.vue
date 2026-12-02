<script setup>
import { onMounted, ref } from 'vue';
import { t } from '../shop/display.js';
const props = defineProps({ title: String });
const emit = defineEmits(['close']);
const dialog = ref(null);
onMounted(() => { window.hideItemTooltip?.(); dialog.value.showModal(); });
</script>
<template><dialog ref="dialog" class="game-modal" :aria-label="title" @close="emit('close')" @click.self="dialog.close()"><div class="popup_global_container">
    <div class="popup-top-left"><div class="popup-top-right"><div class="popup-top-center"><div class="popup_global_title">{{ props.title }}</div></div></div><button type="button" class="popup_global_close_btn" :aria-label="t('Закрыть')" @click="dialog.close()"></button></div>
    <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content" style="padding:20px;text-align:center"><slot /></div></div></div>
    <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
</div></dialog></template>
<style>.game-modal { width:380px; max-width:calc(100vw - 20px); max-height:calc(100vh - 20px); border:0; padding:0; background:transparent; }.game-modal::backdrop{background:rgba(0,0,0,.4)}.game-modal .popup_global_close_btn{border:0;padding:0}.game-modal .popup_global_content{max-height:calc(100vh - 100px);overflow:auto}</style>
