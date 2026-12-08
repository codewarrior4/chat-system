export function createChatApi({ getToken, onUnauthorized }) {
    async function request(path, { method = 'GET', body } = {}) {
        const url = new URL(path, location.origin);
        const token = getToken();
        const headers = { Accept: 'application/json' };

        if (token) headers.Authorization = 'Bearer ' + token;
        if (body !== undefined) headers['Content-Type'] = 'application/json';

        const response = await fetch(url.pathname + url.search, {
            method,
            headers,
            body: body !== undefined ? JSON.stringify(body) : undefined,
        });

        if (response.status === 401 && token && token === getToken()) onUnauthorized();
        if (response.status === 204) return;

        const data = await response.json();
        if (!response.ok) {
            throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Request failed.');
        }

        return data;
    }

    const post = (path, body) => request(path, { method: 'POST', body });
    const messagesPath = id => '/api/conversations/' + id + '/messages';

    return {
        login: credentials => post('/api/login', credentials),
        register: credentials => post('/api/register', credentials),
        logout: () => post('/api/logout'),
        conversations: (url = '/api/conversations') => request(url),
        createConversation: input => post('/api/conversations', input),
        messages: (id, url = messagesPath(id)) => request(url),
        sendMessage: (id, body) => post(messagesPath(id), { body }),
        authorizeChannel: (socketId, channelName) => post('/api/broadcasting/auth', {
            socket_id: socketId,
            channel_name: channelName,
        }),
    };
}
