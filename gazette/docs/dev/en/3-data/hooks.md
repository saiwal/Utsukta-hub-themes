# Hooks

How the theme plugs into Hubzilla core's hook system (`call_hooks()`,
`include/plugin.php`), in both directions:

- **Listened**: core hooks the theme registers a handler on, so things the SPA
  never calls still behave its way (deliveries, notifications, cron).
- **Fired**: core hooks the `/spa/*` API calls itself, so addons that listen on
  core's own code paths also see the SPA's equivalents.

## Registration

Handlers registered in the database (`hook` table) live in
`src/hooks/<file>.php` as `solidified_<fn>()` (the build rewrites the
`solidified_` prefix for overlay themes) and delegate straight into spa-core,
which can't name a theme-slug function itself:

```php
function solidified_grouponly_collect(&$arr) {
    require_once __DIR__ . '/../vendor/autoload.php';
    \Utsukta\SpaCore\Api\GroupOnly::collect($arr);
}
```

The list is `SpaTheme::HOOKS` (`packages/spa-core/php/Api/SpaTheme.php`), one
`[hook, file, fn]` row per handler. `register_hook()` runs on **theme enable**
(`solidified_theme_admin_enable()` in `src/php/config.php` →
`SpaTheme::enable()`), so:

- **A new, changed or dropped row registers itself after an update.** Enabling
  stores a hash of the table (config `spa/hooks_sig`), and `Router::dispatch`
  calls `SpaTheme::sync()`, which re-registers the owner's table when the hash
  differs. The hooks fire from the *next* request on, and nothing happens until
  someone opens the SPA. A row deleted from the database by hand isn't noticed:
  disable + enable the owner. `ArticlePerms::migrate()` runs with it, but a
  change to `migrate()` alone doesn't change the hash.
- Only **one** enabled spa-core theme owns the hooks (and the `/spa` route).
  With two sets registered, every push, chat notice and forum notification
  would fire twice. On disable, ownership passes to the next enabled theme that
  ships `mod/spa.php`.

Adding a hook: write `src/hooks/<file>.php` with `solidified_<fn>`, put the
logic in a spa-core class, add the row to `SpaTheme::HOOKS`, build, open the
SPA on ddev, and check it landed:

```sh
ddev mysql -e "select hook, file, fn from hook where file like '%solidified%'"
```

Never pass an array literal to `call_hooks()`, because handlers take their
payload by reference and a literal is a PHP fatal. Assign it to a variable first.

## Listened hooks

| Core hook | Handler (`src/hooks/`) | spa-core logic | What it does |
|---|---|---|---|
| `enotify_store_end` | `webpush.php` `webpush_send` | — | Fans every finalised in-app notification out to the recipient's Web Push subscriptions (pconfig cat `webpush`). `msg` is bbcode, rendered before stripping. |
| `enotify_store_end` | `notifyrace.php` `notify_race_cleanup` | — | Deletes the blank twin a concurrent `Enotify::submit()` leaves behind (core re-finds "its" row by hash+link+ntype `LIMIT 1`). |
| `spa_webpush` | `webpush.php` `webpush_send` | — | The SPA's own hook (see below): same Web Push send for chat notices from another hub. Never `Enotify::submit()`, whose `NOTIFY_SYSTEM` always emails. |
| `chat_post` | `chatfed.php` `chatfed_chat_post` | `Handlers\ChatFed::onChatPost` | Queues a cross-hub chat notice when the room has subscribers. [Chat federation](chat-federation) |
| `daemon_addon` | `chatfed.php` `chatfed_daemon` | `Handlers\ChatFed::onDaemon` | Runs those queued jobs (`['Addon', 'spa_chatfed', …]`) in the QueueWorker, the only place chat federation makes outbound HTTP. |
| `post_remote`, `post_remote_update` | `quotes.php` `quote_post_remote` | `QuoteIngest::onPostRemote` | Expands a zot quote-post's bare `RE: <url>` into a stored `[share]` block, as core already does for ActivityPub. |
| `item_stored` | `forumnotify.php` `forum_item_stored` | `ForumNotify::onItemStored` | Notifies the sender of a forum DM about comments on the forum's repost of it, which core doesn't do. |
| `encode_person` | `chatids.php` `chatids_encode_person` | `ChatAddresses::encodePerson` | Publishes a public profile's Matrix / Delta Chat addresses as ActivityPub actor fields. [Chat apps](chat-apps) |
| `cron` | `cartsubs.php` `cartsubs_cron` | `Handlers\Cart::onCron` | Expires cart subscriptions and purges abandoned carts. [Cart](cart) |
| `collect_public_recipients` | `grouponly.php` `grouponly_collect` | `GroupOnly::collect` | Narrows a group-only public post's delivery to the groups it mentions. [Group-only delivery](group-only-delivery) |
| `permissions_list` | `articleperms.php` `articleperms_permissions_list` | `ArticlePerms::permissionsList` | Adds the `write_articles` permission (who may submit articles). Registration also runs `ArticlePerms::migrate()`, seeding it from `write_pages`. [Co-authored articles](article-coauthoring) |
| `chat_post` | `live.php` `live_chat_post` | `Live::onChatPost` | Live layer: `chat` on `room:<id>` and the owner's `user:<hash>`, sent at request shutdown (core fires the hook *before* inserting the row). Returns at once without the sidecar. [Live protocol](live-protocol) |
| `item_stored` | `live.php` `live_item_stored` | `Live::onItemStored` | Live layer: `dm` on the local channel's `user:<hash>` for a stored DM copy (`item_private = 2`), sent or received. |
| `enotify_store_end` | `live.php` `live_notify` | `Live::onNotify` | Live layer: `notify` on the recipient's `user:<hash>`. |

