<script setup>
import { nextTick, onBeforeUnmount, ref, useId } from 'vue';

const props = defineProps({ url: String, label: String });
const emit = defineEmits(['share']);
const target = ref(null);
const menu = ref(null);
const open = ref(false);
const id = useId();
const nativePopover = Object.hasOwn(HTMLElement.prototype, 'popover');

function close(restoreFocus = false) {
    if (!open.value) return;
    open.value = false;
    if (nativePopover && menu.value?.matches(':popover-open')) menu.value.hidePopover();
    document.removeEventListener('pointerdown', outside, true);
    window.removeEventListener('keydown', keyboard);
    window.removeEventListener('scroll', dismiss, true);
    window.removeEventListener('blur', dismiss);
    if (restoreFocus) target.value?.focus({ preventScroll: true });
}
const dismiss = () => close();
function outside(event) {
    if (!menu.value?.contains(event.target)) close();
}
function keyboard(event) {
    if (event.key === 'Escape') { event.preventDefault(); close(true); }
}
async function show(event) {
    if (!props.url || event.target.closest('.map-cell-share-menu')) return;
    event.preventDefault();
    open.value = true;
    await nextTick();
    const anchor = target.value;
    const popup = menu.value;
    if (!popup || !anchor) return;
    const rect = anchor.getBoundingClientRect();
    const x = event.type === 'keydown' ? rect.left : event.clientX;
    const y = event.type === 'keydown' ? rect.bottom : event.clientY;
    if (nativePopover && !popup.matches(':popover-open')) popup.showPopover({ source: anchor });
    const size = popup.getBoundingClientRect();
    popup.style.left = Math.max(4, Math.min(x, window.innerWidth - size.width - 4)) + 'px';
    popup.style.top = Math.max(4, Math.min(y, window.innerHeight - size.height - 4)) + 'px';
    popup.querySelector('button')?.focus({ preventScroll: true });
    document.addEventListener('pointerdown', outside, true);
    window.addEventListener('keydown', keyboard);
    window.addEventListener('scroll', dismiss, true);
    window.addEventListener('blur', dismiss);
}
function contextKey(event) {
    if (event.key === 'ContextMenu' || event.shiftKey && event.key === 'F10') show(event);
}
function share() {
    const url = props.url;
    close();
    emit('share', url);
}
onBeforeUnmount(() => close());
</script>

<template>
    <div ref="target" :tabindex="url ? 0 : undefined" :aria-haspopup="url ? 'menu' : undefined"
         :aria-controls="url ? id : undefined" :aria-expanded="url ? open : undefined"
         @contextmenu="show" @keydown="contextKey">
        <slot />
        <div v-if="url" :id="id" ref="menu" class="map-cell-share-menu" :popover="nativePopover ? 'auto' : undefined"
             :hidden="!nativePopover && !open" role="menu" :aria-label="label"
             @toggle="$event.newState === 'closed' && close()">
            <button type="button" role="menuitem" @click.stop="share">{{ label }}</button>
        </div>
    </div>
</template>
