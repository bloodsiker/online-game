<script setup>
import { nextTick, ref } from 'vue';
import ItemIcon from '../shared/ItemIcon.vue';
import { itemQuantityPayload } from './item-quantity';
import { translate as t } from './request';

const titles = { drop: 'Выброс предмета', charge: 'Зарядка руны' };
const submitLabels = { drop: 'Выбросить', charge: 'Зарядить' };

const props = defineProps({
    labels: { type: Object, required: true },
    targets: { type: Array, required: true },
});
const emit = defineEmits(['confirm']);
const dialog = ref(null);
const active = ref(null);
const quantity = ref(1);
const target = ref('');
const recipient = ref('');
const message = ref('');
const anonymous = ref(false);
const error = ref('');
const pending = ref(false);

async function open(mode, item) {
    active.value = { mode, item };
    quantity.value = 1;
    target.value = props.targets[0]?.id ?? '';
    recipient.value = '';
    message.value = '';
    anonymous.value = false;
    error.value = '';
    pending.value = false;
    await nextTick();
    dialog.value.showModal();
}

function submit() {
    if (pending.value) return;
    const { mode, item } = active.value;
    const payload = {
        drop: itemQuantityPayload('drop', quantity.value, item.count),
        bulk: itemQuantityPayload('bulk', quantity.value, item.count),
        target: { target_player_id: Number(target.value) },
        gift: { backpack_id: item.backpackId, recipient: recipient.value, message: message.value, anonymous: anonymous.value },
        charge: undefined,
    }[mode];

    pending.value = true;
    error.value = '';
    emit('confirm', mode, item, payload, failure => {
        pending.value = false;
        if (failure) error.value = failure;
        else dialog.value.close();
    });
}

defineExpose({ open });
</script>

<template>
    <dialog ref="dialog" class="inventory-dialog" aria-labelledby="inventory-dialog-title"
            @cancel="pending && $event.preventDefault()">
        <form v-if="active" class="popup_global_container" @submit.prevent="submit">
            <div class="popup-top-left"><div class="popup-top-right"><div class="popup-top-center">
                <h1 id="inventory-dialog-title" class="popup_global_title">
                    {{ active.mode === 'gift' ? labels.gift : t(titles[active.mode] ?? 'Использование предмета') }}
                </h1>
            </div></div>
                <button type="button" class="popup_global_close_btn" :aria-label="t('Закрыть')" :title="t('Закрыть')"
                        :disabled="pending" @click="dialog.close()"></button>
            </div>
            <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content">
                <p v-if="active.mode === 'drop'" class="inventory-dialog__question redd">{{ t('Вы уверены, что хотите выбросить предмет?') }}</p>
                <div class="inventory-dialog__item">
                    <ItemIcon class="inventory-dialog__item-frame" :image="active.item.image"
                              :framed="false" :tooltip="false" :enhancements="active.item" />
                    <b>{{ active.item.name }}</b>
                </div>
                <div v-if="active.mode === 'charge'" class="inventory-charge">
                    <p class="inventory-dialog__question">{{ t('Для зарядки руны будет потрачено:') }}</p>
                    <div class="inventory-dialog__item">
                        <ItemIcon class="inventory-dialog__item-frame" :image="active.item.charge.image" :framed="false" :tooltip="false" />
                        <b>{{ active.item.charge.name }}</b>
                    </div>
                    <dl class="inventory-charge__counts">
                        <dt>{{ t('Нужно на зарядку:') }}</dt><dd>{{ active.item.charge.need }}</dd>
                        <dt>{{ t('В наличии:') }}</dt>
                        <dd :class="{ redd: active.item.charge.have < active.item.charge.need }">{{ active.item.charge.have }}</dd>
                    </dl>
                    <p v-if="active.item.charge.have < active.item.charge.need" class="redd" role="alert">
                        {{ t('Недостаточно Искр для зарядки.') }}
                    </p>
                </div>
                <div v-if="active.mode === 'gift'" class="inventory-gift">
                    <label>{{ labels.recipient }} <input v-model.trim="recipient" type="text" maxlength="64" required autofocus></label>
                    <label>{{ labels.giftMessage }} ({{ message.length }}/150)
                        <textarea v-model="message" maxlength="150" rows="3" :placeholder="labels.giftPlaceholder"></textarea>
                    </label>
                    <label><input v-model="anonymous" type="checkbox"> {{ labels.anonymous }}</label>
                    <small>{{ labels.anonymousHint }}</small>
                </div>
                <label v-if="active.mode === 'target'">
                    {{ t('Выберите цель для дебаффа') }}
                    <select v-model="target" required autofocus>
                        <option v-for="player in targets" :key="player.id" :value="player.id">{{ player.name }}</option>
                    </select>
                </label>
                <div v-if="active.mode === 'bulk' || (active.mode === 'drop' && active.item.count > 1)" class="inventory-quantity">
                    <label for="inventory-quantity">{{ active.mode === 'bulk' ? t('Сколько штук использовать?') : t('Количество') }}</label>
                    <span class="cart-amount-input-cont">
                        <span class="b-input"><span class="b-input__inner">
                            <button type="button" class="arrow" :class="quantity <= 1 ? 'left-disabled' : 'left'"
                                    :disabled="pending || quantity <= 1" :aria-label="t('Уменьшить кол-во')" @click="quantity--"></button>
                            <button type="button" class="arrow" :class="quantity >= active.item.count ? 'right-disabled' : 'right'"
                                    :disabled="pending || quantity >= active.item.count" :aria-label="t('Увеличить кол-во')" @click="quantity++"></button>
                            <input id="inventory-quantity" v-model.number="quantity" type="number" min="1" :max="active.item.count"
                                   class="cart_amount_sell_input" required :autofocus="active.mode === 'bulk'" :disabled="pending">
                        </span></span>
                    </span>
                    <span>{{ t('из') }} {{ active.item.count }}</span>
                    <span class="inventory-quantity__all">
                        <b class="butt1 pointer"><b><input type="button" class="redd" :value="t('Все')" :disabled="pending"
                                                            @click="quantity = active.item.count"></b></b>
                    </span>
                </div>
                <p v-if="error" class="redd" role="alert">{{ error }}</p>
                <div class="inventory-dialog__buttons">
                    <b class="butt1 pointer"><b><input type="submit" class="redd"
                        :disabled="pending || (active.mode === 'charge' && active.item.charge.have < active.item.charge.need)"
                        :value="active.mode === 'gift' ? labels.send : t(submitLabels[active.mode] ?? 'Использовать')"></b></b>
                    <b class="butt1 pointer"><b><input type="button" class="redd" :value="t('Отмена')" :disabled="pending"
                        :autofocus="active.mode === 'drop'" @click="dialog.close()"></b></b>
                </div>
            </div></div></div>
            <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
        </form>
    </dialog>
</template>
