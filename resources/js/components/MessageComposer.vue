<script setup>
import { ref } from 'vue';

const props = defineProps({
    send: { type: Function, required: true },
    sending: Boolean,
});

const draft = ref('');

async function submit() {
    const body = draft.value.trim();
    if (!body || props.sending) return;
    if (await props.send(body) && draft.value.trim() === body) draft.value = '';
}
</script>

<template>
    <form class="composer" @submit.prevent="submit">
        <input v-model="draft" aria-label="Message" placeholder="Write a message…" maxlength="2000" required>
        <button class="primary" :disabled="sending || !draft.trim()">Send</button>
    </form>
</template>

<style scoped>
.composer { display: flex; gap: 10px; padding: 14px 24px; background: white; border-top: 1px solid var(--line); }
.composer input { flex: 1; }

@media (max-width: 620px) {
    .composer { padding-left: 12px; padding-right: 12px; }
}
</style>
