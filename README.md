# Chat System

## Checkpoint 1 — Laravel and Reverb

Laravel handles HTTP and account authentication. Reverb accepts WebSocket
connections at `ws://127.0.0.1:8080`. The database uses SQLite for local development.

From a fresh copy, run:

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Set `REVERB_APP_SECRET` to a randomly generated value in `.env`.

Run these in separate terminals:

```sh
php artisan serve
php artisan reverb:start
```

The browser console can open a connection from the local Laravel page:

```js
const socket = new WebSocket(
    'ws://127.0.0.1:8080/app/chat-local-key?protocol=7&client=js&version=8.4.0'
);
socket.onmessage = ({ data }) => console.log(JSON.parse(data));
```

Reverb should return `pusher:connection_established`. This confirms the
connection. The next checkpoint will restrict conversation subscriptions
to conversation members before any message data is sent.
