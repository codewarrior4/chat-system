import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { connectReverb } from '../services/reverb.js';

export function useMessageThread(api, reverbConfig, error) {
    const selected = ref(null);
    const messages = ref([]);
    const older = ref(null);
    const loadingOlder = ref(false);
    const sending = ref(false);
    const connection = ref('Connecting');
    const subscribed = ref(false);
    const live = computed(() => connection.value === 'Connected' && subscribed.value);
    let reverb;
    let unsubscribe;
    let selection = 0;
    let historyWatermark = null;

    onMounted(() => {
        reverb = connectReverb(reverbConfig, api.authorizeChannel, state => {
            connection.value = state;
            if (state !== 'Connected') subscribed.value = false;
        });
    });

    onBeforeUnmount(() => {
        ++selection;
        unsubscribe?.();
        reverb?.disconnect();
    });

    function merge(incoming) {
        if (!incoming.length) return;
        const byId = new Map(messages.value.map(message => [message.id, message]));
        for (const message of incoming) byId.set(message.id, message);
        messages.value = [...byId.values()].sort((a, b) => a.id - b.id);
    }

    async function catchUp() {
        if (!selected.value) return;
        const { id } = selected.value;
        const version = selection;
        let previousNewest = historyWatermark;
        let newest = null;
        let nextPage;

        try {
            do {
                const page = await api.messages(id, nextPage);
                if (version !== selection) return;

                newest ??= page.data[0]?.id ?? 0;
                previousNewest ??= historyWatermark;
                if (historyWatermark === null) older.value = page.links.next;
                merge(page.data);
                nextPage = previousNewest !== null && page.data.every(message => message.id > previousNewest)
                    ? page.links.next : null;
            } while (nextPage);

            historyWatermark = Math.max(historyWatermark ?? 0, newest);
        } catch (failure) {
            if (version === selection) error.value = failure.message;
        }
    }

    function open(chat) {
        if (selected.value?.id === chat.id) return;
        unsubscribe?.();
        const version = ++selection;
        selected.value = chat;
        messages.value = [];
        older.value = null;
        loadingOlder.value = false;
        sending.value = false;
        error.value = '';
        subscribed.value = false;
        historyWatermark = null;

        catchUp();
        unsubscribe = reverb?.subscribe(chat.id, {
            onMessage(message) {
                if (version === selection) merge([message]);
            },
            onSubscribed() {
                if (version !== selection) return;
                subscribed.value = true;
                catchUp();
            },
            onError() {
                if (version !== selection) return;
                subscribed.value = false;
                error.value = 'Live subscription failed. You can still refresh message history.';
            },
        });
    }

    async function loadOlder() {
        if (!older.value || loadingOlder.value) return;
        const version = selection;
        loadingOlder.value = true;

        try {
            const page = await api.messages(selected.value.id, older.value);
            if (version !== selection) return;
            merge(page.data);
            older.value = page.links.next;
        } catch (failure) {
            if (version === selection) error.value = failure.message;
        } finally {
            if (version === selection) loadingOlder.value = false;
        }
    }

    async function send(body) {
        if (!body || sending.value || !selected.value) return false;
        const version = selection;
        sending.value = true;
        error.value = '';

        try {
            const result = await api.sendMessage(selected.value.id, body);
            if (version !== selection) return false;
            merge([result.data]);
            return true;
        } catch (failure) {
            if (version === selection) error.value = failure.message;
            return false;
        } finally {
            if (version === selection) sending.value = false;
        }
    }

    return { selected, messages, older, loadingOlder, sending, connection, live, open, catchUp, loadOlder, send };
}
