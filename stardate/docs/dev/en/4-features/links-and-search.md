# Backlinks, graph and unified search

## Links: `Handlers/Links.php`

One build pass over a channel's **own** writing produces the whole graph:

- **Nodes**: articles, cards, webpages (`ITEM_TYPE_WEBPAGE`, not blocks or
  layouts; url from the `system`/`WEBPAGE` page link), notes (`ITEM_TYPE_CUSTOM`), wiki pages and the
  `RECENT_POSTS` (500) newest own top-level wall posts always; older posts only
  when they link or are linked. Anything unpublished
  (`item_unpublished = 1`, except wiki pages, which are always stored that
  way) is left out — except the owner's drafts (`resource_type = 'draft'`,
  scope post/article/card/webpage/note/wiki), added as `draft: true` link
  *sources* that are never indexed, so no `[[Title]]` or permalink resolves to
  one. `Links::withoutDrafts()` strips them (and any missing node only a draft
  wrote) everywhere except the owner's own `/spa/links/graph`. Every query excludes
  `verb = 'Add'`: each article/card create or edit stores an empty
  collection-sync `Add` row flagged thread-top, which otherwise shows up as a
  blank item. Wiki pages store
  one row per revision, so only `MAX(id)` per `(resource_id, title)` counts.
- **Edges**: `[[Title]]` / `[[Title|label]]`, plus permalinks to this hub —
  `/display/<uuid>`, `/item/<uuid>`, `/articles/<nick>/<slug|uuid>`,
  `/cards/<nick>/<slug|uuid>`, `/page/<nick>/<page link>`, `/wiki/<nick>/<wiki>/<page>` (absolute, or
  relative after `=`, `(`, a quote or a space). Links into another channel's
  content are ignored. Reshares count, since a share block carries a link.
- **Hashtags and categories** (an article's or card's `#tags` become terms when it
  is saved, `ItemCollection::hashtagTerms()`; older ones on their next save): one `term` query over the node items adds a
  hub node per term (`tag:<lower>` type `tag`, `cat:<lower>` type `category`,
  url = its topic page) and an item → term edge with
  `kind: "tag"` per use. Hubs, not pairwise item ↔ item edges: a tag on 100
  posts is 100 edges, not 4,950. Terms are never indexed (no `[[Title]]` or
  backlink reaches one); like missing titles they exist only through a
  visible source, for visitors and in `withoutDrafts()`.
- `[[target]]` forms, parsed once by `Links::parseTarget()` into index keys
  tried in order (case-insensitive except slugs):
  `[[article:X]]` / `[[card:X]]` / `[[page:X]]` → `a:`/`c:`/`p:` slug, then
  `at:`/`ct:`/`pt:` title;
  `[[Wiki/Page]]` → `wn:wiki/page`, then as a plain title; `[[Title]]` →
  `wn:<current wiki>/title` (wiki sources only), then `t:` (wiki pages first,
  then articles/cards/webpages). Nothing matches → a `missing` node. Debris (one
  character, or starting with `/`) is never a target.
- `Links::rewriteWikilinks()` turns resolvable targets into real links in the
  body's format (bbcode/markdown/html), resolved for the *observer* so nobody
  is linked to what they can't see. `Wiki.php` runs it (relative) before
  core's `convert_links`, leaving same-wiki and unresolved targets to core;
  `Item.php` runs it (absolute, `z_root()`) at save on posts, comments and
  edits, beside the `[share]`/`[card]` expansion, since posts federate. Notes
  are never linked from a post. `resolve` and the `/link/*title` route (a splat,
  for `Wiki/Page`) use the same parser.
- Every endpoint slices the same cached graph (`Zotlabs\Lib\Cache`, 15 min, key
  `spa:links:<uid>`). `Router::dispatch` drops the key on a local channel's
  non-GETs, except the frequent ones that can't change a link
  (`Links::keepsGraph()`: live tokens, notifications, chat, reactions), so SPA edits show up right away; edits made in the classic UI can lag
  by up to 15 minutes.
- **Visitors**: notes are dropped; other types need `view_stream` /
  `view_pages` (articles, cards, webpages) / `view_wiki` and must pass `item_permissions_sql`. An edge
  survives only when both ends survive.
- The wiki addon's classes load only when one of its hooks runs —
  `Links::wikiLoaded()` requires them on demand.

```
GET /spa/links/graph?nick=          → { nodes, edges }
GET /spa/links/backlinks?path=      → { node, from[] }
GET /spa/links/resolve?nick=&title= → { url | null }
```

## Frontend: `src/modules/graph`

