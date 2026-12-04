# Message Queue

The **Inspect Queue** section shows **undelivered outbound messages** — federation activity your hub has tried to send but has not yet delivered to remote servers.

![Queue section with total count and message table](queue/queue.png)

## What the Queue Is

When your hub posts content or follows/unfollows a remote channel, Hubzilla sends federation messages to remote servers. If a remote server is temporarily down or unreachable, the message is held in the queue and retried later.

A **healthy queue** is small and shrinking. Messages come and go quickly.
An **unhealthy queue** grows steadily or never empties.

## Queue Table

The line above the table shows the total number of undelivered messages (and how many are listed, if not all of them are).

| Column | Description |
|--------|-------------|
| **Destination** | The remote server URL the message is addressed to (hover for the full URL) |
| **Updated** | When the last delivery attempt was made |
| **Priority** | Message priority |

## Interpreting the Queue

**Empty queue** → "Queue is empty." All messages delivered. Federation is healthy.

**Small queue (< ~20)** → Normal. A few messages are always in transit.

**Large or growing queue** → Problem. Common causes:
- A specific remote server is down — check if most entries share one destination
- The background workers are not running — see [Queueworker](queueworker)
- Network / firewall issue preventing outbound connections from your server

## Expert Mode

Tick **Expert mode** to add three buttons to every row, acting on all messages for that destination:

| Button | Action |
|--------|--------|
| ↻ | **Retry delivery to this hub** now |
| 🗑 | **Empty queue for this hub** — discard its queued messages |
| ✕ | **Mark hub permanently offline** and discard its queued messages (asks for confirmation) |

Use the last two only for servers you are sure are gone; discarded messages are not sent again.

## Refresh

The list loads when you open the page. Use **Refresh** in the page header to reload it.

## Queue Worker Health

The queue is processed by Hubzilla's background workers, started by its cron job. If cron is not running, messages accumulate indefinitely.

**To verify:**
- Check your server's cron configuration (`crontab -l` or `/etc/cron.d/`) for the Hubzilla entry (typically every few minutes)
- Open the [Queueworker](queueworker) section and check **Active workers**
