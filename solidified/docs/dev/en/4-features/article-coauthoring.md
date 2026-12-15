# Co-authored articles

An article's owner can name **editors**: channels on this hub or remote
visitors signed in through OpenWebAuth, or whole privacy groups — every
current member of the group may edit (membership is checked at edit time, so
adding someone to the group later makes them an editor too). Editors change the title, summary and
body; they co-edit live when the hub runs the live layer, everyone who saves
is credited, and every save is kept in a revision history that the owner and
editors can restore from.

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
- an observer listed in the editor list who also has `view_pages` on the
  channel **and** passes `item_permissions_sql()` on the article. Taking an
  editor out of the audience takes away their edit right too.

The live room (`doc:article:<base64url mid>`) admits only those people, all
as writers. Readers never join: the shared draft is unpublished text.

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
- UI: `articles/components/ArticleByline.tsx` lists the owner, then the
  co-authors, joined by `Intl.ListFormat` ("A, B and C"); past four names the
  rest fold into an "N more" button. Each name is wrapped in the stream's
  `AuthorPopover` (`inline` prop), the same card DMs, chat messages and the
  chat room's online list use. A card opened inside another popover carries
  `data-popover-child`, which `createPopover`'s outside-press check skips, so
  pressing it doesn't close the list under it.
