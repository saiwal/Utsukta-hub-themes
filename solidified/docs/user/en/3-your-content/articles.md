# Articles

The Articles app lets you write, publish, and read long-form content — similar to a blog. Articles are separate from regular stream posts and have their own listing page.

Navigate to `/articles/<nick>` to see a channel's articles.

![Articles listing page with article cards](articles/articles.png)

## Reading Articles

The articles listing shows cards for each published article:
- **Title**
- **Summary / excerpt**
- **Authors** (you first, then everyone who saved a change) and **publish date**. Hover a name — or tap it on a phone — to see that person's card
- **Category** and **tags** (if set)

Click an article card to read the full article.

![Full article view with title, body, author, and date](articles/article.png)

## Right Sidebar Widgets

The Articles sidebar shows three widgets:

### Popular Articles
A list of the most-read or most-liked articles on this channel.

![Popular articles widget](articles/popular.png)

### Categories
A list of article categories. Click a category to filter the listing.

![Categories widget](articles/categories.png)

### Tags
A tag cloud showing all tags used across articles. Click a tag to filter.

![Tags widget](articles/tags.png)

## Writing an Article

If you are the channel owner, look for a **New article** or **Write** button. Articles support full BBCode formatting plus titles, summaries, and categories.

![Article editor with title, summary, and body fields](articles/editor.png)

## Writing Together

An article can have more than one author. While editing your article, open **Editors** in the row of optional fields and pick the people who may edit it. They can be your connections on this hub or on other hubs (they edit while signed in through their own hub). You can also pick a **privacy group**: everyone in it may edit, and so does anyone you add to the group later; taking someone out of the group takes the right away. Editors must be able to see the article, so check its audience too.

- **What editors can change:** the title, the summary and the text. The audience, slug, series, language, categories, attachments, the editor list and deleting stay yours.
- **Editing at the same time:** when the hub runs the live service, everyone who opens the editor works on one shared draft and sees each other's typing. **Save** publishes the shared text. Without the live service, the last save wins.
- **Credit:** everyone who saved a change is named next to you in the byline, the way a paper lists its authors ("You, Ana and Ben"). Naming someone as an editor doesn't credit them on its own: they appear once they save a change. A long list folds into "N more". The credit shows in this interface only; the classic Hubzilla pages and a shared copy of the article show only you.
- **History:** **History** (in the article's ⋯ menu) lists the saved versions with who saved each. Pick one and **Restore this version** to save it again as the newest version; nothing is lost by restoring. Only you and your editors see the history.

> **Note:** Editing the article on the classic Hubzilla pages (for example with the redbasic theme) resets its editor list and its co-author credits. The history is kept.

## Running a Magazine

Your channel can publish other people's articles, like a magazine: contributors write, your reviewers help you check them, and you decide what goes out. The writer is named as the author, "in" your channel.

**Set it up**

1. **Choose who may submit.** Give them the permission **Can submit articles to my channel**, for example through a role under **Contact Roles**.
2. **Choose your reviewers** (optional). Put them in a privacy group, then pick it under **Settings → Integrations → Articles** (gear icon) → **Reviewers**. Without a group, only you review.

> **Note:** Reviewers can comment and ask for changes. Only you, the channel's owner, can publish or decline.

**Submit an article** (contributors)

Open the magazine's Articles page, press **New article** and save. The article waits as **Awaiting approval**; until it's published, only you, the channel's owner and the reviewers can see it. You can keep editing meanwhile. Pictures can't be uploaded here, but you can link ones stored elsewhere, such as in your own cloud.

**Review an article**

Open it from your Articles page; the owner also finds it in the **Moderation Queue**. In the **Review** panel, reviewers can:

- **Comment** on the whole article, or select words in the text to comment on just those. The author can answer.
- **Request changes**, with a note, on the whole article or on words you selected. The author edits and presses **Resubmit**.
- **Approve and publish** (the channel's owner only). The review stays private: readers never see its comments. Afterwards it folds into one line above the article for you, the author and the reviewers; click it to read it again.
- **Decline** (the channel's owner only). The author keeps the article, and can rework it and press **Resubmit**.

The author and the reviewers are also told in a private post called "Review: …", and can answer there from their own stream.

**After it's published**

The author can still correct their article directly, without a new review. The channel's owner gets a notification when that happens, and can bring back an earlier version from **History**. To gather articles into an issue, the owner adds them to the same **series**.

## Visiting Someone Else's Articles

Navigate to `/articles/<their-nick>` to see their published articles. Only public articles are visible to visitors.

> **Note:** The Articles app must be installed on the channel for the tab and `/articles/<nick>` route to be active.

## Drafts Widget

Shown only to you, on your own Articles page. Lists articles you've started but not published, so you can pick one up where you left off or discard it. Never shown to visitors.

## Popular Articles Widget

A list of the channel's most-read or most-liked articles, letting visitors jump straight to the highlights.

## Categories Widget

Lists the categories used across this channel's articles. Click one to filter the listing.

## Tags Widget

Write `#tags` in the text and they are collected when you save. A tag cloud of hashtags used across this channel's articles, sized by frequency. Click a tag to filter the listing.

## Teaser Widget

An opt-in showcase card that highlights one specific article you choose — title and excerpt, with a link to read it in full. Add it from the widget picker, then use its gear icon to pick the article; add several copies to feature more than one.
