<script setup>
defineProps({ info: Object, labels: Object });
function openInfo(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=800,location=no,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
}
</script>

<template>
    <template v-if="info">
        <div v-if="info.monsters?.length" class="quest-target-info">
            {{ labels['Мобы:'] }}
            <template v-for="(monster, index) in info.monsters" :key="index">
                {{ monster.name }} (<span><template v-for="(level, i) in monster.levels" :key="level.url"><a :href="level.url" @click="openInfo">{{ level.lvl }}</a>{{ i < monster.levels.length - 1 ? ', ' : '' }}</template></span>){{ index < info.monsters.length - 1 ? ', ' : '' }}
            </template>
        </div>
        <div v-if="info.maps?.length" class="quest-target-info">
            {{ labels['Где искать:'] }}
            <template v-for="(map, index) in info.maps" :key="map.url"><a :href="map.url" target="_blank" rel="noopener">{{ map.name }}</a>{{ index < info.maps.length - 1 ? ', ' : '' }}</template>
        </div>
        <div v-if="info.npc" class="quest-target-info">
            {{ labels['NPC:'] }} <a :href="info.npc.url" @click="openInfo">{{ info.npc.name }}</a>
            <template v-if="info.npc.map"> (<a :href="info.npc.map.url" target="_blank" rel="noopener">{{ info.npc.map.name }}</a>)</template>
        </div>
    </template>
</template>
