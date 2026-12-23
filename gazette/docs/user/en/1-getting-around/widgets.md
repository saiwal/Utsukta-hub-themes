# Widgets

<!-- widgets -->

The right sidebar (and a few other regions, like above content, header, footer) show **widgets** - small panels like Notifications, Connections, Categories, or Upcoming Events. Which widgets appear depends on the page you're on, but you can customize your own pages: add, remove, reorder, and configure widgets to suit you.

![Right sidebar with several widgets stacked](widgets/sidebar.png)

## Entering Edit Mode

On any page you own, click the **pencil icon** (**Edit layout**) among the icons at the top of the page (on a phone, in the app drawer). Every widget region gets a dashed outline, and each widget shows a small toolbar with width, move, remove, and (for some widgets) settings controls, plus an **Add widget** button at the bottom of the list. Click the **✓** (**Done editing**) when you're finished.

![Right sidebar in edit mode with per-widget toolbars and an Add widget button](widgets/edit-mode.png)

Only the owner of a page can edit its widgets - visitors and other users always see the arrangement as you left it.

## Adding a Widget

Click **Add widget** to see every widget available on the current page. Click one to drop it in at the end of the list. Only widgets that fit on this page and in this region are offered.

![Add widget picker list](widgets/picker.png)

## Removing a Widget

Click the **✕** on a widget's toolbar to take it off the page. It's not deleted - it just goes back into the Add widget list if you want it again later.

## Reordering Widgets

Use the **↑ / ↓** arrows on a widget's toolbar to move it up or down in the stack. The topmost widget renders first.

## Widget Width

Widgets in the regions above and below the page content (header, above content, footer) sit on a 12-column grid. The **Width** menu on a widget's toolbar sets how much of a row it takes: full, three quarters, two thirds, half, a third or a quarter. Narrower widgets sit side by side, so two "half" widgets share a row. Sidebar widgets are always full width.

## Widgets with Multiple Instances

A few widgets can be added more than once on the same page, each with its own settings. For example, the Cart module's item card widget can be added several times, each showing a different product. When a widget supports this, it stays in the Add widget list even after you've added it once - click it again to add another copy.

Widgets that support multiple instances show a **gear icon** in their toolbar. Click it to open that instance's settings (e.g. which item to show) without affecting any other copy of the same widget.

![A widget in edit mode with its gear open, showing its settings](widgets/configure.png)

## Pinned Widgets

A small number of widgets - like Notifications - are **pinned**: they appear on every page automatically and don't show a toolbar, since they can't be removed or reordered. Pinned widgets aren't included in the Add widget list.

## Resetting to Defaults

If you've customized a page, a **Reset to defaults** button appears below the widget list. Click it to discard your changes for that page and go back to the standard widget selection.

## Saving & Syncing

Every change (add, remove, reorder, or configure) saves immediately - there's no separate save button. Your layout is stored on the server, so it follows you across devices, and if you're viewing your own channel, visitors see the same arrangement you've set up.

<!-- widget_overview -->

Widgets with a ⚙ in edit mode have their own settings: Categories, Tags, Archive, Article Teaser, RSS Feed, HTML Block, Clock, Pomodoro, Weather, Embed, Menu Bar, Menu List, Link List, Event Card, Card Showcase, Shop Item Card, Channel Feed, Chatroom Card, Photo Album Strip, Photo Slideshow, Saved Search Posts, Filtered Posts, Messages and Performance. Each one's description below says what you can set.


## Widget overview

