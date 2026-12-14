# Installing on a server

This page installs Hubzilla directly on a Linux server (a VPS or your own machine) and adds this interface to it. Already running a hub? Skip to step 6, *Add the Utsukta themes*.

Hubzilla's own `install/INSTALL.txt` (in the code you'll clone) is the full reference; this page follows it with Debian/Ubuntu commands.

## What you need

- **A domain or subdomain** pointing at the server. Hubzilla must live at the root of it (`https://hub.example.org`, not `https://example.org/hub`), and the address can't be changed later.
- **A TLS certificate** for it (Let's Encrypt is fine). Running on `http://` breaks federation.
- **A web server**: Apache with `mod_rewrite` and `AllowOverride All`, or nginx.
- **PHP 8.4 or later**, including the command line, with the extensions curl, gd, mysqli (or pgsql), mbstring, xml, zip, intl, gmp and sodium; `exec()` and `proc_open()` must be allowed.
- **A database**: MySQL ≥ 8.0.22, MariaDB ≥ 10.6 or PostgreSQL ≥ 12.
- **Outgoing mail** that PHP's `mail()` can use (a local MTA or an SMTP relay such as msmtp). Without it you can't register the admin account.
- **cron**, and **git**.
- Optional: [Bun](https://bun.sh), for the [live sidecar](live-sidecar).

## 1. Install the packages

```sh
sudo apt install nginx mariadb-server git \
  php8.4-fpm php8.4-cli php8.4-curl php8.4-gd php8.4-mysql php8.4-mbstring \
  php8.4-xml php8.4-zip php8.4-intl php8.4-gmp
```

(sodium is built into PHP 8.4. If your distribution ships an older PHP, add a repository with 8.4 first, such as `packages.sury.org` on Debian.)

## 2. Create the database

```sh
sudo mariadb
```
```sql
CREATE DATABASE hubzilla CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hubzilla'@'localhost' IDENTIFIED BY '<a long random password>';
GRANT ALL ON hubzilla.* TO 'hubzilla'@'localhost';
```

## 3. Get Hubzilla and its addons

```sh
sudo git clone https://framagit.org/hubzilla/core.git /var/www/hubzilla
cd /var/www/hubzilla
sudo mkdir -p "store/[data]/smarty3"
sudo chown -R www-data:www-data /var/www/hubzilla
sudo -u www-data util/add_addon_repo https://framagit.org/hubzilla/addons.git addons-official
```

Run every later command in `/var/www/hubzilla` as `www-data` (`sudo -u www-data …`), so the files keep one owner.

## 4. Configure the web server

The site serves `/var/www/hubzilla` as its document root. For **nginx**, start from Hubzilla's `install/sample-nginx.conf`: copy it to `/etc/nginx/sites-available/hubzilla`, set `server_name`, the certificate paths and the PHP-FPM socket (`unix:/run/php/php8.4-fpm.sock`), then enable it:

```sh
sudo ln -s /etc/nginx/sites-available/hubzilla /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

For **Apache**, point a `<VirtualHost *:443>` at the folder with `AllowOverride All` (Hubzilla ships its `.htaccess`) and enable the modules: `sudo a2enmod rewrite ssl`.

Raise PHP's upload limits if you want bigger uploads than the default 2 MB: `upload_max_filesize` and `post_max_size` in `/etc/php/8.4/fpm/php.ini`, and `client_max_body_size` in nginx. See [Upload limits](site).

## 5. Run the setup

Open `https://<your domain>`. Hubzilla checks the requirements, then asks for:

- **Database**: server `127.0.0.1` (not `localhost`), and the user, password and name from step 2.
- **Site URL**: your `https://` address.
- **Administrator email**: the address you'll register with. The first account registered with it becomes the admin.

Then register your account with that address and confirm it from the mail you receive.

Now the step Hubzilla can't run without, the background jobs. Add to `www-data`'s crontab (`sudo crontab -u www-data -e`):

```
*/10 * * * * cd /var/www/hubzilla; /usr/bin/php Zotlabs/Daemon/Master.php Cron > /dev/null 2>&1
```

## 6. Add the Utsukta themes

This interface ships as the `solidified` theme in the Utsukta themes repository. From the hub's folder:

```sh
cd /var/www/hubzilla
sudo -u www-data util/add_theme_repo https://github.com/saiwal/Utsukta-hub-themes.git utsukta-themes
```

This clones the repository into `extend/theme/utsukta-themes/` and links each theme into `view/theme/`. The theme carries its own PHP dependencies, so there is nothing to build or `composer install`.

## 7. Switch to this interface

In **Admin → [Themes](themes)**, allow `solidified`, then in **Admin → [Site](site)** choose it as the **Default theme**. Users can still pick another allowed theme in their settings. Its variants (`stardate`, `brutalist`, `terminal`, `gazette`) can be allowed alongside it; they all share one API.

Optionally, set up the [live sidecar](live-sidecar) for instant chat, messages and co-editing.

## Updating

```sh
cd /var/www/hubzilla
sudo -u www-data util/udall
```

`udall` pulls Hubzilla, every addon repository and every theme repository, and runs the database updates. To update only the themes: `sudo -u www-data util/update_theme_repo utsukta-themes`.

After an update that adds server hooks, turn the theme off and on again once in **Admin → [Themes](themes)**. If you run the live sidecar, restart it too (`sudo systemctl restart hubzilla-live`).

## If something goes wrong

- **"System is currently unavailable"**: the database can't be reached. Check the details in `.htconfig.php`, and use `127.0.0.1` rather than `localhost`.
- **No confirmation mail**: test PHP's mail from the command line (`php -r 'var_dump(mail("you@example.org","test","test"));'`) and check the mail server's log.
- **A blank page or a 500**: the web server's error log and PHP-FPM's log say why; [Logs](logs) shows Hubzilla's own log once the hub runs.
- **Posts don't federate, nothing arrives**: check that the cron job runs (Admin → [Queueworker](queueworker) and [Queue](queue) show the backlog).
