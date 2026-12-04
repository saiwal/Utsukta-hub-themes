# Summary

The Summary section gives a snapshot of the health and size of your Hubzilla installation. It is the page `/admin` opens on.

![Summary section with stat grids and version info](summary/summary.png)

## Accounts

| Stat | Meaning |
|------|---------|
| **Total** | All registered accounts |
| **Blocked** | Accounts that have been blocked |
| **Expired** | Accounts whose expiry date has passed |
| **Expiring soon** | Accounts that have an expiry date still ahead of them |

An expiry date is set per account (see [Accounts](accounts) → **Edit** → **Trial expires**). Accounts without one never count as expired or expiring.

**Action:** If the blocked or expired numbers are unexpectedly high, review the **Accounts** section.

## Key Counts

| Stat | Meaning |
|------|---------|
| **Channels** | Total channels on this hub |
| **Pending registrations** | Registrations awaiting approval (approve or deny them in **Accounts**) |
| **Queued messages** | Outbound messages waiting to be delivered — highlighted when not zero |

> A non-zero **Queued messages** count is normal during high activity. A persistently large queue (hundreds or thousands, not decreasing) means federation delivery is broken. Check **Logs** for delivery errors and the **Queueworker** section to see whether workers are running.

## Version

The installed Hubzilla version. Compare it with the official release notes to know whether your installation is up to date.

## Active Plugins

Every enabled plugin as a small badge, with the count in the heading. This is a quick inventory — enable, disable and configure plugins in **Addons**.
