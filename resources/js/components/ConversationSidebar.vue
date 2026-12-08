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
    <aside class="flex min-h-0 flex-col gap-3.5 overflow-y-auto border-r border-chat-line bg-white p-5 max-[620px]:border-r-0 max-[620px]:border-b max-[620px]:p-3" aria-label="Conversations">
        <ChatBrand />
        <div class="flex items-center justify-between gap-2.5">
            <h2 class="font-bold">Conversations</h2>
            <button class="button-text" @click="$emit('refresh')" aria-label="Refresh conversations">↻</button>
        </div>
        <button class="button-primary" @click="showCreation = !showCreation">
            {{ showCreation ? 'Cancel new chat' : '+ New chat' }}
        </button>
        <NewConversationForm v-if="showCreation" :creating="creating" @submit="submit" />

        <nav class="grid gap-1" aria-label="Your chats">
            <button
                v-for="conversation in conversations"
                :key="conversation.id"
                class="flex cursor-pointer items-center gap-2 rounded-lg p-2 text-left wrap-anywhere hover:bg-chat-hover"
                :class="{ 'bg-chat-hover': selectedId === conversation.id }"
                @click="$emit('select', conversation)"
            >
                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-indigo-100 font-bold text-chat-accent" aria-hidden="true">{{ conversationTitle(conversation)[0].toUpperCase() }}</span>
                {{ conversationTitle(conversation) }}
            </button>
            <button v-if="hasMore" class="button-text" @click="$emit('load-more')">Load more chats</button>
        </nav>

        <div class="mt-auto flex items-center justify-between gap-2.5 border-t border-chat-line pt-3.5">
            <div><strong class="wrap-anywhere">{{ user.name }}</strong><small class="mt-1 block text-xs text-chat-muted">Account ID {{ user.id }}</small></div>
            <button class="button-text" @click="$emit('sign-out')">Sign out</button>
        </div>
    </aside>
</template>
