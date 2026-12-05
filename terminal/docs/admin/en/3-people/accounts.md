# Accounts

The Accounts section lists every registered account on your hub, and the registrations waiting for approval. Use it to approve, block, edit or remove accounts.

![Accounts list with a pending registration above it](accounts/accounts.png)

## Pending Registrations

When the registration policy is **Open with approval** (see [Site](site)), new applications appear at the top under **Pending registrations**, with a count. Each shows the email address, the applicant's message if they wrote one, when they applied, their IP address and a status badge (**Unverified** — email not confirmed yet; **Expired** — the application has run out).

Click **Approve** to create the account or **Deny** to reject it.

## The Account List

The line above the list shows your position, e.g. "Showing 1–20 of 347". Each account shows:

| Field | Description |
|-------|-------------|
| **Email** | The account's email address, with a red **Blocked** badge if it is blocked |
| **Channels** | The channels this account owns |
| **Created** | When the account was registered |
| **Last login** | When it last logged in |
| **Service class** | Its [service class](service-classes), or — for none |
| **Expires** | Its expiry date, if any |

Use **Previous** and **Next** below the list to page through.

## Actions

Each account has an **Actions** menu:

![The Actions menu of an account](accounts/actions.png)

### Block / Unblock

**Block** suspends the account at once: the user can't log in. The account gets a red **Blocked** badge, and the menu item becomes **Unblock**.

**Use blocking when:** a user breaks your terms but you want to keep the option to restore them or review their content later.

### Edit

**Edit** opens a panel with:

| Field | Description |
|-------|-------------|
| **Service class** | The account's resource limits, or **Unrestricted (no class)** |
| **Trial expires** | A date after which the account is moved back to the default class (a daily server job does this). **Clear** removes it |
| **Reset password** | Set a new password without the old one. **Generate** makes a random one and shows it; leave blank to keep the current password |

![The Edit account panel](accounts/edit.png)

### Delete

**Delete** asks for confirmation:

> **Delete this account? This cannot be undone.**

Confirm to remove the account, all its channels, their posts and all associated data from your hub. Deletion notices are sent to other servers.

**Use deletion for:** spam accounts, accounts that are clearly not legitimate, or at a user's own request.

> ⚠ Deletion is irreversible. Block first if you are unsure.
