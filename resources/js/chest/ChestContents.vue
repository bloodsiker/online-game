<script setup>
import { onMounted, ref, shallowRef } from 'vue';
import { chestRequest, updateChestBalance } from './chest-request';

const props = defineProps({
    initialPage: { type: Object, required: true },
});

const t = window.gameTranslate;
const page = shallowRef(props.initialPage);
const message = ref(props.initialPage.message);
const pending = ref(false);
const moneyFormat = new Intl.NumberFormat(document.documentElement.lang);

async function take(item) {
    if (pending.value) return;
    pending.value = true;
    try {
        page.value = await chestRequest(item.pickupUrl);
        message.value = page.value.message;
        updateChestBalance(page.value.money);
    } catch (error) {
        const redirect = error.data?.redirect_url && window.GameActionRequest.sameOriginUrl(error.data.redirect_url);
        if (redirect) {
            window.location.assign(redirect.href);
            return;
        }
        if (error.data?.unavailable) {
            page.value = { ...page.value, count: 0, items: [] };
        }
        message.value = error.message || t('Не удалось выполнить действие.');
    } finally {
        pending.value = false;
    }
}

onMounted(() => updateChestBalance(page.value.money));
</script>

<template>
    <div role="status"><p v-if="message">{{ message }}</p></div>
    <template v-if="page.count">
        <p>{{ t('В сундуке вы обнаружили:') }}</p>
        <table cellspacing="1" cellpadding="1" border="0" class="b" :aria-busy="pending">
            <tbody><tr><td class="tbgr">
                <table cellspacing="1" cellpadding="5" border="0" width="100%" class="b">
                    <tbody>
                        <tr v-for="item in page.items" :key="item.pickupUrl" class="l0">
                            <td class="itm"><img :src="item.image" class="itm" alt="">{{ item.name }}</td>
                            <td width="70" align="center">
                                <template v-if="item.rewardType === 'money'">{{ moneyFormat.format(item.count) }} {{ t('монет') }}</template>
                                <template v-else>×{{ item.count }}</template>
                            </td>
                            <td>
                                <form method="post" :action="item.pickupUrl" class="chest-pickup-form"
                                      :aria-label="item.name" @submit.prevent="take(item)">
                                    <button type="submit" class="chest-pickup" :disabled="pending">{{ t('поднять') }}</button>&nbsp;»
                                </form>
                            </td>
                        </tr>
                        <tr class="t0"><td colspan="3"><b>{{ t('Всего:') }} {{ page.count }}</b></td></tr>
                    </tbody>
                </table>
            </td></tr></tbody>
        </table>
    </template>
    <p><a :href="page.backpackUrl">{{ t('Список ваших вещей') }}</a> »</p>
    <p>« <a :href="page.locationUrl">{{ t('Описание местности') }}</a></p>
</template>
