<script setup>
import { computed } from 'vue';
import { conversationTitle } from '../composables/useConversations.js';
import MessageHistory from './MessageHistory.vue';
import MessageComposer from './MessageComposer.vue';

const props = defineProps({
    conversation: { type: Object, default: null },
    messages: { type: Array, required: true },
    userId: { type: Number, required: true },
    connection: { type: String, required: true },
    live: Boolean,
    hasOlder: Boolean,
    loadingOlder: Boolean,
    sending: Boolean,
    send: { type: Function, required: true },
    error: { type: String, default: '' },
});
defineEmits(['load-older', 'refresh']);

const status = computed(() => {
    if (props.live) return 'Live';
    if (props.conversation && props.connection === 'Connected') return 'Waiting for subscription';
    return props.connection;
});
</script>

<template>
    <section class="conversation">
        <header class="conversation-header">
            <h1>{{ conversation ? conversationTitle(conversation) : 'Messages' }}</h1>
            <span class="status" :class="{ live }" role="status">{{ status }}</span>
        </header>
        <p v-if="error" class="error notice" role="alert">{{ error }}</p>

        <template v-if="conversation">
            <MessageHistory
                :messages="messages"
                :user-id="userId"
                :has-older="hasOlder"
                :loading-older="loadingOlder"
                :live="live"
                @load-older="$emit('load-older')"
                @refresh="$emit('refresh')"
            />
            <MessageComposer :send="send" :sending="sending" />
        </template>
        <p v-else class="empty">Open a conversation or start a new chat.</p>
    </section>
</template>

<style scoped>
.notice { padding: 12px 24px; background: #fff0f2; }
.conversation { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
.conversation-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 69px; padding: 14px 24px; background: white; border-bottom: 1px solid var(--line); }
.conversation-header h1 { font-size: 1.25rem; overflow-wrap: anywhere; }
.status { flex-shrink: 0; color: var(--muted); font-size: .82rem; }
.status::before { content: ''; display: inline-block; width: 8px; height: 8px; margin-right: 6px; border-radius: 50%; background: #7b8798; }
.status.live::before { background: #16784d; }

@media (max-width: 620px) {
    .conversation-header { padding-left: 12px; padding-right: 12px; }
}
</style>
