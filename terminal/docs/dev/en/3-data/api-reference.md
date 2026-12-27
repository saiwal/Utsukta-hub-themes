# Solidified SPA — PHP API Reference

Source: `packages/spa-core/php/Api/` in [saiwal/Hubzilla-Solidified-Source](https://github.com/saiwal/Hubzilla-Solidified-Source)
Namespace: `Utsukta\SpaCore\Api`. All routes are dispatched by `Router.php` from `/spa/<resource>[/...]`, where `<resource>` selects a handler class and the handler's `get()` / `post()` / `delete()` method runs based on HTTP verb. Unknown resource → `404`; unsupported verb on a known resource → `405`.

> The URL prefix is `/spa/`, not `/api/` — deliberately, so the theme's route registration doesn't shadow Hubzilla's classic `/api/z/1.0/` surface.

## Response Envelope (global, from `Response.php`)

| Kind | Shape |
|---|---|
| Success | `{ "data": <payload> }` — `data` is whatever the handler passes to `Response::send()` |
| Success + meta | `{ "data": <payload>, "meta": {...} }` |
| Paginated | `{ "data": [...], "meta": { offset, limit, count, root_count, has_more, nouveau } }` (via `Response::paginate()`) |
| Error | `{ "error": { "status": <code>, "message": "<text>" } }` (via `Response::error()`) |

All mutation endpoints (POST/DELETE) require CSRF protection (see `csrf` endpoint). Most endpoints require an authenticated local channel unless noted "public."

---

## Endpoints by Handler

| Resource (`/spa/…`) | Method & Path | Description | Response `data` |
|---|---|---|---|
| **csrf** | `GET /csrf` | Issue a CSRF token for subsequent mutations | `{ token }` |
| **login** | `GET /login` | Issue login form token | `{ token }` |
| | `POST /login` | Authenticate with email/password (rate-limited, CSRF-checked) | `{ nick }` |
| **logout** | `POST /logout` | End session. A delegate gets the session back that they came with (`returned: true`) | `{ success, returned }` |
| **rmagic** | `POST /rmagic` `{ address, dest? }` | Resolve remote channel's home hub, return OWA magic-auth URL | `{ url }` |
| **register** | `GET /register` | Registration policy / closed status | `{ policy, closed }` or full form data |
| | `POST /register` | Create a new account (rate-limited, CSRF-checked) | `{ next: 'check_email'|'pending_approval', regate_url? }` |
| **regate** | `GET /regate/:token` | Fetch email-verification record for a pending registration | verification details |
| | `POST /regate/:token` | Submit verification code, activate/queue account | `{ next: 'pending_approval' }` or account result |
| **password-reset** | `GET /password-reset[/:token]` | Get reset form token, or validate a reset token | `{ token }` / `{ valid }` |
| | `POST /password-reset[/:token]` | Request reset email, or submit new password (rate-limited) | `{ sent }` / `{ success }` |
| **new-channel** | `GET /new-channel[/autofill\|checkaddr]` | First-channel setup helpers: role autofill, nickname availability | role fields, `themes` (`[{id, name, description, screenshot, spa, fixed[], schemas[]}]` — `fixed` = the theme's `php/fixed_settings.php`, `schemas` = a classic theme's schemes), `default_theme`, `widget_shell` / `{ suggestion }` |
| | `POST /new-channel` | Create the account's first channel; optional `theme` (an allowed theme) + `schema` (one of its `schemas`) → `channel_theme`, `color_scheme`, `font_size`, `corner_radius`, `widget_shell` | new channel info |
| **manage** | `GET /manage` | List channels available to the current account | list of channels |
| | `POST /manage` `{ action }` | Switch active channel / set default channel | `{ ...channel }` / `{ default_channel_id }` |
| **nav** | `GET /nav` | Global nav: menu items, `installed_apps`, identity summary (`viewer`, and `subject` for a visited channel; both carry `created`, the channel's creation date or null), and `front_page`: the path of the visited channel's front page, `""` for its owner or when none is set (or the visitor may not see it) | nav/app config |
| **userconfig** | `GET /userconfig` | Viewer identity, pconfig, pinned/featured/system app lists (safe for anon) | config object |
| **pconfig** | `GET /pconfig` | Per-channel client-side config (with derived defaults). A remote (OWA) visitor gets `is_remote: true` and `observer_hash`, their own xchan hash | config object |
| **siteinfo** | `GET /siteinfo` | Public site stats & metadata. `live` is `{url, v, features}` while the live sidecar runs and is switched on, else `null` | site info object |
| **live** | `POST /live/token` `{ topics: string[] }` | Any logged-in observer (remote visitors too): a signed token for the topics it may join (`user:<own hash>` local only, `room:<id>` as Chat's checks, `cards:<nick>` as `view_pages`, `doc:wiki:…`/`doc:note:…`/`doc:article:…`/`doc:file:…` co-editing rooms as their editors' checks). `data: null` when the hub has no live layer. See `live-protocol.md` | `{ url, v, token, topics, write, features }` \| `null` |
| | `POST /live/heartbeat` | The sidecar checks in every 30s; HMAC-signed body (`X-Live-Sig`), no session | `{ ok, enabled }` |
| | `POST /live/seed` `{ ts, topic }` | The sidecar opens a co-editing room: the doc's source as its editor loads it. Signed like the heartbeat, no session | `{ text }` / 404 |
| **manifest** | `GET /manifest` | PWA web app manifest | manifest JSON |
| **sw** | `GET /sw` | Service worker script/config | SW payload |
| **help** | `GET /help[/:page]` | Rendered docs page from `src/docs/` | help content |
| **search** | `GET /search?q=<url>` | Resolve a public post URL to a local `uuid` (Zot/ActivityPub lookup) | `{ uuid }` |
| **pubsites** | `GET /pubsites` | Directory of public Hubzilla hubs | `{ sites }` |
| **weather** | `GET /weather?place=&unit=` | Geocode + current conditions (proxied via Open-Meteo) | weather data |
| **rss-feed** | `GET /rss-feed?url=&limit=` | Server-side fetch/parse of an RSS/Atom feed (SSRF-guarded) | feed items |
| **announcements** | `GET /announcements` | Latest site-wide announcements (public) | list of announcements |
| | `POST /announcements` `{ action:'create'\|'delete', ... }` | Admin: create/delete announcement | updated list/status |
| **channel** | `GET /channel[/:nick]` | Channel wall: posts, categories, tags for a nick. `meta.can_post_wall`; for a visitor holding `post_wall`, `meta.wall_compose` (`uid` = the `profile_uid` to post with, `name`, `is_group`, `allow_location`, `write_storage`, `features`) | `{ ...posts/meta }` |
| **profile** | `GET /profile/:nick[/connections\|posts][?preview=<id>]` | Public profile fields (the observer's assigned profile, or with `preview` the owner's own profile `<id>`, as core's `/profile/<id>/view`), or profile's connections/post list | profile / `{ connections, total, hidden }` |
| | `GET /profile/:nick/activity` | Per-day counts of top-level wall posts for the last 371 days, filtered by `item_permissions_sql`; DMs and the Add/Remove conversation-container rows are not counted; `first` = the oldest wall post the observer may see (UTC datetime, `null` if none) — the channel's age for the Bonsai widget | `{ days, since, counts, first }` |
| **profiles** | `GET /profiles[/:id[/contacts]]` | List/get multi-profiles for own channel, or contacts assigned to one | profile(s) |
| | `POST /profiles/new\|/:id\|/:id/delete\|/:id/contacts` | Create, update (partial: unsent fields are kept; includes location `address`/`locality`/`region`/`postal_code`/`country_name`, `partner`, `howlong` YYYY-MM-DD), delete (empty body), assign contacts. An update rebuilds the vCard, linkifies tags, fires `profile_post`, and on the default profile posts `profile_activity` if `post_profilechange` is on | `{ status, id }` |
| **xchan** | `GET /xchan?hash=` | Look up a federated actor (xchan) by hash/address | xchan record |
| | `GET /xchan?groups=<addr,addr>` | Which of these mention addresses (`xchan_addr` or `xchan_url`, up to 50) are groups. Local channels only | `string[]`, as sent |
| **connections** | `GET /connections[?address=][/permcats]` | List connections (`order=name\|name_desc\|connected\|connected_desc\|recent\|unseen`; `unseen=1` adds per-connection unread counts, `order=unseen` sorts most-unread first), exact lookup by address, or permission-role catalog | connections / permcats |
| | `POST /connections/:id/:action` | Approve/ignore/archive/etc. a connection | updated connection |
| | `DELETE /connections/:id` | Remove a connection | `{ status }` |
| **directory** | `GET /directory` | Federated people/hub directory search (delegates to core `/dirsearch`) | directory results |
| **blocklist** | `GET /blocklist` | Local channel's personal block list | list |
| | `POST /blocklist` `{ action:'block'\|'unblock'\|'siteblock', author }` | Block/unblock a channel (site-block is admin-only) | `{ status }` |
| **privacy-groups** | `GET /privacy-groups[/:id[/members]]` | List groups, one group + members, or non-members for the picker | group(s) |
| | `POST /privacy-groups[/:id]` | Create/rename a group, add/remove members | group object |
| | `DELETE /privacy-groups/:id` | Delete a group | `{ status }` |
| **network** | `GET /network` | Authenticated user's federated home feed (paginated) | items (paginated) |
| **pubstream** | `GET /pubstream` | Public stream of federated posts for this hub. `?order=` as on `/network` (no `unthreaded`; default = hub's `pubstream_ordering`), `?dbegin=`, `?tag=`, `?net=`, `?page=` | items |
| **hq-messages** | `GET /hq-messages` | HQ dashboard feed: all/direct/starred/notifications/folder, with search | message cards |
| **display** | `GET /display/:item_hash` | Permalink: single post + full thread | `{ ...post, thread }` |
| **item** | `GET /item/:mid[/comments[/:count]\|likes\|dislikes\|repeats]` | Item + thread root; comments (all or last N); reaction lists | item/comments/actor lists |
| | `POST /item[/:mid[/like\|dislike\|repeat\|star\|pin\|comment\|delete\|edit\|follow\|unfollow]]` | Create post/comment, or toggle a reaction/action on an item | `{ post, comments }` / `{ success }` |
| | `POST /item` `{ …, profile_uid }` | Wall-to-wall post. Open to remote and guest-token (atoken) visitors too, who must send `profile_uid`; core checks `post_wall`. `local_only`/`group_only` apply to local posters only | `{ post, comments }` |
| | `POST /item/:mid/delete` | Delete. Open to remote (OWA) visitors for items they authored or own, like core's `item/drop`; editing stays local-only, as in core | `{ success }` |
| | `POST /item/:mid/accept\|reject\|tentativeaccept` | Exclusive RSVP toggle. Open to remote (OWA) visitors, like core's Like module; only a local user's accept also adds the event to their calendar | `{ success, state, …counts }` |
| | `POST /item` `{ …, scope: "public", group_only: 1 }` | Public post pushed only to the groups it @-mentions, not to all followers ([Group-only delivery](group-only-delivery)) | `{ post, comments }` |
| **item-source** | `GET /item-source/:iid` | Raw ActivityPub source object for a post/comment | AP object |
| **drafts** | `GET /drafts[?type=]` | List saved drafts (post/article) | list of drafts |
| | `POST /drafts[/:mid[/delete]]` | Create, update, or delete a draft | draft object / `{ status }` |
| **scheduled** | `GET /scheduled` | List delayed-publish posts | list |
| | `POST /scheduled/publish\|delete` `{ uuid }` | Publish a scheduled post now (dated now), or cancel it | `{ published }` / `{ deleted }` |
| **saved-searches** | `GET /saved-searches` | List saved search filters | list |
| | `POST /saved-searches` | Create a saved search | new record |
| | `DELETE /saved-searches/:tid` | Delete a saved search | `{ status }` |
| **chatfed** | `POST /chatfed/subscribe` `{ room_url }` | Hub-to-hub, HTTP-signed, no session: subscribe the signer to a room on this hub | `{ success }` / 404 |
| | `POST /chatfed/notice` `{ room_url, created, recipient }` | Hub-to-hub, signed by the room's owner: a bookmarked room has new messages (see `chat-federation.md`) | `{ success }` / 403 / 404 |
| | `POST /chatfed/room` `{ room_url, action, ts, …}` | Hub-to-hub, signed by the visitor's channel: `action` `messages`/`send`/`join`/`leave` runs Chat's own handler as the signer (the rest of the body is Chat's params); `token` mints a live token for `room:<id>` (null without a sidecar). `ts` within 120s | Chat's answer / `{url, v, token, topics}` / 401 / 403 / 404 |
| | `POST /chatfed/proxy` `{ room_url, action, after_id?, before_id?, limit?, presence?, body?, mimetype? }` | Browser → own hub (session + CSRF): the signed `room` call, as you, to the room's zot hub; relays its answer (`bookmark_url` nulled; a token only with a `ws(s)` url). 502 when that hub has no SPA chat | as `room` |
| **bookmarks** | `GET /bookmarks[/chat]` | All bookmark menus + items, or chatroom bookmarks only (each with `visit_url` — `zid()`-wrapped for zot links, what the widget opens for a room on another hub — and, for a room on another hub, `last_other` from chat notices) | bookmarks |
| | `POST /bookmarks` `{ url, title, ischat? }` | Add a bookmark | new bookmark |
| | `POST /bookmarks/chat-push` `{ id, push }` | Web Push on/off for a chat bookmark on another hub (`push` is also on each `GET /bookmarks/chat` row) | `{ success }` |
| | `POST /bookmarks/item` `{ item, urls?, menu_id?, menu_name? }` | Save links out of a post; a `/chat/<nick>/<id>` link is stored as a chatroom bookmark (`MENU_ITEM_CHATROOM`), so a saved invite lands in Bookmarked Rooms | `{ count }` |
| | `DELETE /bookmarks/:id` | Remove a bookmark item | `{ status }` |
| **delivery** | `GET /delivery` | The channel's recent outgoing deliveries (dreport, ~10 days): counts and the 10 worst failing sites with each one's last result | `{ ok, pending, failed, total, oldest, sites[] }` |
| | `GET /delivery?site=<host>` | Every failed delivery to that site, newest first (zot `dreport_site` is a host, AP an inbox URL — matched by host) | `{ site, failures: [{ name, recip, result, time, mid }] }` |
| **notes** | `GET /notes?start=&limit=&order=created\|edited&starred=1&cat=&tag=&search=&dbegin=&dend=&note=<uuid>` | List personal notes (newest created first unless `order=edited`); each carries `starred`, toggled by `POST /item/:mid/star` | list |
| | `POST /notes` `{ body, mimetype? }` | Create a note directly (bypasses `/item`) | note object |
| **notify** | `GET /notify/:id` | Look up + mark seen one `notify` row; return redirect target | `{ url, ... }` |
| **notifications** | `GET /notifications` | Full "System Notifications" list (up to 50, unseen-first) | list |
| | `POST /notifications/markread` `{keys}` | Mark whole buckets read (`network`, `home`, `dm`, `all_events`, `notify`, `pubs`, `forum_<abook_id>`) | `{ ok }` |
| | `POST /notifications/seen` `{ids}` | Mark items read by uuid or `b64.` mid (max 500) — core's `/sse_bs?sse_rmids=` marking, without its notification counts | `{ ok }` |
| **links** | `GET /links/usage?hash=` or `POST /links/usage` `{hashes[]}` | Where your own files are used (folders count their contents; logged-in channel only). The other `/links/*` routes: `links-and-search.md` | `{ total, files: [{hash, name, count}], items: [{id, type, title, url, draft, edited}] }` |
| **links** | `POST /links/audience` `{body, audience}` | Which of your own restricted embeds and photos in `body` reach people the original doesn't. `audience` = `{item: uuid}` or `{scope: public\|connections\|me\|custom, allow_cid[], allow_gid[], deny_cid[], deny_gid[]}`; unsure counts as wider | `{ embeds: [{id, title, url, audience: {scope, names[]}, wider}], photos }` |
| **find** | `GET /find?mine=1` | Owner only: just what you wrote, newest first without a term. Items add `iid`, `private`, `embeddable`, `has_summary` (the Insert picker; `links-and-search.md`) | `{ results }` |
| **topics** | `GET /topics/:nick` | Hashtags and categories in use, merged by name; 404 while the owner's Graph is off | `{ topics: [{name, count, updated}] }` |
| **topics** | `GET /topics/:nick?name=&type=&pages=` | One topic. Without `type`, up to 6 items of each kind; with it, that kind's first `pages` × 24 | `{ name, count, updated, counts, items: {type: [{type, id, title, titled, summary, image, url, created, private, event?}]}, has_more, related, intro }` |
| **topics** | `POST /topics/:nick` `{name, intro}` | Owner: the webpage (iid, 0 = none) shown on top | `{ intro }` |
| **contentlist** | `GET /contentlist/:nick?types=&topic=&order=&limit=` | Own content of several types (comma list) sorted together; `order` new, old, title or, for events alone, upcoming; `limit` ≤ 20. Doesn't need Graph | `{ items: [as topics], more: url\|null }` |
| **contentlist** | `GET /contentlist/:nick?names=1` | Hashtags and categories in use | `{ names: [] }` |
| **feed** | `GET /feed/:nick?topic=` | RSS of a topic's public items | XML |
| **item** | `GET /item/:id/sharepreview?as=summary\|excerpt` | The block an embed token expands to; no `as` = the whole body | as without `as` |
| **stream-widgets** | `GET /stream-widgets[/tags\|pubtags\|categories\|popular]` | Sidebar widget data for the current stream view (`type=articles\|cards\|notes\|webpages`, else posts; `pubtags`: public-stream hashtags, last 30 days, cached 15 min) | widget data |
| **widget-layout** | `POST /widget-layout` `{ layout }` | Save (or `null` to clear) the owner's custom widget arrangement | `{ status }` |
| **keymap** | `POST /keymap` `{ keymap }` | Save (or `null` to clear) the user's keyboard-shortcut overrides: `{version: 1, enabled, keys: {<action>: <key>}}`, only what differs from `keymap.json`, `""` = action off. Keys in the map's v2 notation (`G` = shift+g, `g n` two keys); the TUI applies them too. Stored in pconfig `spa/keymap`, returned by `GET /pconfig` | `{ status }` |
| **widget-templates** | `GET /widget-templates` | Owner's saved widget-layout templates | list |
| | `POST /widget-templates` | Create/rename/delete a template or replace its widget list | template object |
| **push-subscription** | `GET /push-subscription` | VAPID public key (generated once, site-wide) | `{ publicKey }` |
| | `POST /push-subscription` `{ subscription }` | Store/update a browser push subscription | `{ status }` |
| | `DELETE /push-subscription` `{ endpoint }` | Remove a push subscription | `{ status }` |
| **articles** | `GET /articles/:nick[/:uuid]` | List articles, or one article + comment thread | `{ articles }` / `{ article, comments }` |
| | `POST /articles/:nick[/:uuid]` | Create or update an article. Owner: `editors: string[]` names co-editors, `editor_groups: string[]` privacy groups whose members all may edit (each absent = keep). An editor (remote visitors too) sends only `{ post_id, title, summary, body }`. See `4-features/article-coauthoring.md` | `{ uuid, iid }` |
| | `POST /articles/:nick` (no `post_id`, not the owner) | Contributor with `write_articles`: submit `{ title, summary, body, mimetype }`, held for the owner's approval in the Moderate queue. List meta carries `can_create`; articles carry `pending` and, when the author isn't the owner, `owner` | `201 { uuid, iid, pending }` |
| | `POST /articles/:nick/review` `{ uuid, action, text?, anchor?, quote?, nth? }` | Author or reviewer (owner + the `spa/article_reviewers` group) acts on a held article: `comment` (`quote`+`nth` = new thread on those words, marked in the body; `anchor` = reply), `resolve`, `changes` (takes `quote`+`nth` / `anchor` too), `resubmit` (author, after `changes`, or to send a declined article back in), `approve` (the owner only; strips the markers), `decline` (the owner only). 409 when the words aren't in the text verbatim. Each event is also a comment on the channel's private "Review: <title>" post (the review thread), mentioning whom it concerns. Single `GET` carries `review` for them (its log includes answers written in that thread, `thread: true`). See `4-features/article-coauthoring.md` "Review" | `{ state, anchor }` |
| | `POST /articles/:nick/restore` `{ uuid, at }` | Owner or editor: save a past revision as the newest | `{ uuid, iid }` |
| | `GET /articles/:nick/history/:uuid` | Owner or editor: the revisions, newest first | `{ revisions }` |
| **cards** | `POST /cards/:nick[/deck-move]` (not the owner) | Contributor with `write_cards` (remote visitors too): create a card (published at once, channel's default audience; slug/ACL/attachments ignored), edit or `deck-move` their own. List meta carries `can_create`, cards carry `can_edit`. See `4-features/cards-kanban.md` "Contributors" | `201 { uuid, iid }` / `{ uuid, iid }` |
| **photos** | `GET /photos/:nick[/summary\|album\|image][/:id][/acl]` | Album list, album contents, or single photo (+ ACL for owner) | photos/albums |
| | `POST /photos/:nick/image/:id[/rename\|title\|description]` | Upload a photo, or rename/edit metadata of an existing one | updated photo |
| | `DELETE /photos/:nick/...` | Delete a photo or album | `{ status }` |
| **avatar** | `POST /avatar` `{ type: 'avatar'\|'cover' }` (multipart) | Upload + resize a new avatar or cover photo | `{ url(s) }` |
| **site-logo** | `POST /site-logo` (multipart, admin) | Upload a new site logo (multi-scale) | `{ url(s) }` |
| **files** | `GET /files/:nick[/folder/:hash\|meta/:hash\|quota\|download/:hash]` | Cloud file browser: list root/folder, file metadata+ACL, storage quota, download (file or zip). Each entry carries `can_delete` — core's WebDAV rule: the owner deletes anything, another `write_storage` holder only non-folders they created | file/folder listing |
| | `POST /files/:nick/...` | Upload a file, create a folder, move/rename, set ACL | updated entry |
| | `POST /files/:nick/delete` `{ hash }` | Delete a file or folder (recursive) by core's WebDAV rule, which `/cloud` itself can't apply to non-owners (its `FileData()` never reads `creator`): owner anything, other `write_storage` holders only their own files. 403 otherwise | `{ deleted }` |
| | `POST /files/:nick/claim` `{ folder, names[] }` | After a visitor's WebDAV upload/mkdir into `folder` (hash, `""` = root): adds the caller to the ACL of the named items *they created*, which otherwise inherit the parent's or the channel's default ACL and can hide from their own uploader. No-op for the owner | `{ claimed }` |
| **folders** | `GET /folders` | Flat folder tree for pickers (e.g. attachment/file dialogs) | folder tree |
| **webpages** | `GET /webpages/:nick[?pagelink=\|mid=]` | List an owner's webpages (rows carry `categories` and `is_front`), or render one public page (`categories`, `comments`; by `pagelink` with comments on also `discussion: {item, comments}` in the canonical item shape) | page list / rendered page |
| | `POST /webpages/:nick` | `action`: `create`/`update`/`delete`, or `front_page` with `iid` (0 clears; owner only; stored as the page's uuid in pconfig `spa/front_page`). Create/update take `category` ("a, b") and `comments` (bool, default off); an update that omits them keeps them | page object |
| **menus** | `GET /menus[/:id[/:sub]]` | Own menus, one menu's raw items, or a rendered menu tree | menu(s) |
| | `POST /menus` | Create/update/delete a menu or its items | `{ status }` |
| **wiki** | `GET /wiki/:nick[/:wikiName[/:pageName]]` | List wikis, list a wiki's pages, or fetch a page (rendered + raw) | wiki/page data |
| | `POST /wiki/:nick[/:wikiName/:pageName]` | Create a wiki, or upsert a page | `{ status }` / page object |
| | `DELETE /wiki/:nick/:wikiName/:pageName` | Delete a page | `{ status }` |
| **cal** | `GET /cal/calendars` | List CalDAV calendars + channel calendar | calendar list |
| | `GET /cal/:nick?start=&end=` | Channel event feed for a date range (default: next 60 days) | event list |
| | `POST /cal/:nick/:action/:id` (`toggle`/`edit`/`delete`/`share`/`unshare`) | Manage calendar visibility/sharing, edit or delete an event | `{ status }` |
| **chat** | `GET /chat/:nick[/acl-options\|:room_id]` | Room list, ACL picker options, or one room's detail + presence. Each listed room carries `last_msg` and `last_other` (newest message *not* by the observer — what the SPA's unread dot compares against its per-browser `hz-chat-seen` timestamps, see `src/modules/chat/unread.ts`) | rooms / room detail |
| | `POST /chat/:nick/:room_id/push` `{ push }` | Web Push for this room while you're not in it (local channels; 404 for a room you may not chat in). The room list carries the viewer's `push` per room | `{ push }` |
| | `POST /chat/:nick/status` `{ status: 'online'\|'away' }` | Your own presence status (local channels). Saved in pconfig `spa/chat_status` (absent = online), set on every room you're in now, and used by `POST /chat/:nick/:room_id/join`, which returns it as `{ success, status }`. Only core's two values: classic chat renders anything else as Online. A live client keeps sending `away` in its room heartbeat while it's chosen, or the beat resets it | `{ status }` |
| | `POST /chat/:nick/:room_id/(send\|messages\|join\|leave\|drop)`, `POST /chat/:nick/new` | Send/fetch messages, join/leave presence, create/delete a room (owner). `messages` takes `{after_id?, before_id?, since?, limit, presence?}` (`after_id`: exact, by `chat_id`; `before_id`: the `limit` messages just before that id, oldest first, for scrollback — fewer than `limit` means the start of the room; `since`: second precision, kept for older clients; `presence: false` omits the `presence` list, for a live `chat` event) and refreshes the poller's presence; `send` returns `{success, created, message}`, `message` in the `messages` shape (with its `id`); join/leave publish `presence` to live members. `messages` carries `bookmark_url` for a visitor from another hub — their own hub's `/rbmark` link | message(s) / `{ status }` |
| **cart** | `GET /cart/:nick/(catalog\|order\|payment-config\|my-orders\|my-subscriptions)` | Storefront: catalog, the buyer's open cart, enabled payment providers, the buyer's placed orders and subscriptions | cart data |
| | `GET /cart/:nick/(payment-settings\|orders[/:hash]\|summary\|subscribers\|groups)` | Owner: provider settings (secrets masked), orders, sales figures, subscribers, privacy groups for the product form | cart data |
| | `POST /cart/:nick/item[/qty\|/remove\|/options]`, `POST /cart/:nick/checkout`, `POST /cart/:nick/(paypal\|razorpay\|cashfree)/…` | Buyer (local or remote): edit the cart, place the order, pay | the cart / `{ paid }` |
| | `POST /cart/:nick/catalog[/toggle\|/delete]`, `POST /cart/:nick/orders/:hash/(markpaid\|note\|items/:id/fulfill\|items/:id/cancel)`, `POST /cart/:nick/subscribers/:id/(extend\|revoke)`, `POST /cart/:nick/payment-settings` | Owner: products, order fulfilment, subscriptions, provider settings. Full table: [Cart](cart) | updated resource |
| **portability** | `GET /portability` | Export options: sections, content years, whole-cloud zip URL, own CalDAV/CardDAV export links | export info |
| | `GET /portability/export?sections=a,b` | Identity export JSON (`identity_basic_export`; the SPA-only `extras` section adds `spa_extra`: sources, profile field values, shop orders) | JSON file |
| | `GET /portability/export/items?year=YYYY` | Content zip, one JSON per month as classic `/uexport/<year>` (posts, DMs, articles, cards, notes), plus `<nick>-<year>-drafts.json` | zip file |
| | `POST /portability/import` | Import an identity backup as a new channel | `{ status, channel_id, nick, redirect }` |
| | `POST /portability/import/items` | Import content (`.json` or yearly `.zip`, also section-only exports) into the current channel | `{ status, items }` |
| | `POST /portability/migrate` | Migrate from another server (rate-limited) | `{ status, ... }` |
| **files** | `GET /files/:nick/download` (no hash) | Owner only: the whole cloud as one zip | zip file |
| **settings** | `GET /settings[/display\|profile\|features\|account\|privacy\|channel\|apps\|notifications\|integrations\|danger\|locations]` | Read one settings section (defaults to `display`) | section object |
| | `POST /settings[/<same sections>]` | Save one settings section | `{ status }` |
| | `POST /settings/integrations` `{ action: "startpage", startpage }` | Startpage addon: set `channel_startpage` (same column and normalisation as the addon's `/startpage`; 403 unless the app is installed). `GET …/integrations` returns it as `startpage`; `GET /nav` sends it as `viewer.startpage` only while the app is installed | `{ status, startpage }` |
| **admin** | `GET /admin[/summary\|site\|accounts\|channels\|security\|features\|addons\|themes\|inspect-queue\|queueworker\|profile-fields\|db-updates\|logs]` | Admin dashboard data per section (admin only) | section data |
| | `POST /admin/:section` `{ action, ... }` | Admin actions: approve/deny registration, change service class, block account, etc. | `{ status }` / updated record |

---

### Notes

- **Auth model**: most `/spa/*` GET/POST calls require an active local-channel session; a handful (`csrf`, `login`, `register`, `regate`, `password-reset`, `pubsites`, `pubstream`, `announcements` GET, `directory`, `siteinfo`, `manifest`, `sw`, `rss-feed`, `weather`, `search`) are public or work for anonymous/remote visitors.
- **Pagination**: list-heavy endpoints (`network`, `articles` comments, item comments, etc.) use `Response::paginate()`, returning `offset`, `limit`, `count`, `root_count`, and `has_more` in `meta`.
- **CSRF**: all state-changing (`POST`/`DELETE`) endpoints validate a CSRF token obtained from `GET /spa/csrf` (or a form-specific token, e.g. `spa_login_tok`, `spa_pwreset_tok`).
- **Naming the author** (optional): with `X-Spa-Observer: <xchan hash>`, endpoints that go through `Auth::requireLoggedIn()` (new posts and comments among them) answer `401 Signed in as another channel` unless the session belongs to that observer. For clients that send something later than it was written.
- **Rate limiting**: `login`, `register`, `regate`, and `password-reset` enforce per-IP attempt limits before returning `429`.
- Full route-level comments live at the top of each file in `packages/spa-core/php/Api/Handlers/`.
