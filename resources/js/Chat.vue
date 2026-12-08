<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const props = defineProps({ reverb: { type: Object, required: true } });
const session = ref(JSON.parse(sessionStorage.getItem('chat-session') || 'null'));
const credentials = ref({ name: '', email: '', password: '' });
const register = ref(false);
const busy = ref(false);
const error = ref('');
const conversations = ref([]);
const nextConversation = ref(null);
const selected = ref(null);
const messages = ref([]);
const older = ref(null);
const loadingOlder = ref(false);
const draft = ref('');
const sending = ref(false);
const connection = ref('Connecting');
const subscribed = ref(false);
const creation = ref({ type: 'direct', ids: '', title: '' });
const showCreation = ref(false);
const creating = ref(false);
const history = ref(null);
let echo;
let selection = 0;
let historyWatermark = null;

const live = computed(() => connection.value === 'Connected' && subscribed.value);

async function api(path, { method = 'GET', body } = {}) {
    const url = new URL(path, location.origin);
    const headers = { Accept: 'application/json' };
    const token = session.value?.token;
    if (token) headers.Authorization = 'Bearer ' + token;
    if (body) headers['Content-Type'] = 'application/json';
    const response = await fetch(url.pathname + url.search, {
        method, headers, body: body ? JSON.stringify(body) : undefined,
    });
    if (response.status === 204) return;
    const data = await response.json();
    if (!response.ok) {
        if (response.status === 401 && token && session.value?.token === token) clearSession();
        throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Request failed.');
    }
    return data;
}

function conversationName(conversation) {
    return conversation.title || 'Direct chat #' + conversation.id;
}

async function listConversations(path = '/api/conversations', append = false) {
    try {
        const page = await api(path);
        if (!session.value) return;
        conversations.value = append
            ? [...new Map([...conversations.value, ...page.data].map(chat => [chat.id, chat])).values()]
            : page.data;
        nextConversation.value = page.next_page_url;
    } catch (failure) {
        if (session.value) error.value = failure.message;
    }
}

function connect() {
    const { reverbKey, reverbHost, reverbPort, reverbScheme } = props.reverb;
    echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key: reverbKey,
        wsHost: reverbHost,
        wsPort: Number(reverbPort),
        wssPort: Number(reverbPort),
        forceTLS: reverbScheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authorizer: channel => ({
            authorize(socketId, callback) {
                api('/api/broadcasting/auth', {
                    method: 'POST', body: { socket_id: socketId, channel_name: channel.name },
                }).then(data => callback(null, data), failure => callback(failure, null));
            },
        }),
    });

    const socket = echo.connector.pusher.connection;
    socket.bind('state_change', ({ current }) => {
        if (current !== 'connected') subscribed.value = false;
        connection.value = {
            connected: 'Connected', connecting: 'Connecting', initialized: 'Connecting',
            unavailable: 'Reconnecting', failed: 'Unavailable', disconnected: 'Disconnected',
        }[current] || current;
    });
}

async function authenticate() {
    busy.value = true;
    error.value = '';
    try {
        const { name, email, password } = credentials.value;
        session.value = await api(register.value ? '/api/register' : '/api/login', {
            method: 'POST',
            body: register.value ? { name, email, password } : { email, password },
        });
        sessionStorage.setItem('chat-session', JSON.stringify(session.value));
        credentials.value.password = '';
        connect();
        await listConversations();
    } catch (failure) {
        error.value = failure.message;
    } finally {
        busy.value = false;
    }
}

function clearSession() {
    ++selection;
    const oldEcho = echo;
    echo = undefined;
    oldEcho?.disconnect();
    sessionStorage.removeItem('chat-session');
    session.value = null;
    selected.value = null;
    conversations.value = [];
    messages.value = [];
    draft.value = '';
    connection.value = 'Connecting';
    subscribed.value = false;
}

async function logout() {
    try {
        await api('/api/logout', { method: 'POST' });
        clearSession();
        error.value = '';
    } catch (failure) {
        if (session.value) error.value = failure.message;
    }
}

