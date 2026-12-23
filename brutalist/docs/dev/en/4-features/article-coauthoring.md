# Co-authored articles

An article's owner can name **editors**: channels on this hub or remote
visitors signed in through OpenWebAuth, or whole privacy groups — every
current member of the group may edit (membership is checked at edit time, so
adding someone to the group later makes them an editor too). Editors change the title, summary and
body; they co-edit live when the hub runs the live layer, everyone who saves
is credited, and every save is kept in a revision history that the owner and
editors can restore from.

**Contributors** go further: a connection the owner grants `write_articles`
may start an article of their own, which waits for the owner's approval
(see [Contributors](#contributors)). That is the magazine workflow: the
writer is the author, the channel is the publication.

Code: `packages/spa-core/php/Api/ArticleCollab.php` (storage and the edit
check), `Handlers/Articles.php` (save paths, history, restore),
`Handlers/Live.php` (`doc:article:` rooms), `ArticleComposer.tsx`
(`coauthor` mode, Editors field), `ArticleView.tsx` (byline, History dialog).
Check: `ArticleCollab.test.php`.

## Who may edit

`ArticleCollab::canEdit($item, $observer)` is the one check, used by the
save route, restore, the history read, `afterSingle`'s `can_edit` and the
live layer's `docAccess`:

- the owner (`local_channel()` is the article's `uid`), always;
- the article's own author (a contributor) while they hold `write_articles`;
- an observer listed in the editor list who also has `view_pages` on the
  channel **and** passes `item_permissions_sql()` on the article. Taking an
  editor out of the audience takes away their edit right too.

The live room (`doc:article:<base64url mid>`) admits only those people, all
as writers. Readers never join: the shared draft is unpublished text.

## Contributors

Core lets anyone with `write_pages` create articles (`Module/Item.php`
checks it for every non-post item type; the classic articles addon shows
its composer for it). `write_pages` also covers webpages, layouts, blocks
and menus, so the SPA uses its own permission instead:

- **`write_articles`** (`Api/ArticlePerms.php`) joins core's list through the
  `permissions_list` hook. It is stored like any core permission — abconfig
  `my_perms` per connection, `autoperms` for new connections, pconfig
  `perm_limits` per channel — and both connection editors list it.
- **Migration**: `ArticlePerms::migrate()` runs whenever the
  hooks are registered (`SpaTheme::set`). It copies each `write_pages` row (`my_perms`,
  `autoperms`) to `write_articles` and gives every channel a `perm_limits`
  row (its `write_pages` limit, else "specific connections" — a missing row
  reads as 0 = nobody). Insert-only: it never overwrites a value set since,
  so running it again is safe. Undo = delete the `write_articles` rows. After it,
  the two are separate: a later `write_pages` grant doesn't carry over.
- **Classic gap**: core's `/article_edit` still checks `write_pages` and
  publishes at once. Not fixable from the theme; documented.

The flow:

1. `POST /spa/articles/:nick` with no `post_id` from a non-owner goes to
   `contributorCreate()`: `write_articles` required, `{ title, summary,
   body, mimetype }` read, everything else ignored. The item is stored with
   `author_xchan` = the contributor, `owner_xchan` = the channel, the
   channel's default ACL (`AccessList($channel)`, as core), and
   `item_blocked = ITEM_MODERATED`. item_store skips the collection `Add`
   for a moderated item and nothing is delivered.
2. It is visible to the owner (item_normal includes moderated items for
   them) and its author (the list query ORs in their own pending rows); a
   single `GET` 404s for anyone else (`ItemCollection::getSingle`, which also
   hides delayed items from non-owners now). Articles carry `pending: true`.
3. The author edits it through the editor path: `canEdit()` admits an
   article's own author while they hold `write_articles`. Edits of a pending
   article summon no Notifier.
4. It goes through [Review](#review) — on the article page, or from the
   owner's Moderate queue (`verb = Create`, author ≠ owner, `item_type` 7 →
   "wants to publish an article", linked via `view_url`), whose approve and
   reject call the review's approve and decline. Approving clears the flag and
   calls `Articles::publishApproved()`, which does what item_store held back:
   `addToCollectionAndSync()` + `wall-new` for the item and its `Add`.

The byline needs no setting: the author comes first, and an article whose
author isn't the owner adds "in <channel>" (`owner` on the article). The
author isn't added to `authors` when they edit their own article.

## Review

`Api/ArticleReview.php`. **Reviewers** are the owner plus the members of one
privacy group the owner picks under Settings → Integrations → Articles (gear):
pconfig `spa/article_reviewers` = the group's `pgrp.hash`, saved through
`POST /spa/settings/integrations {action: "article_reviewers", group}` and
returned by its GET as `article_reviewers`. Membership is checked at each
action, like editor groups.

States are the item's flag plus a **review log**:

| State | `item_blocked` | Who sees the article |
|---|---|---|
| submitted / changes / resubmitted | `ITEM_MODERATED` | owner, author, reviewers — whatever its ACL: the owner named them (`Articles::get` ORs these rows in, article rows only, so held *comments* stay hidden; `mayViewHeld()` gates the single view) |
| declined | `ITEM_BLOCKED` | the author only (and the owner): out of the Moderate queue, still the author's to rework, resubmit and delete |
| approved | 0 | its audience, as any article |

The log is the owner's pconfig `spa_article_review`/`<uuid>` (direct SQL, as
history, and dropped with it by `ArticleCollab::forget`):
`[{at, by, action, text, anchor?, quote?}]`, action ∈ submitted, comment,
changes, resubmitted, approved, declined, resolved; the state is the last
entry that is neither a comment nor a resolve.

`POST /spa/articles/:nick/review { uuid, action, text?, anchor?, quote?, nth? }` (session or OWA
visitor, CSRF) — every action needs the article held under review, except
`resubmit`, which also takes a declined one back in:

| action | who | effect | notice to |
|---|---|---|---|
| `comment` (text required) | author or reviewer | log; with `quote`+`nth` a new thread on the text, with `anchor` a reply in one | the other side (author → all reviewers, reviewer → author) |
| `resolve` (`anchor`) | author or reviewer | log; the thread's highlight goes | — |
| `changes` | reviewer | log, state changes; `quote`+`nth` / `anchor` as for `comment` | author |
| `resubmit` | author, after `changes`, or after a decline while they hold `write_articles` | `ITEM_MODERATED` again, log | reviewers |
| `approve` | the owner only | publish (above), log | author |
| `decline` | the owner only | `ITEM_BLOCKED`, log | author |

`text` is the note (the reason, for changes/decline).

### The review thread

Notices travel as an ordinary private post, so they reach participants on
any hub. On submission the channel posts **"Review: <title>"** to the author
(`allow_cid`) and the reviewers group (`allow_gid`), `item_private` 1, and
keeps its mid in pconfig `spa_article_review`/`post:<uuid>`. Every
development after that is a comment on it, written by the channel
(`ArticleReview::say()` through core's `post_activity_item()`, so delivery
is core's own): "<actor> requested changes to <title>", the note quoted, the
quoted words for a comment on the text. Each one **@-mentions whom it
concerns** (the "notice to" column above, minus the actor). That mention is
what notifies, through core's `tag_deliver` NOTIFY_TAGSELF on a Hubzilla hub
and a mention on Mastodon and the like. Core notifies about a comment only
those who already took part in the thread, which would miss everyone here.

- **The owner** posts the thread, and a channel can't notify itself, so the
  owner alone gets an in-app notice instead (`ArticleCollab::notice()`: a
  `notify` row, unseen, then `enotify_store_end` for Web Push and live; no
  email).
- **Answers in the thread** written from a stream, on any hub, appear in the
  panel as comments (`ArticleReview::threadReplies()`, merged by time,
  `thread: true` in the log, "in the review thread" in the UI). The
  channel's own notes carry iconfig `spa`/`review_note`, so they aren't
  shown twice. These answers don't notify anyone by themselves (core's
  rule above), and they don't change the state.
- Delivery needs the recipient to accept the channel's posts (`send_stream`)
  — connections normally do. A refusal is silent, and the review on the
  article page works regardless.
- An article submitted before threads existed gets its thread at its next
  review event. Deleting the article deletes the thread (federated).
- Group members added later receive new comments, but not the older ones
  their hub never got.

Single `GET` adds `review` for the author and reviewers: `{state,
can_review, can_decide (approve/decline: owner only), can_resubmit, can_comment, is_author, log: [{at, by: {hash,
name, …}, action, text}]}`. Articles carry `declined`. UI:
`articles/components/ReviewPanel.tsx` above the body (state banner, one
chronological log with each text thread placed at its first comment,
note box, the actions this viewer has), folded to one line once approved; the public comments section is
hidden while the article is held.

### Comments on the text

Like Nextcloud Text's, but with only the *anchor* in the text: the body
carries `[comment=<id>]words[/comment]`, plain text spelled the same in
bbcode, markdown and html, so the editor round-trips it untouched in every
format (`shared/editor/core/commentMarker.test.ts`) and it moves with the
words as the author edits around them. The threads themselves are log
entries carrying `anchor` (the first also keeps `quote`), so replying never
saves the article: no revision, no co-author credit, no edit conflict, and
reviewers need no edit rights.

- **Placing**: the client sends the selected words and `nth`, how many
  times they occur in the text before the selection.
  `ArticleReview::anchor()` finds that copy in the stored body (also in its
  escaped spellings), skipping matches inside a `[tag=…]` or `<tag …>`, and
  writes the marker straight into the held row. Words that cross formatting
  aren't in the source verbatim → 409 ("select plain words"), which is what
  keeps every anchor around plain text. Known gap: text inside
  `[img]…[/img]` and the like counts on the server but not on screen, so
  `nth` can point at the wrong copy there.
- **Showing**: `articles/lib/commentMarks.ts` `markComments()` swaps the
  markers for `<mark class="hz-cmark" data-comment>` in the sanitized HTML
  string (not in the DOM afterwards: on a refetch an effect runs before
  `innerHTML` has the new body); `paintCommentMarks()` highlights open
  threads and outlines the selected one. Clicking a highlight selects its
  thread in the panel and back. A selection in the body offers a Comment
  button that hands the words to the panel's note box.
- **Publishing**: `ArticleReview::approve()` strips every marker before it
  publishes, so nothing of the review reaches the audience. Later saves of
  the published article strip them too (`Articles::publishableBody()`): a
  restored revision, or an editor left open across the approval, still
  carries them. A declined article keeps them.
- A reply is open while the thread is; resolved threads hide behind a
  toggle and lose their highlight. The author deleting the words leaves the
  thread in the panel with its quote.

### After publication

The author may keep editing their published article directly; nothing goes
back through review. This is a trusted desk, not a journal: any reviewer can
approve alone, their own piece included. Each text change by the author gives
the owner an in-app notice (`ArticleReview::noticeLiveEdit()`), one unread at
a time per article, and the history holds the way back.

## Two save paths

`Articles::post()` sends anyone who isn't the owner to `editorPost()` before
the owner preamble runs. That path accepts a remote visitor
(`Auth::requireLoggedInJson`) and goes through `saveText()`, which:

- loads the article by `post_id` (or `uuid` for restore) and checks `canEdit`;
- keeps the stored ACL, slug, series, categories, attachments and format: the
  only fields read from the body are `title`, `summary` and `body`, and the body
  is saved in the article's own mimetype;
- re-applies the stored `lang` (item_store_update re-detects it);
- adds the saver to the authors list, then records the revision.

Editors have no upload path: the composer hides attachments for them
(`coauthor`), because uploads would land in the owner's cloud, which needs
`write_storage`. An image they link from elsewhere still works.

The owner path is the old one plus `editors` (absent = keep the list) and a
revision record after each edit.

## Storage

| What | Where | Why |
|---|---|---|
| Editor list | iconfig `article`/`editors`, a JSON list of xchan hashes | rides with the item; `buildEditDatarray()` pre-loads all iconfig, so SPA saves keep it |
| Editor groups | iconfig `article`/`editor_groups`, a JSON list of the owner's `pgrp.hash` | same; `canEdit()` checks `pgrp_member` live, deleted groups don't count |
| Co-authors | iconfig `article`/`authors`, JSON list, owner excluded | same |
| History | pconfig `spa_article_history`/`<uuid>` of the owner, one JSON list | in iconfig it would be loaded with every article of every list (`fetch_post_tags`); `PConfig::Get()` loads a whole category, so it's read and written with direct SQL |

History entries are `{at, by, title, summary, body, mimetype}`; bodies are
kept as the composer sends them (the first save also records the version it
replaced, decoded from the row), so a restore can save one again. A save that
changes no text adds nothing; one person's saves within 10 minutes amend
their last revision; the list keeps 30 entries and stays under 4 MB.
Deleting an article through `/spa/item/:id/delete` drops its history.

**A classic edit resets the editor list and the credits.** Core's edit path
rewrites the item's iconfig without the `article` keys. Accepted on purpose;
the user docs say so. The history survives (it isn't on the item).

## Federation

Articles don't federate, so co-authors appear only in the SPA. A `[share]`
of an article carries the owner as author and links back to the article.

## API

- `POST /spa/articles/:nick` — owner: as before, plus `editors: string[]` and
  `editor_groups: string[]` (privacy-group hashes; absent = keep).
  Editor: `{ post_id, title, summary, body }`, anything else is ignored.
  Contributor (no `post_id`): `{ title, summary, body, mimetype }` →
  `201 { uuid, iid, pending: true }`.
- List `GET` meta carries `can_create` (owner, or `write_articles`). Every
  article carries `pending`, and `owner` (`{name, address, url, hash, photo}`)
  when its author isn't the owner.
- `POST /spa/articles/:nick/restore` `{ uuid, at }` — owner or editor: saves
  that revision as the newest.
- `GET /spa/articles/:nick/history/:uuid` — owner or editor:
  `{ revisions: [{ at, by: {hash, name, …}, title, summary, body, mimetype }] }`, newest first.
- Every article (lists, series, single) carries `authors[]`: the byline's
  co-authors, owner excluded — only people who actually saved a version.
  Naming someone (or a group) as editor credits no one until they edit.
- Single-article `GET` also adds `can_edit` and, for the owner only,
  `editors[]` (`{hash, name, address, url, photo}`) and `editor_groups[]`
  (`{hash, name}`).
- UI: `articles/components/ArticleByline.tsx` lists the author (usually the
  owner), then the co-authors, then "in <channel>" for a contributor's
  article and an "Awaiting approval" badge while pending. The names are joined by `Intl.ListFormat` ("A, B and C"); past four names the
  rest fold into an "N more" button. Each name is wrapped in the stream's
  `AuthorPopover` (`inline` prop), the same card DMs, chat messages and the
  chat room's online list use. A card opened inside another popover carries
  `data-popover-child`, which `createPopover`'s outside-press check skips, so
  pressing it doesn't close the list under it.
