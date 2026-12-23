# Markdown

Markdown is an **input layer**, not a storage format. A post or comment written
in Markdown is converted to bbcode before it is stored, so `item.mimetype` on a
saved post is always `text/bbcode` and classic Hubzilla, every other theme and
every federated receiver see an ordinary bbcode body.

That means there are two converters, and the whole feature rests on them
agreeing:

| | Where | What it does |
|---|---|---|
| Composer | `marked` (browser) | renders what you type, live |
| Save | `ContentTypes::toBbcode()` (PHP) | converts the body to bbcode, once |

If they disagree, the composer shows something the posted item does not — which
is the bug every rule below exists to prevent.

## The pipeline

```
source tab text
  → protectBbcode()          lift [img]/[zmg]/[card]/[attachment] out (markdownProtect.ts)
  → marked.parse()           + markedExtended.ts
  → HTML                     the WYSIWYG surface
  → markdownTurndown         back to markdown when the surface re-serializes
                             ────────── save ──────────
  → ContentTypes::gfmToBbcode()   the syntax MarkdownExtra doesn't know
  → markdown_to_bb()              MarkdownExtra → HTML → html2bbcode
  → item.body (bbcode)
```

A Markdown body still carries bbcode — the attachment bar inserts `[img]`/
`[zmg]`, the Insert picker inserts `[card=<id>]`/`[share=<id>]`, the submit path appends
`[attachment]` — so `markdownProtect.ts` lifts every such tag out before
`marked` sees it and re-emits it as a non-editable embed carrying its own
source. Anything bbcode passes through `markdown_to_bb()` untouched, which is
why "translate to bbcode first" is the standard way to add a construct.

Markdown is input-only, as in core: the post is stored as bbcode and editing
reopens that bbcode. The SPA used to keep the typed source beside the item
(`iconfig` cat `spa`, keys `md_source`/`md_hash`) and reopen it instead, but
that copy still held compact `[share=<id>]`/`[card=<id>]` tokens, whose target
rows can be gone by the next edit — the editor then lost the embed and the save
failed with a 422. Rows written back then are simply no longer read.

## Which syntax is handled where

| Construct | Composer | Save |
|---|---|---|
| Headings, emphasis, lists, blockquotes, links, images | marked | MarkdownExtra |
| Tables, fenced code, autolinks | marked (GFM) | MarkdownExtra |
| `~~strikethrough~~` | marked (GFM) | `gfmToBbcode` → `[s]` |
| Task lists `- [ ]` | marked (GFM) | `gfmToBbcode` → `[checklist]` |
| `==highlight==` | `markedExtended.ts` | `gfmToBbcode` → `[mark]` |
| `~subscript~` | `markedExtended.ts` | `gfmToBbcode` → `[sub]` |
| `^superscript^` | `markedExtended.ts` | `gfmToBbcode` → `[sup]` |
| Footnotes `[^1]` | `markedExtended.ts` | MarkdownExtra |
| Definition lists, heading IDs | *literal in the composer* | MarkdownExtra |

`[mark]`, `[sub]` and `[sup]` are core bbcode tags (`include/bbcode.php` 1425,
1409, 1406), which is the only reason those three can be supported at all: a
construct with no bbcode equivalent has nowhere to go at save time.

## Footnotes in the composer

MarkdownExtra expands footnotes on **save**, so until this was added a footnote
sat in the composer as literal `[^1]` text and only appeared once posted.
`markedExtended.ts` renders both halves in place:

- `[^1]` → a superscript label
- `[^1]: the note` → a set-apart aside, where it was typed

Deliberately *not* what MarkdownExtra does (collect the definitions at the
bottom and renumber them): a composer is not a page, and moving the author's
text under them while they are writing it is not a preview.

Both halves are emitted as `data-bb-raw` embeds — the same non-editable carrier
`markdownProtect` uses for bbcode — so `markdownTurndown`'s `bbraw` rule hands
the source back byte for byte when the surface re-serializes. Without that the
reference comes back as a bare `1` and the footnote dissolves as you type.

## The Write tab, and when it is offered

Bbcode always gets the WYSIWYG surface. Markdown and HTML get it only where
`EditorCapabilities.nonBbcodeWysiwyg` is on — and for content stored in the
format it was typed in, only while the body survives a round trip unchanged:

```ts
// src/shared/editor/core/wysiwygSafe.ts
const probe = document.createElement("div");
probe.innerHTML = sourceToHtml(body, mime);
return htmlToSource(probe.innerHTML, mime) === body;
```

The probe element is not decoration. `RichEditor` assigns `innerHTML` and later
reads it back, and the browser normalises markup in between — attribute order
and quoting, implied tags, entity forms, self-closing tags. For `text/html`
that *is* the entire rewrite, since `htmlToSource` hands HTML straight back, so
a string-to-string check would call every HTML body safe and then mangle it.

`createWysiwygGate()` evaluates this at mount and on a format change,
never per keystroke: the check runs marked, DOMPurify and Turndown over the
whole document, and a tab that appeared and vanished while typing would be
worse than either answer. `<RichEditor wysiwygGate>` reads both the surface's
availability and the source toggle's state from it, so the button and the
surface cannot disagree.

A body that fails the check is not locked out. The gate's `mode` is
`"confirm"`: the toggle stays visible and asks before switching, and accepting
(`force()`) opens the surface for the rest of that edit, normalisation and
all. A body holding something the sanitizer *deletes* rather than re-spells —
`<script>`, `<style>`, `<iframe>`, forms, embeds — is `"blocked"`: the toggle
explains and stays in source. A format change resets the choice.

