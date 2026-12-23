# Chat notices across hubs

Chatrooms don't federate. A room, its messages and its presence live only in
the owner's hub's `chat*` tables, and core offers no machine-readable way to
ask another hub whether a room has news: `/chatsvc` GET marks the caller
present, `/chat/<nick>` is HTML without timestamps, and core's API signature
login (`include/api_auth.php`) only accepts channels local to the hub.

So a bookmarked room on another hub can only get an unread dot if **both hubs
run spa-core**. `Handlers/ChatFed.php` is that side channel. Against a plain
Hubzilla hub nothing is sent that could succeed, and the room simply stays
dot-less.

## Flow

```
your hub                                   owner's hub
────────                                   ───────────
bookmark a remote room
  └ queueSubscribe → daemon ──signed POST /spa/chatfed/subscribe──▶ ACL check,
                                                                    pconfig spa_chat_subs
                                           someone posts
                                             └ chat_post hook → daemon
                         ◀──signed POST /spa/chatfed/notice──────── per subscriber
signer owns room? bookmarked?
  └ pconfig spa_chat_last
GET /spa/bookmarks/chat → last_other → dot
```

## Endpoints

| Route | Direction | Body | Answers |
|---|---|---|---|
| `POST /spa/chatfed/subscribe` | your hub → owner | `{ room_url }` | 200; 404 for a missing room *or* one the signer may not see (same answer, so it can't probe private rooms) |
| `POST /spa/chatfed/notice` | owner → your hub | `{ room_url, created, recipient, sender_name? }` | 200; 403 signer isn't the room's owner; 404 unknown recipient or room not bookmarked |

Both are server-to-server: no session, no CSRF. The only authentication is an
HTTP signature by a zot channel, `keyId = channel_url()`, as `Libzot::zot()`
signs; `HTTPSig::verify($body, '', 'zot6')` resolves it through hubloc/zotfinger
and must report both `header_valid` and `content_valid` (the Digest is signed).
The signed Date bounds replay to ±1 day, and replaying either call is harmless:
a subscribe is idempotent, and a notice only ever moves a time forward.

There is **no unsubscribe**. A notice for a room the recipient no longer has
bookmarked answers 404, and the owner's hub deletes that subscription. So do a
410, a hub that doesn't run spa-core (its 404 for an unknown route), and a
subscriber whose access to the room was revoked (re-checked before every send).

## Storage

One pconfig key per pair, never a JSON blob, so two concurrent writes can't
clobber each other:

| Hub | cat | k | v |
|---|---|---|---|
| owner | `spa_chat_subs` | `<cr_id>.<md5(xchan)>` | subscriber xchan hash |
| subscriber | `spa_chat_last` | `md5(canonical room url)` | newest notice time, UTC `Y-m-d H:i:s` |
| subscriber | `spa_chat_subscribed` | `md5(canonical room url)` | last subscribe attempt |
| subscriber | `spa_chat_push` | `md5(canonical room url)` | `1` = Web Push on notice (opt-in) |

`parseRoomUrl()` canonicalises a room URL (lower-case host, port kept, query
and trailing slash dropped), so a bookmark saved as `…/chat/bob/7?zid=me@hub`
still matches the owner's `…/chat/bob/7`.

"Seen" stays in the browser (`hz-chat-seen`, keyed by bookmark URL for remote
rooms). Remote rooms open on their own hub, so the SPA never sees their
messages: clicking the bookmark marks the room seen *now*.

## Bookmarking a room from another hub

A visitor can't bookmark on the room's hub; the bookmark belongs on theirs.
`POST /spa/chat/:nick/:room/messages` returns `bookmark_url` for a logged-in
observer who isn't local: core's `get_bookmark_link($observer)` (their hub's
`/rbmark?f=`, zot6 observers only) plus `url`, `title`, `ischat=1`, `private=1`
for an ACL'd room, and `remote_return` — the same parameters `Module\Chat`
builds for classic chat. `ChatWindow` shows it as the bookmark button for
visitors.

On a classic hub that link lands on core's `/rbmark` form. On an SPA hub the
shell serves every page, so the `rbmark` module (`src/modules/rbmark/`) routes
`/rbmark` to `RbmarkView`, which reads the same parameters, saves through
`POST /spa/bookmarks` (so `ischat` subscribes as below) and links back to
`remote_return`. It accepts any URL, like core's form, but only http(s) for
both `url` and `remote_return`, since the link is attacker-craftable. It's
its own module because `bookmarks` and `chat` are app-gated and the visitor's
channel may have neither app.

## Triggers

- **Subscribe**: `POST /spa/bookmarks` with `ischat`, and `POST /spa/bookmarks/item`
  for a chatroom link; plus `GET /spa/bookmarks/chat` re-queues any remote
  bookmark whose last attempt is older than 7 days. That last one is what
  covers bookmarks made through core's classic "Bookmark this room" (`/rbmark`),
  which spa-core never sees being created.
- **Notice**: the `chat_post` hook, fired by core's `/chatsvc` *and* by
  `Chat::sendMessage` (see `core-parity.md`). The hook only does one indexed
  pconfig lookup and, if the room has any subscriber, queues
  `['Addon', 'spa_chatfed', 'notice', <room>, <sender>]`.

All of this outbound HTTP runs in core's QueueWorker through the `daemon_addon` hook,
never in the sender's request. (The one exception is the remote-room proxy below,
which a user waits on.) The daemon skips the sender and anyone present
in the room, and throttles to one notice per room per subscriber per
**5 minutes** (`Zotlabs\Lib\Cache`, key `spa_chatfed:<room>:<xchan>`).

