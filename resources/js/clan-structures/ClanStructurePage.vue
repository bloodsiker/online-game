<script setup>
import ClanTreasury from './ClanTreasury.vue';
import ClanSkillHall from './ClanSkillHall.vue';
import ClanBossLair from './ClanBossLair.vue';
import { useClanStructure } from './useClanStructure.js';
const props = defineProps({ initialPage:Object });
const { page,busy,stale,message,failed,submit,follow,refresh } = useClanStructure(props.initialPage);
</script>
<template>
<button v-if="stale && !busy" type="button" @click="refresh">Обновить</button>
<ClanTreasury v-if="page.kind === 'treasury'" :page="page" :busy="busy || stale" :message="message" :failed="failed" @act="submit" @follow="follow" />
<ClanSkillHall v-else-if="page.kind === 'skills'" :page="page" :busy="busy || stale" :message="message" :failed="failed" @act="submit" />
<ClanBossLair v-else :page="page" :busy="busy || stale" :message="message" :failed="failed" @act="submit" />
</template>
