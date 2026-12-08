<script setup>
import { ref } from 'vue';
import { conversationTitle } from '../composables/useConversations.js';
import ChatBrand from './ChatBrand.vue';
import NewConversationForm from './NewConversationForm.vue';

const props = defineProps({
    user: { type: Object, required: true },
    conversations: { type: Array, required: true },
    selectedId: { type: Number, default: null },
    hasMore: Boolean,
    creating: Boolean,
    createConversation: { type: Function, required: true },
});
defineEmits(['refresh', 'load-more', 'select', 'sign-out']);

const showCreation = ref(false);

async function submit(input) {
    if (await props.createConversation(input)) showCreation.value = false;
}
</script>

<template>
    <aside class="sidebar" aria-label="Conversations">
        <ChatBrand />
        <div class="sidebar-heading">
            <h2>Conversations</h2>
            <button class="icon" @click="$emit('refresh')" aria-label="Refresh conversations">↻</button>
        </div>
        <button class="primary" @click="showCreation = !showCreation">
            {{ showCreation ? 'Cancel new chat' : '+ New chat' }}
        </button>
        <NewConversationForm v-if="showCreation" :creating="creating" @submit="submit" />

        <nav class="chat-list" aria-label="Your chats">
            <button
                v-for="conversation in conversations"
                :key="conversation.id"
                :class="{ active: selectedId === conversation.id }"
                @click="$emit('select', conversation)"
            >
                <span class="avatar" aria-hidden="true">{{ conversationTitle(conversation)[0].toUpperCase() }}</span>
                {{ conversationTitle(conversation) }}
            </button>
            <button v-if="hasMore" class="text-button" @click="$emit('load-more')">Load more chats</button>
        </nav>

        <div class="account">
            <div><strong>{{ user.name }}</strong><small>Account ID {{ user.id }}</small></div>
            <button class="text-button" @click="$emit('sign-out')">Sign out</button>
        </div>
    </aside>
</template>

<style scoped>
.sidebar { display: flex; flex-direction: column; min-height: 0; gap: 14px; padding: 20px; border-right: 1px solid var(--line); background: white; overflow-y: auto; }
.sidebar-heading, .account { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.sidebar-heading h2 { font-size: 1rem; }
.chat-list { display: grid; gap: 5px; }
.chat-list button { display: flex; align-items: center; gap: 9px; border: 0; border-radius: 8px; padding: 8px; color: inherit; text-align: left; background: transparent; overflow-wrap: anywhere; }
.chat-list button:hover, .chat-list button.active { background: #eef0fc; }
.avatar { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 9px; flex: 0 0 32px; background: #e6eafa; color: var(--accent); font-weight: 700; }
.account { margin-top: auto; padding-top: 14px; border-top: 1px solid var(--line); }
.account strong { overflow-wrap: anywhere; }
.account small { display: block; margin-top: 3px; color: var(--muted); }

@media (max-width: 620px) {
    .sidebar { padding: 12px; border-right: 0; border-bottom: 1px solid var(--line); }
}
</style>
