<script setup>
import { nextTick, ref, watch } from 'vue';

const props = defineProps({
    messages: { type: Array, required: true },
    userId: { type: Number, required: true },
    hasOlder: Boolean,
    loadingOlder: Boolean,
    live: Boolean,
});
defineEmits(['load-older', 'refresh']);

const history = ref(null);
const time = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' });

function senderLabel(id) {
    if (id === props.userId) return 'You';
    return id ? 'Account ' + id : 'Former member';
}

watch(() => props.messages, async (messages, previous) => {
    const viewport = history.value;
    if (!viewport) return;

    const prepended = previous.length && messages[0]?.id < previous[0].id;
    const distance = prepended ? viewport.scrollHeight - viewport.scrollTop : 0;
    await nextTick();
    viewport.scrollTop = viewport.scrollHeight - distance;
});
</script>

<template>
    <div ref="history" class="min-h-0 flex-1 overflow-y-auto px-6 py-3.5 [overflow-anchor:none] max-[620px]:px-3">
        <div class="text-center">
            <button v-if="hasOlder" class="button-text" :disabled="loadingOlder" @click="$emit('load-older')">
                Load older messages
            </button>
            <button v-if="!live" class="button-text" @click="$emit('refresh')">Refresh messages</button>
        </div>
        <p v-if="!messages.length" class="p-6 text-center text-chat-muted">No messages yet.</p>
        <ol class="grid list-none gap-3" aria-live="polite">
            <li
                v-for="message in messages"
                :key="message.id"
                class="w-fit min-w-[105px] max-w-[min(78%,620px)] rounded-xl border px-3 py-2.5"
                :class="message.sender_id === userId
                    ? 'justify-self-end border-indigo-100 bg-indigo-50'
                    : 'justify-self-start border-chat-line bg-white'"
            >
                <small class="text-xs text-chat-muted">{{ senderLabel(message.sender_id) }}</small>
                <p class="my-1 wrap-anywhere whitespace-pre-wrap">{{ message.body }}</p>
                <time class="block text-right text-xs text-chat-muted" :datetime="message.created_at">{{ time.format(new Date(message.created_at)) }}</time>
            </li>
        </ol>
    </div>
</template>
