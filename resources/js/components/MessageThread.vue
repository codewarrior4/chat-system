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
    <section class="flex min-h-0 flex-col overflow-hidden">
        <header class="flex min-h-[69px] items-center justify-between gap-2.5 border-b border-chat-line bg-white px-6 py-3.5 max-[620px]:px-3">
            <h1 class="text-xl font-bold wrap-anywhere">{{ conversation ? conversationTitle(conversation) : 'Messages' }}</h1>
            <span class="flex shrink-0 items-center gap-1.5 text-xs text-chat-muted" role="status">
                <span
                    aria-hidden="true"
                    class="size-2 rounded-full"
                    :class="live ? 'bg-emerald-700' : 'bg-slate-500'"
                ></span>
                {{ status }}
            </span>
        </header>
        <p v-if="error" class="bg-rose-50 px-6 py-3 text-sm text-chat-error" role="alert">{{ error }}</p>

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
        <p v-else class="p-6 text-center text-chat-muted">Open a conversation or start a new chat.</p>
    </section>
</template>