A visitor leaving the room ends their window (`ChatFed::clearThrottle()`, from `Chat` leave and
the live heartbeat's presence sync), so the next message after a visit notifies at once. Without
a visit in between nothing is lost: the first notice's dot is still lit (its time and push text
just lag by up to 5 minutes). A visit through a hub without spa-core's leave never clears it.

## Where requests go

Never to a URL straight from a request body or a user's bookmark:

- subscribe → `hubloc_url` of a zot6 hubloc whose `hubloc_host` is the room's
  host — only hubs we already federate with;
- notice → the subscriber's primary `hubloc_url`, for an xchan that has already
  proven itself with a valid signature.

The receiving side checks the signer *owns* the room: a hubloc row for the
signer with `hubloc_addr = <nick>@<host>` from the room URL. Without that, any
zot channel could light up dots for rooms it doesn't own.

## Remote rooms in your own hub

A bookmarked room on another SPA hub opens in a chat window **here**, like a
local one: no tab to its hub, your own UI, drafts and alerts.

```
browser ──POST /spa/chatfed/proxy (session, CSRF)──▶ your hub
                                                      └ signed as your channel
                                         POST /spa/chatfed/room ──▶ owner's hub
                                                                     signer = observer,
                                                                     Chat's own handler runs
browser ═══════ wss://<owner hub>/live?token=… (minted there, fetched via the proxy) ═══════▶ owner's sidecar
```

- **Owner's hub** (`ChatFed::room()`): verifies the signature and a `ts` within
  120s (a replayed `send` would post twice), checks the room is one the signer
  may chat in (404 otherwise, as subscribe), applies the site/channel block lists,
  sets the signer as the observer and hands the request to `Chat` with its argv —
  so every check Chat makes for an OWA visitor applies, the `chat_post` hook
  fires, presence is theirs. `Chat::$viaHub` skips CSRF; the signature stands in.
  `token` mints a live token for `room:<id>` and nothing else.
- **Your hub** (`ChatFed::proxy()`): local channel only, a room on another host
  only, the action whitelist, and the target is the host's zot hubloc, never the
  URL. Synchronous with a 10s timeout — a user is waiting, and it's one person's
  window, not a fan-out (notices stay queued). The answer is relayed with its
  status; anything that isn't spa-core's envelope (a classic hub) is a 502.
- **Live**: the browser opens a second WebSocket, to the owner's sidecar, with
  that token (`createLiveClient(remoteLiveMint(url), {closeWhenIdle})` in
  `chat/store.ts`). WebSockets aren't bound by CORS; the token is the
  authentication. Events, typing and the `{here}` presence signal then work as
  for a local room, against the owner's hub. Without a sidecar there, the window
  polls through the proxy every 3s. Under core's opt-in CSP the hub's policy
  must allow `wss:` in `connect-src`.
- **Client**: `remoteRoomOf(bm)` (`chat/bookmarks.ts`) turns a bookmark into the
  session target, named `<nick>@<host>`, which keeps its window, drafts and alert setting apart from a
  same-numbered local room. `chatApi(nick, id, remote)` picks the proxy. The
  Bookmarked Rooms and Chatrooms (`chat.rooms_list`, own pages only) widgets open it in a chat window (`openRemoteChat`); Messenger
  opens it in its pane at `/messenger/<you>/remote/<bookmark id>` — under your own
  Messenger, so the sidebar (your pins) stays, rather than a `/chat/<nick>@<host>`
  url whose sidebar would try to list the other hub's rooms. Seen
  state is the newest message's time on that hub (`markRemoteChatSeenAt`), the
  clock `last_other` uses. The bookmark button is hidden (the room is opened from
  its bookmark), and uploads are off in a *restricted* remote room: its ACL names
  the other hub's privacy groups, so a file stored here under it would be public.
