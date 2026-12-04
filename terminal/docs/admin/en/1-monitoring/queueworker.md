# Queueworker

The Queueworker section shows Hubzilla's **background job queue** — the work (deliveries, notifications, imports, cleanups) that runs outside page requests — and the settings for the workers that process it.

![Queueworker section with counts, settings and job list](queueworker/queueworker.png)

## Counts

| Stat | Meaning |
|------|---------|
| **Queue items** | Jobs waiting or running |
| **Active workers** | Worker processes running right now |

Jobs that pile up while **Active workers** stays at zero mean the workers aren't being started — check that Hubzilla's cron job runs.

## Worker Settings

| Setting | Description |
|---------|-------------|
| **Max worker threads** | How many workers may run at once (minimum 4) |
| **Assume workers dead after** | Seconds after which a silent worker is considered dead and its job is handed out again (minimum 120) |
| **Pause before next task** | Microseconds a worker waits between jobs (minimum 100) |
| **Auto-adjust pause** | Let Hubzilla tune the pause itself; the field above is then disabled |

Click **Save settings** to apply.

> On a small server, keep the worker count low: each worker is a PHP process, and too many at once can exhaust memory or database connections.

## Job List

Each job shows its **ID**, **Command**, **Priority** and **Status**. Use **Refresh** in the page header to reload the list.
