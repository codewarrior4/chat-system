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
    <div ref="history" class="history">
        <div class="history-actions">
            <button v-if="hasOlder" class="text-button" :disabled="loadingOlder" @click="$emit('load-older')">
                Load older messages
            </button>
            <button v-if="!live" class="text-button" @click="$emit('refresh')">Refresh messages</button>
        </div>
        <p v-if="!messages.length" class="empty">No messages yet.</p>
        <ol class="messages" aria-live="polite">
            <li v-for="message in messages" :key="message.id" :class="{ mine: message.sender_id === userId }">
                <small>{{ senderLabel(message.sender_id) }}</small>
                <p>{{ message.body }}</p>
                <time :datetime="message.created_at">{{ time.format(new Date(message.created_at)) }}</time>
            </li>
        </ol>
    </div>
</template>

<style scoped>
.history { flex: 1; min-height: 0; overflow-y: auto; padding: 14px 24px; overflow-anchor: none; }
.history-actions { text-align: center; }
.messages { display: grid; gap: 12px; list-style: none; margin: 0; padding: 0; }
.messages li { justify-self: start; min-width: 105px; max-width: min(78%, 620px); padding: 10px 13px; border-radius: 12px; background: white; border: 1px solid var(--line); }
.messages li.mine { justify-self: end; border-color: #dce1fa; background: #e9edff; }
.messages small, .messages time { color: var(--muted); font-size: .75rem; }
.messages p { margin: 4px 0; white-space: pre-wrap; overflow-wrap: anywhere; }
.messages time { display: block; text-align: right; }

@media (max-width: 620px) {
    .history { padding-left: 12px; padding-right: 12px; }
}
</style>
