# Installing with Docker

The quickest way to run a hub with this interface is the [hubzilla-docker](https://github.com/saiwal/hubzilla-docker) image. It comes with Hubzilla, the official addons, the Utsukta themes (`solidified` and its variants), mail sending, the background jobs and the [live sidecar](live-sidecar), and it updates all of them each time the container restarts.

Prebuilt images exist for amd64, arm64 and arm/v7 (arm/v7 runs without the live sidecar).

## What you need

- A server with Docker and Docker Compose.
- A domain or subdomain for the hub, pointing at the server. Hubzilla must live at the root of its domain (`https://hub.example.org`, not `https://example.org/hub`), and the address can't be changed later.
- A reverse proxy in front that serves HTTPS (nginx-proxy, Traefik, Caddy, Nginx Proxy Manager…). The container itself speaks plain HTTP on port 80.
- An SMTP account for outgoing mail. Without working mail you can't register the admin account.

## 1. Get the files

```sh
git clone https://github.com/saiwal/hubzilla-docker.git
cd hubzilla-docker
cp .env.example .env
cp docker-compose.yml.example docker-compose.yml
```

## 2. Fill in `.env`

| Setting | What to put |
|---|---|
| `SSMTP_*`, `REVALIASES_*` | Your mail server, user and password. Use an app password for providers with two-factor login. |
| `ROOT_PASSWORD`, `DB_USER`, `DB_PASS`, `DB_NAME` | Database passwords and names: pick your own, long and random. |
| `HUBZILLA_VERSION` | `master` (default) follows the stable branch; a release tag pins that version (see the tags at framagit.org/hubzilla/core). |
| `THEME_REPOS` | Leave as is: it brings in the Utsukta themes, `solidified` included. |

## 3. Connect your reverse proxy

`docker-compose.yml` puts the hub on an external Docker network called `nginx_default`, where your reverse proxy is expected to live. Either use that network name for your proxy, or change it in the file to your proxy's network.

Point the proxy at the `app` container (`hubzilla_app`), port 80, for your hub's domain, with HTTPS. The proxy must also forward **WebSockets** on `/live` for the live sidecar; see [Live sidecar](live-sidecar).

## 4. Start it

```sh
docker compose up -d
docker compose logs -f app
```

The first start clones Hubzilla, the addons and the themes into a Docker volume, which takes a few minutes. It's ready when the log shows Apache starting.

## 5. Run the setup

Open `https://<your domain>` (with `https://`: an `http://` address set here breaks federation). Hubzilla's setup asks for:

- **Database**: server `db`, and the user, password and name from your `.env`. Type MySQL.
- **Site URL**: your `https://` address.
- **Administrator email**: the address you'll register with. The first account registered with this address becomes the admin.

Then register your account with that email address and confirm it from the mail you receive.

## 6. Switch to this interface

In **Admin → Themes**, allow `solidified`, then in **Admin → [Site](site)** choose it as the **Default theme**. Users can still pick another allowed theme in their settings. Its variants (`stardate`, `brutalist`, `terminal`, `gazette`) can be allowed alongside it; they all share one API.

## Updating

```sh
docker compose restart
```

Each restart pulls the latest Hubzilla, addons and themes (unless pinned) and runs the database updates. After an update that adds server hooks, turn the theme off and on again once in **Admin → [Themes](themes)**.

## Where things are

- Hub files: the `hubzilla_data` volume, mounted at `/var/www/html`. Don't replace it with a bind mount: the first-start clone needs an empty volume.
- Database: `./db_data` next to `docker-compose.yml`.
- Hubzilla's `.htconfig.php`: `docker exec -it hubzilla_app bash`, then edit `/var/www/html/.htconfig.php`.
- Command-line tools run as the web user: `docker exec -u www-data -w /var/www/html hubzilla_app util/config …`
- Upload size: 20 MB, set in the image's `custom-php.ini`; see also [Upload limits](site).

The [hubzilla-docker README](https://github.com/saiwal/hubzilla-docker#readme) covers pinning versions, custom repositories and keeping the database small.
