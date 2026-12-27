# Utsukta Hub themes

A collection of custom themes developed for hubzilla:

## How to install

Run the following in hubzilla folder on your webserver:

```
./util/add_theme_repo https://github.com/saiwal/Utsukta-hub-themes.git utsukta-themes
```

or manually extract the release in `view/themes`

## Updating a hub installed before 27 December 2026

The history of this repository was cleaned up to make it much smaller, so
`git pull` and `util/udall` can't update an older copy ("Need to specify how to
reconcile divergent branches"). Run this once in the hubzilla folder, as the
user that owns the files (e.g. `sudo -u www-data`):

```
git -C extend/theme/utsukta-themes fetch --prune origin
git -C extend/theme/utsukta-themes reset --hard origin/main
```

This discards any changes you made to the theme files. Updates work as usual
afterwards.

## Classic Themes (Php based, compatible with redbasic) (No AI)
### 1. [AdminLTE4](./adminlte/README.md)

![adminlte-screenshot](./adminlte/img/screenshot.jpg)

### 2. [KeepItSimple](./keepitsimple/README.md)

![keepitsimple-screenshot](./keepitsimple/img/screenshot.png)

### 3. [LCARS](./lcars/README.md)

![lcars-screenshot](./lcars/img/screenshot.png)

### 4. [Spurgeon](./spurgeon/README.md)

![spurgeon-screenshot](./spurgeon/img/screenshot.png)

### 5. [Typerite](./typerite/README.md)

![typerite-screenshot](./typerite/screenshots/screenshot.png)

## Modern SPA(Single page application) themes (Yes AI)
These themes modify some functionality that hubzilla provides out of the box to a larg extent, particularly with webpage module. These themes replace server-side php based rendering of pages with a solidjs based client side single page application. It is recommended to use these with new channels since migrating from redbasic and other classic php themes could break webpages layout, render embedded php blocks unfunctional and other minor conflicts.

### 6. [Brutalist](./brutalist/README.md)

![brutalist-screenshot](./brutalist/screenshots/screenshot.png)

### 7. [Gazette](./gazette/README.md)

![gazette-screenshot](./gazette/screenshots/screenshot.png)

### 8. [Solidified](./solidified/README.md)

![solidified screenshot](./solidified/img/screenshot.png)

### 9. [Stardate](./stardate/README.md)

![stardate-screenshot](./stardate/screenshots/screenshot.png)

### 10. [Terminal](./terminal/README.md)

![terminal-screenshort](./terminal/screenshots/screenshot.png)