### Per-request, not registered

`src/php/theme_init.php` runs on every page render (`construct_page()` includes
it) and adds one handler in memory with `Hook::insert()`:

| Core hook | What it does |
|---|---|
| `content_security_policy` | Adds `blob:` to `frame-src` under core's opt-in CSP, so `FilePreviewModal` can show PDFs in a `blob:` iframe. |

It's inserted per request rather than registered, so existing hubs need no
re-enable. It only covers page renders, not `/spa/*` JSON responses. The same
file also strips SabreDAV's `default-src 'none'` CSP from `/cloud` page
renders. That's a header fix, not a hook: [Cloud module](cloud-module).

## Fired hooks

These are core hook names, fired from the `/spa/*` handlers at the point where
core's own module fires them, with the same payload. Keep them in step when
changing the handler: an addon written against core relies on them.

| Hook | Fired from | Mirrors |
|---|---|---|
| `chat_post` | `Handlers/Chat.php` (send) | `Chatsvc::post()`. Addons may rewrite `chat_text` before it's stored, and chat federation listens here too. |
| `post_local_end` | `Handlers/Item.php` `toggleThreadFollow()` | Core's follow/unfollow thread activity. Posts and comments go through core's own `Item` module (`coreItemPost()`), which fires `post_local`, `post_local_end` etc. itself. |
| `direct_message_recipients` | `Concerns/FormatsItems.php` `dmRecipients()` | Core's DM participant list, so addons can adjust who's shown. |
| `channel_activities_widget` | `Handlers/ChannelActivities.php` | Core's Channel Activities widget, where addons contribute sections (articles, cards, wiki). |
| `messages_widget` | `Handlers/HqMessages.php` | Core's HQ messages widget feed. |
| `wiki_preprocess` | `Handlers/Wiki.php` | `Mod_Wiki`'s pre-render pass over a page body. |
| `update_unseen` | `Handlers/Notify.php` | Marking a notification's item seen. |
| `logging_out` | `Handlers/Logout.php` | Core logout, for remote (OWA) visitors too. |
| `federated_transports` | `Handlers/Siteinfo.php` | `/siteinfo`'s list of protocols (pubcrawl adds ActivityPub). |
| `import_channel` | `Handlers/Portability.php` `runImport()` | Core's channel import, so addons restore their own data. |

### The SPA's own hook

| Hook | Fired from | Listened by |
|---|---|---|
| `spa_webpush` | `Handlers/ChatFed.php` | `webpush.php`. Lets a chat notice reach Web Push without going through `Enotify` (no email, no notify row). Payload matches `enotify_store_end`'s datarray (`uid`, `xname`, `msg`, `photo`, `link`, `hash`). |

## Pitfalls

- **Re-enable after changing `SpaTheme::HOOKS`.** This is the usual reason a
  new hook "doesn't work" on a hub that otherwise has the new code.
- **Hooks run outside the SPA's request.** The Notifier, QueueWorker, cron and
  incoming deliveries have no session: no `local_channel()`, and `zid()` is a
  no-op. Take everything from the payload.
- **CLI tests and overlay themes.** `cli_startup()` loads every registered
  hook file, so a check may get *another deployed theme's* copy of a spa-core
  class. Run `npm run build:all` before testing hooks on ddev, or the stale
  copies answer. `Cannot redeclare class ComposerAutoloaderInit…` from an
  overlay theme's copy of a check is this same issue.
