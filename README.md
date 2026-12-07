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

## Checkpoint 2 — Private conversations

Register or sign in with `POST /api/register` or `POST /api/login`, then pass
the returned token as `Authorization: Bearer <token>`.

- `POST /api/conversations` accepts `{"type":"direct","member_ids":[2]}`.
  The same pair of users gets the same conversation ID on subsequent requests.
- To create a group, send `{"type":"group","title":"Project chat","member_ids":[2,3]}`.
  Both types automatically include the caller as a member.
- `GET /api/conversations` returns the caller's conversations. Use the response's
  pagination links to fetch more.
- After opening the WebSocket, send its `socket_id` and
  `channel_name: private-conversations.<id>` to `POST /api/broadcasting/auth`
  with the same bearer token. A member receives a signed authorization value
  to pass to Reverb when subscribing. A signed-in non-member receives HTTP 403.

Message storage and broadcasting follow in the next checkpoint.
