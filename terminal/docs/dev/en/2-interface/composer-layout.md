# Composer layout

Every composer (post, article, card, webpage, block, wiki, DM, comment,
note) lays itself out through one component,
`src/shared/editor/components/ComposerShell.tsx`. A composer only decides
*what* goes in each region. The shell owns the spacing, the editor's height
floor, zen mode and the two-column switch.

The problem it solves: a docked composer is about 416×600px. When every
metadata field was a permanent row above the editor (title, summary, slug,
format, language, series, categories), the editor was left with about 100px.
So only the title stays on screen. The optional fields fold into a row of
chips, and a wide composer moves them into a side column.

## Regions

| Prop | Holds | Narrow | Wide (`@3xl`) |
|---|---|---|---|
| `head` | Title, plus `SlugField`'s inline slug line | top | main column, top |
| `meta` | Required fields that must stay in view: DM recipients and subject, a lone format chip (Block, Wiki) | after `head` | main column |
| `aside` | `<OptionalFields>` | after `meta` | side column, 18rem, scrolls |
| `editor` | `RichEditor` + `AttachmentBar` (fills the spare height) | | main column |
| `panels` | Encrypt, drafts, location… | | main column |
| `actions` | `ComposerActionBar` | bottom | main column, bottom |

`editorClass="contents"` lets a composer own the editor box itself.
CardComposer does, because it swaps the editor for its templates' sub-forms
and puts the template tabs at the top of that region.

### The two-column switch is CSS only

The shell's root is `@container/composer`, so the switch keys off the
**composer's own width**, not the viewport. A docked composer on a wide
monitor is still narrow. `@3xl` (48rem) falls between the two window sizes:

- centred window (`max-w-2xl`, 672px) and dock (416px): one column, chips;
- full page (`max-w-7xl`, 1280px, the post viewer's width), and the
  webpage/block editor *pages*: two columns.

No region is ever re-parented. Narrow, the main-column wrapper is
`display: contents`, so head, meta, aside, editor, panels and actions are all
siblings in one flex column. Negative `order` values (head −3, meta −2,
aside −1) put the aside between the head and the editor. Wide, the wrapper
turns into a flex column and the aside sits beside it (`order-1`). Switching
between dock and full page therefore never remounts the editor or a field:
the caret, undo history and anything typed all survive. Keep it that way. A
`<Show>` on the width would break it.

The negative orders matter for `editorClass="contents"`: that editor's
children have the default `order: 0`, so they still land after the head and
the aside.

The aside only exists when a composer passes it. A reply (`PostComposer`
with `parentId`) passes `undefined`, so a wide reply gets no empty side
column.

## OptionalFields

`src/shared/editor/components/OptionalFields.tsx`.

```tsx
<OptionalFields
  leading={<FormatSelect … chip />}          // always-on pickers
  fields={[{
    id: "series",
    label: t("editor.series_label"),
    filled: () => !!series().trim(),          // has a value
    summary: () => series(),                  // text for a folded chip
    when: () => …,                            // optional: offered at all (reactive)
    render: () => <SeriesField … hideLabel />,
  }]}
/>
```

Narrow, each field is a chip that opens the field below the row:

- A field opens by itself once `filled()` is true. That includes a draft or an
  edited item that loads after mount. The open state *latches*: emptying the
  field while typing keeps it open, so it never vanishes under the caret.
- A chip click overrides that both ways. Folding a filled field shows
  `Label: summary` on the chip, so nothing that is set is hidden.
- `leading` pickers (format, language) are chip-styled native `<select>`s at
  the head of the row.

Wide, the chips are hidden and every field is shown under a small label. The
fields are rendered once and only toggled with `hidden`, which is why the
switch can be CSS only. The `fields` array is read once at mount. Anything
that changes after mount (a feature flag that loads late) goes in `when`.

Chip-styled pickers: pass `chip` to `FormatSelect` or `LanguageField`
(`chipSelectClass` is shared). `SlugField` with a `prefix` (`/articles/<nick>/`,
`/cards/<nick>/`, `/page/<nick>/`, or a label for blocks) renders as a muted
`<prefix><slug> ✎` line that turns into the input when clicked. An empty slug
previews the one the title would give.

### Hidden fields and measuring

A folded field is `display: none` but mounted, so anything that measures
itself at mount reads 0. `AutosizeTextarea` (the summary field) skips sizing
while `clientWidth` is 0, and a width-only `ResizeObserver` sizes it again
once it shows. A new field that measures itself must do the same.

## Which composer uses what

| Composer | `head` | chips / aside |
|---|---|---|
| Article | title, slug | format, language · summary, series, categories |
| Card | title, slug (template tabs above the editor) | format · summary, deck, categories |
| Webpage | title, slug | format · summary, page layout (the whole template block) |
| Post | title (if enabled) | summary, categories, none on a reply |
| Block | title, block name | format chip in `meta`, no aside |
| Wiki | | format chip in `meta`, when allowed |
| DM, Comment, Note | unchanged: no optional fields | |

Adding an optional field: add an entry to that composer's `fields`, with its
label in the `editor` i18n namespace (`summary_label`, `categories_label`,
`series_label`, `deck_label` already exist).
