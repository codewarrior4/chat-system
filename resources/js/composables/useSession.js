import { ref } from 'vue';
import { createChatApi } from '../services/chatApi.js';

const storageKey = 'chat-session';

export function useSession() {
    const session = ref(null);
    try {
        session.value = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
    } catch {
        sessionStorage.removeItem(storageKey);
    }

    function clear() {
        session.value = null;
        sessionStorage.removeItem(storageKey);
    }

    const api = createChatApi({
        getToken: () => session.value?.token,
        onUnauthorized: clear,
    });

    async function authenticate(mode, credentials) {
        const result = await (mode === 'register' ? api.register(credentials) : api.login(credentials));
        sessionStorage.setItem(storageKey, JSON.stringify(result));
        session.value = result;
    }

    async function logout() {
        await api.logout();
        clear();
    }

    return { session, api, authenticate, logout };
}
