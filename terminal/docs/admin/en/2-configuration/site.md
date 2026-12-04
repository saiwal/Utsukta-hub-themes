# Site Configuration

The Site section holds the hub-wide settings, grouped into cards. One **Save** button (bottom right of the page; in the bottom bar's page actions on a phone) saves all of them. Changes take effect immediately.

![Site settings form](site/site.png)

## Basic

| Field | Description |
|-------|-------------|
| **Site name** | The name of your hub, shown in the header, browser tab and metadata |
| **Site location** | Region or country — shown in the public server list |
| **Banner / logo** | Content shown on the login page. Unfiltered HTML/CSS/JS is allowed |
| **Site logo** | Upload a picture used as the browser favicon, the installed-app icon and in the navigation. Square images work best (others are centre-cropped); at least 512×512 px recommended |
| **Admin info** | Contact information for the administrator, shown on the site info page. BBCode accepted |
| **Site info** | A public description of your hub. BBCode accepted |
| **System language** | Default language code, e.g. `en`, `de` |
| **Default theme** | The theme for visitors and users who haven't picked one. **Configure** opens [Themes](themes) |
| **Default permission role for new accounts** | The privacy role new channels start with: Personal, Public, Community forum or Custom |

## Registration

| Field | Description |
|-------|-------------|
| **Registration policy** | **Closed – no new registrations**, **Open with approval** (an admin approves each one in [Accounts](accounts)), or **Open** |
| **Registration page text** | Shown prominently on the registration form |
| **Max daily registrations** | Limit per day; `0` = unlimited (default 50) |
| **Max registrations from same IP** | `0` = unlimited (default 3) |
| **Minimum age** | Minimum age in years (default 13) |
| **Abandon account after (days)** | After this many days without a login, the hub stops polling external sites for the account. `0` = no limit |
| **Require email address verification** | New users must confirm their email before they can log in |
| **Allow registration without email** | Email becomes optional on the registration form |
| **Auto-create channel on registration** | Create the first channel straight away instead of asking the user to |
| **Require invite code to register** / **Allow (but not require) invite code** | Invitation-based registration |

> **Recommendation for new hubs:** Start with "Open with approval" until you are confident in your spam controls.

## Access

**Which best describes the types of account offered by this hub?** — shown in the public server list:

| Value | Meaning |
|-------|---------|
| **Not a public server** | Private or closed hub |
| **Paid access only** | All users pay |
| **Free access only** | All users are free |
| **Free + optional paid upgrades** | Free tier with optional paid features (see [Service classes](service-classes)) |

## Visibility & streams

| Setting | Description |
|---------|-------------|
| **Show login box on homepage** | Show the login form on the public homepage |
| **Disable discover tab** | Hide the network discovery tab |
| **Site-only public stream (firehose)** | The public stream shows only this hub's posts |
| **Allow unauthenticated access to public stream** | Visitors who aren't logged in can read the public stream |
| **Force-publish all profiles to site directory** | Every channel is listed in the directory, whatever its own setting |
| **Hide community page** | Hide the community page |
| **Visitor homepage** | What logged-out visitors see, e.g. `pubstream` or `page/sys/home`. Blank = the login box |
| **Present homepage in frame** | Show that page in place instead of redirecting to it |
| **Landing page for new registrants** | A page to send people to before registering. Default `/register` |
| **Page shown after channel creation** | Default `profiles` |
| **Allowed friend domains** | Comma-separated, wildcards allowed. Empty = allow all |

## Public stream filters

**Include only posts matching** and **Exclude posts matching** filter what enters the public stream. One rule per line: a word, a `#tag`, a `/pattern/`, or `lang=xx`. Leave both blank to take everything.

## Directory

Which directory server this hub uses. If the hub runs its own directory, this card says so instead.

## Email

The **From** address, sender name and **Reply-to** address for email the hub sends (registrations, notifications).

## Behavior

| Setting | Description |
|---------|-------------|
| **Enable context help** | Turn on Hubzilla's built-in context help |
| **Enable SSE notifications** | Push notifications to the browser instead of polling |
| **Allow feeds as connections** | Users may connect to RSS/Atom feeds |

## Upload limits

**Maximum image size (bytes)** — `0` = no limit. Per-account storage limits are set with [Service classes](service-classes).

## Advanced

Network and delivery tuning; the defaults suit most hubs:

| Setting | Description |
|---------|-------------|
| **Verify SSL certificates** | Leave on unless you know why not |
| **Proxy URL** / **Proxy username** | An outbound HTTP proxy, if your server needs one |
| **Network timeout (seconds)** | `0` = unlimited (not recommended) |
| **Delivery interval (seconds)** | Delay between background delivery processes: 4–5 for shared hosts, 2–3 for a VPS |
| **Deliveries per process** | Default 1 |
| **Poll interval (seconds)** | `0` = use the delivery interval |
| **Maximum load average** | Defer delivery while the server load is above this (default 50) |
| **Imported content expiry (days)** | Remove posts imported from other hubs after this many days. `0` = never |
| **Preserve active posts (days)** | Keep expiring posts that have comments newer than this |
| **ImageMagick convert path** | e.g. `/usr/bin/convert`, used to make thumbnails of very large images |
