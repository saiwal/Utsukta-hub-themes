# Service Classes

A service class is a named set of **resource limits** — storage, number of channels, posts, connections and so on — that you assign to accounts. Use them to offer tiers (a free tier and paid upgrades), or simply to keep a busy hub within its means.

![Service Classes section with the class list](service-classes/service-classes.png)

## The Class List

The first row counts accounts with **Unrestricted (no class)** — no limits at all. Below it, each class shows its name, a **Default** badge if it is the default, how many accounts use it, and a short summary of its limits.

## Creating or Editing a Class

Click **Create Service Class** in the page header, or **Edit** on a class. Give it a **Class name** (letters, digits, underscore and hyphen; up to 32 characters) and set the limits you want. `0` means unlimited.

| Limit | Description |
|-------|-------------|
| **Photo upload limit** / **Attachment upload limit** | Storage for photos and files |
| **Total top-level posts** | Posts (not comments) |
| **Total pages** | Webpages |
| **Total channels per account** | How many channels the account can create |
| **Total connections** | Connections per channel |
| **Total RSS feeds** | Feed connections |
| **Minimum feed-check interval (minutes)** | How often feeds may be polled |
| **Chatrooms** / **Chatters per room** | Chat limits |
| **Guest access tokens** | Guest access links a channel may create |
| **Price (per month)** | Informational; shown next to the class name when choosing a class |

## The Default Class

**Set as default** makes a class the one new accounts get, and the one an account returns to when its trial expires (see [Accounts](accounts) → **Edit** → **Trial expires**).

## Assigning a Class

Open [Accounts](accounts), choose **Actions → Edit** on an account and pick its **Service class**.

## Deleting a Class

**Delete** asks for confirmation first. If the hub refuses (for example because accounts still use the class), the reason appears under the class.