- `/graph/:nick`: d3-force on a canvas, with pan/zoom/drag, Fit all and Reset
  view and a find-in-graph field. Filters live in the locked right-sidebar
  widget `graph.filters` (`widgets/GraphFiltersWidget.tsx`): item-type chips,
  Unlinked posts, a Hashtags and a Categories switch each with per-term chips,
  and Drafts. State is module-level in `filters.ts`, shared with the view: one
  hidden set of types, `unlinked` and term node ids, saved in localStorage
  `hz-graph-hidden-v3` (v2 choices carry over; "Not yet written", hashtags and
  categories start hidden). A term on fewer than two *visible* items is
  dropped — it connects nothing. Term edges are dashed, fainter, longer and pull
  a third as hard, so a busy tag gathers its items without crushing the link
  structure. Each type has its own shape (`NodeShape.tsx`, also on
  the canvas via `Path2D`); published items are filled, drafts hollow, missing
  titles a dashed ring, behind an owner-only Drafts chip (off by default, `hz-graph-drafts`).
  Clicking a node selects it and opens a details panel
  (links to / linked from, Open); it never navigates on its own. Labels are
  placed greedily by priority with an overlap test, all of them below
  `SMALL_GRAPH` (40) visible nodes; the focused node's label goes above its dot,
  clear of the cursor. Pseudo-filter chip: **Unlinked posts** (off = drop posts with no *visible* link or shared term). The
  canvas is `aria-hidden`; the same nodes are also an `sr-only` link list.
- **Toggle**: a `frontendFeature` (off by default, Settings → Integrations)
  with `channelScoped: true`. On someone else's channel the *owner's* switch
  decides: `Nav.php` returns their pconfig overrides as
  `subject_frontend_overrides` (null on your own pages), `useLayoutChrome` feeds
  them to `setChannelFrontendOverrides`, and `isModuleActive` uses them for
  channelScoped modules (undefined while loading lets the route through). The
  same switch adds the `graph` channel tab (`Links::enabledFor`) and gates
  `/spa/links/graph` (404) and `backlinks` (empty). `resolve` is never gated,
  and `/link/:title` lives in the always-on `wikilink` module.
- `graph.backlinks` widget ("Linked from"): shown by default on wiki, articles,
  cards, webpages, notepad and post pages; renders nothing off a single-item page.
- **Topic pages** (`Handlers/Topics.php`, `src/modules/graph/topics/`):
  `/topic/<nick>/<name>` shows everything under one name, a hashtag and a
  category alike, read from the `term` table rather than the graph (which holds
  only recent posts). Part of the graph module, so its switch gates both the
  route and the API. Each type needs its own permission plus the item ACLs;
  notes are the owner's alone. The intro is a webpage's uuid in pconfig
  `spa/topic_intros`. `/graph/<nick>?topic=<name>` selects a topic's dot
  whatever the filters hide. Check: `Handlers/Topics.test.php`.
- **Content lists** (`Handlers/ContentList.php`, `src/shared/views/content-list/`):
  the `channel.content_list` widget, and lists inside webpages. It extends
  `Topics`, so rows and permissions are the same, but ignores the Graph
  switch. In a webpage a list is an ordinary link with its settings in the
  fragment (`#hz-list&types=…`, `config.ts`) and its heading as the text:
  nothing to expand on save, every format keeps it, and classic themes show a
  working link. `PageView` swaps it for the list (`ContentLists.tsx`); other
  views leave the link. Check: `config.test.ts`, `Handlers/Topics.test.php`.
- **Used in** (`/spa/links/usage`, owner only, not tied to the Graph switch):
  which of the channel's items name a file, by its hash (`/photo/`, `/attach/`,
  `[attachment]`, the `attach` column) or its cloud path. It scans the items
  themselves, since the graph skips old unlinked posts; a folder stands for
  everything in it. UI: `src/shared/views/UsedIn.tsx` — `UsedInSection` on a
  photo's page, `openUsedIn()` from Cloud's `usedIn` action, and
  `confirmFileDelete()`, which every file, photo and album delete goes through.
- **Insert picker** (`src/shared/editor/insert/`): the toolbar button and `/`
  entries, over `/spa/find?mine=1`. A capability level per composer
  (`insertPicker: "embed" | "link" | false`, `photoGrid`) decides what it
  offers: "embed" only where the save path expands tokens. Tokens are
  `[share=<id>]options[/share]` and `[card=<id>][/card]`, options being the view
  (`summary` | `excerpt`) and `own`. Webpages, blocks, articles and cards store
  the expanded block, so an embed is a copy.
- **Embeds and permissions** (`Api/EmbedAudience.php`): before publishing,
  `createComposerStore`'s `audience` option posts the body to
  `/spa/links/audience`. If an own restricted item would reach more people,
  `EmbedGuardHost` asks; going ahead puts `own` in the token of the submitted
  body. `buildEmbedBlock` refuses a restricted item without `own`, and always
  refuses DMs and other people's restricted items. If the check itself fails
  with an embed in the body, the publish fails.
- **Albums** are plain images whose URL ends in `#grid`; `lib/photoGrid.ts` wraps
  each run in `.hz-photo-grid` at render time, and other themes and hubs show
  ordinary photos.