| Widget                | Modules                                        | Regions (slots)                            | Global | Multiple |
| --------------------- | ---------------------------------------------- | ------------------------------------------ | ------ | -------- |
| about site            | siteinfo*                                      | contentTop                                 | -      | -        |
| activity heatmap      | channel, profile, hq                           | right, contentTop                             | -      | -        |
| addons info           | siteinfo*                                      | contentTop                                 | -      | -        |
| admin info            | siteinfo*                                      | contentTop                                 | -      | -        |
| album strip           | channel, profile, photos                       | right                                      | -      | ✅       |
| albums                | photos*                                        | right                                      | -      | -        |
| archive               | articles, channel, profile, notepad            | right, footer                              | -      | -        |
| article series        | articles                                       | right                                      | -      | -        |
| article teaser        | channel, profile, articles                     | right                                      | -      | ✅       |
| bookmarked rooms      | chat*                                          | right                                      | -      | -        |
| categories            | articles, cards, channel, profile, notepad     | right, footer                              | -      | -        |
| channel feed          | channel                                        | contentTop                                 | -      | -        |
| chat room card        | channel, profile, chat                         | right                                      | -      | ✅       |
| clock                 | any                                            | right, contentTop                             | -      | ✅       |
| connections           | channel, profile                               | right                                      | -      | -        |
| contact card          | any                                            | right                                      | -      | -        |
| direct message panel  | hq*                                            | contentTop                                    | -      | -        |
| drafts                | articles, hq, wiki, webpages, notepad, network | right                                      | -      | -        |
| embed                 | any                                            | right, contentTop, footer                     | -      | ✅       |
| event card            | channel, profile, cal                          | right                                      | -      | ✅       |
| federation            | siteinfo*                                      | contentTop                                 | -      | -        |
| filters               | network                                        | right                                      | -      | -        |
| guided tours          | help                                           | right                                      | -      | -        |
| html block            | any                                            | right, footer, contentTop, header | -      | ✅       |
| linked from           | wiki, articles, cards, post                    | right, footer                              | -      | -        |
| links list            | any                                            | right, footer                              | -      | ✅       |
| menu_bar              | any                                            | header                                     | -      | ✅       |
| menu_tree             | any                                            | right, footer                              | -      | ✅       |
| my subscriptions      | cart*, channel, profile                        | right                                      | -      | -        |
| navigation tree       | help*                                          | right                                      | -      | -        |
| notices panel         | hq                                             | contentTop                                    | -      | -        |
| notifications         | any                                            | right                                      | ✅     | -        |
| pinned chat rooms     | any                                            | right                                      | ✅     | -        |
| pomodoro              | any                                            | right, contentTop                             | -      | ✅       |
| popular posts         | channel, profile, articles                     | right                                      | -      | -        |
| popular articles      | channel, profile                               | right                                      | -      | -        |
| quick actions         | hq                                             | contentTop                                 | -      | -        |
| quick compose buttons | any                                            | contentTop                                    | -      | -        |
| quick composer        | any (hq*, network*)                            | contentTop                                    | -      | -        |
| quick note            | any (hq*)                                      | right                                      | -      | -        |
| quotes                | any                                            | right, contentTop, footer                     | -      | ✅       |
| recent posts          | hq*                                            | contentTop                                    | -      | -        |
| rss                   | any                                            | right                                      | -      | ✅       |
| saved search          | network                                        | right                                      | -      | -        |
| scheduled posts       | any (hq*)                                      | right                                      | -      | -        |
| service_classes       | siteinfo*                                      | contentTop                                 | -      | -        |
| shop item card        | channel, profile, cart                         | right                                      | -      | ✅       |
| shop subscribers      | cart*, channel                                 | right                                      | -      | -        |
| tags                  | articles, cards, channel, profile, notepad     | right, footer                              | -      | -        |
| themes info           | siteinfo*                                      | contentTop                                 | -      | -        |
| upcoming events       | hq*                                            | contentTop                                    | -      | -        |
| usage quotas          | hq                                             | contentTop                                    | -      | -        |
| welcome               | hq*                                            | header                                     | -      | -        |
| weather               | any                                            | right, contentTop                             | -      | ✅       |
| wiki list             | any (wiki*)                                    | right                                      | -      | -        |

\* : _placed in this module by default_

## Widget Descriptions

<!-- about_site -->

### About site

Shows a brief description of the hub.
<!-- activity_heatmap -->

### Activity Heatmap

Displays a channels activity(posts made) as a heatmap. Activity heatmap is a visual chart that uses colour intensity to show where and when users concentrate their actions. Darker or warmer colours indicate higher activity; lighter or cooler colours show lower activity.
<!-- bonsai -->

### Bonsai

The Activity Heatmap's second view: in edit mode, open the widget's settings and pick *Bonsai* under *View*. On HQ and at the top of the channel page's right sidebar it starts as the bonsai. A small ASCII bonsai that grows with the channel's posts. Its shape is unique to the channel, it grows with the channel's age (a sapling at first, full grown after about three years), the year's posts make it branch out a little more, the last 30 days decide how full its leaves are, and the leaves follow the season. A quiet month leaves it bare, but it never dies.
<!-- addons_info -->