function merge(incoming, scroll = true) {
    const byId = new Map(messages.value.map(message => [message.id, message]));
    for (const message of incoming) byId.set(message.id, message);
    messages.value = [...byId.values()].sort((a, b) => a.id - b.id);
    if (scroll) nextTick(() => {
        if (history.value) history.value.scrollTop = history.value.scrollHeight;
    });
}

async function catchUp(chat, version) {
    const previousNewest = historyWatermark;
    let newest = null;
    try {
        let path = '/api/conversations/' + chat.id + '/messages';
        do {
            const page = await api(path);
            if (version !== selection) return;
            newest ??= page.data[0]?.id ?? 0;
            if (historyWatermark === null) older.value = page.links.next;
            merge(page.data);
            path = previousNewest !== null && page.data.every(message => message.id > previousNewest)
                ? page.links.next : null;
        } while (path);
        historyWatermark = Math.max(historyWatermark ?? 0, newest);
    } catch (failure) {
        if (version === selection) error.value = failure.message;
    }
}

function openConversation(chat) {
    if (selected.value?.id === chat.id) return;
    if (selected.value) echo?.leave('conversations.' + selected.value.id);
    const version = ++selection;
    selected.value = chat;
    messages.value = [];
    older.value = null;
    draft.value = '';
    error.value = '';
    subscribed.value = false;
    historyWatermark = null;

    // Fetch history immediately and fetch again after every successful subscription.
    catchUp(chat, version);
    echo?.private('conversations.' + chat.id)
        .listen('.message.sent', message => {
            if (version === selection) merge([message]);
        })
        .subscribed(() => {
            if (version !== selection) return;
            subscribed.value = true;
            catchUp(chat, version);
        })
        .error(() => {
            if (version !== selection) return;
            subscribed.value = false;
            error.value = 'Live subscription failed. You can still refresh message history.';
        });
}

async function loadOlder() {
    const version = selection;
    loadingOlder.value = true;
    try {
        const page = await api(older.value);
        if (version !== selection) return;
        const distance = history.value.scrollHeight - history.value.scrollTop;
        merge(page.data, false);
        older.value = page.links.next;
        await nextTick();
        if (version === selection) history.value.scrollTop = history.value.scrollHeight - distance;
    } catch (failure) {
        if (version === selection) error.value = failure.message;
    } finally {
        loadingOlder.value = false;
    }
}

async function createConversation() {
    creating.value = true;
    error.value = '';
    try {
        const { type, title, ids } = creation.value;
        const member_ids = ids.split(',').map(id => id.trim()).filter(Boolean);
        const chat = await api('/api/conversations', {
            method: 'POST', body: { type, title, member_ids },
        });
        if (!session.value) return;
        await listConversations();
        showCreation.value = false;
        creation.value = { type: 'direct', ids: '', title: '' };
        openConversation(chat);
    } catch (failure) {
        error.value = failure.message;
    } finally {
        creating.value = false;
    }
}

async function send() {
    const body = draft.value.trim();
    if (!body || sending.value) return;
    const version = selection;
    sending.value = true;
    error.value = '';
    try {
        const result = await api('/api/conversations/' + selected.value.id + '/messages', {
            method: 'POST', body: { body },
        });
        if (version === selection) {
            merge([result.data]);
            if (draft.value.trim() === body) draft.value = '';
        }
    } catch (failure) {
        if (version === selection) error.value = failure.message;
    } finally {
        sending.value = false;
    }
}

onMounted(() => {
    if (session.value) {
        connect();
        listConversations();
    }
});
onBeforeUnmount(() => echo?.disconnect());
</script>

