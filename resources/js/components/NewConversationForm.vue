<script setup>
import { ref } from 'vue';

defineProps({ creating: Boolean });
const emit = defineEmits(['submit']);

const type = ref('direct');
const title = ref('');
const ids = ref('');

function submit() {
    emit('submit', {
        type: type.value,
        title: title.value,
        member_ids: ids.value.split(',').map(id => id.trim()).filter(Boolean),
    });
}
</script>

<template>
    <form class="grid gap-3 rounded-xl border border-chat-line p-3" @submit.prevent="submit">
        <label class="field-label">
            Type
            <select class="field-control" v-model="type">
                <option value="direct">Direct message</option>
                <option value="group">Group</option>
            </select>
        </label>
        <label class="field-label" v-if="type === 'group'">
            Group name
            <input class="field-control" v-model="title" required maxlength="100">
        </label>
        <label class="field-label">
            {{ type === 'direct' ? 'Recipient account ID' : 'Member account IDs' }}
            <input class="field-control" v-model.trim="ids" required :placeholder="type === 'direct' ? '2' : '2, 3'">
        </label>
        <button class="button-primary" :disabled="creating">Start chat</button>
    </form>
</template>
