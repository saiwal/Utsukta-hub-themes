# To Do

Planned-but-not-yet-built work, with enough design detail to pick back up later. Each entry captures the
decisions already made (so they don't need re-litigating) and the concrete implementation shape.

## Report-to-owner / report-to-admin moderation

**Status: planned, not started.**

A "Report" action any logged-in viewer can take on a post/comment, distinct from the existing
pending-moderation queue (`packages/spa-core/php/Api/Handlers/Moderate.php`, `/moderate` page): that mechanism hides
content Hubzilla itself auto-flags on arrival (unsolicited comments/reactions from non-contacts).
Reports need the opposite property — reported content is usually from an already-trusted contact and
must stay visible to everyone while under review, not get hidden by `item_blocked`.

The reporter picks the target audience per report: channel owner, site admin, or both (confirmed
design decision — not every report fans out everywhere, and it isn't owner-only).

### Design decisions already made

- **Storage**: a new table, `item_report` — one row per (reported item, target audience), so an
  owner dismissing their copy of a report never affects the admin's copy. `iconfig`
  (`Zotlabs\Lib\IConfig`) was ruled out: it only holds one scalar value per `(iid, cat, k)` — a second
  `Set()` call overwrites rather than appending, so it can't hold a growing list of reports. No
  existing `report`/`abuse`/`flag` table exists anywhere in core's schema (the only near-miss,
  `dreport`, is federation delivery receipts, unrelated).

  ```sql
  CREATE TABLE IF NOT EXISTS `item_report` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `iid` int(11) NOT NULL DEFAULT 0,
    `mid` char(191) NOT NULL DEFAULT '',
    `item_uid` int(11) NOT NULL DEFAULT 0,
    `reporter_xchan` char(191) NOT NULL DEFAULT '',
    `target` enum('owner','admin') NOT NULL DEFAULT 'owner',
    `reason` char(64) NOT NULL DEFAULT '',
    `note` mediumtext NOT NULL DEFAULT '',
    `status` enum('pending','dismissed','actioned') NOT NULL DEFAULT 'pending',
    `created` datetime NOT NULL,
    `reviewed_at` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `iid` (`iid`),
    KEY `item_uid` (`item_uid`),
    KEY `target` (`target`),
    KEY `status` (`status`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
  ```

  Reason is a fixed short taxonomy (`spam`, `harassment`, `illegal`, `other`) plus an optional
  free-text `note`.

- **Schema delivery**: as a proper Hubzilla **addon**, not a manual migration. This theme has no
  `_install()` hook of its own, but the project already ships a small custom-addon repo,
  `utsukta-hub-addons` (github.com/saiwal/utsukta-hub-addons, checked out at
  `hz-ddev/core/extend/addon/utsukta-hub-addons`, currently holding `adminlte_tour/`). Add
  `item_report/item_report.php` there, mirroring the upstream `cart` addon's versioned-migration shape
  (`cart_install()` / `cart_dbUpgrade()` in `addon/cart/cart.php`) in miniature: a `$dbsql[1] = [...]`
  array applied once via `get_config('item_report','dbver')`, called from both `item_report_install()`
  (fires when the admin enables the addon via Admin ▸ Addons — already-built flow, `Admin.php`'s
  `postAddons()`/`install_plugin()`) and `item_report_load()` (cheap no-op re-check on every load, so a
  missed version self-heals, same as `cart_load()`). MySQL only — this project's actual DB backend, no
  need for cart's dual MySQL/Postgres branches. `item_report_uninstall()` intentionally leaves the
  table in place (reports are moderation history, not disposable addon state). The addon owns *only*
  the table lifecycle — no routes/hooks/UI; all read/write logic stays in this repo's
  `packages/spa-core/php/Api/Handlers/*.php`, same as every other core table.

- **Owner notification**: a direct `INSERT INTO notify`, not `Enotify::submit()` — its `NOTIFY_SYSTEM`
  branch is an empty stub in core (`Zotlabs/Lib/Enotify.php`), so nothing sets the notify text there.
  Mirror the exact column shape `Enotify::submit()` itself writes (`hash` = the item's `uuid`,
  `xname`/`url`/`photo` = reporter's xchan, `uid` = item owner's channel id, `link` = the item's
  permalink, `ntype = NOTIFY_SYSTEM`, `otype = 'item'`, `msg` = a `zrl`-linked sentence in the same
  style as core's "requested to like" wording). Lands in the existing "Alerts" bucket for free —
  `Sse_bs.php::bs_notify()` returns *every* unseen `notify` row for the uid, unfiltered by `ntype`. No
  notify row for the `admin` target — mirrors every existing admin section (accounts, channels,
  queue, …), none of which notify admins in-app; they check the panel.

### Implementation shape

Backend (this repo):

1. `packages/spa-core/php/Api/Handlers/Item.php` — new `POST /item/:mid/report` (add `'report'` to `$POST_VERBS` + the
   dispatch switch, same pattern as `star`/`pin`). Body: `{ reason, note?, targets: ("owner"|"admin")[] }`.
   Reuses `resolveItem($mid, $ob_hash)` for the visibility gate; blocks reporting your own item. One
   `item_report` row per selected target; the direct `notify` insert described above when `owner` is
   selected.
2. `packages/spa-core/php/Api/Handlers/Reports.php` (new) — owner-facing queue, mirrors `Moderate.php`'s shape exactly
   (`Auth::requireLocalGet()`/`requireLocalJson()`, hand-rolled DTO, `Response::send()`):
   `GET /spa/reports` (pending, `target='owner'`, scoped to `local_channel()`),
   `POST /spa/reports/:id/dismiss`, `POST /spa/reports/:id/delete` (→ `drop_item()`, then mark all
   `item_report` rows for that `iid` `'actioned'`).
3. `packages/spa-core/php/Api/Handlers/Admin.php` — add `case 'reports':` to both the `get()`/`post()` switches
   (`getChannels()`/`postChannels()` is the closest existing shape to mirror), gated by the existing
   `requireAdmin()`. Lists all `item_report` rows where `target='admin' AND status='pending'`,
   site-wide.
4. `packages/spa-core/php/Api/Router.php` — register `'reports' => Handlers\Reports::class`.

Frontend:

1. `src/shared/stream/components/PostCard.tsx` — "Report" entry in the existing "more" (⋮) dropdown
   (both compact-comment and full-post variants), gated on
   `canInteract() && !isTrueAuthor() && !!props.handlers.onReport`. Small inline form (mirror the
   `FolderPicker`/`PendingReactionsPanel` panel pattern already in this file): reason select, optional
   note, two checkboxes ("channel owner" checked by default, "site admin" unchecked). New
   `onReport?: (iid, reason, note, targets) => Promise<void>` on `StreamHandlers`
   (`src/shared/stream/types.ts`), wired in `PostView.tsx` and `PostDetailModal.tsx` the same way
   `onApprove`/`onReject` were.
2. `src/modules/moderate/api.ts` — add `reportItem()`, `fetchReports()`, `dismissReport()`,
   `deleteReportedItem()`.
3. Owner queue: a second tab in `src/modules/moderate/views/ModerateView.tsx` ("Pending" vs "Reports"),
   reusing its existing row-list/empty-state/loading-skeleton structure.
4. Admin panel: new `src/modules/admin/views/sections/ReportsSection.tsx` modeled on
   `ChannelsSection.tsx`; add to `ADMIN_ITEMS` (`admin/index.ts`) and `AdminView.tsx`'s `SECTIONS` map
   — gating (`is_site_admin() → is_admin → auth().isAdmin`) is already plumbed end to end.
5. i18n: new `report.*` keys across `en`/`de`/`hi`, following the exact multi-locale registration
   pattern the `moderate` namespace already uses.

### Verification (when this gets picked up)

- Enable the `item_report` addon via Admin ▸ Addons (fires `_install()` → creates the table).
- Report a post as a non-owner with target=owner only → one `item_report` row, one `notify` row,
  notification appears in the owner's Alerts bucket with correct text/link.
- Report with target=admin only → row appears in the site-admin Reports panel and *not* in the owner's
  `/moderate` Reports tab.
- Report with both targets → two rows; dismissing the owner's copy leaves the admin's copy `pending`.
- Delete-via-report (either queue) → item actually removed (`drop_item()`) and all report rows for
  that item flip to `actioned`.
- `npx tsc -b` and `npm run build` clean; deployed PHP handlers match source (`diff` check).

## Bayesian spam filter for incoming posts

**Status: planned, not started.**

A naive-Bayes classifier that learns each user's spam from their own "mark as spam" feedback,
in the style of an email client. Complementary to the report entry above — that one routes a
*human* judgement to a moderator; this one is an automatic, per-user, no-moderator filter over
the incoming stream.

Nothing like it exists today. Core dropped its `spam` table in `Zotlabs/Update/_1170.php`, there
is no `item_spam` column in this schema, and core's only content filter is
`Zotlabs/Lib/MessageFilter` (static word/regex lists — what the `nsfw` addon and this repo's
`packages/spa-core/src/lib/nsfw.ts` are built on).

**Fixes a latent bug on the way in:** `packages/spa-core/php/Api/Handlers/Network.php:230-233`
emits `AND item_spam = 1` when `?spam=1` is passed — a guaranteed SQL error against a column
that does not exist in this schema. It is dormant only because nothing sends it
(`parseNetworkParams()` in `src/modules/network/api.ts` never reads `params.spam`, despite
`spam?: 1` being declared in `NetworkParams`). This work gives the param a real meaning rather
than deleting it: it becomes the **Spam folder** query.

### Design decisions already made

- **Classifier runs server-side in PHP**, not client-side in TS. Per-account by construction
  (training on a laptop helps the phone), works for any client, and leaves an upgrade path to
  SQL-level filtering. The client-side alternative — token counts in IndexedDB next to
  `hz-inbox-*` — is smaller but per-device.

- **Flagged posts are hidden entirely**, not collapsed behind a reveal toggle like the NSFW
  path. A Spam folder view makes them inspectable, which is what makes hiding safe.

- **No schema migration.** Unlike the report feature above, nothing here needs a new table:
  verdicts fit `iconfig` (one scalar per `(iid, cat, k)` is exactly one verdict per item) and
  the token model fits a single `pconfig` row. So no addon, no `_install()` hook.

- **Classification is lazy at read time and cached in `iconfig`**, not hook-driven at write
  time. A `post_remote_end`-style hook would only ever see newly arriving items and leave the
  entire backlog unclassified; classifying on first read means a page classifies what it shows,
  once, and every later read is a cache hit.

- **The verdict rides out in the existing `flags[]` array** built by
  `Concerns/FormatsItems.php:303-315`, which the client already round-trips. No response-shape
  change, no new field.

- **Only `item_thread_top` items are classified.** Dropping a comment while keeping its root is
  incoherent.

- **Cold-start guard**: the classifier returns "unknown" (never flags) until the model holds at
  least 10 spam and 10 ham messages, so a fresh install and a single mis-click can't empty
  someone's stream.

### Implementation shape

**1. `packages/spa-core/php/Api/SpamClassifier.php` (new) — pure math, no Hubzilla
dependencies.** Kept free of globals/DB specifically so it is unit-testable without
bootstrapping core.

- `tokenize(string $body, array $meta): array` — strip BBCode/HTML, lowercase,
  `[a-z0-9'$!-]{2,20}`; plus `from:<author_addr>` and `tag:<hashtag>` tokens.
- `train(array $model, array $tokens, bool $isSpam, int $sign): array` — pure
  increment/decrement over the counts map; `$sign = -1` untrains.
- `score(array $model, array $tokens): ?float` — Graham's *A Plan for Spam*: per-token
  `p = (s/S) / (s/S + 2*(h/H))` (the ×2 ham weight biases against false positives), clamped to
  `[0.01, 0.99]`, tokens seen fewer than 5 times treated as unknown (`p = 0.4`), the 15 most
  interesting tokens by `|p - 0.5|` combined as `prod / (prod + prod(1-p))`. Returns `null`
  below the 10-spam/10-ham cold-start threshold.
- `prune(array $model, int $cap = 2000)` — drop lowest-total tokens.

Spam threshold: `0.9`.

**2. `packages/spa-core/php/Api/Concerns/ClassifiesSpam.php` (new) — storage glue.** Modelled
directly on `Concerns/FiltersBlockedChannels.php` (same shape: read per-user config, emit a SQL
clause, expose a PHP-side check), so it drops into other handlers later.

- Model: `pconfig` cat `spa` key `spam_model` — one JSON row
  `{tokens: {w: [spam, ham]}, spam: N, ham: M}`, pruned to 2000 tokens (~40KB). One row, so
  `load_pconfig()` cost stays a single fetch.
- Verdict: `iconfig` cat `spa` key `spam` (`'1'`/`'0'`), via core's `set_iconfig(&$item, …)` /
  `get_iconfig()` (`include/config.php:181-189`).
- Training label: `iconfig` cat `spa` key `spam_trained`, so retraining the same item untrains
  the previous label first and stays idempotent.
- `classifyItems(array &$items, int $uid)` — for `item_thread_top` items lacking a verdict:
  tokenize, score, `set_iconfig`.
- `spamSqlClause(bool $wantSpam)` — `AND item.id [NOT] IN (SELECT iid FROM iconfig WHERE
  cat='spa' AND k='spam' AND v='1')`.

**3. `packages/spa-core/php/Api/Handlers/Network.php`**

- Replace the broken `item_spam = 1` branch (`:230-233`) with
  `$sql_extra .= $this->spamSqlClause(true)` — this is the Spam folder query.
- Call `classifyItems($items, $uid)` after `applyViewerFollowing()` (`:364`), before the
  `formatItem` map (`:368-371`); append `'spam'` to the item's `flags[]` in that map.
- Leave `$sql_extra` unfiltered in the *normal* view — filtering spam in SQL there would wrongly
  exclude never-yet-classified items and would break `$rootCount`. The client-side drop below
  handles it.

**4. `packages/spa-core/php/Api/Handlers/Spam.php` (new) + `Router.php`** —
`POST /spa/spam` `{mid, spam: bool}`: untrain the prior label, train the new one, update the
item's verdict. `Auth::requireLocalJson()`. Register in `Router.php`'s table.

**5. Client**

- `src/modules/network/api.ts` — add `flags.includes('spam')` to `shouldDisplay()` (`:6-14`),
  gated so it does *not* apply when `params.spam` is set. `fetchDisplayablePage()` in
  `src/shared/stream/store/createStreamStore.ts:128-146` already loops up to 10 pages to refill
  client-filtered pages, so pagination survives without touching `rootCount`. Same file: make
  `parseNetworkParams()` (`:91-111`) actually read `spam`, and pass it through in
  `fetchNetworkStream()`.
- `packages/spa-core/src/lib/spam-api.ts` (new) — `markSpam(mid, isSpam)`, mirroring
  `packages/spa-core/src/lib/blocklist-api.ts`.
- `src/shared/stream/components/PostCard.tsx` — "Mark as spam" / "Not spam" in the existing
  "more" (⋮) dropdown next to the delete entry. **Two copies of this menu exist** (~`:1535-1548`
  and ~`:2332`); both need it. Invalidate the stream query on success so the post disappears.
- Spam folder — a "Spam" chip setting `?spam=1` in `src/modules/network/views/StreamFilters.tsx`
  and `src/modules/network/widgets/StreamFiltersWidget.tsx`, alongside the existing
  star/dm/conv chips. No new module or route.
- i18n: `post.mark_spam`, `post.not_spam`, `network.spam` across `en`/`de`/`hi` plus
  `locales/namespaces/types.ts` — a key missing from one locale is a build error here, not a
  runtime warning.

### Known ceilings (deliberate — mark with `ponytail:` comments when built)

- Token model in one capped (2000-token) `pconfig` JSON row. Upgrade path: a real token table if
  vocabulary or write concurrency demands it.
- Up to ~30 `iconfig` INSERTs on a cold page — one-time per item, cache hit thereafter.
- No SQL-level exclusion in the normal stream. Upgrade path once volume makes client-side
  dropping insufficient; it costs the same `rootCount` accounting problem blocked channels
  already have.
- Not wired into `Channel.php` / `Pubstream.php` — the trait is shaped so it's two lines each
  when wanted.

### Verification (when this gets picked up)

- `php packages/spa-core/php/Api/SpamClassifier.test.php` — assert-based self-check on the pure
  class, no Hubzilla bootstrap: tokenizer output; cold start returns `null`; after 10 obvious
  spam / 10 obvious ham a spam-like body scores `> 0.9` and a ham-like one `< 0.5`;
  train-then-untrain restores the model exactly; `prune()` respects the cap.
- `npx tsc -b` clean (catches any missing i18n key), `npm run build` clean.
- In the browser: mark ~10 posts spam and ~10 not-spam; confirm nothing is hidden before the
  10/10 threshold is crossed, then confirm a matching post drops out of `/network` and appears
  under the Spam chip.
- `GET /spa/network?spam=1` returns JSON rather than erroring — it currently would error.

## Post filter rules (Thunderbird-style)

**Status: planned, not started.**

An ordered list of named, user-authored rules — each a set of match conditions plus a set of actions —
evaluated automatically against incoming posts, in the shape of Thunderbird's Message Filters. Today
the SPA has four separate filtering mechanisms and none of them compose: per-connection regex
(`abook_incl`/`abook_excl`, stored by `Handlers/Connections.php:400-401`, surfaced in
`ConnectionEditorModal.tsx:478-502`, enforced only by core on delivery), a channel-wide
include/exclude expression (`Settings.php:274`, `ChannelSection.tsx:170-175`), an NSFW keyword list
(`packages/spa-core/src/lib/nsfw.ts`), and a per-viewer block list
(`Concerns/FiltersBlockedChannels.php`). None can express "posts from X mentioning Y → file into
folder Z, and stop".

**The engine already exists.** Core ships `Zotlabs\Lib\MessageFilter` — a production rule evaluator
with `&&` / `||` / newline composition, an include/exclude split, and rule forms for body substring,
`/regex/`, `#hashtag`, `@mention`, `$category`, `lang=`, `until=`, and a generic `?field OP value`
tester (`~=`, `==`, `!=`, `//`, `>=`, `<`, `&`, `{}`, …) over any item column. That is the entire
conditions half of a Thunderbird filter, already written, already exercised by core's delivery path
(`post_is_importable()`, `include/items.php:3633`), and already user-facing in this app. This feature
writes no matcher of its own — it writes a compiler from a friendly UI down to that DSL, and an
action executor on the other side.

### Design decisions already made

- **Matching engine: core's `MessageFilter`, not a new matcher.** A bespoke matcher was rejected —
  the DSL is shipped, tested by core, and these users already type it in Settings ▸ Channel. Its
  include/exclude split gives us **negation for free**: positive conditions compile into the
  `include` string, negated ones into `exclude`, and `evaluate()` returns `false` the moment any
  exclude rule matches.

- **`?field` is flat-key only.** `test_condition()` does `$item[trim($key)]` with no dot-path
  support, so `?author.xchan_name` silently evaluates the empty string — an easy and invisible
  mistake. Before evaluating, the trait injects flat helper keys onto a *copy* of the item row:
  `filter_author_name`, `filter_author_addr`, `filter_owner_addr`, `filter_source`
  (`author.site_project`, the same fallback `MessageFilter` itself uses to populate `app`), and
  `filter_host` (`parse_url($item['plink'], PHP_URL_HOST)`). Six lines, no core patch. The condition
  builder's field dropdown maps onto these plus the native `#`/`@`/`$`/`lang=` forms.

- **Rules evaluate at read time, in the SPA's own endpoints.** Consistent with
  `FiltersBlockedChannels.php`'s stated stance ("filtering here is native to the SPA's own read
  endpoints and never goes through the addon's hook pipeline") and with the spam-filter section
  above. An `item_stored` addon hook was rejected: it needs a new addon in `utsukta-hub-addons`,
  never applies to posts already in the DB, and needs a backfill job every time a rule is edited.
  Read-time evaluation is retroactive by construction.

- **Storage: `pconfig` cat `spa` key `filters`, one JSON array.** Same shape as
  `Handlers/WidgetLayout.php` — const-guarded private `validate()`, `set_pconfig(…, json_encode())`,
  `del_pconfig` on empty — and cat `spa` is already dumped wholesale to the client at boot by
  `Handlers/Pconfig.php`, so the rule list reaches the UI with no extra fetch. Caps:
  `MAX_RULES = 16`, `MAX_CONDITIONS = 8`, `MAX_ACTIONS = 4`, value strings 256 bytes.

  ```json
  {
    "id": "r1", "name": "Mute politics", "enabled": true, "stop": true,
    "match": "all",
    "conditions": [
      { "field": "hashtag", "op": "is",       "value": "politics" },
      { "field": "author",  "op": "contains", "value": "bot", "negate": true }
    ],
    "actions": [ { "type": "file", "value": "Politics" }, { "type": "hide" } ]
  }
  ```

  A sibling `rev` integer is bumped on every save — see the verdict cache.

- **Verdict cache: `iconfig` cat `spa`** — `filter_rev` (the `rev` the item was scored under),
  `filter_hidden` (`'1'`/`'0'`), `filter_by` (name of the rule that fired), via core's
  `set_iconfig(&$item, …)` / `get_iconfig()` (`include/config.php:181-189`), same as the spam
  section. The `rev` comparison is what makes an edited rule re-apply without a backfill job, and
  what stops the one-shot actions (star/file/delete) re-firing on every page load.

- **Ordering and `stop`.** Rules run top to bottom; `stop: true` ends processing for that item
  (Thunderbird's "Stop filter execution"). Without it later rules still apply, so a post can be both
  filed and hidden.

- **Structured condition builder, not a raw expression box.** The rule is stored as the structured
  JSON above and compiled to the DSL **server-side**, so the client never needs to know the DSL and
  there is exactly one compiler. The cost is that the builder can only express what the dropdowns
  cover; the raw-expression escape hatch was rejected as two code paths for one feature.

- **Delete is guarded, not banned.** Three guards: it reuses `Handlers/Item.php`'s existing
  `case 'delete'` path (`:177`) so ownership and federation stay correct; the rule editor requires a
  second confirm before a delete action can be saved; and saving is gated on a mandatory **dry run**
  reporting how many of the last 200 stream items the rule would have destroyed.

- **The dry run rides on the existing settings POST**, not a new route:
  `POST /spa/settings/filters` with `{ test: <rule> }` evaluates the rule against the caller's most
  recent 200 network items and returns `{ count, samples: [{ mid, title, author, created }] }`
  without saving. One branch, no `Router.php` change.

### Implementation shape

**1. `packages/spa-core/php/Api/Concerns/AppliesPostFilters.php` (new) — engine glue.** Modelled on
`Concerns/FiltersBlockedChannels.php` (read per-user config → emit a SQL clause → expose a PHP-side
check), so it drops into other handlers later.

- `filterRules(int $uid): array` — decode and validate the pconfig blob. The no-rules path must cost
  one `get_pconfig` and nothing else.
- `compileRule(array $rule): array` — the whole builder → DSL compiler, returning
  `[$include, $exclude]`. Roughly one line per field: `body/contains → ?body ~= v`,
  `body/regex → ?body // v`, `title → ?title ~= v`, `author → ?filter_author_name ~= v`,
  `author_addr → ?filter_author_addr == v`, `hashtag → #v`, `mention → @v`, `category → $v`,
  `language → lang=v`, `source → ?filter_source ~= v`, `host → ?filter_host == v`,
  `type → ?obj_type == Event|Question|Note`, `is_dm → ?item_private == 2`,
  `is_private → ?item_private > 0`. Conditions joined with ` && ` (match=all) or ` || `
  (match=any); `negate: true` conditions go to `$exclude` instead.
- `applyFilters(array &$items, int $uid)` — for each `item_thread_top` item whose `filter_rev` is
  missing or stale: build the flat-key copy, run each enabled rule through
  `new MessageFilter($copy, $inc, $exc, ['plaintext' => …])->evaluate()`, execute the actions of
  matching rules, write the verdict, honour `stop`. Delete actions splice the item out of `$items`.
- Action execution reuses what exists — **star**: the `item_starred` update from `Item.php`'s
  `case 'star'`; **file** / **category**:
  `store_item_tag($uid, $iid, TERM_OBJ_POST, TERM_FILE|TERM_CATEGORY, $name, '')`, exactly as
  `Item.php:1912` (`saveto`) does, so filed posts are immediately reachable through the stream's
  existing `?file=` / `?cat=` filters; **delete**: `Item.php`'s delete path; **hide**: verdict only.
- `filteredSqlClause(): string` — `AND item.id IN (SELECT iid FROM iconfig WHERE cat='spa' AND
  k='filter_hidden' AND v='1')`, for the review view.

**2. `packages/spa-core/php/Api/Handlers/Network.php`**

- Call `applyFilters($items, $uid)` after `applyViewerFollowing()` (`:364`) and before the
  `formatItem` map (`:368-371`) — `fetch_post_tags()` has already run by then, so `$item['term']` is
  populated and `MessageFilter`'s `#`/`@`/`$` forms actually work.
- New `?filtered=1` param → `$sql_extra .= $this->filteredSqlClause()`; that is the review view.
- Leave `$sql_extra` unfiltered in the *normal* view — a SQL exclusion there would wrongly drop
  never-yet-scored items and would break `$rootCount`. Same trade-off, same reasoning as the spam
  section; the client-side drop below handles it.

**3. `packages/spa-core/php/Api/Concerns/FormatsItems.php`** — append `'filtered'` to the `flags[]`
array (`:303-315`) when `filter_hidden` is set, plus a `filtered_by` string field. `flags[]` is
already round-tripped verbatim to the client, so no response-shape change is needed.

**4. `packages/spa-core/php/Api/Handlers/Settings.php`** — one `case 'filters':` in each switch
(`get()` at `:26`, `post()` at `:895`) plus `getFilters()` / `postFilters(int $uid, array $data)`.
The POST covers both the save path (validate → `set_pconfig`, bump `rev`) and the `{ test: … }`
dry-run branch. No `Router.php` change — the section name comes from `\App::$argv[2]`.

**5. Client — settings**

- `src/modules/settings/index.ts` — one entry in `SETTINGS_ITEMS`
  (`{ path: "filters", label: () => useI18n().t("settings.title_filters") }`); routes derive from
  that array automatically.
- `src/modules/settings/views/SettingsView.tsx:9-22` — add
  `filters: lazy(() => import("./sections/FiltersSection"))` to `SECTIONS`.
- `src/modules/settings/views/sections/FiltersSection.tsx` (new) — follows
  `BlockedChannelsSection.tsx`'s hand-rolled `createQueryResource` + optimistic-mutate shape, not
  `useSectionForm` (this is a list editor, not a flat form). Rule cards with enable toggle, reorder,
  edit, delete; the editor is a `<For>` over condition rows (`[field ▾] [operator ▾] [value] (±)`)
  and action rows, with a match-all/any selector. Reuse `inputClass` from
  `src/modules/settings/store/FormHelpers.tsx` and `SubPageContent`.
- `src/modules/settings/api/api.ts` — `fetchFilters()`, `saveFilters()`, `testFilter()`.

**6. Client — stream**

- `src/modules/network/api.ts` — add `flags.includes('filtered')` to `shouldDisplay()` (`:6-14`),
  suppressed when `params.filtered` is set. `fetchDisplayablePage()`
  (`src/shared/stream/store/createStreamStore.ts:123-146`) already loops up to 10 backend pages to
  refill pages emptied by client-side filtering, so pagination survives without touching
  `rootCount`.
- Same file: make `parseNetworkParams()` (`:91-111`) actually read `filtered`. Note that this
  function already silently drops several params declared on `NetworkParams` (`verb`, `cat`,
  `xchan`, `net`, `unseen`, `liked`) — easy to add one more, equally easy to forget.
- `src/modules/network/widgets/StreamFiltersWidget.tsx` — one entry in the `CHIPS` array
  (`{ key: 'filtered', labelKey, Icon }`), alongside `star`/`pf`/`conv`/`dm`.
- `src/shared/stream/components/PostCard.tsx` — in the review view, a small "Filtered by *rule
  name*" badge fed by `filtered_by`. **Two copies of the post chrome exist in this file**; both need
  it.
- i18n: a new `filters` namespace across `en`/`de`/`hi` plus `locales/namespaces/types.ts` — a key
  missing from one locale is a build error here, not a runtime warning.

### Known ceilings (deliberate — mark with `ponytail:` comments when built)

- Negated conditions only compose correctly under **match=all**. `MessageFilter`'s exclude list
  short-circuits the whole evaluation, which is right for AND and wrong for OR. The editor greys out
  the negate toggle in "match any" mode. Upgrade path: evaluate negatives as a second `MessageFilter`
  pass and combine the results in PHP.
- Read-time only: a rule never fires for a post you never load, and its effects appear the first time
  you view it rather than on arrival. Upgrade path: the `item_stored` addon hook, with this trait as
  the shared implementation.
- Rules live in one capped (16-rule) `pconfig` JSON row. Upgrade path: a real table if anyone hits
  the cap.
- Up to ~30 `iconfig` writes on a cold page — one-time per item, cache hit thereafter. Same profile
  as the spam section, and the two share that cost when both ship.
- Only `Network.php` is wired. `Channel.php` / `Pubstream.php` are two lines each when wanted.
- Delete is irreversible and federates. The dry run is the only safety net — no undo, no quarantine.
- No "run filters now" button; bumping `rev` makes the next stream load do it.

### Verification (when this gets picked up)

- `php packages/spa-core/php/Api/AppliesPostFilters.test.php` — assert-based self-check on
  `compileRule()` alone, no Hubzilla bootstrap: each field/operator pair produces the expected DSL
  string; negated conditions land in `exclude`; match=all vs match=any pick the right joiner;
  over-cap rules are rejected by `validate()`.
- One `MessageFilter` round-trip check against a fixture item array (needs the core autoloader): a
  `#hashtag` rule matches, a `?filter_author_name ~=` rule matches, a negated rule blocks.
- In the browser: create "author contains X → file as Testing", load `/network`, confirm the post
  shows under the Testing folder chip (`?file=Testing`) and that a second page load performs no
  further writes. Edit the rule and confirm the `rev` bump forces re-evaluation.
- Create a hide rule → the post disappears from `/network` and reappears under the Filtered chip
  with the correct rule-name badge.
- Dry-run a delete rule → the reported count matches what actually disappears once it is enabled.
- `npx tsc -b` clean (catches any missing i18n key), `npm run build` clean, deployed PHP handlers
  match source (`diff` check).

## Chat: remote-room follow-ups

Unread dots and opt-in Web Push for bookmarked rooms on other hubs shipped 2026-09-24, for hubs that
both run spa-core (`chat-federation.md`). Left:

- **Rooms on plain Hubzilla hubs** stay dot-less: core has no data API for chat.
- **Seen state per browser** (`hz-chat-seen`); pconfig + a write endpoint would sync it.

## Live layer (Bun sidecar, solidified-plus)

**Status: all five phases done (2026-12-15).** Decided 2026-12-14.

Realtime chat, DMs, notifications and collaborative editing, delivered by an **optional** Bun
process beside PHP. The theme must keep working on classic Hubzilla hubs that will never run it, so
every live feature is an *upgrade of an existing module* that switches on when the hub reports a
live endpoint, and switches off (back to today's behaviour) when it doesn't.

Today's liveness is polling: chatrooms every 3s (`src/modules/chat/store.ts:108`), remote-room
unread (`chat/unread.ts:86`), a DM every 15s (`messenger/DmPane.tsx:239`), the Messenger list every
30s (`messenger/views/MessengerView.tsx:167`), HQ messages (`hq/widgets/MessageList.tsx:899`).
Long-held connections in PHP are ruled out: each pins a PHP-FPM worker, the failure that once took a
production hub down.

Files (`/cloud`) is out of scope: no live features planned (decided 2026-12-15).

### Design decisions already made

- **Same modules, upgraded in place.** No `messenger+`/`files+` modules: a parallel module doubles
  every view, and widget ids and keymap action ids are persisted in user layouts and read by the TUI
  (never rename, never fork). A module subscribes with `liveSubscribe()` and keeps its current polling path,
  slowed while `liveOpen()`. Live-only features (co-editing, typing indicators, presence) render
  only while it is true.
- **No themes as feature switches.** A theme is per channel (`channel.channel_theme`), so it can't
  be an admin control, it would multiply every overlay (`stardate+`, `brutalist+`…), and only one
  spa-core theme may own `/spa` and the hooks (`SpaTheme.php`). Themes stay looks.
- **Admin control is site config**: an Admin → Live section — master switch, sidecar URL, status,
  and one switch per feature (`chat`, `dm`, `notify`, `collab`). Config cat `spa`: `live_enabled`,
  `live_url`, `live_secret` (auto-generated, `random_bytes(32)`), `live_features`.
- **solidified-plus is a distribution, not a code fork**: `hubzilla-docker` + a `live` service +
  the proxy rule + live features on by default. Same theme code as everywhere else.
- **Bun, not Node.** `Bun.serve` has WebSockets with pub/sub topics built in (no `ws` dep), and
  idles at ~30–50 MB — about one PHP-FPM worker. This supersedes the Node choice in the
  collaborative-editing entry below.
- **PHP stays the source of truth and the only permission check.** The sidecar never holds content
  and never reads the DB:
  - *Auth*: PHP mints a short-lived HMAC token listing the topics the viewer may join (the scheme
    already designed in the collab entry, generalised); the sidecar only verifies it.
  - *Notify, then fetch*: PHP tells the sidecar "topic X changed" (ids only, no bodies); clients
    then fetch through the existing `/spa/*` endpoints. ACLs stay where they are, and a leaked
    sidecar frame reveals nothing. Exception: ephemeral client-to-client signals (typing, presence,
    Yjs updates and awareness) are relayed by the sidecar and never stored by PHP.
- **Topics**: `user:<channel_hash>` (DMs, notifications), `room:<chatroom id>` (chat),
  `doc:<type>:<id>` (collab). The token lists them; the sidecar rejects anything else.
- **Capability is advertised, never assumed.** `/spa/siteinfo` returns
  `live: {url, protocol, features}` only when the admin switch is on **and** the sidecar's heartbeat
  is fresh. The sidecar POSTs `/spa/live/heartbeat` every 30s; PHP stores the time — no outbound
  probe from a PHP request. The client still drops to polling if the socket fails.
- **Versioned protocol from day one, shaped like the TUI's proposal** (`hz-rust-tui/docs/SERVER-GAPS.md`
  G8, written for a planned Go service; this replaces that service). Every frame is
  `{"v":1,"type":…,"id":…,"data":{…}}`; delivery is at least once, and clients drop repeats by
  `id`. The token is requested with `POST /spa/live/token` (session + CSRF, which the TUI already
  handles). A `v` the client doesn't know makes it fall back to polling.
- **Every client supports it: web and TUI** (decided 2026-12-14). Nothing in the protocol is
  browser-only; the TUI's daemon swaps its polling transport for the socket.
- **No polling transport for collab.** Without the sidecar, documents stay single-user, as today.
  Chat keeps polling as its fallback, and also as a slow (60s) safety net while live, so a dropped
  publish is never a lost message.

### Implementation shape

**Phase 1 — foundation** — done 2026-12-15. As built (`3-data/live-protocol.md` is the spec):

- [x] `packages/spa-live/server.ts`: one dependency-free file (`bun server.ts`), deployed by the
      build to `<theme>/spa-live/`; token check on upgrade, `sub`/`unsub`/`signal` frames,
      signed `/publish`, 30s heartbeat, backpressure cap. `server.test.ts` (`npx bun@1 test`).
      No README: Admin → Live generates the systemd unit and the nginx/Apache rule, and the
      protocol doc covers the env vars.
- [x] `Handlers/Live.php`: `POST /spa/live/token` (any logged-in observer; `user:` local only,
      `room:` via Chat's checks; `null` when unavailable) and the signed `POST /spa/live/heartbeat`.
      `Live.test.php` covers both kinds of observer.
- [x] `Api/Live.php`: tokens, signatures, `available()`, `capability()`, `publish()` (no-op unless
      available; 200ms connect / 300ms total otherwise).
- [x] `Siteinfo.php`: `live` block.
- [x] `lib/live.ts`: `liveSubscribe(topic, fn)` → unsubscribe, `liveOpen()` signal, `liveSignal()`.
      Not a `useLive()` hook: no component state is involved, and the web discovers the layer from
      the token request (`null` = none) rather than siteinfo, which the app doesn't load at boot.
- [x] Admin → Live (`admin/views/sections/LiveSection.tsx`, `Admin.php` `live`): switch, features,
      URLs, status, secret replacement, setup snippets; user docs in en/de/hi `admin.md`.
- [x] ddev: bun via `.ddev/web-build/Dockerfile`, `web_extra_daemons` → `.ddev/live-sidecar.sh`,
      `location = /live` in `nginx_full/nginx-site.conf`. No Vite proxy needed: the token carries
      the hub's absolute `wss://` URL, and WebSockets aren't bound by CORS.
- [x] Docs: `3-data/live-protocol.md`, `api-reference.md`, both `CLAUDE.md`s.

**Phase 2 — chat, DMs, notifications** — done 2026-12-15. As built:

- [x] Hooks (`hooks/live.php`, three `SpaTheme::HOOKS` rows): `chat_post` → `room:<id>` + owner's
      `user:`, sent at request shutdown because core fires the hook before inserting the row;
      `item_stored` (`item_private = 2`) → `dm`; `enotify_store_end` → `notify`. `SpaTheme::sync()`
      registers them after an update, so existing hubs need no theme re-enable.
- [x] `Chat.php`: `after_id` on messages (closes SERVER-GAPS G3 item 3); `presence` published on
      join/leave; the poll now refreshes `chatpresence.cp_last` (before, core's cron dropped an SPA
      chatter after 3 minutes — a pre-existing bug).
- [x] `chat/store.ts`: events poll at once; 60s safety poll while live; typing indicator via
      `ChatComposer`'s new `onTyping` prop (a bubbling `onInput` wrapper broke the editor's own input).
- [x] `DmPane`, `MessengerView`, HQ `MessageList`, chat nav badge, notifications panel (poll mode).
- [x] `ChatFed.php` `notice()` → `chat_remote` on the bookmark owner's `user:`.
- Verified on ddev with two demo users (temporary room, then dropped; DM deleted): typing shows,
  a chat message arrives in ~85ms, a DM lists in ~1s; with live off, chat falls back to the 3s poll.
  Not exercised in a browser: the chat badge, ChatFed notices and the notifications panel's poll
  mode (ddev's SSE works, so the panel never polls there); their hooks are checked from the CLI.

**Phase 3 — TUI** — done 2026-12-15 (in `hz-rust-tui`, no server edits). As built:

- [x] `solidified-sync/src/live.rs`: one socket task per account beside the `PollingTransport`
      (not a second `Transport`: frames carry ids, so a `notify` frame just kicks the poll, which
      drops to every 10 min while the socket is up). `tokio-tungstenite` (rustls, native roots).
- [x] `solidified-api`: `live_token()` (`None` on `data: null` or a 404 from an older hub),
      `channel_hash()` (`/spa/pconfig` `data.hash`), chat `after_id` (sent with `since`, so older
      hubs still work).
- [x] `chat_watch` joins `room:<id>` with a fresh token; `chat`/`presence` fetch at once, the 5 s
      poll drops to 60 s while joined. `dm` pulls the DM stream; `notify` polls notifications.
- [x] Typing: IPC `chat_typing` out (every 3 s at most, false on send), event `typing` in, shown
      above the input. Presence already came with each fetch.
- [x] Docs: G8 closed; API-ASSUMPTIONS §8; ARCHITECTURE §6/§8.
- Tests: unit + a wiremock hub with a local websocket server (`tests/live.rs`); frames are inline
  there, not captured fixtures. Live on ddev: a chat message 172 ms, typing ~60 ms each way,
  `notify`/`dm` fetched within the second.

**Phase 4 — collaborative editing** — first pass done 2026-12-15: the engine, wiki and notes.
Decided with the user: shared draft + Save (no autosave: a wiki save is a revision), Yjs in the
sidecar, the existing source textarea (no CodeMirror). As built:

- [x] Sidecar rooms (`packages/spa-live/server.ts`): a Y.Doc + awareness per `doc:` topic, seeded
      from `POST /spa/live/seed` (signed), y-protocols binary frames prefixed with the topic,
      read-only enforced (claim `w`), `gen` per room, 10-minute grace after the last member. The
      build bundles it with yjs/y-protocols/lib0 into one `spa-live/server.js` (rolldown, a Vite 8
      dep), so it still deploys as one file.
- [x] PHP (`Handlers/Live.php`): `doc:wiki:<nick>:<rid>:<b64u page>` (view_wiki + the wiki's
      read/write) and `doc:note:<b64u mid>` (owner only); the `collab` feature switch;
      `docSource()` shares `Wiki::pageSource()` with the page GET.
- [x] Client: `lib/coedit.ts` (loads Yjs only once admitted), `lib/collab.ts` (session),
      `RichEditor` `collab` prop (source only, caret-preserving remote edits, every body change
      spliced in, `Y.UndoManager` for our own edits, a "who's here" line). Wiki pages and notes.
- Verified on ddev (two browsers, a temporary wiki): ~50 ms each way, undo keeps the other's text,
  Save publishes the shared text; with live off the editor is unchanged and Yjs never loads;
  Solid dev runtime clean.
- Known ceilings: a sidecar restart or a room past its grace drops unsaved shared edits (clients
  restart from the saved version; their own unsynced copy is discarded by `gen`); awareness names
  are client-supplied; a format change (FormatSelect) isn't shared; no remote cursors.
- [x] Excalidraw (2026-12-15): cloud `.excalidraw` files (decided with the user over a
      link-shared board), `doc:file:<nick>:<b64u path>`, images uploaded beside the scene. Verified
      on ddev (two browsers): shapes both ways at full size, a pasted image reaches the other
      canvas, Save writes the file; live off opens and saves as before; dev runtime clean.
      Ceilings: no remote pointers; every pointer move with a changed version goes out (no
      throttle); a renamed file starts a new room; images pasted while live stay in the cloud
      even if deleted from the drawing.
- [x] Cards kanban (2026-12-15): an ids-only `cards:<nick>` event topic, not a `doc:` room — the
      board's state is the cards themselves, so "changed, refetch" is all it needs. Verified on
      ddev: sam's open board shows robin's new card in ~135 ms, follows a move, drops a delete.
      The writer refetches its own echo once (harmless).
- [x] WYSIWYG co-editing in `RichEditor` (2026-12-15): kept the source text as the shared state
      — the surface echoes into it on every input (no debounce while co-editing), a remote change
      re-renders with the caret mapped through the rendered-text diff, undo stays Yjs's. Offered
      only while the text round-trips cleanly. Verified on ddev (two browsers, one at 360px): ~30 ms,
      concurrent edits at different spots both kept, undo only our own words. Ceilings: a remote
      change mid-IME-composition ends the composition; the whole surface re-renders per remote
      change (embeds re-hydrate).

**Phase 5 — solidified-plus**

- [x] `hubzilla-docker` (2026-12-15): the sidecar runs **inside the app container** rather than as a
      compose service — same web root, same secret, PHP's default `127.0.0.1:7789` — so nothing
      needs seeding. Bun (amd64/arm64; arm/v7 has no build and runs without live) +
      `mod_proxy_wstunnel` in the image, `ProxyPass /live` in `apache-config.conf`, `hz-live`
      (`live-sidecar.sh`) kept alive by `startup.sh`. Verified: image builds, a token's `hello`
      arrives through Apache. Not yet run against a full compose stack with a cloned hub.
- [ ] Optional, off by default: theme `cron` hook that starts the sidecar where `proc_open` is
      allowed and `bun` exists (for VPS hubs without systemd access).

### Known ceilings (deliberate — mark with `ponytail:` comments when built)

- Typing lives only in the sidecar. Presence of live SPA chatters reaches `chatpresence` through
  the heartbeat (2026-12-18), so classic viewers see them, but a leave lands up to 30s late.
- Publish is fire-and-forget: an event lost on a sidecar restart is caught by the 60s safety poll,
  not replayed. Upgrade path: per-topic sequence numbers with a catch-up fetch.
- One sidecar process per hub; no horizontal scaling. Fine at Hubzilla hub sizes.

### Verification (when this gets picked up)

- Sidecar stopped: siteinfo has no `live` block within 60s, every module behaves exactly as before.
- Tampered or expired token → upgrade refused; a token for room A can't subscribe to room B.
- A remote (OWA) visitor gets a token for a room they may chat in, is refused one they may not,
  and is refused any `user:` topic.
- Two browsers in one room: a message appears in the other in <200ms; kill the sidecar mid-chat,
  confirm messages still arrive via polling, and that the client reconnects when it's back.
- Memory: 300 simulated clients in one room, RSS stays under ~100 MB; a stalled client gets dropped.

## Collaborative editing (Yjs + y-websocket)

**Status: engine + wiki/notes built (2026-12-15, Live layer Phase 4); the design below is the original plan, kept for its reasoning — where they differ, Phase 4's notes and `3-data/live-protocol.md` win (shared draft + Save instead of the 5 s persist, no y-leveldb, no y-indexeddb: a client's local copy would merge twice into a re-seeded room).** Delivered by the Live layer above, which changes three
things here: the server is Bun (`packages/spa-live/`), not Node (`packages/collab-server/`, `ws`,
and the ddev Node bump are dropped); the token is `/spa/live/token` with a `doc:` topic, not
`/spa/collab/token`; and the feature only switches on when siteinfo advertises `live`. The design
below otherwise stands. This entry covers the transport and authorization layer only —
no editor is bound to it. Wiring an actual surface is a follow-up per surface.

Several editing surfaces are single-user today (notepad, wiki, articles, webpages, excalidraw
scenes) and two people cannot edit the same document at once. Hubzilla's backend is PHP with no
realtime transport — the app currently fakes liveness with 3s polling (`src/modules/chat/store.ts`)
and an SSE endpoint for notifications (`NotificationsAside.tsx:974`).

### Design decisions already made

- **y-websocket, not a polling provider.** Two cheaper rungs were considered and rejected: (a)
  mtime polling with a "someone else is editing" banner and a save-conflict merge, ~40 lines and no
  CRDT at all; (b) a custom Yjs provider riding HTTP polling against a PHP blob-store endpoint, no
  new process. Sub-100ms sync was the requirement, so rung (c) won. The cost is real and stays
  written down here: a Node process to run, supervise, and TLS-terminate alongside PHP, in dev and
  in production.
- **Node knows nothing about Hubzilla permissions.** PHP mints a short-lived HMAC token; Node
  verifies it. One `hash_hmac` line each side — no shared DB, no per-connection PHP round-trip, no
  cookie forwarding across ports.

  ```
  browser                     PHP (/spa)                  Node (:1234)
     │  GET /spa/collab/token?doc=wiki:abc
     │─────────────────────────►│ requireLoggedIn()
     │                          │ resolve doc → perm check
     │◄─── {url, room, token,   │ HMAC(room|xchan|exp|write)
     │      user:{name,color}}  │
     │  ws://…/collab?room=…&token=…                     │
     │──────────────────────────────────────────────────►│ verify HMAC
     │                          │◄── GET /spa/collab/content (seed, server token)
     │◄═══════ y-protocol sync + awareness ═════════════►│
     │                          │◄── POST /spa/collab/persist (5s debounce)
  ```

- **Rooms are seeded server-side, not client-side.** Node fetches the current content from PHP on
  room creation and applies it before accepting any client. If clients seeded, two simultaneous
  first-joiners would each insert the document body and Yjs would faithfully merge both copies.
- **Hubzilla stays the source of truth.** The Y.Doc is live editing state only. On a 5s debounce
  after the last edit Node POSTs the flattened content back to PHP, which writes it through the
  owning resource's normal save path — so the classic web UI, federation, and every non-SPA client
  see the result.
- **Read-only is enforced in Node**, not the client: a connection whose token carries `write:false`
  receives sync messages but its inbound update frames are dropped.
- **Awareness (live cursors, presence) is free** — it ships with Yjs, no extra work.
- **`y-indexeddb` gives offline-first for free** and composes with the existing offline layer:
  edits made while the daemon is down merge on reconnect rather than being lost.

### Implementation shape

**New workspace package `packages/collab-server/`** (`packages/*` is already globbed by the root
`workspaces` field):

- `package.json` — deps `yjs`, `y-websocket`, `ws`, `y-leveldb`; a `start` script.
- `src/server.mjs`, ~150 lines:
  - `ws` server; on `upgrade`, parse `room` + `token`, verify HMAC against
    `process.env.COLLAB_SECRET`, reject 401 on bad signature or expiry.
  - `setupWSConnection` from `y-websocket/bin/utils.js` for the protocol itself.
  - `y-leveldb` persistence so a crash doesn't lose in-flight CRDT state.
  - Room-create hook seeding from `GET {HUB_URL}/spa/collab/content?room=…` with a server-signed
    token; debounced `POST {HUB_URL}/spa/collab/persist`.
- `README.md` — env vars, a systemd unit, and the nginx `location /collab` upgrade block.

**New handler `packages/spa-core/php/Api/Handlers/Collab.php`** — follows the existing shape
(`Handlers/Notes.php` for style, `Api/Auth.php` + `Api/Response.php` for the helpers):

- `GET /spa/collab/token?doc=<type>:<id>` — `Auth::requireLoggedIn()`, resolve the doc ref through
  the owning resource's existing permission check, return
  `{ url, room, token, exp, write, user: { xchan, name, color } }`.
- `GET /spa/collab/content?room=…` and `POST /spa/collab/persist` — server-token only.
- Secret from `Config::Get('spa','collab_secret')`, auto-generated with `random_bytes(32)` on first
  read; `Config::Get('spa','collab_url')` for the ws endpoint. Both admin-settable.
- A `DOC_TYPES` map (`wiki`, `notes`, `webpages`, …) pairing each doc type with its resolver and
  permission check, so adding a surface later is one array entry rather than a new endpoint.

**Edits:**

- `packages/spa-core/php/Api/Router.php` — one line, `'collab' => Handlers\Collab::class`.
- `packages/spa-core/src/lib/collab.ts` (new) — `createCollabDoc(docRef)` → `{ ydoc, awareness,
  status }`, fetching the token via the existing `apiFetch` (`lib/fetch.ts`), wiring
  `WebsocketProvider` + `IndexeddbPersistence`, registering `onCleanup`. Reachable as
  `@utsukta/spa-core/lib/collab` — the existing `./lib/*` export glob already covers it, so
  `packages/spa-core/package.json` needs no change.
- Root `package.json` — add `yjs`, `y-websocket`, `y-indexeddb`; a `collab:dev` script.
- `vite.config.ts` — add `"/collab": { ...hubProxy, ws: true }` to `server.proxy`.
- `build-sw.mjs` — `/spa/collab/token` must be `NetworkOnly` (short-lived tokens must never be
  served from cache), alongside the existing `POLL_URL` NetworkOnly entry.
- `hz-ddev/.ddev/config.yaml` — bump `nodejs_version` from `"16"` to `"20"` (y-websocket needs it),
  add `web_extra_daemons` for the server and `web_extra_exposed_ports` for 1234.
- `hz-ddev/.ddev/nginx_full/nginx-site.conf` — `location /collab` with `proxy_pass`,
  `Upgrade`/`Connection` headers, and a long `proxy_read_timeout`.
- `src/docs/dev/en/collab.md` (new) + a link in `src/docs/dev/en/index.md`.

### Known ceilings (deliberate — mark with `ponytail:` comments when built)

- A Node process is now a hard runtime dependency of the feature. If it is down, collaborative
  surfaces must degrade to single-user editing rather than breaking — the client needs that
  fallback path, and it is the main reason not to bind an editor in the same pass.
- Persistence is a 5s debounce, so a crash can lose up to 5s of edits from Hubzilla's DB (not from
  the CRDT — `y-leveldb` still has them). Upgrade path: shorten the debounce or persist on last
  client disconnect too.
- No per-document locking against non-SPA writers. Someone editing the same wiki page from the
  classic web UI while a room is live will have their write clobbered by the next debounce.
  Upgrade path: compare-and-swap on the resource's revision in `persist`.
- Only Yjs-bindable formats can ever be collaborative: text, code, markdown, and (with
  hand-written glue) excalidraw. Spreadsheets, docx, pdf, epub and 3D have no binding and stay
  read-only.

### Follow-ups (increasing cost)

- CodeMirror 6 + `y-codemirror.next` for notepad and wiki — the cheap one, a real binding exists.
- Hand-written glue for excalidraw scenes via `updateScene` + `onChange` — no official binding.
- ProseMirror/TipTap for the BBCode composer in `src/shared/editor` — biggest payoff, but means
  replacing the editor core.

### Verification (when this gets picked up)

- `ddev restart`, confirm the daemon is up: `ddev exec curl -sI localhost:1234`.
- Token endpoint rejects an anonymous caller (401) and returns a signed token for a logged-in one:
  `ddev exec curl -s '…/spa/collab/token?doc=notes:1'`.
- Tamper check — flip one byte of the token, confirm the ws upgrade is refused with 401.
- Convergence: a scratch page opening two `createCollabDoc("notes:1")` instances against the same
  room in two tabs; type in one, assert the other's `ytext.toString()` matches within 200ms and
  that both awareness states list two users.
- Persistence: edit, wait 6s, confirm the note body changed in the DB
  (`ddev mysql -e "select body from item where …"`), and that a hard reload with the room evicted
  from Node re-seeds the same content.
- Offline: kill the daemon mid-edit, keep typing, restart it, confirm the offline edits merge in
  rather than being lost.
- Read-only: mint a token with `write:false`, confirm remote edits arrive but local ones never
  propagate.

## Per-user SMTP credentials for share/invite email

**Status: planned, not started.** Researched in depth; deliberately not built.

Share and invite email currently goes out through the site mailer — `z_mail()` → `Zotlabs\Lib\Mailer`
→ the `email_send` hook, which the bundled `phpmailer` addon implements with site-wide SMTP
(`config` family `phpmailer`) — with the sending user's address as `Reply-To`
(`packages/spa-core/php/Api/Handlers/Share.php`). That needs no credentials and is what ships today.

The open question is whether a user should be able to supply **their own** SMTP server so the mail
genuinely originates from their mailbox (the practical driver is deliverability: a `From:` on a
domain the hub isn't authorised to send for fails SPF/DMARC and lands in spam). Doing that means
storing a reusable credential, which is why this is written down rather than built.

**Read the three findings below before designing anything** — each one contradicts the obvious
approach, and two of them are invisible unless you go looking in core.

### Findings that constrain the design

**1. Hubzilla built this, then removed it.** `Zotlabs/Update/_1242.php` is a migration that finds
every `pconfig` key matching `%password%` holding an encrypted envelope, decrypts it with
`Config::Get('system','prvkey')`, and rewrites it with `obscurify()`:

```php
$v = crypto_unencapsulate($a, Config::Get('system', 'prvkey'));
set_pconfig($pp['uid'], $pp['cat'], $pp['k'], obscurify($v));
```

`obscurify()` is `str_rot47(base64url_encode($s))` (`include/text.php:4127`). ROT47 — keyless,
trivially reversible, anti-shoulder-surfing only. So site-key encryption of pconfig secrets was
*deliberately reverted*. Every credential-storing addon (`dwpost`, `ljpost`, `wppost`, `ijpost`)
uses `obscurify()`; the OAuth addons (`twitter`, `statusnet`, `pumpio`) store tokens in plain text.
That is the de-facto bar. Clearing it is fine — recreating the design core walked away from is not.

**2. pconfig replicates to every clone hub, with no sensitive-key filter.**

- Outbound: `Libsync.php:90-95` ships `App::$config[$uid]['transient']`, which `PConfig::Set`
  stages on *every* `set_pconfig()` call (`PConfig.php:225-234`).
- Inbound: `Libsync.php:241-273` writes each cat/key straight back via `set_pconfig()`.
- `include/import.php:166` copies the whole `pconfig` table on channel import.

There is no allowlist or denylist. Directly below, at `Libsync.php:102-110`, the *channel* record
strips `channel_prvkey`, `channel_password` and `channel_salt` via a `$disallowed` array — so the
exclusion mechanism exists and is pointedly not applied to config. A plaintext secret in pconfig is
therefore handed to the admin of every hub hosting a clone of that channel. This is almost certainly
*why* `_1242` exists: an envelope encrypted to hub A's key is undecryptable garbage on hub B, so
site-key encryption broke clone sync by construction.

**3. The `email_send` hook carries no uid, so it cannot be used.** `Mailer.php:60` and
`Enotify.php:787` both pass only `fromEmail, fromName, replyTo, additionalMailHeader, toEmail,
messageSubject, htmlVersion, textVersion, sent, result`. `toEmail` is the recipient's
`account_email` (`Enotify.php:756`), not the sender. `Enotify` even has `$recip['channel_id']` in
scope — it assigns it to `$datarray['uid']` at `:525` — and still doesn't pass it into the mail
params. A per-user mailer hook literally cannot tell whose credentials to use, so call the mailer
directly from the share path instead of hooking.

### Design decisions already made

- **Scope: share/invite mail only.** Password reset (`Handlers/PasswordReset.php`), notifications
  (`Enotify`) and all system mail stay on the site mailer. This is a security boundary, not just
  scope — a misconfigured or hostile user SMTP server must never be able to intercept or silently
  drop account-recovery email.
- **Providers: arbitrary/self-hosted SMTP**, which is what forces a stored password. If the provider
  mix ever narrows to Gmail/Outlook, **OAuth2 (XOAUTH2, supported by PHPMailer) is the better
  answer** — a refresh token is revocable from the provider, scoped send-only, and not a reusable
  account password.
- **Key location: `.htconfig.php`**, alongside `$db_pass`, never the database. `system.prvkey` lives
  in the `config` table (`include/channel.php:113-118` → `Config::Set`), so encrypting with it gives
  *zero* protection against a DB dump: ciphertext and key come out of the same file.

### Implementation shape

**The `.htconfig.php` scope trap.** `.htconfig.php` is `@include`d **inside `function sys_boot()`**
(`boot.php:669`), so a plain `$smtp_master_key = '…'` there is function-scoped and unreachable from
handler code. It must be written as a superglobal:

```php
// .htconfig.php — 32 random bytes, base64
$GLOBALS['utsukta_smtp_key'] = '…';
```

Do **not** use `App::$config['system'][...]`: that file's own header documents DB values overriding
config keys set there, which would let anyone with a `config`-table write swap the key.

**No key configured ⇒ the feature is disabled and the UI says so.** Never fall back to plaintext.

**Storage.** pconfig cat `spa`, key `smtp` — deliberately *not* containing the word `password`, so a
future core migration doing `WHERE k LIKE '%password%'` (as `_1242` did) can't mangle it. The value
is `v1:` + base64 of `nonce || ciphertext` over a JSON object holding *all* fields together
(`host, port, security, username, password, verified_host`), so a clone hub receives one opaque
value that leaks nothing — not even the hostname.

- Cipher: `sodium_crypto_aead_xchacha20poly1305_ietf_encrypt()`. Verified available on the target
  (`sodium=1`, `openssl=1`, PHP 8.3.31).
- AAD: `uid . ':v1'`, so a ciphertext row can't be replayed into another user's account.
- Clone semantics: credentials are hub-local and re-entered per hub. That's correct anyway — SMTP
  config is hub infrastructure, not channel identity. Say so in the UI.

**Handler** — `Handlers/SmtpSettings.php` + a Router entry:

```
GET    /spa/smtp          → { configured, host, port, security, username, verified_at }  ← never the password
POST   /spa/smtp          → save + verify  { host, port, security, username, password? }
POST   /spa/smtp/test     → verify only, persist nothing
POST   /spa/smtp/delete   → clear
```

Every one of these is load-bearing:

- **Write-only secret.** GET returns `configured: true` and metadata; the password never leaves the
  server. An empty `password` on POST means "keep the stored one".
- **SSRF.** Reuse the existing `Concerns/ValidatesRemoteHost` trait — it already rejects
  private/loopback/link-local ranges *including* IPv4-mapped IPv6 (`::ffff:10.0.0.1`), the case
  naive checks miss.
- **DNS rebinding.** `ValidatesRemoteHost` resolves an IP, but PHPMailer re-resolves on connect — a
  TOCTOU. Connect to the *validated IP* and pin the hostname for cert verification via
  `SMTPOptions => ['ssl' => ['peer_name' => $host]]`.
- **Port allowlist**: 587 and 465 only.
- **TLS mandatory**; `security` ∈ {`tls`, `ssl`}. Never expose the phpmailer addon's `noverify`
  option per-user — disabling cert verification is defensible as a site-admin choice, never as a
  user-supplied one.
- **Credential-theft-on-host-change** — the non-obvious attack. An attacker who can change the
  stored host (CSRF/XSS) and trigger a send makes the hub `AUTH LOGIN` the victim's stored password
  to *their* server. Keep `verified_host` in the blob and **clear the stored password whenever
  host/port/username changes**; never send a secret to a host it wasn't verified against.
- **Auth-failure backoff.** Repeated wrong-password sends can get the user's real mailbox locked by
  their provider. Track consecutive failures in `Cache` and stop until they re-save.
- Relay abuse is already covered by `Share.php`'s existing 20/hour per-uid throttle, and the blast
  radius is the user's own mailbox.

**Sending.** Add `phpmailer/phpmailer` to `src/composer.json` (which already carries real deps such
as `minishlink/web-push`) rather than reaching into `addon/phpmailer/PHPMailer/src/` — the feature
must not depend on an addon being installed. In `Share.php`, after the existing same-origin and
recipient validation: if the sender has verified SMTP config, send via their server with `From` =
their address; otherwise fall back to the current `z_mail()` path unchanged.

**UI.** A dedicated settings section (not Integrations — that page is app install/uninstall), built
on `useSectionForm` (`src/modules/settings/store/useSectionForm.ts`); note its rule that queries
seeding uncontrolled inputs must set `refetchOnWindowFocus: false` or a background refetch clobbers
unsaved edits. The password field renders empty with a "configured" indicator, never a masked stored
value. Two notices, because users will otherwise assume more protection than exists:

- *Use an app-specific password, not your main account password.*
- *This hub can technically decrypt these credentials — the key is on the server. Encryption
  protects against a database leak, not against this hub's administrator.*

### What this protects against, and what it doesn't

| Threat | Protected? |
|---|---|
| DB dump / SQLi exfiltration | **Yes** — key is outside the DB |
| Credentials leaking to clone-hub admins | **Yes** — they hold undecryptable ciphertext |
| API / response leakage | **Yes** — write-only, never returned |
| SSRF into the internal network | **Yes** — `ValidatesRemoteHost` + port allowlist |
| Password stolen by an attacker-controlled host | **Yes** — re-verification required on host change |
| Full server compromise | **No** — the key is on the box |
| Malicious hub administrator | **No** — same reason |

If either of the last two matters for your users, the answer is not better storage — it's OAuth2,
which was ruled out only because arbitrary/self-hosted SMTP has to work.

### Known ceilings (deliberate — mark with `ponytail:` comments when built)

- `ponytail: ciphertext still rides the clone sync (Libsync.php:90-95). Harmless — no clone can
  decrypt it — but a dedicated non-synced table is the upgrade if it must never leave the hub.`
- `ponytail: one master key, no rotation. The v1: prefix is the version hook; add re-encrypt-on-read
  when a second key version exists.`
- Password-only auth. XOAUTH2 is the upgrade path when the provider mix allows it.

### Verification (when this gets picked up)

- With no `$GLOBALS['utsukta_smtp_key']` set: the settings section renders disabled and POST 403s —
  never silently stores plaintext.
- Round-trip a save, then read the raw row
  (`ddev mysql -e "select v from pconfig where cat='spa' and k='smtp'"`) and confirm it is opaque
  `v1:` base64 with no hostname or password visible.
- AAD binding: copy one user's ciphertext into another uid and confirm decryption *fails* rather
  than yielding the first user's credentials.
- `GET /spa/smtp` contains no password field under any input.
- SSRF cases, via the ddev CLI harness (one case per process — `Response::error()` exits; see the
  `share_test.php` pattern): `localhost`, `127.0.0.1`, `10.0.0.5`, `::ffff:127.0.0.1`, and a public
  hostname with a private A record must all be rejected; port 2525 rejected, 587/465 accepted.
- Host-change invalidation: save verified config, change only the host, confirm the stored password
  is cleared and sending is refused until it's re-entered.
- End-to-end against a local catcher (MailHog/Mailpit) on an allowlisted port: share email arrives
  with the user's `From`; delete the config and confirm the same share falls back to `z_mail()`.
- Scope isolation: trigger a password reset and confirm it still goes through the site mailer.

## Inbound group posts from Lemmy/Mastodon (mention-tag delivery)

**Status: planned, not started.** Outbound already works (a public post mentioning a Lemmy
community; `group_only` narrows delivery — `4-features/group-only-delivery.md`). This is the
other direction: fediverse users posting *into* a Hubzilla group.

### Findings (core, verified 2026-12-08)

- A group is a channel with pconfig `system/group_actor = 1` (set by the forum roles via
  `channel_type: 'group'`, `include/channel.php:373`); it federates as AP `type: Group`
  (`Zotlabs/Lib/Activity.php:1334`) and remotely as `xchan_pubforum = 1`.
- Core accepts a new group thread **only as a DM**: `tag_deliver()` (`include/items.php:2637`)
  handles `item_private = 2` and wall-to-wall posts, and `Module/Item.php:600` already rewrites a
  W2W post to a group into a DM. Both then call `start_delivery_chain(..., $group = true)`, which
  re-posts the item owned by the group (`resource_type = group_item`, uuid from `mid#group_item`)
  with the group's own default ACL.
- `!forum` / `@forum+` tag delivery was deprecated in core (`8640e6d1d`, 2020-12-18): the bang-tag
  block in `tag_deliver` is commented out and `tgroup_check()` (`items.php:3012`) returns true only
  for DMs, follow-ups on relayed threads, and already-known items.
- So a Lemmy/Mastodon post `to: [group, Public]` (Lemmy adds `audience: group`) is stored as
  public (`Activity.php:2751`), is accepted only if the sender has `send_stream` or the group has
  `permit_all_mentions`, and is **never relayed** to the group's members. Only a Mastodon
  "direct" post that addresses just the group gets through (`Activity.php:~2800` upgrades it to a DM).

### Implementation shape

- Original idea (superseded by the pubcrawl approach below): in spa-core, not core, treat a **public top-level post that addresses a group** (body `Mention`,
  `to`/`cc`, or `audience`) as a group submission when the sender has `post_wall`, and run the
  same `start_delivery_chain($group, $item, $id, 0, true)` the DM path uses. Candidate hooks:
  `tagged` (fires in `tag_deliver` after a matched body mention, `items.php:~2870`, but only
  after storage) — check whether the inbound `Activity::store` path offers an earlier one, since a
  post with no `send_stream` is dropped before `tag_deliver` runs.
- Opt-in per group (a group setting), since core removed bang tags on purpose (spam, duplicate
  delivery) and has a half-finished revival (`da034045c`). Honour `system/max_tagged_forums`
  (default 2).
- The relayed copy keeps the group's own `view_stream` scope, so a public forum stays public —
  Lemmy needs that.
- New hook row in `SpaTheme::HOOKS`: registers itself after an update (`SpaTheme::sync()`).

**Better place: pubcrawl, not a spa-core hook.** spa-core has no hook before `Activity::store`,
so a post the group has no `send_stream` for is gone before any theme code sees it. pubcrawl's
`Mod_Inbox.php:564` holds the decoded `$item` per recipient channel just before
`Activity::store()`. There, for a local `group_actor` channel that the activity addresses
(`audience`, `to`/`cc` or a `Mention` tag) on a top-level post, set `$item['item_private'] = 2`.
Core then takes its existing DM path unchanged: `Activity::store` requires `post_mail`
(`Activity.php:2934`), and `tag_deliver` checks `post_wall`, relays with the group's own ACL and
hides the original. No core change. Risk to check: Lemmy comments reply to the original mid, which
core stores hidden, so confirm they still reach the relayed thread (core's Mastodon-DM-to-group
path has the same shape, so test that first). pubcrawl is upstream (`hzaddons`): do it as an
upstream merge request, not a local fork.

### Open question (check before building more)

Lemmy expects a community to `Announce` the member's original `Create`. Hubzilla's top-level relay
is a fresh `Create` **authored by the group itself** (`start_delivery_chain`,
`items.php:~3461`: `author_xchan = owner_xchan = group`). Lemmy may reject or misattribute that.
Before patching, check how a real Lemmy instance renders a Hubzilla group thread. If it needs
fixing, pubcrawl's `encode_activity` hook can emit `Announce(original)` for `Notifier tgroup`
items going to AP followers.

### Background: group specs (FEPs, checked 2026-12-08)

ActivityPub itself only defines the `Group` actor type and `to`/`cc`/`bto`/`bcc` addressing. It
says nothing about membership, join approval or members-only content. Groups are specified in FEPs:

- **FEP-1b12, Group federation** (Lemmy, Friendica, NodeBB, Mbin): the group re-broadcasts each
  member post as `Announce(Create)` to its followers. It is written for public groups. Lemmy's
  private communities add `manuallyApprovesFollowers` and signed fetch on top of it.
- **FEP-400e, Publicly-appendable collections**, and **FEP-171b, Conversation Containers** (the
  streams family): the group owns each conversation as a collection, and posts are added to it
  with `Add`. Hubzilla's `target: Collection` plus `Add` follows this model. Private groups
  already exist on top of it.
- **FEP-db0e, Authentication mechanism for non-public groups**: a draft add-on to 400e. Fetches
  from a private group's server must carry an HTTP signature (from any actor on the fetching
  server) so the server can check membership. Whether it has been finalised is unverified.

So the real gap is **two competing group models**, not public versus private: Hubzilla is
400e/171b-style, Lemmy is 1b12. A pubcrawl bridge has to speak 1b12 (`Announce`) to Lemmy servers
and keep `Add`/collections towards Zot and streams servers. The SocialHub discussions agree on the
shape of a private group: a public profile, approval to join, content only to approved followers,
signed fetch. Lemmy's RFC and FEP-db0e both follow it. Read "How do we handle Groups (Reconciling
FEP-400e and FEP-1b12)?" before writing the patch; someone may have settled this already.

**That thread (read 2026-12-08; 61 posts, 2024-04 to 2024-11)** reached no consensus ("evenly
split", in the last informal poll). Participants: Lemmy (nutomic), NodeBB, Mitra (silverpill),
Friendica, Discourse, Smithereen. No Hubzilla maintainer took part. Useful points:
- **Lemmy won't change**: "we are not going to rewrite the Lemmy federation". So 1b12 `Announce`
  is what Lemmy will always need from us. The thread never says how Lemmy treats an incoming `Add`.
- **silverpill's reconciliation proposal (post 41)**: both camps support FEP-7888 `context`;
  400e implementations move to Conversation Containers (FEP-171b, published 2024-11); 1b12
  implementations add a `target` (the context collection) to their `Announce`. "Consumers can
  easily accept both." A second suggestion (post 43) is to send both: the group sends `Announce`,
  and the context owner sends `Add`.
- **Moderation**: a group removing someone else's post should send `Remove`, not `Delete`. This
  was broadly agreed, and Lemmy already does it ("Delete for your own posts, Remove for mod
  actions"). Check what a Hubzilla group's moderator delete federates as.
- **Friendica's private groups** (1b12-based) get the member list from the group's `followers`
  collection with a signed request. This is the same signed-fetch idea as FEP-db0e and Lemmy's RFC.
- **Hubzilla is a hybrid, not plain 1b12** (checked in core). nutomic counted Hubzilla as a 1b12
  user in 2024, but the code shows otherwise:
  - top-level relays are a new `Create` by the group, with the original wrapped in `[share]` and
    `target` set to the conversation collection (`items.php:~3420-3465`);
  - only comments go out as `Announce` (`tag_deliver`, `items.php:~2745`).

  So the bridge work is the top-level post: send 1b12's `Announce(Create)` to AP followers, maybe
  alongside the current object, as in post 43.

Links: https://w3id.org/fep/1b12 ·
https://socialhub.activitypub.rocks/t/fep-db0e-authentication-mechanism-for-non-public-groups/4197 ·
https://socialhub.activitypub.rocks/t/how-we-handle-groups-reconciling-fep-400e-and-fep-1b12/4088

### Follow-up: Lemmy private communities (Lemmy 1.0, alpha as of 2026-12)

Design: LemmyNet/rfcs `0005-private-communities.md` (merged 2024-07).
- The Group is publicly fetchable and marked `manuallyApprovesFollowers: true`. A `Follow` stays
  pending until a mod sends `Accept`.
- Content goes only to approved followers and is **not public**. `verify_is_public()` rejects
  public content in a private community, and non-public content in a public one.
- Fetches must carry an HTTP signature, and access is effectively per instance.

What Hubzilla needs:
- **Advertising its own private groups**: already done. `Activity.php:~1337` emits
  `manuallyApprovesFollowers = !autoperms`, so `forum_restricted`/`forum_private` look right.
- **Following and receiving**: should work as is. Follow/Accept is ordinary pubcrawl connect, and
  non-public announces are stored as `item_private = 1`, allowed by `send_stream`. Verify.
- **Posting into a private Lemmy community**: `group_only` keeps posts public, so Lemmy will reject
  them. When the mentioned group has `manuallyApprovesFollowers`, send a non-public post with ACL
  = that community. pubcrawl's `pubcrawl_encode_addressing()` (`pubcrawl.php:1284`, "private
  activity" branch) addresses it. It may also need `audience` = community added there. The flag
  isn't cached on the xchan today: store it at follow time, or read the actor.
- **Signed fetch**: Lemmy authorises the instance whose follower was approved, so confirm Hubzilla
  signs those fetches as the following channel (or at least from the same instance).
- **Lemmy users posting into a Hubzilla restricted forum**: the pubcrawl inbox change above covers
  this; it applies to non-public posts as well as public ones.

### Verification (when this gets picked up)

- ddev: `utsuktaspike` as a group; a public post from `utsuktafriend` mentioning it (not a DM)
  must reach `utsuktathird`, a member who isn't connected to the author.
- A `*.test.php` beside the handler: public+mention+`post_wall` → relayed; without `post_wall`,
  inside a `[share]`, or over `max_tagged_forums` → not relayed; group setting off → not relayed.



## ActivityPub features to port from Forte

**Status: planned, not started.** Forte (`../forte`, Mike Macgirvin's fork of the same lineage,
v26.12.21) has ActivityPub in core (`src/Lib/Activity.php`, `src/Lib/ActivityPub.php`,
`src/Module/Inbox.php`) and is ahead of Hubzilla core + pubcrawl in a few places. This entry lists
what is worth porting, split by where it can live. Studied 2026-12-21.

### Design decisions already made

- **Port features, not the implementation.** Forte's `Activity.php` depends on 19 `Code\…`
  classes and on schema Hubzilla lacks (`xchan_type`, `item.replyto`/`approved`/`sender`,
  `abook_rself`, `hubloc_openwebauth`); its xchan hashes are `did:key` based, so a transplant
  would re-key every connection. Core's `Activity.php` also builds Zot6 packets, so swapping it
  changes Hubzilla↔Hubzilla federation too.
- **Don't port Forte's relayed-Announce check.** `Inbox.php:161-169` (commit `ff96cc1a3`, the same
  advisory as hzaddons `a4b5a0e2`) 403s a Lemmy relay whose actor is already known and accepts
  an unknown actor unverified. The `pubcrawl-fix-for-lemmy` branch (fetch the activity from its
  origin) is better on both counts.
- **Keep LD signatures.** Forte dropped `RsaSignature2017` verification; Mastodon still uses it
  on forwarded replies.
- Skip portable identities, nomadic locations and the Nomad protocol: they come with Forte's schema.

### In spa-core (hooks, no pubcrawl change)

Outbound through core's `encode_item` (`Zotlabs/Lib/Activity.php:783`) and `encode_activity`
(`:1229`), which fire before pubcrawl signs and queues; inbound through `decode_note` (`:2774`,
raw `$act` + the item row about to be stored) and `can_comment_on_post` (`include/items.php:347`).
Each is a new row in `SpaTheme::HOOKS` + a `src/hooks/<file>.php`.

1. **Interaction policies, outbound** (first to build): add `interactionPolicy`
   (`canReply`/`canLike`/`canAnnounce` with `automaticApproval`) and `canReply`, derived from the
   item's `comment_policy` and `comments_closed`. Port of Forte's `getInteractionPolicy()`
   (`forte/src/Lib/Activity.php:1790-1829`) and `:1591-1601`. Core keeps sending its own
   `commentPolicy` (`:654`).
2. **Interaction policies, inbound**: read `interactionPolicy`/`canReply` into
   `$s['comment_policy']` or `comments_closed`, so the reply box hides on GoToSocial and
   Mastodon 4.4+ posts that refuse replies. Port of `forte/src/Lib/Activity.php:4183-4210`.
3. **Unlisted posts**: a composer toggle stores an SPA postopt (as `group_only` does); the hooks
   move `as:Public` from `to` to `cc` on both the object and the wrapping activity. Forte:
   `Activity::getPostopts()`, `ActivityPub.php` `notifier_process`.
4. **Outbound mention rewriting**: `@Display Name` → `@user@host` in the federated `content` only.
   Forte: `Activity::rewrite_mentions_sub()`.
5. **Context-collection reply discovery**: add Forte's `context` walk (`findInContext`,
   `isInCollection`, `fetch_replies`) as a source in `Concerns/FetchesRemoteReplies.php`, next to
   Mastodon `replies` and the Lemmy comment-list fallback. Covers Forte/Streams Conversation
   Containers (FEP-171b/400e/7888).
6. **Event fields**: keep more of an incoming Event in `decode_note` (location, end time,
   timezone) and emit them in `encode_item`. Fields only; RSVP flows are inbox work (below).

### Needs pubcrawl or core (upstream merge requests, not spa-core)

- **FEP-8b32 proofs ahead of HTTP signatures** in `Mod_Inbox.php` (pubcrawl has the TODO at
  `:78`; Forte `Inbox.php:85-100`). Fits beside the origin-fetch fallback.
- **Multibox delivery (FEP-0499)**: one signed POST per remote server for private recipients.
  Replaces pubcrawl's `notifier_hub` delivery, so an spa-core hook would double-deliver.
  Forte: `ActivityPub.php` `notifier_process`, `Inbox.php` multibox branch.
- **GoToSocial reply approval** (reply requests, `approvedBy`): inbox handling. Without it our
  replies to a manual-approval post stay pending on the GoToSocial side, as today.
- **Event collections and `Invite`/`Accept` RSVP handling**: inbox plus an ActivityStreams route
  (Forte `Apgateway.php`, `encode_event_collection`).
- **Outbound object proofs on every activity** (Forte signs activity and object with
  `JcsEddsa2022`); post-quantum `Mldsa44Jcs2024` is behind a toggle in Forte, wait.

### Known ceilings (deliberate — mark with `ponytail:` comments when built)

- New hook rows only register on the first SPA request after an update.
- An already-delivered post served from pubcrawl's `ObjCache` keeps its old shape until edited.
- `encode_item` also runs for Zot6: extra fields are harmless there, but check unlisted
  (`as:Public` in `cc`) against a second Hubzilla hub.

### Verification (when this gets picked up)

- ddev two hubs + lemmy-ddev (`../hz-ddev2/seed/seed-all.sh`): a post with comments restricted
  carries `interactionPolicy`; an unlisted post shows `as:Public` in `cc` and still reaches
  hz-ddev2 over Zot6.
- Inbound: a captured GoToSocial/Mastodon 4.4 object with `canReply` limited to followers sets
  `comment_policy`, and `can_comment` is false for a non-follower in `/spa/display`.
- A `*.test.php` per hook on synthetic encode/decode arrays (no network), like
  `GroupOnly.test.php`.

## Voice and video in chatrooms (LiveKit)

**Status: planned, not started (2026-12-22).**

Discord-style voice/video: every chatroom gets a voice channel next to its text. Media goes through
a **LiveKit** SFU the hub admin already runs (here: the one serving Synapse / Element Call). The hub
never touches media: PHP checks permissions and mints LiveKit tokens, the browser talks to LiveKit
directly. Optional per hub, like the live layer: unconfigured = no call UI, nothing else changes.

### Design decisions already made

- **LiveKit, not a mesh and not Jitsi.** A WebRTC mesh breaks past ~4 video participants and needs
  our own TURN; an iframe isn't "built in". LiveKit brings its own TURN/TCP fallback, so NAT is its
  problem. Mediasoup etc. would mean running a second SFU.
- **Share the Synapse SFU.** LiveKit doesn't care who mints tokens: anyone with the API key/secret
  can. Room names are namespaced `hz:<hub host>:<cr_id>`, so they can't collide with Element Call
  rooms (`lk-jwt-service` names rooms from Matrix room ids). Give Hubzilla **its own key pair** in
  `livekit.yaml` `keys:` so it can be revoked without touching Matrix.
- **Independent of the Bun sidecar.** Calls work on a hub without the live layer. The sidecar only
  adds the "who's in voice" push (Phase 4); without it, the client polls.
- **The permission check is `roomAllowed()`** (`Handlers/Live.php` — `perm_is_allowed(owner,
  observer, 'chat')` + the room's ACL), the same check that gates the `room:` topic. Whoever may
  read the room may join its voice and publish. Remote (OWA) visitors included, as for chat.
- **No Matrix interop.** Same SFU, different calls: joining an Element Call needs the MatrixRTC
  protocol (`m.rtc.member` state, `lk-jwt-service` tokens). A possible later project via the
  Messenger Matrix tab's matrix-js-sdk, not part of this.
- **Not in the TUI.** No terminal client for calls. The TUI ignores the new keymap actions' scope.

### Server (spa-core)

- **Config** (`Config` cat `spa`): `call_url` (the `wss://` URL clients connect to), `call_key`,
  `call_secret`. Set in Admin → Live (new "Calls" card; `Handlers/Admin.php` `getLive`/`postLive`).
  `getLive` never returns the secret, only whether one is set. The Twirp API URL is `call_url` with
  `wss`→`https`.
- **`Api/LiveKit.php`** (new, ~80 lines): `jwt(array $claims)` — HS256 with `hash_hmac`, no new
  dependency (core vendors no JWT lib; we don't need one) — and `api(string $method, array $body)`,
  a `z_post_url` to `<api>/twirp/livekit.RoomService/<method>` with a short-lived server token
  (`video: {roomCreate, roomList, roomAdmin, room}`). `available()` = all three settings present.
- **`POST /spa/call/token {room}`** (`Handlers/Call.php`, new route in `Router.php`):
  `Auth::requireLoggedInJson()` → `observerAllowed()` (blocked sites/channels get nothing) →
  `roomAllowed()` → `LiveKit::api('CreateRoom', {name, empty_timeout: 300})` (idempotent; needed
  because Element Call setups often run with `room.auto_create: false`) → token:
  `{iss: key, sub: identity, name, metadata: {xchan, avatar, url}, nbf, exp: now+600,
  video: {room, roomJoin: true, canPublish: true, canSubscribe: true, canPublishData: true}}`.
  Returns `{url, token, room}`. Never `roomAdmin` to a client — moderation goes through PHP.
  - **identity** = `<xchan hash>:<8 random hex>`: LiveKit kicks a second connection with the same
    identity, so two tabs/devices of one person need distinct identities. The xchan rides in
    `metadata` for the UI (avatar, profile link, "you").
  - Token expiry only limits *joining*; livekit-client refreshes its own session token while
    connected.
- **`/spa/siteinfo`**: `calls: {url} | null`. The client shows nothing when it's null.
- **Checks**: `Handlers/Call.test.php` — token claims for owner / allowed visitor / denied visitor /
  blocked observer, JWT verifies against the secret, no `roomAdmin` ever. `LiveKit::api` stubbed.

### Client

- **`livekit-client`** (npm) — lazy import only, added to `HEAVY_TOOLS` in `build-sw.mjs` so it
  stays out of the precache.
- **Store `src/modules/chat/call/store.ts`** — module-level, one call at a time (joining another
  room leaves the current one): `join(roomId)`, `leave()`, `toggleMic/Camera/Screen()`,
  participants with `isSpeaking`, connection state. Plain signals fed from `Room` events
  (`ParticipantConnected`, `ActiveSpeakersChanged`, `TrackSubscribed`, `Reconnecting`,
  `Disconnected`). Imperative, write-then-read state → `createSyncSignal`.
- **Call bar** — a `global: true` widget in the chat module (`chat.callbar`), mounted like
  `jellyfin.nowplaying` so the call survives navigation. Unlike that one `visitorVisible: true`
  (remote visitors call too). Shows room name, who's talking, mic/camera/screen/leave, link back to
  the room. On mobile it sits above the bottom bar.
- **In the room view** (`ChatRoom`): a "Join voice" button in the header (a `PageAction`); while
  joined, a participant strip (avatars, speaking ring, muted icon) above the messages, and a
  video grid when anyone publishes video. Uses `@ui` primitives only (`IconButton`, `Avatar`,
  `Tooltip`, `Menu`) and theme tokens: the speaking ring is `accent`, muted is `muted`.
- **Devices**: a `Menu` per control to pick mic/camera/speaker (`Room.getLocalDevices`), the
  choice remembered per device in localStorage (not pconfig: device ids are per-browser).
- **Keys** (`keymap.json`, new scope `call`, level `player` so they work on every page while in a
  call, like the player keys): `call.mute`, `call.camera`, `call.leave`. Keys to pick with
  `npm run check:keymap`; labels `settings.key_call_*` + `settings.keys_scope_call` in en/de/hi;
  re-run `hz-rust-tui/scripts/gen-keys.py`.
- **i18n**: in the `chat` namespace (en/de/hi), widget label in `widgets`.
- **Permissions UX**: mic/camera are asked for on first use, not on join-as-listener; a denied
  permission shows a `Banner`, not a silent failure. Join muted by default (decision to confirm).

### Phases

1. **Server**: config + Admin card, `LiveKit.php`, `/spa/call/token`, siteinfo `calls`, test.
2. **Voice MVP**: join/leave, mic, speaking indicators, participant strip, call bar across
   navigation, reconnect states. Audio only.
3. **Video + screen share**: camera, screen share (`setScreenShareEnabled`), video grid with
   the active speaker large, device picker.
4. **"Who's in voice" without joining**: `GET /spa/call/:room` → `ListParticipants` (names +
   avatars from metadata) shown in the room list and room header. Live without polling: a LiveKit
   **webhook** (`livekit.yaml` `webhook.urls` — a list, so it sits next to anything Synapse uses)
   to `POST /spa/call/webhook` (verified with the same key/secret; body hash in the JWT) →
   `Live::publish('room:<id>', 'voice', …)`. Without the sidecar: poll every 30 s while the room
   list is open.
5. **Moderation**: room owner can mute a participant's mic (`MutePublishedTrack`) or remove them
   (`RemoveParticipant`), through PHP. On an ACL change, a channel block or a site block, PHP
   removes the affected participants of that room (otherwise they stay in until they leave).
6. **Later, not planned**: 1:1 calls from a DM with ringing (needs a ring signal on the
   `user:` topic + Web Push), recording (LiveKit Egress), MatrixRTC interop.

### Dev and testing

- **ddev**: `livekit-server --dev` (fixed key `devkey` / secret `secret`, UDP via `--bind`) as
  a second `web_extra_daemons` entry next to `spa-live`, or a ddev docker-compose service. Don't
  develop against the Synapse SFU.
- Two-browser check: Playwright with `--use-fake-device-for-media-stream
  --use-fake-ui-for-media-stream`, one context as `utsuktaspike`, one as a remote visitor from
  hz-ddev2 (OWA) — asserts both see each other's participant and speaking state.
- Manual: mobile Safari (autoplay needs a user gesture before audio plays — `room.startAudio()`
  on the join click), a tab in the background on Android.

### Open questions

- Voice in **every** chatroom, or a per-room "voice enabled" switch (Discord has separate voice
  channels)? Plan assumes every room; a switch would be an owner pconfig list of room ids (no schema change).
- Join muted or unmuted by default?
- Max participants per room (LiveKit `max_participants` on `CreateRoom`) — a site setting?
