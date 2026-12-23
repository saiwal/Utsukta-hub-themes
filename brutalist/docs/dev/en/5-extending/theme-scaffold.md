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
  Solidified's `Layout.tsx` keeps only the shell; its nav surfaces live in
  `src/shared/views/layout/` — `DesktopMenu.tsx` (rail, action-items
  overlay, channel switcher) and `MobileMenu.tsx` ("more" drawer + bottom
  tab bar), both fed the one `useLayoutChrome()` result as a prop.
- **Not mounted at all in the starter `Layout.tsx`**: `HelpOverlay`,
  `ToastContainer`, `ConnectionRequestModalHost`, `FeedModalHost`,
  `RemoteAuthBanner`, the mobile "more" overflow drawer, the desktop
  action-items overlay, the channel switcher. Add them back (copying from
  solidified's `Layout.tsx`/`shared/views/`, menus in `shared/views/layout/`) once you need those features —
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
- The right-panel toggle is shared (`shared/views/layout/PanelToggle.tsx`:
  behaviour, a11y, badge). Its look is a separate file, `panel-toggle-look.tsx`
  (`button`/`inner`/`content`), so a theme shadows that file alone.
  A Layout renders `<PanelToggle chrome={chrome} />` in a `relative` content
  row and passes `useLayoutChrome({ collapsiblePanel: true })`. The aside
  then slides on `panelShown()` (`transition-[translate,margin]`, plus
  `xl:-mr-[272px]` when hidden), and a collapsed docked panel is `inert`,
  which CSS can match. A look keeps one shape in both states and moves with
  the panel: whatever distance its `right-*` travels to reach `right-0`, the
  aside's margin/translate must match (272px here, 267px in stardate).
- An overlay `index.css` `@import`s `../../../src/index.css` as its first
  statement and adds rules after it.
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

`stardate` is the reference. It overrides `Layout.tsx` (an elbow
frame around solidified's `DesktopMenu`) and `index.css`, which carries the
theme's whole palette and its font (bundled from `themes/stardate/src/fonts`).
Nothing about it lives in solidified's `src/`, `public/` or spa-core: keep an
overlay's look inside its own folder.

`brutalist` is mostly CSS: `index.css` (fonts, zeroed `--radius-*` tokens,
rules keyed off solidified's `hz-*` hook classes) and `ui/WidgetShell.tsx`,
plus a `Layout.tsx` copy whose only change is a top bar in place of the left
rail. That bar, `src/shared/views/layout/TopBar.tsx`, lives in solidified's
tree (which never imports it) so brutalist and terminal share one copy; each
restyles it through its `hz-topbar-*` hook classes. A file that exists only in
an overlay (like terminal's `scheme-lock.ts`) is imported relatively: srcShadow
only swaps files that exist in `src/`, so an `@/` path to it doesn't resolve. Router 2 marks every `<a>` whose href matches
the current page with `aria-current`/`data-active`, so two links to one URL
both highlight. It keeps the user's colour scheme by drawing every
border and shadow in `--color-txt`. Two traps it hit: a rule that must beat a
Tailwind `!` utility has to sit in `@layer utilities` (a layered `!important`
beats an unlayered one), and a first deploy also needs the slug added to the
hub's `allowed_themes` (enable it on `/admin/themes`), else Hubzilla silently
falls back to the site theme.

`terminal` (`npm run build:terminal`) is brutalist's recipe with a palette lock:
`scheme-lock.ts` allows only `matrix`, `phosphor-amber`, `phosphor-white` and
`phosphor-blue` (the last three are ordinary presets in `theme.css`, so solidified and the TUI
get them too) and pins anything else to matrix; a shadowed `ThemeToggle.tsx`
offers the four in a menu and saves the pick, so Settings hides its scheme field.
`ui/WidgetShell.tsx` is the default `legend` look with square corners.
It has no key-hint line of its own (the `?` sheet lists them). The keys are the
app-wide keymap (`packages/spa-core/src/keymap.json`, bound in every theme by
`shared/views/layout/KeyShortcuts.tsx`, each view's `useShortcuts` and the `data-key` controls, with
the user's own keys from Settings → Keyboard laid over it by `bindings()`). j/k/enter, g g/G, c (new post), n (the page's main
action), s (find on page), [ ] (page tabs), ? (the shortcuts list) and the
g …/u … sequences work in every module. 1–9 open the nth visible link of `nav[data-tour="nav.primary"]` (the
top bar's tabs here, the rail's links in solidified).

`gazette` (`npm run build:gazette`) is brutalist's recipe in newsprint: it keeps
the user's colour scheme, bundles Playfair Display, Source Serif 4 and Libre
Franklin, and its `Layout.tsx` adds `Masthead.tsx` (a dateline and the site
name as the paper's title, shrinking to one line once you scroll; smaller and
alone below `lg`) above the shared `TopBar`, which its CSS turns into a
centred, text-only section nav.
`ui/WidgetShell.tsx` is an open column item: a small-caps kicker over a heavy
ink rule. The first post of a card stream is the lead story, done entirely in
CSS on the `hz-feed` (FeedView), `hz-post-title` and `hz-post-body` (PostCard)
hooks: a big headline and, when it has a title, a drop cap and (body shown in
full) two columns. Selected segmented tabs are underlined, not filled.
The composer is restyled through `hz-composer*` plus `hz-composer-title` (every
composer's title input) and `hz-composer-summary` (`SummaryField`).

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
   `hz-event-when`), heatmap cells (`hz-heat-cell[data-level]`), empty states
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
