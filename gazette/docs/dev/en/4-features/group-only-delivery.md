# Group-only delivery

Posting to a Lemmy community (or any ActivityPub/zot group) means a **public**
post that @-mentions the group: Lemmy rejects a community post that isn't
addressed to `as:Public`, so a privacy-list post is not an option. Core then
pushes that public post to *every* connection, because
`collect_recipients()` (`include/items.php`) only looks at the ACL.

The composer's "Only deliver to mentioned groups" toggle keeps the post public
but pushes it only to the mentioned groups. It is off by default and appears
once a public post mentions a group: `mentionedAddrs()` reads the mentions and
`GET /spa/xchan?groups=` says which are groups. "Post to forum → Public" in
Network's forum filter opens the composer with it already on
(`initialGroupOnly`).

## How it works

- `POST /spa/item` with `group_only: 1` and `scope: "public"` (own wall only)
  passes `nopush` to core, so core's Notifier doesn't start before the marker is
  stored.
- If the post @-mentions an xchan with `xchan_pubforum = 1`
  (`GroupOnly::groups()`, via the post's `TERM_MENTION` terms), the handler adds
  `spa_grouponly` to `item.postopts`, then summons the Notifier itself. With
  no group mentioned it is an ordinary public post. It summons for the post
  *and* its collection `Add` (`summonWithApproval()`): zot hubs refuse the bare
  `Create`, so without the `Add` no Hubzilla recipient gets the post.
- The `collect_public_recipients` hook (`hooks/grouponly.php` →
  `GroupOnly::collect()`, registered by `SpaTheme::HOOKS`) replaces "all connections" with those groups. Core passes the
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
- A Hubzilla hub hands a public post to every local channel that accepts the
  sender's stream (`Libzot::public_recips()`), whoever it was addressed to. So
  followers on your own hub (it always gets a copy, for the public stream) and
  on a zot group's hub still receive it; followers elsewhere don't.
- Clones get the item through sync before the marker is set; that's harmless,
  because clones don't deliver.
