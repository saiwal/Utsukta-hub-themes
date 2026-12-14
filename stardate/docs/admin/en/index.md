# Hubzilla *Solidified* - Admin Guide

This guide covers the Admin panel at `/admin`. It is visible only to accounts with administrator privileges.

## Contents

### Installation

- [Docker](docker): A hub with this interface from the hubzilla-docker image
- [On a server](bare-metal): Hubzilla on a Linux server, then the Utsukta themes; also for adding this interface to an existing hub
- [Live sidecar](live-sidecar): The optional realtime helper, on Docker and bare metal

### Monitoring

- [Summary](summary): Site overview: account counts, queue, version, plugins
- [Logs](logs): Live log viewer with search, level and file filters, and logging settings
- [Queue](queue): Undelivered outbound messages (Inspect Queue)
- [Queueworker](queueworker): Background job queue and worker settings
- [Database updates](db-updates): History of database structure updates

### Configuration

- [Site](site): Site name, registration, access policy, streams, email, delivery
- [Security](security): Block lists, allowlists, embeds, HTTP security headers
- [Features](features): Default on/off state of optional channel features
- [Themes](themes): Which themes users may choose, and theme settings
- [Addons](addons): Enable, disable and configure plugins
- [Profile fields](profile-fields): Custom profile field definitions

### People

- [Accounts](accounts): Registered accounts and pending registrations
- [Service classes](service-classes): Resource limits you can assign to accounts
- [Channels](channels): All channels on this hub: censor, allow code, delete

### Integrations

- [Jellyfin](jellyfin): The per-user Jellyfin player: what reaches the hub, what it stores, CSP and SyncPlay notes

## Accessing the Admin Panel

The Admin section is accessible only if your account has the administrator flag set. Navigate to `/admin` or use the **Admin** link in the action menu (bottom of the left sidebar).

The admin panel uses the same sub-page layout as Settings — a list of sections on the left and the content on the right. On a phone the section list comes first; pick a section to open it.

![Admin panel overview with section list](index/admin.png)

## Saving

Forms with many fields (Site, Security, Features) have one **Save** button that floats at the bottom right of the page. On a phone it is in the page actions of the bottom bar. Smaller forms (log settings, worker settings, profile field lists) have their own button next to the fields.

## Quick Health Check

1. Open **Summary** — check **Queued messages**. A large and growing number means delivery problems.
2. Open **Logs** — set the level filter to **Error**. Persistent errors here need attention.
3. Open **Accounts** — review pending registrations and blocked or expired accounts.