- **Fallback**: if the first join or fetch fails (a classic hub, the room gone,
  access revoked, the hub down), the window says so and links to the room on its
  own hub, as bookmarks did before.

## Setup

The hooks (`chat_post`, `daemon_addon` → `hooks/chatfed.php`; `spa_webpush` →
`hooks/webpush.php`) are registered on theme enable by `SpaTheme::enable()`
(spa-core), which gives the route and every shared hook to one enabled
spa-core theme at a time. After an update the
owner re-registers them itself ([Hooks](hooks)).

## Check

`Handlers/ChatFed.test.php` runs the whole round trip over real HTTP on one hub,
with two local channels standing in for the two hubs: signature rejection,
subscribe + ACL, owner check, bookmark gate, monotonic time, future clamp, the
daemon's delivery, the throttle, the 404 that drops a subscription, and the push
opt-in plus the `spa_webpush` payload (captured with an in-process hook), and the
`room` route (signature, stale `ts`, action list, join/send/messages/token/leave as
the signer, a restricted room refused). The proxy itself needs a second hub: it
refuses a room on its own host, so one hub can't exercise it.

```
ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/ChatFed.test.php [owner] [subscriber]
```

A true two-hub test needs a second ddev hub.

## Web Push

Per room, off by default: the bell (`chat/PushToggle.tsx`) on a row of the
Bookmarked Rooms widget calls `POST /spa/bookmarks/chat-push { id, push }`; on a
room row (Chatrooms widget, Messenger's room list) `POST /spa/chat/:nick/:room/push
{ push }`. Both set pconfig `spa_chat_push` through `ChatFed::setPush()`. The
room's own alert bell (sound → push → silent, `ChatRoomPane`) is the same switch
for a local channel: its "push" state is this setting (read from the room list's
`push`, or a remote room's bookmark), and only sound/silent stay per browser
(`chat/notify.ts`); a visitor's bell stays per browser. Turning it
on first runs `subscribeToPush()` for this device — idempotent — so the preference
never exists without a push subscription behind it.

**Rooms on this hub** (bookmarked or not, your own included) use the notice
machinery without the notice: `setPush()` — only for a room the channel may chat
in — also adds a *push subscription* to the owner's `spa_chat_subs`, keyed
`<cr_id>.p.<md5(xchan)>`. The `chat_post` hook already queues the daemon job for
any subscriber, and `sendNotices()` handles a `.p.` key by pushing in-process
(no HTTP), under the same rules: not the sender, not anyone present in the room
(an open window alerts on its own, so there's no double alert), the room's access
re-checked, 5 minutes per room per person. The title is your bookmark's, else the
room's name; the link is the room, without a zid. Turning push off, unbookmarking
the room, losing access, or the `spa_chat_push` key going away all drop the
subscription. Room lists carry the viewer's state as `push` on each room
(`ChatFed::pushOn()`), and chat bookmarks as `push` for every room.

A notice that moves `spa_chat_last` forward, for a room with push on, calls
`ChatFed::push()`, which fires the **`spa_webpush`** hook with the same datarray
`enotify_store_end` carries (`uid`, `xname`, `msg`, `photo`, `link`, `hash`). The
theme's `webpush.php` answers both hooks with the same function. It's a hook
because spa-core can't name the theme's function; it's not `Enotify::submit()`
because that function's only generic type, `NOTIFY_SYSTEM`, always sends email too.

- **Title**: the recipient's own bookmark title, never a name the remote hub supplied.
- **Body**: "<sender> wrote in chat", with `sender_name` from the notice run
  through `escape_tags()`; "New chat messages" without it.
- **Link**: the room plus `?zid=<recipient address>`, built by hand. Core's
  `zid()` returns the URL unchanged when there's no session observer, and a
  notice request never has one (the test caught this).
- **Tag** `chat:<md5(url)>`: a new push replaces the room's previous one instead
  of stacking.

Pushes inherit the notice throttle, so at most one per room every 5 minutes.

## Not done yet

- **Seen state across devices**: still localStorage.
- **Remote rooms**: one socket per open remote room (not per hub); the proxy is
  untested against a real second hub.
- Stale `spa_chat_last` / `spa_chat_push` keys after an unbookmark are left behind (tiny, harmless).
