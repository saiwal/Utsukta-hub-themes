# Scaffolding a New Theme

`@utsukta/spa-core` (`packages/spa-core/`) holds every part of this codebase
that isn't presentation: the fetch/API client, module registry, i18n
loading, all reactive stores, `useLayoutChrome()` (the root layout's
non-visual state), and the PHP `Router`/`Handlers`/`Concerns`/`Auth`/
`Response` layer. A second theme — differently branded, a different CSS
framework (Bootstrap, AdminLTE, whatever) — depends on that same package and
supplies only markup: `theme.css`, `fonts.css`, `Layout.tsx`, per-module
view files, and two small PHP metadata files.

This doc walks through generating one.

## Generate the skeleton

```bash
node scripts/create-theme.mjs <slug>
```

`<slug>` must be lowercase letters/digits only, starting with a letter (e.g.
`adminlte`) — it's embedded directly in generated PHP function names
(`{slug}_init()`, `{slug}_assets()`, `{slug}_webpush_send()`), which can't
contain hyphens or other punctuation safely.

This copies `scaffold/theme-template/` to `packages/theme-<slug>/`,
substituting the slug into every file that needs it. Then:

```bash
npm install                    # links @utsukta/spa-core + the new workspace member
cd packages/theme-<slug>
npm run build                  # verify the toolchain wires up before touching anything
```

The build writes to
`../../../hz-ddev/core/extend/theme/utsukta-themes/<slug>/assets` — same
DDEV-sibling-repo layout `hubzilla-spa` itself uses, just two directories
deeper since this package lives under `packages/`. Adjust
`theme.config.mjs`'s `BUILD_OUT_DIR_REL`/`SW_OUT_DIR_REL` if your local
layout differs.

## What you get, and what you don't

The scaffold is a **working minimal starter**, not a blank shell and not a
copy of solidified's full UI. Concretely:

- **`vite.config.ts`, `theme.config.mjs`, `build-sw.mjs`, tsconfig\*, `postcss.config.js`, `tailwind.config.js`** —
  copied from hubzilla-spa's own, parameterized by the new slug. These are
  per-project build config, not something spa-core exports for reuse — like
  most Vite scaffolds, they're meant to be copied and then diverge per
  project, not imported.
- **`src/php/theme.php`, `manifest.php`, `default.php`, `doubleleft.php`, `config.php`, `src/mod/spa.php`, `src/hooks/webpush.php`, `src/composer.json`** —
  fully templated and working as-is. `mod/spa.php` requires Composer's
  autoloader and dispatches through `Utsukta\SpaCore\Api\Router` directly —
  that namespace is fixed (not slug-templated) because it's the same shared
  package for every theme, installed via the path repository in
  `composer.json` (`utsukta/spa-core`, resolved against the `spa-core/`
  folder `vite.config.ts` copies in alongside this theme's own deployed
  output — see the `viteStaticCopy` target copying `packages/spa-core/php`
  to `../spa-core`).
- **`src/index.tsx`, `src/App.tsx`, `src/router.tsx`** — generic app
  bootstrap (query client, i18n provider, router, auth/module guards). Zero
  branding in these; copied verbatim.
- **`src/Layout.tsx`, `src/shared/views/{NavItem,Slot}.tsx`** — **minimal
  starters, not solidified's real ones.** `Layout.tsx` calls
  `useLayoutChrome()` from spa-core (the same hook solidified's
  Layout.tsx uses) for all state — nav data, panel open/close, page-chrome
  mode, drag-to-reorder, scroll tracking — and renders bare-bones markup
  around it. `Slot.tsx` resolves and renders a slot's default widgets only:
  no user layout overrides, no edit-mode add/remove/reorder picker, no
  masonry packing, no per-instance widget config. `NavItem.tsx` renders a
  generic dot icon for every nav item instead of solidified's ~30-entry
  icon map. None of the omitted features are hard requirements — the app
  runs without them — they're just not built out yet. Read solidified's own
  versions of these three files as the reference for the full pattern, and
  `slot-system.md` for the complete `WidgetDef`/layout-override reference.
  Solidified's `Layout.tsx` only fills the openings of
  `shared/views/layout/AppShell.tsx`, which is the shell; its nav surfaces live in
  `src/shared/views/layout/` — `DesktopMenu.tsx` (rail, action-items
  overlay, channel switcher) and `MobileMenu.tsx` ("more" drawer + bottom
  tab bar), both fed the one `useLayoutChrome()` result as a prop.
