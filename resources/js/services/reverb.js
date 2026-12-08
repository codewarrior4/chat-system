import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const connectionLabels = {
    connected: 'Connected',
    connecting: 'Connecting',
    initialized: 'Connecting',
    unavailable: 'Reconnecting',
    failed: 'Unavailable',
    disconnected: 'Disconnected',
};

export function connectReverb(config, authorizeChannel, onConnectionChange) {
    const { reverbKey, reverbHost, reverbPort, reverbScheme } = config;
    const echo = new Echo({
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
                authorizeChannel(socketId, channel.name).then(
                    data => callback(null, data),
                    error => callback(error, null),
                );
            },
        }),
    });

    const connection = echo.connector.pusher.connection;
    const handleState = ({ current }) => onConnectionChange(connectionLabels[current] || current);
    connection.bind('state_change', handleState);
    handleState({ current: connection.state });

    return {
        subscribe(conversationId, { onMessage, onSubscribed, onError }) {
            const name = 'conversations.' + conversationId;
            echo.private(name)
                .listen('.message.sent', onMessage)
                .subscribed(onSubscribed)
                .error(onError);

            return () => echo.leave(name);
        },
        disconnect() {
            connection.unbind('state_change', handleState);
            echo.disconnect();
        },
    };
}