### Addons Info

Displays a list of addons active on the hub.
<!-- admin_info -->

### Admin Info

Displays information about the administrator of the hub and how they can be contacted.
<!-- photo_slideshow -->

### Photo Slideshow

Shows your photos one at a time, changing every few seconds. Add it from the picker, as many times as you like.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick an **Album** (or **All albums**) and the **Seconds per photo**.
<!-- album_strip -->

### Photo Album Strip

Shows the latest thumbnails from one photo album you pick, in a small grid that links out to the full gallery. Add one per album you want to feature; place several to showcase more than one.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the **Album** to show.

<!-- albums -->

### Photos

Browsable grid of a channel's recent photos and albums, with a lightbox for viewing full-size images and stepping through an album.
<!-- archive -->

### Archive

Browse the channel's history by date. The widget's **Style** setting picks the layout:

- **List** — a collapsible year/month tree with a post count next to each month. Selecting a month filters to that period.
- **Calendar** — a month grid with a dot under each day that has a post, plus prev/next month and year controls. Clicking a dotted day filters to that single day.

Clicking the active month or day again clears the date filter.

These settings are under the widget's ⚙ (**Configure**) in edit mode. Each copy of the widget keeps its own.

<!-- article_series -->

### Article Series

Lists the channel's article series with an entry count for each. Unlike category or tag filters, clicking a series takes you to its own dedicated series page rather than filtering the current list, since a series is an ordered sequence rather than a facet.
<!-- article_teaser -->

### Article Teaser

A single-article preview card showing the title, a short excerpt, and a read-more link. Add one per article you want to highlight.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the **Article** to feature.

<!-- birthdays -->

### Birthdays

Your connections' birthdays in the next 30 days, soonest first, with "today" marked. It only knows birthdays that people share with you, and hides itself when there are none. Add it from the picker on HQ, Network or Calendar.
<!-- bookmarked_files -->

### Bookmarked Files

Shortcuts to the files and folders you've bookmarked in your cloud storage. Click one to open it, or **Remove bookmark** to drop it. Only you see this widget.
<!-- bookmarked_rooms -->

### Bookmarked Rooms

Lists the chatrooms you've bookmarked for quick access, with a way to jump straight into a room or remove a bookmark. A dot marks rooms on this hub with unread messages; rooms open in a docked chat window. A room on another hub does too, or links to its own hub if that hub can't serve it, and shows a dot only if that hub also runs this interface; its bell turns on push notifications for that room.
<!-- card_deck -->

### Card Deck

Lists the channel's card decks with a count for each, drawn as a small stack. Clicking a deck opens its own ordered page; the shuffle button jumps straight to a random card from it, which is the quicker way in when the order doesn't matter.
<!-- card_showcase -->

### Card Showcase

A single card, rendered as the real thing rather than a text preview — it flips to its back on hover, or on tap where there's no pointer. Add one per card you want to highlight.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the **Card** to show.

<!-- categories -->

### Categories

The categories used across the channel's posts. Clicking one filters to it; clicking it again clears the filter. Two settings:

- **Style** — *List* shows rows with counts and a share bar, scrolling inside the widget once there are more than fit. *Cloud* shows pills sized by how many items each category holds, with the count on hover.
- **Rainbow colours** — gives every category name its own colour, derived from the name so it stays the same each visit.

In the Notepad this widget is called **Notebooks**, since a note's categories are its notebooks.

These settings are under the widget's ⚙ (**Configure**) in edit mode. Each copy of the widget keeps its own.

<!-- channel_activities -->

### Channel Activity

Your latest articles, cards, webpages, wiki pages, files and photos in one place, one tab per kind. Click an entry to open it, or the tab's heading to open that app. Tabs for apps you haven't installed are hidden.
<!-- channel_feed -->

### Channel Feed

The channel's posts. In edit mode, click the widget's ⚙ (**Configure**) and tick the **Layouts to include**:

- **Feed** — full posts, one below the other
- **Grid** — a masonry grid of cards
- **List** — compact rows
- **Timeline** — a vertical timeline down the page
- **Newspaper** — a front page with a masthead; under **Sections**, tick the categories that get their own section with their latest few posts
- **Scrapbook** — an image-led layout built around the first photo of each post