Who gets what:

| Composer | Write tab for non-bbcode |
|---|---|
| Post, comment, DM | always — the body is converted to bbcode on save, so normalisation never reaches storage |
| Article, card, webpage, block, note | when the body round-trips unchanged; otherwise after a confirm |
| Wiki | same, but bbcode pages are checked too (`strict`) — core git-versions pages, so a normalising edit reads as a whole-file rewrite in the history. Clean pages open in the visual editor |
| `text/plain` | never, anywhere — `htmlToSource` has no branch for it and a plain body would come back as bbcode |

`markdown-roundtrip.test.ts` pins both halves: 33 shapes that must come back
byte-identical, and the known-rewritten ones (setext headings, reference links)
that must not — if those ever start surviving, the guard may allow them, but
silently returning something *different* is what it exists to catch.

## Traps

**`__text__` is bold, not underline.** That is CommonMark (`__` and `**` are the
same tag) and MarkdownExtra agrees. Markdown has no underline in any flavour, so
the toolbar's underline button emits `[u]…[/u]` in Markdown mode **on the
surfaces whose body is converted to bbcode on save** — posts, comments and DMs,
i.e. `EditorCapabilities.bbcodeFallback` — and the same rule covers every
construct Markdown cannot spell (colour, font, size, spoiler, centre, lettered
lists). On an article, card, webpage, block, wiki page or note the body is
stored as typed and `prepare_text()` renders it with MarkdownExtra alone, with
no bbcode pass, so those same buttons emit inline HTML (`<u>`, `<span
style="color:…">`, `<details>`) instead — both MarkdownExtra and `marked` pass
raw HTML through. The whole table is `src/shared/editor/core/markup.ts`; do not
put a branch back in the toolbar. The visual view follows the same rule through
`htmlToSource(html, mime, bbcodeFallback)`. So do
inserted attachments (`bbcodeToInsert(bbcode, mime, bbcodeFallback)`): photos and
media are `[![alt](…)](…)` and `<video>`/`<audio>` in a stored-as-typed body. Do not "fix" the `__x__` reading with an
extension either: `markdown_to_bb()` would still render it as bold everywhere
else on the hub and over federation.

**Strikethrough is consumed before subscript.** `~~x~~` and `~x~` share a
delimiter. Both converters run the `~~` rule first, so a surviving single `~`
can only be a subscript. Changing that order breaks strikethrough.

**The single-character marks reject whitespace and brackets.** Without the
whitespace rule, `a ~ b ~ c` and `2 ^ 3 = 8` in running prose become subscripts
and superscripts. Without the bracket rule, two adjacent footnote references
(`[^a][^b]`) pair their carets into a superscript and MarkdownExtra never sees
the footnotes.

**Every rule skips code spans.** The regexes carry a leading
`(```…```|`…`)` alternative whose match is returned untouched; the replacement
only runs for the second branch.

**Turndown drops what it has no rule for.** A construct rendered to an element
with no matching `markdownTurndown` rule vanishes the first time the WYSIWYG
surface re-serializes — which is on every blur. Adding a renderer without adding
the reverse rule is how `~~` used to disappear.

**`<mark>` comes back as `[mark]`, not `==`.** The highlight button emits a
*coloured* `<mark>`, which Markdown cannot spell, so it round-trips through
bbcode. A plain `==x==` follows it for consistency.

## Compatibility with classic Hubzilla

Nothing new is stored, so a Markdown post is an ordinary bbcode post
everywhere else. `[mark]`, `[sub]`, `[sup]`, `[s]`, `[checklist]`, `[table]` and
`[code]` all render in redbasic and federate normally.

The exception is **footnotes**: `html2bbcode` maps `<ol>` to `[list=1]`
(`html2bbcode.php:130`) but has no `<sup>` rule and drops element ids, and core
bbcode has no `[anchor]` tag to emit instead. So in classic a footnote reads as
a small link plus a numbered list at the end — all the text is there, the
jump-to-note anchors are not. Fixing that needs a core patch, not a theme
change.

## Checks

```bash
node --experimental-strip-types src/shared/editor/core/markedExtended.test.ts
node --experimental-strip-types src/shared/editor/core/markdown-roundtrip.test.ts
php packages/spa-core/php/Api/ContentTypes.test.php
node --experimental-strip-types src/shared/editor/core/markup.test.ts
node --experimental-strip-types src/shared/editor/core/editableBbcode.test.ts
node --experimental-strip-types src/shared/editor/core/blockOps.test.ts
```

The first two pin the composer dialect (including the `~~`/`~` and `[^a][^b]`
collisions); the third pins the same dialect on the save path. A construct added
to one side and not the other is exactly what they catch.

## Files

- `src/shared/editor/core/markedExtended.ts` — the extensions, registered on the shared `marked` singleton
- `src/shared/editor/core/sourceToHtml.ts` — Markdown → editor HTML (imports the above for its side effect)
- `src/shared/editor/core/markdownTurndown.ts` — editor HTML → Markdown
- `src/shared/editor/core/markdownProtect.ts` — bbcode lifting and the raw-embed encoding
- `src/shared/editor/core/blockOps.ts` — lists, quotes, code blocks, spoilers, inserts and mark removal as DOM edits; use these rather than `execCommand`, whose lists, quotes and `insertHTML` split or drop content
- `src/shared/editor/core/markup.ts` — what each toolbar button spells in each of the four content formats
- `packages/spa-core/php/Api/ContentTypes.php` — `toBbcode()`, `gfmToBbcode()`, and the remembered Markdown source