- **Not mounted at all in the starter `Layout.tsx`**: `HelpOverlay`,
  `ToastContainer`, `ConnectionRequestModalHost`, `FeedModalHost`,
  `RemoteAuthBanner`, the mobile "more" overflow drawer, the desktop
  action-items overlay, the channel switcher. Add them back (copying from
  solidified's `shared/views/`, the shell and menus in `shared/views/layout/`) once you need those features —
  their absence doesn't break anything else, those specific UI surfaces
  just have nowhere to render yet.
- **`src/index.css`, `src/styles/theme.css`** — copied from solidified's
  real files, not blank, because they're not purely branding. A large part
  of `index.css` (`.bb-share`, `.bb-nsfw-*`, `.bb-event`, `.bb-latex-img`,
  `img.emoji`, the `.rich-editor [contenteditable]` rules) styles class
  names that `@utsukta/spa-core/lib/bbcode.ts` bakes directly into rendered
  post/comment HTML — skip these and posts/comments/the NSFW reveal panel/
  the editor render visibly broken, not just unbranded. `theme.css`'s
  `[data-theme="<id>"]` blocks match `@utsukta/spa-core/types/theme.types.ts`'s
  `THEMES` array (shared infra, iterated by the color-scheme picker
  regardless of theme) — an id with no block here just silently falls back
  to `:root`'s colors. Recolor freely; keep the selectors.
- **`src/ui/`** — **empty, on purpose** (plus a README). Modules import the
  UI primitives as `@ui/<Name>`, and `uiShadow` (from
  `@utsukta/spa-ui/vite-plugin`, wired in `vite.config.ts`) resolves each one
  to `src/ui/<Name>.tsx` **if this theme has that file**, and to the default
  implementation in `packages/spa-ui/src/` otherwise. `tsconfig.app.json`'s
  `paths` fallback array mirrors that for the editor, and `index.css`'s
  `@source "../../spa-ui/src"` makes Tailwind generate the defaults' classes.
  So a theme overrides one primitive without forking the rest; see the table
  below for what exists.

  - `@ui-base/<Name>` is always the default — import it to wrap rather than
    replace (`export * from "@ui-base/Button"` + your own `Button`).
  - The defaults import each other through `@ui/…`, so an overridden `Button`
    is also Modal's close button and Menu's trigger.
  - The props contract every override must satisfy is
    `@utsukta/spa-core/types/ui.types.ts`: accept every prop, pass the rest to
    the native element, keep the stated behaviour. `node scripts/check-ui.mjs`
    asserts the defaults' accessibility wiring; keep the same roles and aria.
  - Adding or deleting an override restarts the dev server, since it changes
    what an import resolves to.
  - Every default carries `hz-*` hook classes (`hz-btn hz-btn-primary`,
    `hz-card`, `hz-input`, …), so a plain-CSS theme can restyle without
    overriding any file at all.

  | File | Exports | A replacement must keep |
  |---|---|---|
  | `Button` | `Button`, `IconButton`, `buttonClass()`, `iconButtonClass()` | `IconButton`'s `label` as title + aria-label |
  | `CopyButton` | `CopyButton` | the copied label/a11y state and the failure hook |
  | `Field` | `Input`, `Select`, `Textarea`, `Field`, `inputClass()` | label `for` → control `id`, hint/error → `aria-describedby`, error → `aria-invalid` |
  | `SearchField` | `SearchField` | field/clear labels; Enter = `onSearch` only when given |
  | `Toggle` | `Switch`, `Toggle`, `switchClass` | a native checkbox, so forms submit it |
  | `Card` | `Card`, `CardHeader`, `cardClass()` | — |
  | `Modal` | `Modal`, `ModalPanel`, `modalPanelClass()` | focus trap, Escape, inert page, focus restore |
  | `Menu` | `Menu`, `MenuItem`, `MenuSeparator`, `useMenu` | `role="menu"`/`menuitem`, arrow keys, Escape → trigger |
  | `MenuButton` | `MenuButton` | the trigger's `aria-haspopup="menu"`/`aria-expanded` |
  | `Tooltip` | `Tooltip` | `role="tooltip"`, hover/focus only |
  | `Popover` | `Popover` | trigger `aria-expanded`/`aria-controls`, outside-click/Escape, focus in/out |
  | `Sheet` | `Sheet` | Modal's focus trap/Escape/inert page/focus restore |
  | `Collapsible` | `Collapsible` | trigger `aria-expanded`/`aria-controls`; panel unmounts when closed |
  | `Tabs` | `Tabs` | `role="tablist"`/`tab`, one Tab stop, arrow keys |
  | `Spinner` | `Spinner` | `aria-hidden` unless labelled |
  | `ProgressBar` | `ProgressBar` | `role="progressbar"` + aria values when labelled, decorative otherwise |
  | `LoadMore` | `LoadMore` | the exhausted state renders nothing; button/sentinel modes |
  | `Badge` | `Badge`, `CountBadge`, `badgeClass()` | `CountBadge` hidden at 0 |
  | `Chip` | `Chip`, `RemovableChip`, `chipClass()` | `Chip` is a button with `aria-pressed`; `RemovableChip`'s × is a labelled button outside a button |
  | `Avatar` | `Avatar` (helpers: `@utsukta/spa-core/lib/avatar`) | initials fallback on a missing *or* broken photo |
  | `EmptyState` | `EmptyState` | — |
  | `ErrorState` | `ErrorState` | `role="alert"`, retry action |
  | `ListRow` | `ListRow` | link/button/static element choice and the text stack |
  | `DataTable` | `DataTable` | `aria-sort`, header sort buttons, keyboard row activation |
  | `Stat` | `Stat` | number formatting and the accent state |
  | `ColorSwatch` | `ColorSwatch` | a native colour input, labelled, with visible swatch |
  | `FileDropZone` | `FileDropZone` | click and drop parity; the input keeps `label`/`accept`/`multiple` |
  | `Skeleton` | `Skeleton`, `SkeletonText`, `skeletonClass()` | decorative (`aria-hidden`); the lines/last-line-shorter shape |
  | `Banner` | `Banner` | `role="status"` by default / `alert` when asked |
- **`src/styles/fonts.css`** — genuinely blank. Solidified's font files
  aren't copied, so neither is the CSS that references them. Note
  `@utsukta/spa-core/lib/typography.ts`'s `FONT_FAMILIES` map includes a
  `"nunito"` option — picking it without a matching `@font-face` here just
  falls through to the generic sans-serif stack, not broken.
- **`public/` assets** (favicon, touch icons, PWA icons) — not generated at
  all. `index.html`/`default.php`/`doubleleft.php` reference
  `/favicon.ico` etc.; add your own.

## Adding modules

Same as any module in this codebase — see `module-system.md`. Nothing
module-specific is scaffolded; you write `src/modules/<id>/index.ts` +
`views/*.tsx` per module, same `registerModule()` pattern, same
`@utsukta/spa-core` imports for data/logic. Start with a small number of
modules, not all of them at once.

## Overlay themes (same app, different frame)

When a theme wants solidified's whole app (every module, widget and view)
with a different frame or look, it doesn't need a scaffold package. Build
solidified's own `src/` under another slug, with a folder of replacement
files:

```bash
THEME=<slug> vite build && THEME=<slug> node build-sw.mjs   # e.g. npm run build:stardate
```

- `theme.config.mjs` reads `THEME` (default `solidified`), so asset paths, the
  out dir (`utsukta-themes/<slug>/`), the SW path and the PHP slug rewrite
  follow it. **Check that the slug isn't already a theme folder**, because the
  build writes into `utsukta-themes/<slug>/`. Use letters, digits and `_`
  only, since the slug becomes PHP function names (`<slug>_init`).
- `themes/<slug>/src/` mirrors `src/`. The `srcShadow` plugin
  (`@utsukta/spa-ui/vite-plugin`) swaps any module that resolves into `src/`
  for the file at the same path there, if one exists. That covers relative
  imports, `@/` aliases and CSS imported from JS. `@ui/X` overrides go in
  `themes/<slug>/src/ui/`.
- Overlay files import base code through `@/…`, never `./…`, so `tsc`
  (which includes `themes/*/src`) resolves them the same way.
- **The frame is shared**: `src/shared/views/layout/AppShell.tsx` holds the
  alerts, dialogs' hosts, `<main>` with its slots, the right sidebar, the
  phone's bottom bar and the floating buttons. A theme's `Layout.tsx` only fills
  its openings, each a function of the one `useLayoutChrome()` result:

  | Opening | Where | Used by |
  |---|---|---|
  | `top` | across the window, above the content | the top-bar themes, gazette's masthead |
  | `left` | left of `<main>`; without one the `leftBottom` widgets lead the right sidebar | solidified, stardate |
  | `aboveMain`, `belowMain` | in `<main>`'s column, outside what scrolls | stardate's bars |
  | `bottom` | across the window, below the content | terminal's key line |

  Style it through `hz-app-root`, `hz-shell`, `hz-shell-row`, `hz-main-col`,
  `#main-content` and `#right-sidebar`; each widget region is an `hz-slot`. The
  root says what is going on:
  `data-module="<id>"` (the module on screen), `data-offline`, `data-editing`
  (the widgets are being arranged). Two variables: `--hz-frame` is the height
  your own bars take from the window (default `0px`; pages that fill the window,
  like Messenger, subtract it, so set it with your bar's breakpoint), and
  `--hz-panel-strip` is what stays visible of the folded side panel (16px).
- The right-panel toggle is shared too (`shared/views/layout/PanelToggle.tsx`:
  behaviour, a11y, badge). Its look is a separate file, `panel-toggle-look.tsx`
  (`button`/`inner`/`content`), so a theme shadows that file alone. A folded
  docked panel is `inert`, which CSS can match. A look keeps one shape in both
  states and moves with the panel: whatever distance its `right-*` travels to
  reach `right-0` must match the panel's, 288px less `--hz-panel-strip`.
- An overlay `index.css` `@import`s `../../../src/index.css` as its first
  statement and adds rules after it.
- Look at an overlay in Firefox too. Known trap: it paints nothing for a
  `repeating-*-gradient()` with a `color-mix()` stop (seen in 162). Draw one tile
  with a plain gradient and repeat it with `background-size`. Another: a scroll-driven
  animation (`animation-timeline`) of `transform` that reaches `scaleX(0)` stops
  touchpad scrolling at the page's top. Animate `width` or a variable instead,
  and test with a touchpad, since the arrow keys still work.
- `themes/<slug>/php/` is copied next to `src/php`'s files in the deployed
  theme. `php/fixed_settings.php` (returning an array of keys) drops those
  hub defaults from the theme's `/admin/themes` page. To hide one in
  Settings → Display, hide its `hz-setting-*` hook class in the overlay CSS.
  The new-channel wizard reads the same file and doesn't offer those keys.
- `themes/<slug>/img/`, when present, is deployed *instead of* `src/img`.
  Its `screenshot.png` is what `/admin/themes` and the new-channel theme
  picker show; without one the overlay shows solidified's.
- Deploying for the first time needs the `core/view/theme/<slug>` symlink
  (like the other Utsukta themes) and `composer install` in the deployed
  theme folder.

`stardate` is the reference. Its `Layout.tsx` fills three openings: an elbow
column around solidified's `DesktopMenu`, and a bar above and below `<main>`.
`index.css` carries the whole palette and the fonts (Antonio for the console,
Saira for long text; bundled from `themes/stardate/src/fonts`). Nothing about it
lives in solidified's `src/`, `public/` or spa-core: keep an overlay's look
inside its own folder. What it does beyond a recolour:

- **Docked controls.** Page tabs, the stream bar and page actions move up into
  the top bar with CSS anchor positioning (`index.css`, "Docking"); a browser
  without it shows them where solidified does.
- **Readouts that are true.** The numbers on the nav blocks are the keys that
  open them, shown only while those keys work; the bottom bar has the unread
  count and a gauge of how far down the page you are; the clock in the lower
  elbow is the switch for the sounds (`sounds.ts`: key chirps, and one when a
  message arrives while the window is in the background).
- **Conditions.** The frame turns yellow while offline (`data-offline`) and red
  on a page that failed; it never flashes.
- **Log entries.** A post's bar is coloured by its audience (`data-audience`),
  and the shadowed `PostDate.tsx` prints the stardate before the real date.

`brutalist` (`npm run build:brutalist`) is one slab cut into cells, nearly all
of it in `index.css`; it keeps the user's colour scheme by drawing every rule in
`--color-txt`. Its grammar, which new rules should follow:

- Two panels touch and share one 3px rule: each draws a ring (`box-shadow`)
  instead of a border and stands 3px from the next. Rows and cells get 2px, and
  the page's column ends in a rule whatever its last panel is.
- An ink field is the current one, an accent field is new or "act here", and
  hatching (`--hatch`) means nothing is here; it never lies under text. Only what
  floats, and a button that stands alone, has the hard shadow.
- One poster word per page, sized to its own cell with `fitVars()`
  (`src/shared/lib/fit-vars.ts`), which gives CSS the text's length (`--chars`)
  and its longest word (`--word`), so a German compound is never cut.
- `Layout.tsx` puts the hub's name beside the sign-in forms and takes
  `data-glass`, `data-tint` and `data-widget-shell` off `<html>`: panels that
  share a rule can't be see-through. `ui/WidgetShell.tsx` is the one widget
  frame, and the side panel's switch is the last cell of the bar
  (`panel-toggle-look.tsx`).

Brutalist, terminal and gazette have a top bar in place of the left rail. That
bar, `src/shared/views/layout/TopBar.tsx`, lives in solidified's tree (which
never imports it) so the three share one copy; each restyles it through its
`hz-topbar-*` hook classes. A file that exists only in an overlay (like
terminal's `scheme-lock.ts`) is imported relatively: srcShadow only swaps files
that exist in `src/`, so an `@/` path to it doesn't resolve. Router 2 marks every
`<a>` whose href matches the current page with `aria-current`/`data-active`, so
two links to one URL both highlight. Two more traps: a rule that must beat a
Tailwind `!` utility has to sit in `@layer utilities` (a layered `!important`
beats an unlayered one), and a first deploy also needs the slug added to the
hub's `allowed_themes` (enable it on `/admin/themes`), else Hubzilla silently
falls back to the site theme.

`terminal` (`npm run build:terminal`) is a text screen: one font in one size on a
24px line, names in a frame's top rule and what you can do in its bottom rule
(a post's last row),
reverse video for "here". What CSS alone can't do is in four small files:

- `scheme-lock.ts` allows only `matrix`, `phosphor-amber`, `phosphor-white` and
  `phosphor-blue` (the last three are ordinary presets in `theme.css`, so
  solidified and the TUI get them too) and pins anything else to matrix, with
  solid surfaces and the one widget frame. A shadowed `ThemeToggle.tsx` offers
  the four in a menu and saves the pick, so Settings hides its scheme field.
- `key-vars.ts` writes the words (i18n) and the live keys (the user's own
  included) on `<html>` as CSS strings: `--w-like`, `--key-post-like`. The
  stylesheet prints them as a post's actions, and the key beside each word while
  the cursor is on that post. A language whose words don't fit a post gets signs
  (▲ ▼ ↪) instead.
- `StatusLine.tsx` is the key line at the bottom (from `lg` up). It lists
  `liveHints()` minus the keys that have nothing to do on the page.
- `term-path.ts` turns the URL into the prompt's path (`~/files/Garden plans`),
  checked by `themes/terminal/term-path.test.ts`.

The keys themselves are the app-wide keymap (`packages/spa-core/src/keymap.json`,
bound in every theme by `shared/views/layout/KeyShortcuts.tsx`, each view's
`useShortcuts` and the `data-key` controls, with the user's own keys from
Settings → Keyboard laid over it by `bindings()`), so no theme names a key. 1–9
open the nth visible link of `nav[data-tour="nav.primary"]`: the top bar's tabs,
or the rail's links in solidified and stardate.

`gazette` (`npm run build:gazette`) is brutalist's recipe in newsprint: it keeps
the user's colour scheme and bundles Playfair Display, Source Serif 4 and Libre
Franklin. Its `Layout.tsx` puts `Masthead.tsx` above the shared `TopBar`, which
the CSS sets as the section nav. HQ, Network and the sign-in pages carry the
full nameplate; every other page has a running head of one line, whose page
number is the key (1–9) that opens the page. `--hz-frame` follows both heads.

- **The front page.** `feedviews/FeedView.tsx` is a copy of the base's with the
  posts cut into pages of twelve; the CSS sets each page in ruled columns with a
  lead story. A post keeps the page it once got (`paginate.ts`, checked by
  `themes/gazette/paginate.test.ts`), so nothing you have read is set again, and
  `--hz-hold-new` keeps new posts behind the "stop press" line. Repeat a change
  to the base's `FeedView` here.
- **One ballot box** (`--gz-cross`) draws every checkbox, switch and filter.
- **The print edition** (`@media print`): a masthead, columns and page numbers
  for articles, webpages, wiki, help and the front page, without the controls.
- `ui/WidgetShell.tsx` is an open column item: a kicker over a thin ink rule.
  The composer is restyled through `hz-composer*` plus `hz-composer-title` (every
  composer's title input) and `hz-composer-summary` (`SummaryField`).
- Pictures keep their colours.

### Restyling a widget or component in an overlay

Pick the lightest of three ways:

1. **CSS on a hook class.** If the change is only visual, add an `hz-*` class to
   the base element (no visual change in solidified) and style it in the
   overlay's `index.css`. Gazette does post cards this way: the byline
   (`hz-post-head`/`-avatar`/`-author`/`-date`), the reaction row
   (`hz-post-actions`), the read-more link (`hz-post-more`) and comments signed
   like letters (`hz-comment-inner`/`-head`/`-body`/`-actions`, reordered with
   flex `order`). The same goes for messages (`hz-msg-*`), the profile name
   and bio (`hz-profile-*`), event dates (`hz-date-badge*`, `hz-ev-*`,
   `hz-event-when`), the event form (`hz-event-form`, `hz-event-title`), a hub's
   window (`hz-hub-info`/`-nums`/`-facts`), the message filter (`hz-msg-filter`),
   heatmap cells (`hz-heat-cell[data-level]`), empty states
   (`hz-empty`) and loading lines (`hz-skeleton-line`). Don't shadow
   `PostCard.tsx` (thousands of lines): a copy drifts from every later fix.
2. **Shadow a small file whole.** When the markup changes and the file is
   mostly markup, put a copy at the same path under `themes/<slug>/src/`.
   Keep the default export and props. Gazette's `BirthdaysWidget` does this.
3. **Split, then shadow.** When a file mixes real logic with its markup, move
   the logic into a `use<Name>` hook beside it and keep the base `.tsx` as
   markup only. The overlay then shadows the `.tsx` and calls the same hook
   through `@/…`. Examples: `hq/widgets/useHqComposer.ts` (gazette's letters
   desk) and `shared/stream/components/usePollCard.ts` (the Readers' Poll).

Widget ids, slots and labels live in the module's `index.ts`. Don't shadow
it: saved layouts and the TUI's `gen-widgets.py` key off those ids.

Some hooks carry a fact rather than a part, so a theme can use it in its own
way: `data-audience` (`public`, `restricted`, `direct`) on every form of a post
and on the composer's audience button, `data-short` on the text of a post of one
line, `data-lead` on one that opens with a picture or a player (CSS can't tell), `data-type` on a toast, `data-status` on a chat member's dot (`hz-presence`),
`aria-pressed` on a poll's answers, `data-armed` on a repeat button that waits
for its second tap, `data-time` on the month's events, `data-name` on a photo's tile, `--chars` and `--word` (the length of the
text and of its longest word, `shared/lib/fit-vars.ts`) on names, prices and the
calendar's heading, for type that fills its box. `--hz-hold-new: 1` in CSS on a
feed's cards goes the other way: it tells the stream to keep new posts behind the
"new posts" button. `--help-mark` and `--help-here` on `:root` are the two outlines
of [help mode](../2-interface/help-mode.md): everything that has help, and the one
under the pointer. Give them your theme's own line, one that shows on its fills. The date of a post is `stream/components/PostDate.tsx`, a
file small enough to shadow. A bar of your own can show the keys that work right
now (`liveHints()` in `@utsukta/spa-core/lib/shortcuts`) and open the list of all
of them (`openKeysSheet()` in `shared/views/layout/KeyShortcuts.tsx`).

`npm run check:hooks` fails when a theme's stylesheet names a `hz-*` class, a
widget or a module that nothing emits. Run it after renaming any of these in the
base, and after writing overlay CSS.

The mobile nav (below `lg`) has hooks too, and all three overlays restyle it:
`hz-mobilebar` / `hz-mobilebar-btn` (the bottom bar; open = `aria-expanded`),
`#favorites-sheet` and `#app-drawer` with `hz-sheet-handle` / `hz-sheet-title`,
`hz-drawer-group` / `hz-drawer-group-head` / `hz-drawer-heading`, the launcher
tiles' `hz-tile` / `hz-tile-icon` / `hz-tile-label` (current app =
`[data-active]`), and the floating buttons' `hz-fab` / `hz-fab-label`.

## Same CSS framework, different Solid.js code — not needed

If the new theme is staying on Tailwind and Solid.js, and only the branding
differs, you may not need a second `packages/theme-*` package at all —
consider whether overriding `src/styles/theme.css`'s color values and
`fonts.css` in a fork of solidified itself is simpler than a fully separate
package. The scaffold in this doc is for a genuinely independent
theme (different CSS framework, or maintained separately from solidified).