With two or more ticked, the toolbar shows a switcher between them, and each visitor's choice is remembered on their device. With only one ticked, the channel always shows that layout and there is no switcher. Until you change it, Feed, Grid, List and Timeline are included.
<!-- chat_room_card -->

### Chatroom Card

A single-room showcase card showing the room name and who's currently inside, with a link to join. Add one per room you want to spotlight.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the **Chatroom** to show.

<!-- chatrooms_list -->

### Chatrooms

Lists the channel's chatrooms with how many people are in each, and a dot on any with unread messages; click one to join it in a chat window that can be docked, maximised or minimised while you keep browsing. On your own pages, the rooms you bookmarked on other channels and other hubs follow (a globe marks another hub's), with the same unread dot. Shown in your dashboard's sidebar by default, and can also be placed in a page's main column.
<!-- clock_card -->

### Clock Card Widget

Shows the current time (and optionally date) for a timezone you choose. Add one per timezone you want to track.

In edit mode, click the widget's ⚙ (**Configure**) to change it: choose the **Mode**: **Clock** (one **Timezone**), **Countdown** (to a **Target date & time**), or **World Clock** (**Add timezone** for each city, each with its own label). **Label** is optional.

<!-- connections -->

### Connections

Shows a grid of the channel's connections (with photos and names) and a link to view the full connections list.
<!-- contact_card -->

### Contact Card

A mini profile summary of the current page's channel — photo, name, location, and a connect button — reusing the same data shown in the full profile header.
<!-- direct_message_panel -->

### Direct Message Panel

Shows the private (direct) message conversations in your dashboard message feed, separate from the general activity feed and site notices.
<!-- delivery_health -->

### Delivery Health

How well your recent posts reached other hubs: the share of recent deliveries that arrived (Hubzilla keeps about ten days of delivery reports), and a list of **Failing sites** with how many deliveries to each failed. "No failing sites" means everything got through. The widget stays hidden until there's something to report.

A site that keeps failing is usually down, has closed, or is refusing your hub. People there won't see your posts until it recovers. To check a single post, use **Delivery report** in that post's **⋮** menu.
<!-- drafts -->

### Drafts

Lists saved drafts across post, article, webpage, wiki, and note composers in one place, letting you resume or discard any of them.
<!-- embed -->

### Embed Widget

Embeds an external http(s) page in a sandboxed iframe of a height you set, so the embedded content can't script or navigate the parent page.

In edit mode, click the widget's ⚙ (**Configure**) to change it: paste the **Embed URL** (an https page or video), and optionally a **Title** and **Height** in pixels.

<!-- event_card -->

### Event Card

A single-event showcase card with date, time, and location for one upcoming calendar event. Add one per event you want to highlight.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the **Event** to show.

<!-- file_categories -->

### File Categories

The categories used on your files. Click one to show only the files in the open folder (and its subfolders) that carry it.
<!-- federation -->

### Federation

Shows which federation protocol(s) power the hub and links to the underlying project, so visitors can see how the hub connects to the wider network.
<!-- filter_posts -->

### Filtered Posts

A small list of posts from your stream that match one filter, such as **Starred**, **Following**, **Conversations**, **Direct messages**, **Events**, **Polls** or **RSS feeds**. Add it several times for several filters. In edit mode, the gear sets the **Filter**, what to **Limit to** (everyone, one privacy group, all forums or one forum), how many **Posts shown**, and **Unread only**.
<!-- filters -->

### Stream Filters

Sidebar filter panel for the network stream — narrow posts by connection, group, conversation type, tag, date range, and more, with a clear-all option.
<!-- guided_tours -->

### Guided Tours

Lists the interactive, step-by-step tours available in the app. Click **Start** next to a tour to launch it — the app navigates to the right page if needed, then walks you through it one spotlighted element at a time with Back/Next controls. Click the **✕** on a step, or click outside it, to stop the tour early.
<!-- html_block -->

### HTML Block Widget

Shows a block of raw HTML you write yourself. Useful for embedding a badge, custom links, or anything else the built-in widgets don't cover.

