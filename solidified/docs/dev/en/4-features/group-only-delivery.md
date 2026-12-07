# Group-only delivery

Posting to a Lemmy community (or any ActivityPub/zot group) means a **public**
post that @-mentions the group: Lemmy rejects a community post that isn't
addressed to `as:Public`, so a privacy-list post is not an option. Core then
pushes that public post to *every* connection, because
`collect_recipients()` (`include/items.php`) only looks at the ACL.

The composer's "Only deliver to mentioned groups" toggle (on by default; shown
for a public post that contains an `@`) keeps the post public but pushes it
only to the mentioned groups.

## How it works

- `POST /spa/item` with `group_only: 1` and `scope: "public"` (own wall only)
  passes `nopush` to core, so core's Notifier doesn't start before the marker is
  stored.
- If the post @-mentions an xchan with `xchan_pubforum = 1`
  (`GroupOnly::groups()`, via the post's `TERM_MENTION` terms), the handler adds
  `spa_grouponly` to `item.postopts`, then summons the Notifier itself. With
  no group mentioned it is an ordinary public post.
- The `collect_public_recipients` hook (`hooks/grouponly.php` →
  `GroupOnly::collect()`, registered by `SpaTheme::HOOKS`, so **re-enable the
  theme**) replaces "all connections" with those groups. Core passes the
  thread top for comments, so your comments in the thread stay group-only too.
  pubcrawl still adds the activity's `to` mentions, so a mentioned person is
  delivered to as well.
- `postopts` is a plain column that core's edit path carries over (iconfig
  would be wiped). `editItem()` rebuilds the mention terms the recipients
  come from: `Item::unlinkMentions()` turns stored `[zrl]`/`[url]` mentions
  back into `@{addr}` before `linkify_tags()`. Without that, every edit
  dropped its mentions, and the Update reached no group and named none in `to`.
  An edit that really removes the group mention sends to the sys channel
  only, never back to everyone.

## Limits

- The post is still public: it's visible on your channel and in the public
  stream, and anyone may fetch it. It just isn't *pushed* to followers.
- AP delivery uses the group server's shared inbox, so a follower on that same
  instance may still see it.
- Clones get the item through sync before the marker is set; that's harmless,
  because clones don't deliver.
