# System Logs

The Logs section is a **live tail** of the hub's log file: the newest entries are at the top, and new ones appear every few seconds while the page is open.

![Logs section with settings, filter bar and log entries](logs/logs.png)

## Logging Settings

Hubzilla only writes a log when debugging is on. The **Settings** panel at the top (open automatically while logging is off) has:

| Setting | Description |
|---------|-------------|
| **Debugging** | Turns logging on or off |
| **Log level** | How much is written: **Normal**, **Trace**, **Debug**, **Data** or **All**. Each level includes the ones before it |
| **Log file** | Path of the log file, relative to the Hubzilla folder (e.g. `log/hub.log`). The web server must be able to write and read it |

Click **Save settings** to apply. If no log file is set, or the web server can't read it, the page says so instead of showing entries.

> Higher levels produce a lot of output. Use **Normal** day to day and raise it only while you investigate a problem.

## Reading an Entry

Each entry shows:

- **Time** — the time for today's entries, date and time for older ones; hover for the full timestamp
- **Level badge** — colour-coded severity (see below)
- **File and function** — where in the code the entry was written
- **Request id** (`#…`, on the right) — shared by all entries written during the same request
- **Message** — long messages are cut to three lines; click **Show more** to expand

Hover an entry and click **Copy** to copy it as the original log line.

## Severity Levels

| Badge | Colour | Meaning |
|-------|--------|---------|
| EMERG, ALERT, CRIT, ERROR | Red, with a red left edge | Serious errors requiring attention |
| WARN | Amber, with an amber left edge | Warnings — things that may become problems |
| NOTICE, INFO | Accent colour | Informational messages — normal operation |
| DEBUG | Grey, dimmed | Verbose diagnostic output |

## Filtering

The toolbar above the list narrows what you see:

- **Search messages…** — text search in messages, file names and function names; matches are highlighted
- **Level** — **All levels**, **Error**, **Warning**, **Info** or **Debug**, each with its count
- **File** — only entries from one source file, most frequent first
- Click a **file**, **function** or **request id** in an entry to filter by it. Active filters show as chips with a **Clear filters** link

Filters are part of the page address, so you can bookmark or share a filtered view.

![Level filter set to Error](logs/errors.png)

**Recommended workflow:**
1. Start with **Error** — these always need a response.
2. Switch to **Warning** to find issues that might escalate.
3. Click the request id of an interesting entry to see everything that happened in that request.

## Live and Paused

The **Live** button pauses and resumes the tail. While you are scrolled down, new entries don't move the list; a **↑ N new** button appears to jump back to the top. Polling also stops while the browser tab is hidden. If the hub can't be reached, "Connection lost — retrying…" is shown until it can.

The page keeps at most 2000 entries in view; reload it to start again from the end of the file.

## Download

**Download** saves the entries that match the current filters as a plain `.log` file, oldest first. On a phone it is in the page actions of the bottom bar.

## Common Error Patterns

| Pattern | Likely cause |
|---------|-------------|
| `queue` / `delivery` errors | Federation delivery failures — check remote server reachability |
| `database` errors | Database connection or query problems |
| `plugin` / `addon` errors | A misbehaving plugin — disable it and check if errors stop |
| `photo` / `file` errors | Storage permissions or disk space issues |
| `curl` / `network` errors | The server cannot reach remote hosts — check firewall / DNS |

> **Tip:** Set up external log monitoring (e.g. fail2ban, a log aggregator) on your server for persistent alerting — the in-app viewer is for spot-checks, not continuous monitoring.