In edit mode, click the widget's ⚙ (**Configure**) to change it: give it an optional **Title** and choose the **Content source**: **Custom HTML** (typed into **HTML content**; scripts are removed) or a **Saved block** from Webpages → Blocks.

<!-- backlinks -->

### Linked From

Lists the wiki pages, articles, cards, notes and posts that link to the one you're reading, through a `[[Title]]` or a pasted link. It's hidden on pages nothing links to, and visitors only see entries they're allowed to see. The **Graph** link at the bottom opens the map of the whole channel. See [Links and graph](links-and-graph).
<!-- content_list -->

### Content List

Shows your own articles, webpages, cards, events and posts by a rule you set in edit mode: which kinds, one hashtag or category or everything, the order, how many, and how it looks (list, thumbnails or tiles). It updates itself, and visitors see only what they already have access to. A list with nothing in it is hidden from visitors. You can place several, on any page. To put a list inside a webpage, see [Inserting your own content](composing-posts#inserting-your-own-content).
<!-- topics -->

### Topics

Lists the hashtags and categories you use most. Each one opens its [topic page](links-and-graph#topic-pages), and **All topics** lists every one. In edit mode you choose how many to show, and a list or a cloud. You can place it on any page. On a topic page, **Related topics** lists the names used on the same items.
<!-- graph_filters -->

### Graph Filters

Sits beside the Graph and decides what it shows: chips for each kind of item, **Unlinked posts**, switches for **Hashtags** and **Categories** (with **Choose which** to hide single ones), and **Show my drafts** on your own graph. It can be moved but not removed, since the Graph has no other place for these settings. See [Links and graph](links-and-graph).
<!-- link_list -->

### Link List Widget

A short, hand-curated list of links with labels - handy for a "resources" or "elsewhere" box in your sidebar.

In edit mode, click the widget's ⚙ (**Configure**) to change it: give it an optional **Title**, then add **Links**: a **Label** and address for each. **Add link** adds a row, and **Remove** deletes one.

<!-- menu_bar -->

### Menu Bar

Horizontal navigation bar built from one of your saved menus, meant for the top-of-page slot. Submenu items open as click-to-open dropdowns on desktop and collapse into a hamburger menu on narrow screens.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the **Menu** to show (menus are made under Webpages → Menus), with an optional **Title**.

<!-- menu_tree -->

### Menu List

Vertical, multi-level menu card built from one of your saved menus, meant for the sidebar. Submenu items expand as an indented accordion.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the **Menu** to show (menus are made under Webpages → Menus), with an optional **Title**.

<!-- my_subscriptions -->

### My Subscriptions

Your own subscriptions at the shop of the channel you're viewing: what you're subscribed to, until when, and a **Renew** button. It only appears when you have (or had) a subscription there. See [Cart](cart).
<!-- navigation_tree -->

### Navigation

Collapsible table-of-contents tree for browsing documentation sections and pages, highlighting your current location as you move through the docs.
<!-- notices_panel -->

### Notices Panel

Shows system and site notifications in your dashboard message feed, kept separate from direct messages and the general activity feed.
<!-- notifications -->

### Notifications

Live feed of your notifications (mentions, likes, comments, connection requests, and more), with a badge count and quick access to mark items read.
<!-- pomodoro -->

### Pomodoro Widget

A simple work/break timer for the page owner. Since it's a personal productivity tool rather than page content, it's never shown to visitors.

In edit mode, click the widget's ⚙ (**Configure**) to change it: set the **Focus minutes** and **Break minutes**.

<!-- places -->

### Places

A map of the channel's posts that have a location attached. Click a marker to open the post. Add it to a channel or profile page from the picker.
<!-- popular_posts -->

### Popular Posts

Lists the channel's posts with the most engagement (likes and comments), as a way for visitors to find its most-discussed content.
<!-- popular_articles -->

### Popular Articles

Lists the channel's articles with the most engagement, surfacing the most-read or most-discussed writing.
<!-- popular_cards -->

### Popular Cards

Lists the channel's cards with the most engagement, surfacing the ones people have reacted to or discussed most.
<!-- quick_actions -->

### Quick Actions

One-step shortcuts on HQ (a quarter of the row by default): **Import post** fetches a post from another Hubzilla or fediverse server by its link and opens it with its replies; **Connect** sends a connection request to an address; **Upload file** puts files in your cloud's top folder; **Take picture** opens the camera and saves the shot there too; **Bookmark link** saves a link to your bookmarks; **New chatroom** creates a room and opens it. Each tile shows only while its app is installed. For new posts, articles and notes, use **Quick compose**.
<!-- quick_compose_btns -->

### Quick Compose

A row of quick-launch buttons for starting a new post, direct message, article, card, note or event — each button only appears if its corresponding app is installed.
<!-- quick_composer -->

### Post Composer

An always-available post composer box for the dashboard, letting you publish a new post without opening a separate compose screen.
<!-- quick_note -->

### Quick Note

A small always-on note field for jotting something down quickly without opening the full Notepad app.
<!-- quotes -->

### Quote of the Day

Displays a quote of the day, the same for everyone on a given date, with a shuffle button to see a random one instead.
<!-- recet_posts -->

### Recent Posts

Shows a channel's most recent posts pulled in from a remote connection, giving visitors a quick look at their latest activity without leaving the page.
<!-- rss -->

### RSS Feed Widget

Displays recent items from an RSS or Atom feed you configure. Add several copies to follow more than one feed.

In edit mode, click the widget's ⚙ (**Configure**) to change it: set the **Feed URL** (an RSS or Atom address) and how many **Items to show**.

<!-- saved_searches -->

### Saved Searches

Lists network stream searches you've saved, so you can re-run a filtered search with one click and remove ones you no longer need.
<!-- saved_search_posts -->

### Saved Search Posts

The latest posts matching one of your saved searches (save one from the Network page first). Add it several times, one per search. The gear picks the **Saved search**, how many **Posts shown**, and **Unread only**.
<!-- scheduled_posts -->

### Scheduled Posts

Shows posts you've queued for delayed publishing, with their scheduled publish time. The widget stays hidden if nothing is currently scheduled.
<!-- service_classes -->

### Service Classes

Displays the hub's available service classes and their storage, channel, and connection limits.
<!-- shop_item_card -->

### Shop Item Card

A showcase card for a single item from the channel's shop, with an add-to-cart button. Add one per item you want to feature.

In edit mode, click the widget's ⚙ (**Configure**) to change it: pick the shop **Item** to show.

<!-- shop_subscribers -->

### Shop Subscribers

For the shop owner only: the number of live subscribers and the ones whose paid period runs out soonest, with a link to My Shop. Visitors never see it. See [Cart](cart).
<!-- themes_info -->

### Themes Info

Lists the themes installed on this hub.
<!-- tasks -->

### Tasks

Your to-do list: your channel's tasks plus the to-dos in your CalDAV calendars, which you can switch between with **List**. Type in **Add a task…** to add one. Tick a task to complete it, and **Done** shows the finished ones. **Edit task** sets a **Due date** and **Priority**. Only you see it.
<!-- tags -->

### Tags

The hashtags used across the channel's posts. Clicking one filters to it; clicking it again clears the filter. Two settings:

- **Style** — *Cloud* shows pills sized by how often each tag is used. *List* shows rows with counts and usage bars, scrolling inside the widget once there are more than fit.
- **Rainbow colours** — gives every tag its own colour, derived from the tag name so it stays the same each visit.

These settings are under the widget's ⚙ (**Configure**) in edit mode. Each copy of the widget keeps its own.

<!-- upcoming_events -->

### Upcoming Events

Lists your events for the next 30 days, with quick access to view details or create a new event.
<!-- usage_quotas -->

### Usage & Quotas

Shows your account's resource usage at a glance — storage, channels, connections, and other service-class limits — with a link to the full Account settings page for more detail.
<!-- welcome -->

### Welcome

Greets you by your channel's display name. Shown only to you — visitors to your
channel never see it.
<!-- weather -->

### Weather

Shows current conditions for a location you set, including temperature, wind, and a condition icon, in your choice of Celsius or Fahrenheit.

In edit mode, click the widget's ⚙ (**Configure**) to change it: set the **Location** and the **Units** (Celsius or Fahrenheit).

<!-- wiki_list -->

### Wiki List

Lists the channel's wikis that you have permission to view, linking into each one. Hides itself entirely if you can't see any of the channel's wikis.
