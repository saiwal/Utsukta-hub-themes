# Themes

The Themes section lists every theme installed in the server's `view/theme` folder, and decides **which of them users may choose**.

![Themes section listing installed themes](themes/themes.png)

## The Theme List

Each theme is a card with its name, description and version, and badges:

| Badge | Meaning |
|-------|---------|
| **Default** | The site default theme |
| **Mobile** | A theme meant for small screens |
| **Experimental** | Not considered stable by its author |
| **Incompatible** | Doesn't work with this Hubzilla version — it can't be chosen |

The switch on the right controls whether users may pick the theme. Turn it off to hide a theme from users' choices without uninstalling it.

## Theme Settings

Themes that have site-wide options show a **Settings** button. It opens the theme's settings form inside its card; save it there.

## Setting the Default Theme

The default theme — for visitors and for users who haven't chosen one — is set in [Site](site) → **Default theme**.

## Installing New Themes

Put the theme's folder in `view/theme/` (or `extend/theme/`) on the server, then reload this page. For a theme repository use `util/add_theme_repo`; see [Installing on a server](bare-metal) for the Utsukta themes.

## After Upgrading This Interface

Some features hook into Hubzilla's server, and hooks are only registered when the theme is enabled. After an upgrade that adds one, **turn the theme off and on again once** here. Current hooks: web push notifications, chat notices between hubs (unread dots for rooms bookmarked on another hub), the shop's subscription expiry, and publishing users' chat addresses.

## User Theme Choice

Users pick their theme in **Settings → Display**, from the themes allowed here.
