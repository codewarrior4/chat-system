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
    <form class="stack creation" @submit.prevent="submit">
        <label>
            Type
            <select v-model="type">
                <option value="direct">Direct message</option>
                <option value="group">Group</option>
            </select>
        </label>
        <label v-if="type === 'group'">
            Group name
            <input v-model="title" required maxlength="100">
        </label>
        <label>
            {{ type === 'direct' ? 'Recipient account ID' : 'Member account IDs' }}
            <input v-model.trim="ids" required :placeholder="type === 'direct' ? '2' : '2, 3'">
        </label>
        <button class="primary" :disabled="creating">Start chat</button>
    </form>
</template>

<style scoped>
.creation { padding: 12px; border: 1px solid var(--line); border-radius: 10px; }
</style>
