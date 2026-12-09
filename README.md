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

## Checkpoint 3 — Send and receive messages

Run the Laravel app and Reverb as above. Run a queue worker in a third
terminal from the project root:

```sh
php artisan queue:work --tries=3
```

1. Subscribe to the private conversation channel using the signed authorization
   from checkpoint 2.
2. Send `POST /api/conversations/{conversation}/messages` with the bearer token
   and a JSON body such as `{"body":"Hello!"}`. The response is HTTP 201 with
   the saved message under `data`. Messages can be up to 2,000 characters.
3. Once the write commits, Laravel queues the `message.sent` event. The worker
   publishes it through Reverb to every subscribed member, including the sender.
   The event contains the same five fields as the HTTP response's `data`.
   Use the message ID to reconcile the sender's HTTP response and socket event.
4. Use `GET /api/conversations/{conversation}/messages` for history or to recover
   messages after reconnecting. Results are newest first, 30 per page. Follow
   `links.next` to fetch more.

The conversation policy checks membership for both message endpoints and
the private channel subscription.

## Checkpoint 4 — Vue chat screen

Install and build the web assets with Node.js 24 and npm:

```sh
npm ci
npm run build
```

Start Laravel, Reverb, and the queue worker as described above, then open
`http://127.0.0.1:8000`. Open a second tab or browser profile and register a
second account. Each session displays its own account ID. In the first session,
choose **New chat** and enter the second account's ID. In the other session,
open the chat when it appears in the conversation list. When both headers show
**Live**, send a message from either tab.

## Checkpoint 5 — Conversation discovery

An authenticated account can subscribe to its own `private-users.<account-id>`
channel through `POST /api/broadcasting/auth`. Creating a conversation queues a
`conversation.created` event with `{"conversation_id":123}` for every member's
account channel after the database commit. Reopening an existing direct chat
returns its existing ID and emits no creation event.

Vue listens on the account channel while signed in. It reloads the sidebar
when a chat is created and whenever the account channel resubscribes after
a disconnect. The open conversation stays selected.
