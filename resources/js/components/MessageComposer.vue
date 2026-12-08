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
    <form class="flex gap-2.5 border-t border-chat-line bg-white px-6 py-3.5 max-[620px]:px-3" @submit.prevent="submit">
        <input class="field-control flex-1" v-model="draft" aria-label="Message" placeholder="Write a message…" maxlength="2000" required>
        <button class="button-primary" :disabled="sending || !draft.trim()">Send</button>
    </form>
</template>
