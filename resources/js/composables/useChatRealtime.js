import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { connectReverb } from '../services/reverb.js';

export function useChatRealtime(config, authorizeChannel, accountId, { onConversationsChanged, onError }) {
    const client = shallowRef(null);
    const connection = ref('Connecting');
    let unsubscribeAccount;

    onMounted(() => {
        client.value = connectReverb(config, authorizeChannel, state => {
            connection.value = state;
        });

        unsubscribeAccount = client.value.subscribeAccount(accountId, {
            onConversationCreated: onConversationsChanged,
            onSubscribed: onConversationsChanged,
            onError,
        });
    });

    onBeforeUnmount(() => {
        unsubscribeAccount?.();
        client.value?.disconnect();
    });

    return { client, connection };
}
