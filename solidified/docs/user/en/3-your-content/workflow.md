# Writing, publishing and knowledge management

Solidified gives you several places to write: Notes, Cards, Wiki, Articles, Webpages and ordinary posts. They overlap if you think of them as "somewhere to type text". They fit together well once you think of them as **stages**. This guide shows one way to use them as a single system, whether you blog, keep a personal knowledge base, or both.

You don't need all of it. Start with the two or three apps that match what you do and add the rest when you feel the need.

## The idea in one picture

Writing starts messy and private, and becomes tidy and public as it matures.

| Stage | App | What lives here | Who sees it |
|-------|-----|-----------------|-------------|
| Capture | [Notes](notepad) | Anything, unsorted | Only you, always |
| Break down | [Cards](cards) | One idea, quote, link or definition each | You, chosen people, or everyone |
| Consolidate | [Wiki](wiki) | Topic pages you keep improving | You and anyone you let edit |
| Publish | [Articles](articles) | Finished, dated, long-form writing | Public, or shared |
| Frame | [Webpages](webpages) | Home, About, Start here | Public |
| Announce | Posts | A short note pointing at the above | Your connections and the network |

Material moves **left to right** only when it's ready: Notes → Cards → Wiki → Article → Post. The wiki is the exception. It's never "finished", it just keeps growing.

## Capture: Notes

Notes is your inbox. Put things in without deciding where they belong: a half-thought, a link, a quote, a to-do. Press **Ctrl+Enter** to save quickly.

Because Notes are never shared or federated, nothing in there has to be presentable. Once a week, go through them and for each one either turn it into a card, add it to a wiki page, or delete it. An empty inbox is the goal.

## Break down: Cards

A card holds **one** thing. When you write a card, pick the template that fits:

- **Quote** for something you read, with the attribution.
- **Link** for a page worth remembering, plus your own note about it.
- **Definition** for a term and what it means.
- **Freeform** for a single thought.

Give cards **categories** and **tags** as you go. Use a **deck** when cards belong in a particular order, such as a reading list or a set of study cards.

## Consolidate: Wiki

Wiki pages are where many cards turn into understanding. A page like *Sourdough starter* might draw on a dozen quote, link and definition cards, rewritten as one explanation.

- Keep **one wiki per area** of your life or work (for example *Homelab*, *Cooking*, *Hubzilla*). Small, focused wikis are easier to navigate than one big one.
- Edit pages whenever you learn something. A wiki page is allowed to change.
- Give someone edit permission if you're writing something together.

## Publish: Articles

An article is a **snapshot**: a piece with a point of view, a date, and a reader in mind. Write one when you have something to say or a how-to to share, rather than reference material.

- Use **categories** for broad topics and a few **tags** for specifics.
- Use a **series** when a topic needs several parts, so readers can follow them in order.
- Link back to the wiki for background instead of repeating it. Readers who want depth can follow the link.
- Save a **draft** while you work. Drafts are listed on your Articles page and on the HQ Drafts widget, so you can pick up where you left off.

Articles have a feed, so people can follow your writing in a feed reader without being on the fediverse. Look for the feed option on your articles page.

## Frame: Webpages

Webpages are for things that don't belong on a timeline. A small set goes a long way:

- **Home**: who you are and what's here.
- **Start here**: a hand-picked map to your best articles and wiki pages.
- **About** and **Now**: short pages you update occasionally.

Use the menus and blocks tools so every page shares the same navigation.

## Announce: Posts

When an article is published, write a short post with a link to it. Two sentences is plenty.

You can link to your own writing by title, for example `[[article:my-article-slug]]`. In posts, these links are turned into full web addresses when you save, so they work for people on other servers too.

## Linking everything together

Links are what turn separate apps into one system. Type a title in double square brackets to link to another page of yours:

```
I wrote more about this in [[Sourdough starter]].
```

Some habits that pay off:

- **Link instead of copying.** Point from a card to the wiki page it feeds, and from an article to the wiki page that holds the background.
- **Link before the page exists.** An unwritten title shows up as a grey outlined dot in the Graph, which works as a built-in list of pages you meant to write.
- **Don't link to Notes from public writing.** Notes are private, so nobody else can open them.
- **Check "Linked from".** The widget on each page shows what points to it, which is a quick way to see what to update when you change something.

See [Links and graph](links-and-graph) for the full syntax.

### Use the Graph for housekeeping

Turn on **Graph** in **Settings → Integrations**, then open it once a week:

- **Isolated dots** are writing that isn't connected to anything. Link it, or ask whether it's still needed.
- **Large dots** are your hubs. They're good candidates for your Start here page.
- **Grey outlined dots** are pages you've linked to but haven't written yet.

## Who can see what

The same idea can sit at three levels, and you promote it by changing who can see it:

1. **Private**: Notes, plus any card, wiki page or article restricted to you.
2. **Shared**: restricted to chosen people. This is useful for getting feedback on a draft.
3. **Public**: visible to everyone.

> **Tip:** Keep working material private and publish deliberately. Visitors only see what they're allowed to, and a link only appears in the Graph for someone who can see both ends of it.

## Running your pipeline on a kanban board

If you turn on the **Kanban board** for Cards (**Settings → Integrations**, the gear on the Cards row), you can track your own writing like a to-do board. A board is a category and a column is a deck, so no special setup is needed.

A simple editorial board:

1. Create a card category called `editorial`.
2. Add columns: **Ideas**, **Outlining**, **Drafting**, **Review**, **Published**.
3. Write one card per piece, with a working title and a link to the draft.
4. Drag cards across as they progress.

Keep these cards private if you don't want the pipeline public. A second board, such as `reading` with columns **To read**, **Reading** and **Digested**, works the same way.

## Calendar, Photos and Files

**Calendar.** Regular events you create are also posted to your stream, so use them for things you want others to see. For private deadlines and review reminders, use a separate CalDAV calendar and the Tasks widget.

**Photos.** Photos follow the privacy of their album. Make a public album for images you use in published writing and a private one for reference material.

**Files.** Keep PDFs, datasets and downloads in folders that match your wiki names, so you can find them when you write.

## A weekly routine

A short, regular habit matters more than a perfect setup.

1. **Empty Notes.** Turn each note into a card, a wiki addition, or nothing.
2. **Open the Graph.** Link the isolated dots and write one grey one.
3. **Look at your board.** Move one piece closer to published.
4. **Publish once.** Finish an article, then post a short link to it.
5. **Once a month,** refresh your Start here page and tidy your menus.

## Starting small

If this feels like a lot, begin with three steps:

1. Use **Notes** for everything for a week.
2. Turn the best notes into **Cards**, and link related ones with `[[ ]]`.
3. When a topic has five or more cards, write the first **wiki page** or **article** about it.

## Related

- [Notes](notepad), [Cards](cards), [Wiki](wiki), [Articles](articles), [Webpages](webpages)
- [Links and graph](links-and-graph)
- [Search and jump](search): find any of these by name or text
