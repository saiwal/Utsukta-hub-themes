# Live protocol

The live layer is an **optional** Bun process beside PHP, `packages/spa-live/server.ts` (bundled with its Yjs libraries into `<theme>/spa-live/server.js` by the build), that
holds the hub's WebSockets so PHP-FPM never holds a connection open. A hub without it works as
before, by polling. Plan and phases: [To do](todo), "Live layer".

```
client                          PHP (/spa)                         sidecar (Bun)
  │ POST /spa/live/token {topics}  │                                    │
  │───────────────────────────────►│ permission check per topic         │
  │◄── {url, v, token, topics} ────│ HMAC-signed token                  │
  │ wss://<hub>/live?token=…       │                                    │
  │───────────────────────────────────────────────────────────────────►│ verify, subscribe
  │                                │ Live::publish(topic, type, ids) ──►│ POST /publish (signed)
  │◄═══════════════ {v, type, id, topic, data} ═════════════════════════│ fan-out
  │ GET /spa/… (fetch the change)  │                                    │
  │                                │◄── POST /spa/live/heartbeat (30s) ─│
```

## Rules

- **PHP is the only permission check.** The sidecar never reads the database and never holds
  content. Events carry ids; clients fetch the change through `/spa/*` as usual, so a leaked frame
  reveals nothing.
- **Advertised, never assumed.** `/spa/siteinfo` has `live: {url, v, features}` only while the
  admin switch (config `spa.live_enabled`) is on *and* a heartbeat arrived in the last 90s.
  `POST /spa/live/token` answers `data: null` otherwise. Either way a client keeps polling.
- **No cost without it.** `Live::publish()` returns before any network call unless the layer is
  available; when it is, the call is fire-and-forget with a 300ms ceiling.
- **At least once.** Clients drop repeats by `id`. Events lost while the sidecar restarts are
  not replayed: clients keep a slow safety poll while live.
- **Versioned.** Every frame and token carries `v` (now `1`). A client that doesn't know the
  `v` falls back to polling.

## Topics

| Topic | Who may join | Events (`type` → `data`) |
|---|---|---|
| `user:<channel_hash>` | that local channel only (never a remote visitor) | `dm` → `{mid, parent_mid}` (a DM copy stored, sent or received); `notify` → `{ntype}`; `item` (no data: someone else's post or comment landed in this channel's stream — `Live::onItemStored`, once per channel per request, needs the `notify` feature); `chat` → `{room}` (a message in a room this channel owns); `presence` → `{room}` (someone joined, left or went away in a room this channel owns: refetch the room list's `in_room`); `chat_remote` → `{room}` (a ChatFed notice for a bookmarked remote room, `room` = md5 of its URL, the `spa_chat_last` key) |
| `room:<cr_id>` | any observer Chat's own checks admit: `perm_is_allowed(owner, observer, 'chat')` and the room's ACL | `chat` → `{room}` (new message: fetch `after_id`); `presence` → `{room}` (someone joined, left or went away: refetch). Client signals: `{typing: true\|false}`; `{here: true\|false, away?}` is not fanned out — the sidecar keeps it for the heartbeat (below) |
| `doc:wiki:<nick>:<wiki resource_id>:<base64url page URL name>` | `view_wiki` plus the wiki's own read (`NativeWiki::get_permissions`); writers per its write | A co-editing room (below) |
| `cards:<nick>` | `view_pages` on the channel (visitors too); off with the `collab` feature | `cards` (no data): a card was created, edited, moved, reordered or deleted, or the boards changed — `Cards::post()` and card deletes in `Item.php`, via `Live::cardsChanged()` at shutdown. `KanbanBoard` refetches |
| `channel:<nick>` | `view_stream` on the channel (visitors too); off with the `stream` feature | `item` (no data): a **public** item (post, comment, reaction) landed on the channel's wall. Restricted items publish nothing here — their timing isn't broadcast to every reader of the wall; the safety poll finds them |
| `thread:<base64url thread-top mid>` | whoever can read the thread, as `Display.php`: their own copy, the wall copy behind `view_stream` + its item ACL, or any public copy; off with `stream` | `item` (no data): a comment or reaction joined the thread |
| `pub` | the public stream's own gates (`disable_discover_tab` off, not `observer_prohibited`); off with `stream` | `item` (no data): a public top-level post reached the sys channel |
| `doc:note:<base64url mid>` | the note's owner, signed in locally (notes are owner-only) | A co-editing room |
| `doc:article:<base64url mid>` | the article's owner and the editors it names (`ArticleCollab::canEdit`); everyone admitted writes, readers never join | A co-editing room (`ArticleComposer`) |
| `doc:file:<nick>:<base64url display path>` | an `.excalidraw` file: `view_storage` + the file's ACL; writers need `write_storage` (what core's DAV put checks) | A co-editing room (Excalidraw) |

