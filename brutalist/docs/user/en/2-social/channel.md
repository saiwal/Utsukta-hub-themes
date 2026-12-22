# Channel Pages

A **channel** is a Hubzilla identity — your public-facing profile and wall. Every user has at least one channel. Channels can represent people, projects, communities, or anything else.

## Visiting a Channel

Navigate to `/channel/<nick>` (e.g. `/channel/alice`). You see:

- The channel's **profile header** (name, photo, description)
- A feed of that channel's **public posts**
- The channel's **tabs** (Photos, Articles, Wiki, etc.) if enabled

![Channel page with profile header and post feed](channel/channel.png)

## Profile Header

The profile header shows:
- **Cover photo** (banner image)
- **Avatar** (profile photo)
- **Display name** and channel address
- **Short description**
- **Follow / Connect button** (if you are not already connected)

![Profile header with avatar, cover, name, and connect button](channel/header.png)

## Channel Tabs

At the top of a channel's content area you may see tabs for installed apps:

- **Wall** — the channel's posts
- **Photos** — photo albums
- **Articles** — published articles
- **Wiki** — collaborative wiki pages
- **Files** — shared files
- **Calendar** — events

Which tabs appear depends on which apps the channel owner has installed and made public.

![A visited channel's tabs in the left menu](channel/tabs.png)

## Viewing Your Own Channel

When you visit your own channel (`/channel/<your-nick>`), you can:
- See exactly what visitors see
- Access your channel-specific settings and tabs
- The post composer may appear if you have configured it on your wall

<!-- sort_order -->
## Sort Order

The wall toolbar has a sort control on the left, with the view switcher and the
compose / direct-message / search buttons grouped at the right.

On your own channel you choose which layouts the switcher offers — Newspaper and
Scrapbook too — in the Channel Feed widget's settings (edit mode, ⚙). With only one
included, there is no switcher.

A channel wall offers five orders:

- **Latest** — newest posts first. The default.
- **Active** — threads with the most recent reply first.
- **Top** — the most liked posts.
- **Most discussed** — the posts with the most replies.
- **Unthreaded** — a flat, chronological list of every activity, comments and
  reactions included.

Top and Most discussed also take a time window — **Today / Week / Month / Year /
All time** — which appears in the label, as *Top (Month)*. They start on Today;
widening to Month or All time is a good way to skim what someone's
best-received posts have been.

Two orders from the Network stream are deliberately missing here: **Hot** and
**Controversial**. Both are built for ranking many people's posts against each
other, and neither says anything useful about a single person's wall. The full
explanation of every order is in [Network](network).

Note that **pinned posts stay pinned** under every order except Unthreaded.

## Profile Detail

Click the profile header or a dedicated **About** link to see the full profile:
- Hometown
- Homepage
- Gender / birthday (if shared)
- About text
- Keywords / interests

![Full profile detail page](channel/profile.png)

## Following / Connecting

If you are logged in and visiting someone else's channel:
- Click **Follow** or **Connect** to send a connection request.
- Once accepted, their posts will appear in your Network stream.

Connections can be organised into **Privacy Groups** — see [Connections](connections).

## Connections Widget

Shows a handful of the channel's connections as avatars, with a link to see the full list. Appears on both the Channel and Profile pages.

## Popular Posts Widget

A short list of the channel's most-liked or most-commented posts, so visitors can jump straight to the highlights.

## Categories Widget

Lists the categories used on this channel's posts. Click one to filter the post feed down to that category; click it again to clear the filter.

## Tags Widget

A tag cloud of hashtags used across this channel's posts — sized by how often each tag appears. Click a tag to filter the feed to it.

## Archive Widget

A collapsible year/month list of the channel's post history. Click a month to filter the feed to posts from that month.

## Pinned Post Widget

An opt-in showcase card that highlights one specific post you choose, with a link to view it. Not shown by default — add it from the widget picker, then use its gear icon to pick which post to feature. Add several copies to pin more than one post.

## Tag List Widget

An alternate, plain-list layout for the Tags widget, for pages where a cloud layout doesn't fit well. Opt-in only — not shown by default even where the regular Tags widget is.

## Category Cloud Widget

An alternate cloud layout for the Categories widget. Opt-in only, offered as a picker alternative to the default list layout.

## Archive Grid Widget

An alternate calendar-grid layout for the Archive widget, showing months as a grid instead of a collapsible list. Opt-in only.
