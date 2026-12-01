<script setup>
import { reactive, watch } from 'vue';
import { t } from '../shop/display.js';
import { confirmClanAction, formPayload } from './actions.js';
import ClanButton from './ClanButton.vue';
import ClanPanel from './ClanPanel.vue';

const props = defineProps({ page: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['action']);
const drafts = reactive({});

watch(() => props.page.roles, roles => {
    for (const role of roles) drafts[role.id] = { name: role.name, flags: [...role.flags] };
}, { immediate: true });

function removeRole(url) {
    confirmClanAction(t('Вы действительно хотите удалить роль?'), () => emit('action', url, undefined, 'DELETE'));
}
</script>

<template>
    <ClanPanel :title="t('Звания клана')" padding="4px 0">
        <form :action="page.save" method="post" @submit.prevent="page.save && emit('action', page.save, formPayload($event))">
            <table class="coll w100 p10h p4v brd2 clan-mng-grade-form clan-roster">
                <thead>
                    <tr><th rowspan="2">{{ t('Звание') }}</th><th :colspan="page.permissions.length">{{ t('Полномочия') }}</th>
                        <th rowspan="2">{{ t('Действия') }}</th></tr>
                    <tr><th v-for="permission in page.permissions" :key="permission.key" class="grade_general" :title="permission.label">
                        <template v-for="(line, index) in permission.lines" :key="index"><br v-if="index">{{ line }}</template>
                    </th></tr>
                </thead>
                <tbody>
                    <tr v-for="(role, index) in page.roles" :key="role.id" :class="{ bg_l: !(index % 2) }">
                        <td><input v-model="drafts[role.id].name" type="text" :disabled="!role.editable || busy" required
                                   :name="'form[grades][' + role.id + '][title]'" :aria-label="t('Звание') + ' ' + role.name" maxlength="16" class="clan-role-name"></td>
                        <td v-for="permission in page.permissions" :key="permission.key" align="center" class="grade_general">
                            <label v-if="role.editable">
                                <input v-model="drafts[role.id].flags" type="checkbox" class="input-custom grade_checkbox" :disabled="busy"
                                       :aria-label="role.name + ' — ' + permission.label"
                                       :name="'form[grades][' + role.id + '][flags][' + permission.key + ']'" :value="permission.key">
                                <span class="custom-checkbox"></span>
                            </label>
                            <img v-else-if="role.flags.includes(permission.key)" src="/img/icon/check_yes.gif" width="15" height="15" :alt="permission.label">
                            <template v-else>—</template>
                        </td>
                        <td align="center"><ClanButton v-if="role.delete" small :width="60" :disabled="busy" :label="t('Удалить')" @click="removeRole(role.delete)" /></td>
                    </tr>
                </tbody>
            </table>
            <div v-if="page.save" align="center">
                <ClanButton type="submit" :disabled="busy" :width="160" :label="t('Сохранить изменения')" />
            </div>
        </form>
        <form v-if="page.add" :action="page.add" method="post" class="clan-inline-form"
              @submit.prevent="emit('action', page.add, formPayload($event))">
            <label for="clan-role-add">{{ t('Создать звание') }}</label>
            <input id="clan-role-add" name="name" type="text" required maxlength="16" class="dbgl2 brd b small">
            <ClanButton small type="submit" :disabled="busy" :width="130" :label="t('Добавить')" />
        </form>
    </ClanPanel>
</template>