Where they come from: `chat_post` / `item_stored` / `enotify_store_end` hooks (`hooks/live.php` →
`Live::on*`; Admin → Live's save registers them, no theme re-enable needed), `Chat.php`
join/leave, and `ChatFed.php` `notice()`. The stream topics come from `item_stored` too
(`Live::streamEvents`), once per topic per request, with an id hashed from topic + item mid, so
the copies one delivery stores for several local channels reach a client as one frame. `chat` is sent at request shutdown, because core fires
`chat_post` before it inserts the row.

Remote (OWA) visitors get tokens too: `Auth::requireLoggedInJson()`, not a local-only guard.
Checks: `Handlers/Live.php` `allowed()`; self-check `Handlers/Live.test.php`.

## Tokens

`<base64url(JSON claims)>.<hex HMAC-SHA256 of that base64url string>`, keyed with config
`spa.live_secret` (created on first use; Admin → Live can replace it). Claims:
`{v, sub: <observer xchan hash>, topics: [...], exp: <unix, now + 60>}`. A token only opens a
socket or adds topics to one; the socket outlives it. Made by `Live::token()`, read by the
sidecar's `readToken()`. Claim `w` lists the `doc:` topics the observer may also edit; the token
response carries the same list as `write`. `doc:` topics are refused when Admin → Live has the
`collab` feature off.

## Co-editing rooms

A `doc:` topic is a Yjs room in the sidecar: a **shared draft**, not storage. The hub stays the
source of truth — people still save through the normal endpoints (one revision per save), and
nothing is written back on its own.

- **Seeded by the sidecar, never a client**: on a room's first join the sidecar calls
  `POST <HUB_URL>/spa/live/seed {ts, topic}` (signed like the heartbeat) → `{text}`, the doc's
  source exactly as its editor loads it (`Handlers/Live::docSource()`, which shares
  `Wiki::pageSource()` with the page GET). Two first joiners seeding it themselves would merge into
  two copies. A doc the hub doesn't know → `error` frame with the `topic`.
- On join the sidecar sends `{type:"doc", topic, data:{gen, write}}`, then a sync step 1 and the
  room's awareness. `gen` is a fresh id per room: a client holding a copy from an older room
  (sidecar restart, or everyone gone past the grace) drops it rather than merging it in twice.
- Binary frames carry the standard y-protocols messages (y-websocket's numbering: 0 sync, 1
  awareness, 3 query awareness), each prefixed with its topic: `[uint16 topic length][topic][message]`.
  Updates from a member without write access are dropped (they may still sync step 1 and send
  awareness).
- A room outlives its last member by 10 minutes (`ROOM_GRACE_MS`): a reload or a short drop keeps
  the draft. After that, or a sidecar restart, the next joiner gets the saved version.
- Awareness (who's here) is client-supplied, so a member could show another name to the others in
  the same doc; it grants nothing.

## Frames

Server → client, every frame: `{"v":1,"type":…,"id":…}` plus:

| `type` | Extra fields | Meaning |
|---|---|---|
| `hello` | `topics` | Socket open; joined these |
| `doc` | `topic`, `data: {gen, write}` | Admitted to a co-editing room (binary frames follow) |
| `subscribed` | `topics` | A `sub` succeeded |
| `error` | `message` (or `topic` + `data.message`) | `bad token`, `not subscribed`, `signal too large`, `unknown frame`, `bad json`; per doc: `document unavailable`, `bad document message` |
| `signal` | `topic`, `from`, `data` | Another member's ephemeral signal; `from` is their token's `sub`, never their claim |
| anything else | `topic`, `data` | An event PHP published (`chat`, `notify`, …) |

Client → server:

| Frame | Effect |
|---|---|
| `{"type":"sub","token":…}` | Join the token's topics; its `sub` must match the socket's |
| `{"type":"unsub","topic":…}` | Leave a topic |
| `{"type":"signal","topic":…,"data":…}` | To the topic's other members; joined topics only, data ≤ 4 KB, 20/s |
| binary `[topic][y-protocols message]` | A joined room's sync/awareness (inbound frames ≤ 1 MB) |

## Sidecar ↔ hub

- **Publish**: PHP → `POST <spa.live_internal>/publish` (default `http://127.0.0.1:7789`), body
  `{ts, topic, type, id, data}`, header `X-Live-Sig: <hex HMAC of the body>`. Refused when the
  signature is wrong or `ts` is more than 60s off. Only the web server's `/live` rule is public;
  `/publish` stays internal.
- **Chat presence**: an open room window sends `{here: true, away}` on its `room:` topic (`away` =
  tab hidden; re-sent on every rejoin, `lib/live.ts` `liveSticky`). The heartbeat carries
  `rooms: {<cr_id>: {<observer>: "online"|"away"}}` (online if any of their sockets is), and
  `Handlers/Live::syncPresence()` diffs it against the last beat (config `spa.live_here`): an
  observer gone from a room loses its `chatpresence` rows (and its ChatFed throttle), one still
  there gets `cp_last`/`cp_status` set (row re-added if missing), and a changed room gets a
  `presence` event. Only observers who sent `here` are touched, so classic `/chatsvc` users and
  pollers keep core's 3-minute expiry. A closed tab leaves within one beat (≤30s); the first beat
  after a sidecar start omits `rooms`, so a restart doesn't empty every room before clients rejoin.
- **Heartbeat**: sidecar → `POST <HUB_URL>/spa/live/heartbeat`, body `{ts, conns, subs, rooms?}`
  (`subs`: open sockets per observer hash), same signature. Stores `spa.live_seen` /
  `spa.live_conns`, even while the switch is off, so Admin → Live can show the sidecar running
  before it's turned on, and `spa.live_hubs` (observers and sockets per home hub, from
  `xchan_url`) for its "Connected hubs" list. The reply's `drop` names the observers core's
  site/channel blocklists (`check_siteallowed`/`check_channelallowed`) now refuse; the sidecar
  closes their sockets (code 4003). `POST /spa/live/token` refuses them too (403), since a
  session can outlive the block. So a block takes effect within one heartbeat (≤30s).
- **Seed**: sidecar → `POST <HUB_URL>/spa/live/seed`, see Co-editing rooms.
- A slow client is dropped at 1 MB of backpressure; an idle socket closes after 120s without a
  pong (Bun pings).

## Clients

- Web users (Phase 2): the chat room session (`chat/store.ts`: events poll at once, the 3s poll
  drops to 60s, typing via `ChatComposer`'s `onTyping`), the chat nav badge (`chat/unread.ts`),
  Messenger's thread and list (`DmPane`, `MessengerView`: poll 60s / 120s while live), HQ's
  message list (also the inbox's: reloads 1.5s after a `dm`/`item`/`notify`, its 30s poll a
  5-minute safety net while live), HQ's filter/saved-search cards (refetch 1.5s after an
  `item`), the inbox's folder counts (`dm`/`item`), and the notifications panel while core's SSE isn't pushing: `notify`/`dm` fetch
  the counts at once, `item` after a 2s debounce (a delivery burst is one fetch), and its interval
  poll becomes a 5-minute safety net while the socket is open. The `/notifications` page refetches
  on `notify`.
- Web: `@utsukta/spa-core/lib/live`. `liveSubscribe(topic, handler)` opens the tab's one socket
  on first use and returns the unsubscribe; `liveOpen()` is a signal (poll slower while true);
  `liveJoined(topic)` is true once the sidecar is sending that topic (false for one the token
  refused), `liveJoinedUser()` the same for the viewer's `user:` topic; `liveSignal(topic, data)` sends a signal; `liveSubscribeUser(handler)` is the viewer's own `user:` topic (a no-op for visitors). On `null` from the token endpoint it asks again after
  5 minutes; a dropped socket reconnects with backoff up to 60s.
- Web streams: `src/shared/stream/store/livePoll.ts` — check now on an `item` (debounced 1.5s,
  deferred to when a hidden tab is shown), poll every 5 minutes while its topic is joined
  (`liveJoined`), else on the user's update interval — so a stream with no topic, or one the
  token refused, never slows down. The network stream (`user:` `item`), channel, articles and
  cards streams (`channel:<nick>`, `createStreamStore`'s `liveTopic`), the public stream's "new posts" pill (`pub`) and a post
  page's "new comments" (`thread:`) use it. A hub that saved its feature list before `stream`
  existed has it off until Admin → Live turns it on.
- Web co-editing (Phase 4): `lib/coedit.ts` `useCoEdit(() => topic)` subscribes to the doc
  topic and loads `lib/collab.ts` (Yjs, a lazy chunk) only once a `doc` frame admits it — a hub
  without the live layer or co-editing never downloads Yjs. `RichEditor`'s `collab` prop binds it:
  the visual (WYSIWYG) view only while the shared text survives `roundTripsCleanly` (otherwise its
  whole-document rewrite would normalise the others' text; then source only, no "rewrite anyway"),
  visual typing echoed into the shared text at once rather than debounced, a remote change
  re-rendering the surface with the selection mapped through the rendered text's diff, others'
  changes carried through the caret, every body change (typing, toolbar, inserted attachments)
  spliced into the shared text, undo via `Y.UndoManager` over our own edits only, and a status
  line naming the others. Used by `WikiComposer` (a saved page) and `NoteComposer` (a saved note).
- Web, drawings: Tools → Excalidraw opened on a cloud scene (`?scene=<nick>/<path>`, linked from
  Cloud's preview as "Edit drawing") loads the saved file, then joins `doc:file:…` through
  `useLiveDoc` and `excalidraw/scene-collab.ts`: Y.Map `elements` (id → element, merged by
  Excalidraw's `reconcileElements`, so the newest version wins and deletions are tombstones) and
  Y.Map `files` (id → `{mimeType, path}`): a pasted image is uploaded beside the scene and the
  others fetch it from the cloud, so the room never holds image data. The first writer in an
  empty room fills it from the canvas; the room's text seed is unused for scenes. Save writes the
  file back; readers get a view-only canvas.
- Web, rooms on another hub: a chat window for a remote room runs its own client
  (`createLiveClient`) against *that* hub's sidecar, with a token the owner's hub mints for the
  signer and this hub's ChatFed proxy relays (`chat-federation.md`, "Remote rooms in your own hub").
- TUI (`hz-rust-tui`): `solidified-sync/src/live.rs`, one socket per account in the daemon. It
  wakes the existing polls and pulls (notifications, DM stream, the open chat room) and carries
  typing signals; without a live layer it polls as before. Its ARCHITECTURE §6 has the detail.

## Running it

- **ddev**: `.ddev/web-build/Dockerfile` adds bun, `web_extra_daemons` runs
  `.ddev/live-sidecar.sh` (reads the secret from the hub, runs the theme's deployed copy), and
  `nginx_full/nginx-site.conf` has `location = /live`. After `npm run build`, switch it on in
  Admin → Live.
- **A server**: Admin → Live shows a filled-in systemd unit and the nginx/Apache rule. The build
  deploys the bundle to `<theme>/spa-live/server.js` (`bun spa-live/server.js`); env `LIVE_SECRET`, `HUB_URL`, `LIVE_HOST`
  (127.0.0.1), `LIVE_PORT` (7789).
- **Docker** (`hubzilla-docker`): runs in the app container — `hz-live` (`live-sidecar.sh`) started
  by `startup.sh`, `ProxyPass /live` in its Apache vhost; switch it on in Admin → Live. The front
  proxy must forward websocket upgrades. No arm/v7 (no Bun build).

## Checks

- `bun test packages/spa-live` (or `npx bun@1 test` without bun installed): tokens, publish,
  signals, refusals, against a real server on a free port.
- `npm run test:php -- Live`: token format, topic permissions (local, remote, ACL room), doc
  access and seeds (note owner only; wiki read/write), the `w` claim, and that publish costs
  nothing while off.
- The bun test also runs co-editing rooms: seeded once, two writers converge, read-only edits
  dropped, awareness, the grace, an unknown doc refused.
- `node --experimental-strip-types packages/spa-core/src/lib/collab-text.test.ts`: the textarea
  splice and the caret carried through a remote change.
