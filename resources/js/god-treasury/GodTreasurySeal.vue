<script setup>
// Большая печать прямо в странице, слева от панели сокровищницы: обычная кнопка-картинка.
// Область нажатия круглая (border-radius), прозрачные углы картинки не кликаются.
defineProps({
    src: { type: String, required: true },
    name: { type: String, required: true },
    label: { type: String, required: true },
    opened: Boolean,
    busy: Boolean,
});
const emit = defineEmits(['activate']);
</script>

<template>
    <div class="gt-seal" :class="{ 'gt-seal--open': opened }">
        <button v-if="!opened" type="button" class="gt-seal__button" :disabled="busy" :title="label" @click="emit('activate')">
            <img :src="src" :alt="`${name}: ${label}`" width="500" height="500" draggable="false">
        </button>
        <img v-else :src="src" :alt="name" width="500" height="500" draggable="false">
    </div>
</template>

<style>
/* Плавает справа, как панель; в разметке идёт после неё — поэтому встаёт слева от панели. */
.gt-seal { float: right; width: min(46vw, 300px); margin: 4px 0 10px 14px; }
.gt-seal img { display: block; width: 100%; height: auto; }
.gt-seal__button {
    display: block; width: 100%; padding: 0; border: 0; border-radius: 50%; background: none; cursor: pointer;
    opacity: .95; transition: filter .25s, opacity .25s;
}
.gt-seal__button:hover:not(:disabled) { opacity: 1; filter: brightness(1.12) drop-shadow(0 0 16px rgba(255, 214, 120, .85)); }
.gt-seal__button:focus-visible { outline: 3px solid #b07a2a; outline-offset: 4px; }
.gt-seal__button:disabled { cursor: progress; }
.gt-seal--open img { filter: drop-shadow(0 0 18px rgba(255, 200, 80, .9)); }
@media (max-width: 640px) { .gt-seal { float: none; width: min(70vw, 260px); margin: 6px auto; } }
</style>
