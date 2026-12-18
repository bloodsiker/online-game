<script setup>
defineProps({ sockets: Array, runes: Array });
</script>

<template>
    <span v-if="sockets?.length" class="item-sockets" aria-hidden="true">
        <span v-for="(socket, index) in sockets" :key="index" class="item-sockets__slot"
              :style="{ '--gem-color': socket.color }"></span>
    </span>
    <span v-if="runes?.length" class="item-sockets item-sockets--runes" aria-hidden="true">
        <span v-for="(rune, index) in runes" :key="index" class="item-sockets__rune"
              :style="{ '--rune-color': rune.color }"><span>ᛟ</span></span>
    </span>
</template>
