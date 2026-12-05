# Features

Hubzilla has optional features that each channel can switch on or off in its own **Settings → Features**. The Features section sets the **default** for every feature — the state a channel gets until its owner changes it.

![Features section showing grouped switches](features/features.png)

## How It Works

Features are grouped as in the users' own settings (for example *Calendar*, *Channel Home*, *Connections*, *Conversation*). Each row has the feature's name, a short description and a switch.

- **On** — the feature starts enabled for channels
- **Off** — it starts disabled

A channel owner can still change it for their own channel. A feature marked **Locked by admin** is fixed in the server configuration (`feature_lock`): its switch is greyed out here and users can't change it either.

## Saving

Click **Save** (bottom right of the page; in the bottom bar's page actions on a phone). A short "Saved" message confirms it. The new defaults apply from the next page load; they don't override choices channel owners already made.

> **Tip:** Keep the defaults simple. A new user meets every feature that's on by default, so turn on what your community actually uses and let people add the rest.

## SPA-only Features

A few editor features exist only in this interface (for example **Diagrams** and **LaTeX equations**). They appear in the users' Settings → Features, but not in this list.
