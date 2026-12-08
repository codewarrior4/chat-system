import { ref } from 'vue';

export function conversationTitle(conversation) {
    return conversation.title || 'Direct chat #' + conversation.id;
}

export function useConversations(api, error) {
    const conversations = ref([]);
    const nextPage = ref(null);
    const creating = ref(false);
    let listRequest = 0;

    async function list(append = false) {
        if (append && !nextPage.value) return;
        const request = ++listRequest;

        try {
            const page = await api.conversations(append ? nextPage.value : undefined);
            if (request !== listRequest) return;

            const entries = append ? [...conversations.value, ...page.data] : page.data;
            conversations.value = [...new Map(entries.map(chat => [chat.id, chat])).values()];
            nextPage.value = page.next_page_url;
        } catch (failure) {
            if (request === listRequest) error.value = failure.message;
        }
    }

    async function create(input) {
        creating.value = true;
        error.value = '';

        try {
            const chat = await api.createConversation(input);
            await list();
            return chat;
        } catch (failure) {
            error.value = failure.message;
        } finally {
            creating.value = false;
        }
    }

    return { conversations, nextPage, creating, list, create };
}