- `[[Title]]` in rendered bodies: `lib/wikilinks.ts` (called from
  `renderBody`/`bbcodeDisplay`) turns it into `<a class="wikilink"
  href="/link/Title">`. A capture-phase click listener in `wikilink/index.ts` adds
  `?nick=<page subject>` (renderBody can't know it). `/link/:title` resolves the
  title and replaces itself with the target. `[[i]]`-style bbcode debris
  (one character, or starting with `/`) is never treated as a link, on either
  side.

## Unified search: `Handlers/Find.php`

`GET /spa/find?term=&types=&tag=&dbegin=&dend=&limit=&channel=`
searches posts (everything in your item table), articles, cards, webpages, notes, the
latest wiki revisions, files (`attach.filename`) and bookmarks (`menu_item`).
A tag matches hashtags *and* categories, and skips files/bookmarks; a date range
skips bookmarks. Bookmarks pointing into this hub come back as SPA paths.

Without `channel` it needs a local login and searches your own content. With
`channel=<nick>` anyone may call it (local, remote or anonymous) and gets what
they may see of that channel: **wall** posts only (`item_wall = 1` — the item
table also holds everything delivered to the channel), articles/cards/webpages,
wiki pages and files, each type behind its `view_stream` / `view_pages` /
`view_wiki` / `view_storage` permission plus `item_permissions_sql` /
`permissions_sql`; a file also needs every ancestor folder visible
(`Find::visiblePath`). Notes and bookmarks are never returned. The frontend
picks the scope in `useSearchScope()` (`search/search.ts`): on a page whose URL
names another channel it searches that channel, everywhere else your own.

UI (`src/shared/views/search/`): `search.ts` (`useContentSearch`, debounced,
plus the palette open signal), `ResultList`, `SearchFilters`, and
`CommandPalette` (Ctrl/Cmd+K, mounted in `Layout`; jumps first, then
content). The jumps (`useJumpItems`) are the nav, plus — for a local user —
every other active module the viewer may open, plus each module's
sub-sections from `ModuleDef.searchItems` (settings pages, admin pages,
directory tabs, tools, games), labelled "Module › Section" and gated like
`SubPageLayout`'s items (`context`, `requiresApp`, `module`). A module with a
static sub-page list adds it there; data-driven lists (inbox folders, address
books) aren't listed. On mobile, the app drawer's search matches the same `useJumpItems`
list and runs the same `useContentSearch`
under its app matches. Visitors only get the app jump.

The `/search` page (`modules/search/SearchView.tsx`) is the palette as a page,
from the same pieces: term and filters live in the URL in core's shape (`?tag=x` for a lone `#x`, else `?search=`; plus `types`,
`dbegin`, `dend`), so a search can be linked. Core renders hashtags as
`/search?tag=x` links, and those open here as the term `#x` (whose rows go to
the network/public stream); `?search=x` seeds a plain term.

Notes link as `/notepad?note=<uuid>`: the notepad opens that note beside its list
(fetched through `Notes.php`'s `note` filter when the list doesn't hold it). Such a
link in a body counts as a backlink, and the open note gets the "Linked from" widget.

**Prefixes** (`parseTerm` in `search.ts`, palette and drawer alike): `@name`
searches your connections (`GET /spa/connections?search=`, local users) and
offers "Search the directory" → `/directory/people?search=` (which
`DirectorySection` seeds from the URL); a person on this hub opens in the
SPA, anyone else on their own site. `#tag rest` runs `/spa/find` with
`tag` (and `rest` as the term) plus "Posts tagged" rows for `/network` and
`/pubstream` where the viewer can open them. `?topic` searches the user
help (`GET /spa/help/search?term=` — `term`, since Hubzilla routes on `q`).
A prefixed term skips the app jumps.

**Module context**: `ModuleDef.search` (`{ types?, prefix? }`) says how the
palette opens on that module's pages, by Ctrl+K or the header icon:
`types` preselects content kinds, shown as a removable "In: …" chip
(Backspace in an empty field drops it); `prefix` starts the term in a mode
(directory → `@`, help → `?`, pubstream → `#`). The palette reads it once on
open from `moduleIdForPath(location.pathname)`.

**This page**: when the page registered `usePageSearch`, the palette adds
"Filter this page for '…'" (a plain term, or one in the module's own
prefix — pubstream's tag) and "Clear the filter" rows, which call its
`onSearch`/`onClear` (`Entry.action`). Ctrl+K lists them after the jumps;
a module header's `PageSearchButton` (`openPageSearch()`), the mobile
search bar's "Full search" (`openPageSearch(term)`) and the `s` key
put them first and seed the term with the active filter, selected.

Checks: `Handlers/Links.test.php` (`npm run test:php -- Links`),
`Api/EmbedAudience.test.php`, `photoGrid.test.ts`, `embedTokens.test.ts`,
`node --experimental-strip-types packages/spa-core/src/lib/wikilinks.test.ts`.