<template>
    <main v-if="!session" class="entry">
        <section class="auth-card">
            <div class="brand"><span class="brand-mark" aria-hidden="true">↗</span> Chat</div>
            <h1>{{ register ? 'Create an account' : 'Sign in' }}</h1>
            <form class="stack" @submit.prevent="authenticate">
                <label v-if="register">Name<input v-model="credentials.name" required maxlength="100" autocomplete="name"></label>
                <label>Email<input v-model.trim="credentials.email" required type="email" autocomplete="email"></label>
                <label>Password<input v-model="credentials.password" required type="password" :autocomplete="register ? 'new-password' : 'current-password'"></label>
                <p v-if="error" class="error" role="alert">{{ error }}</p>
                <button class="primary" :disabled="busy">{{ register ? 'Create account' : 'Sign in' }}</button>
            </form>
            <button class="text-button" @click="register = !register; error = ''">{{ register ? 'Back to sign in' : 'Create an account' }}</button>
        </section>
    </main>
    <main v-else class="workspace">
        <aside class="sidebar" aria-label="Conversations">
            <div class="brand"><span class="brand-mark" aria-hidden="true">↗</span> Chat</div>
            <div class="sidebar-heading">
                <h2>Conversations</h2>
                <button class="icon" @click="listConversations()" aria-label="Refresh conversations">↻</button>
            </div>
            <button class="primary" @click="showCreation = !showCreation">{{ showCreation ? 'Cancel new chat' : '+ New chat' }}</button>
            <form v-if="showCreation" class="stack creation" @submit.prevent="createConversation">
                <label>Type<select v-model="creation.type"><option value="direct">Direct message</option><option value="group">Group</option></select></label>
                <label v-if="creation.type === 'group'">Group name<input v-model="creation.title" required maxlength="100"></label>
                <label>{{ creation.type === 'direct' ? 'Recipient account ID' : 'Member account IDs' }}
                    <input v-model.trim="creation.ids" required :placeholder="creation.type === 'direct' ? '2' : '2, 3'">
                </label>
                <button class="primary" :disabled="creating">Start chat</button>
            </form>
            <nav class="chat-list" aria-label="Your chats">
                <button v-for="chat in conversations" :key="chat.id" :class="{ active: selected?.id === chat.id }" @click="openConversation(chat)">
                    <span class="avatar" aria-hidden="true">{{ conversationName(chat)[0].toUpperCase() }}</span>
                    {{ conversationName(chat) }}
                </button>
                <button v-if="nextConversation" class="text-button" @click="listConversations(nextConversation, true)">Load more chats</button>
            </nav>
            <div class="account">
                <div><strong>{{ session.user.name }}</strong><small>Account ID {{ session.user.id }}</small></div>
                <button class="text-button" @click="logout">Sign out</button>
            </div>
        </aside>

        <section class="conversation">
            <header class="conversation-header">
                <h1>{{ selected ? conversationName(selected) : 'Messages' }}</h1>
                <span class="status" :class="{ live }" role="status">{{ live ? 'Live' : connection === 'Connected' && selected ? 'Waiting for subscription' : connection }}</span>
            </header>
            <p v-if="error" class="error notice" role="alert">{{ error }}</p>
            <template v-if="selected">
                <div ref="history" class="history">
                    <div class="history-actions">
                        <button v-if="older" class="text-button" :disabled="loadingOlder" @click="loadOlder">Load older messages</button>
                        <button v-if="!live" class="text-button" @click="catchUp(selected, selection)">Refresh messages</button>
                    </div>
                    <p v-if="!messages.length" class="empty">No messages yet.</p>
                    <ol class="messages" aria-live="polite">
                        <li v-for="message in messages" :key="message.id" :class="{ mine: message.sender_id === session.user.id }">
                            <small>{{ message.sender_id === session.user.id ? 'You' : message.sender_id ? 'Account ' + message.sender_id : 'Former member' }}</small>
                            <p>{{ message.body }}</p>
                            <time :datetime="message.created_at">{{ new Date(message.created_at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) }}</time>
                        </li>
                    </ol>
                </div>
                <form class="composer" @submit.prevent="send">
                    <input v-model="draft" aria-label="Message" placeholder="Write a message…" maxlength="2000" required>
                    <button class="primary" :disabled="sending || !draft.trim()">Send</button>
                </form>
            </template>
            <p v-else class="empty">Open a conversation or start a new chat.</p>
        </section>
    </main>
</template>
