<script setup>
import { onMounted, ref } from 'vue';
import ConversationSidebar from '../components/ConversationSidebar.vue';
import MessageThread from '../components/MessageThread.vue';
import { useChatRealtime } from '../composables/useChatRealtime.js';
import { useConversations } from '../composables/useConversations.js';
import { useMessageThread } from '../composables/useMessageThread.js';

const props = defineProps({
    api: { type: Object, required: true },
    reverb: { type: Object, required: true },
    user: { type: Object, required: true },
    logoutError: { type: String, default: '' },
});
defineEmits(['sign-out']);

const error = ref('');
const { conversations, nextPage, creating, list, create } = useConversations(props.api, error);
const realtime = useChatRealtime(props.reverb, props.api.authorizeChannel, props.user.id, {
    onConversationsChanged: () => list(),
    onError: () => {
        error.value = 'The conversation list could not subscribe to live updates.';
    },
});
const { connection } = realtime;
const {
    selected, messages, older, loadingOlder, sending, live, open, catchUp, loadOlder, send,
} = useMessageThread(props.api, realtime, error);

async function createAndOpen(input) {
    const conversation = await create(input);
    if (!conversation) return false;
    open(conversation);
    return true;
}

onMounted(() => list());
</script>

<template>
    <main class="grid h-dvh min-h-[520px] grid-cols-[minmax(225px,285px)_minmax(0,1fr)] max-[620px]:grid-cols-1 max-[620px]:grid-rows-[minmax(130px,36dvh)_minmax(0,1fr)]">
        <ConversationSidebar
            :user="user"
            :conversations="conversations"
            :selected-id="selected?.id"
            :has-more="Boolean(nextPage)"
            :creating="creating"
            :create-conversation="createAndOpen"
            @refresh="list()"
            @load-more="list(true)"
            @select="open"
            @sign-out="$emit('sign-out')"
        />
        <MessageThread
            :key="selected?.id"
            :conversation="selected"
            :messages="messages"
            :user-id="user.id"
            :connection="connection"
            :live="live"
            :has-older="Boolean(older)"
            :loading-older="loadingOlder"
            :sending="sending"
            :send="send"
            :error="error || logoutError"
            @load-older="loadOlder"
            @refresh="catchUp"
        />
    </main>
</template>
