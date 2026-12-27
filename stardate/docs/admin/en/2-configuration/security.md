# Security

The Security section controls access restrictions, registration and federation filters, embeds, and HTTP security headers.

![Security settings form](security/security.png)

## Access

| Setting | Description |
|---------|-------------|
| **Block public access** | All personal pages require login. Anonymous visitors see a login prompt instead of public channel content. Useful for private or corporate hubs |
| **Provide cloud root directory** | When on, `/cloud` lists every channel that has public files. Turn off to stop that listing |
| **Show total disk space in cloud** | Show users their total disk usage in the cloud |

## Email Domains

Control who can register, by email address. Both are comma-separated lists.

| Field | Description |
|-------|-------------|
| **Allowed email domains** | **Only** these domains may register. Blank = all |
| **Blocked email domains** | These domains are always refused |

```
Allowed: mycompany.com
Blocked: mailinator.com, trashmail.com
```

## Federation

| Field | Description |
|-------|-------------|
| **Allowed sites (federation whitelist)** | One URL per line. If not empty, **only** these sites can federate with your hub |
| **Blocked sites (federation blacklist)** | One URL per line. These sites can't federate with your hub |
| **Allowed channels** / **Blocked channels** | The same, for individual channels |

> If you set a whitelist, the blacklist is redundant — everything else is already blocked. Use one or the other.

## Embeds

| Setting | Description |
|---------|-------------|
| **Only allow HTTPS embeds** | Only `https://` content may be embedded. Avoids mixed-content warnings |
| **Allowed embed domains** | One per line. Content from these is embedded with unfiltered HTML |
| **Blocked embed domains** | One per line. Never embedded |

## HTTP Headers and Directory

| Setting | Description |
|---------|-------------|
| **Send Transport Security header (HSTS)** | Tells browsers to always use HTTPS. **Only enable if your hub is fully HTTPS** — otherwise it locks users out |
| **Send Content Security Policy header** | Restricts which scripts and resources can load, reducing XSS risk. May break some embeds — test before enabling on a live hub |
| **Trusted directory servers** | One URL per line |

## Saving

Click **Save** (bottom right of the page; in the bottom bar's page actions on a phone) to apply all changes.
