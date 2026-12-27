# Wiki

The Wiki app provides collaborative, editable pages attached to a channel. It is useful for documentation, project notes, FAQs, or any content that needs to grow over time.

Navigate to `/wiki/<nick>` to see a channel's wikis.

![Wiki list page showing available wiki names](wiki/wikis.png)

## Wiki Structure

A channel can have **multiple wikis** — each wiki is like a mini-site with its own set of pages.

- The **Wiki list** (`/wiki/<nick>`) shows all wikis for that channel.
- Click a wiki name to open it and see its pages.
- The **Pages view** lists all pages in the wiki.
- Click a page title to read it.

![Wiki pages listing within a single wiki](wiki/pages.png)

## Reading a Wiki Page

Wiki pages are written in BBCode or Markdown and rendered as formatted HTML. A breadcrumb trail at the top shows where you are. Mermaid code blocks are drawn as diagrams — see [Diagrams](diagrams).

![Single wiki page with rendered content and breadcrumb](wiki/page.png)

## Editing Pages

If you have permission (channel owner or granted editor), click **Edit** on a page to modify its content. Changes are saved immediately on submit.

On hubs that run the live sidecar, everyone editing the same page edits one **live draft**: you see each other's typing as it happens, and a line under the text says who else is in it. The draft is shared, not published: it reaches the wiki when someone clicks **Save**, as one revision. You can stay in the visual view while editing live, unless the page has formatting the visual view would rewrite; then it switches to the source view. Undo only takes back your own changes.

![Wiki page edit view with text editor](wiki/edit.png)

## Creating New Pages

Use the **New page** button (if you have permission) to add a page to the current wiki. Give it a title and write the content.

> **Note:** The Wiki app must be installed on the channel. If you don't see the Wiki tab on a channel, the app is not active there.

## Wiki List Widget

A right-sidebar shortcut listing all wikis on the current channel. Click a name to jump straight to that wiki's pages; a lock icon marks wikis with restricted access. Shown by default on Wiki pages.
