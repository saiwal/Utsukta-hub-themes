# Live sidecar

The *live sidecar* is an optional helper program that runs beside the hub. With it, chat, direct messages and notifications arrive instantly, and people can edit wiki pages, notes, kanban boards and drawings together. Without it the hub works exactly as before, by polling. You can add it, stop it or remove it at any time.

It is a small [Bun](https://bun.sh) program that ships with the theme at `<theme folder>/spa-live/server.js`. It never reads the database and holds no content: the hub decides who may join what, and the sidecar only passes on "something changed" signals.

```
browser ──wss://<hub>/live──► web server ──► sidecar (127.0.0.1:7789)
                                                │  ▲
               hub PHP ── publish (signed) ─────┘  │
               hub PHP ◄── heartbeat every 30s ────┘
```

Three pieces have to line up:

1. **The sidecar process** runs and knows the hub's secret.
2. **The web server** passes `/live` through to it as a WebSocket.
3. **Admin → Live → Use the live sidecar** is switched on.

The status card in **Admin → Live** shows it **running** within 30 seconds of the sidecar starting, even before the switch is on, so you can check the first step on its own.

## Docker

### The hubzilla-docker image

The image comes with the sidecar built in (amd64 and arm64; Bun has no arm/v7 build, so there the hub runs without it). The container starts it, restarts it if it dies, creates the secret on first start, and its Apache already passes `/live` on. Two things are left to you:

1. Your **front reverse proxy** must forward WebSocket upgrades on `/live`.
   - nginx: `proxy_http_version 1.1;` plus `proxy_set_header Upgrade $http_upgrade;` and `proxy_set_header Connection "upgrade";` (see the bare-metal nginx rule below).
   - nginx-proxy / Traefik / Caddy: on by default.
   - Nginx Proxy Manager: switch on **Websockets support** for the host.
2. Switch it on in **Admin → Live**.

If it doesn't show as running:

```sh
docker compose logs app | grep hz-live                      # what the launcher found
docker exec hubzilla_app curl -s http://127.0.0.1:7789/health  # should answer {"v":1,…}
```

"No theme ships spa-live/server.js yet" means the installed theme is older than the sidecar; update the theme and the container picks it up within 5 minutes, no restart needed.

### Another Docker setup

If your hub runs in an image without the sidecar, run it as its own container from the official Bun image, with the theme folder mounted read-only:

```yaml
services:
  live:
    image: oven/bun:1
    restart: unless-stopped
    command: ["bun", "/theme/spa-live/server.js"]
    volumes:
      # the hub's theme folder, e.g. …/extend/theme/utsukta-themes/solidified
      - ./hubzilla/extend/theme/utsukta-themes/solidified:/theme:ro
    environment:
      LIVE_SECRET: "<the secret from Admin → Live>"
      HUB_URL: "http://app"   # the hub's container, as the sidecar reaches it
      LIVE_HOST: "0.0.0.0"    # listen on the container network, not just loopback
      LIVE_PORT: "7789"
    # no `ports:` — only the hub and the proxy should reach it
```

Then:

- In **Admin → Live**, set **Internal sidecar URL** to `http://live:7789` (where the hub's PHP reaches it), and save.
- Point the web server's `/live` at `live:7789` instead of `127.0.0.1:7789` in the rules below.
- If the hub only answers on HTTPS or redirects plain HTTP, use its public `https://` address as `HUB_URL`.

## Bare metal

### 1. Install Bun

```sh
curl -fsSL https://bun.sh/install | sudo BUN_INSTALL=/usr/local bash
bun --version
```

This puts `bun` at `/usr/local/bin/bun`, where the service below expects it. Any Bun 1.x works.

### 2. Run it as a service

**Admin → Live → Running the sidecar** shows a systemd unit already filled in with this hub's paths, URL and secret. Save it as `/etc/systemd/system/hubzilla-live.service`. It looks like this:

```ini
[Unit]
Description=Hubzilla live sidecar (spa-live)
After=network.target

[Service]
ExecStart=/usr/local/bin/bun /var/www/hubzilla/extend/theme/utsukta-themes/solidified/spa-live/server.js
Environment=LIVE_SECRET=…
Environment=HUB_URL=https://hub.example.org
Environment=LIVE_PORT=7789
User=www-data
Restart=always

[Install]
WantedBy=multi-user.target
```

The unit contains the hub's secret, so make it readable by root only (`chmod 600`), or move the `Environment=` lines into a root-only file and use `EnvironmentFile=/etc/hubzilla-live.env` instead. Then:

```sh
sudo systemctl daemon-reload
sudo systemctl enable --now hubzilla-live
journalctl -u hubzilla-live -f        # "spa-live v1 listening on 127.0.0.1:7789"
curl -s http://127.0.0.1:7789/health  # {"v":1,…}
```

`User=` should be the user your web server runs PHP as (`www-data` on Debian/Ubuntu, `nginx` or `apache` elsewhere); it only needs to read the theme folder.

### 3. Pass `/live` through the web server

Add the rule from **Admin → Live** to the hub's HTTPS site, then reload the web server.

**nginx**, inside the hub's `server { … }` block:

```nginx
location = /live {
    proxy_pass http://127.0.0.1:7789;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_read_timeout 1h;
}
```

**Apache**, inside the hub's `<VirtualHost *:443>`:

```apache
ProxyPass /live ws://127.0.0.1:7789/live
```

Apache needs its proxy modules: `sudo a2enmod proxy proxy_wstunnel && sudo systemctl reload apache2`.

If another proxy (a CDN, a load balancer) sits in front, it must forward WebSockets too.

### 4. Switch it on

**Admin → Live**: wait for **running**, then turn on **Use the live sidecar** and save.

## Settings

| Setting | What it does |
|---|---|
| **Use the live sidecar** | Clients use it only while this is on *and* the sidecar checked in within the last 90 seconds; otherwise they poll. |
| **Live features** | Which parts use it: chat, direct messages, notifications, co-editing… |
| **Public WebSocket URL** | Where browsers and apps connect. Empty = `wss://<hub>/live`, which the rules above serve. Change it only if you serve the sidecar from another host or path. |
| **Internal sidecar URL** | Where the hub's PHP sends events. Empty = `http://127.0.0.1:7789`. Must match where the sidecar listens. |
| **New secret** | Replaces the shared secret. The running sidecar is refused from then on: update `LIVE_SECRET` and restart it (`systemctl restart hubzilla-live`; on hubzilla-docker, restart the container). |

The sidecar itself reads these environment variables:

| Variable | Default | Meaning |
|---|---|---|
| `LIVE_SECRET` | — (required) | The hub's secret, as shown in Admin → Live. |
| `HUB_URL` | — | The hub's address as the sidecar reaches it, for its heartbeat and for loading documents to co-edit. Without it the hub never sees it running. |
| `LIVE_HOST` | `127.0.0.1` | Address to listen on. Keep loopback unless the sidecar runs on another machine or container. |
| `LIVE_PORT` | `7789` | Port to listen on. |

Only `/live` should be reachable from the internet. If the sidecar listens beyond loopback, keep its port firewalled: its other endpoints check a signature, but there is no reason to expose them.

## Troubleshooting

- **Admin → Live never shows running.** The heartbeat isn't reaching the hub. Check the sidecar's log, that `HUB_URL` is right and reachable from the sidecar, and that `LIVE_SECRET` matches the secret shown in Admin → Live (after **New secret** it no longer does).
- **Running, but nothing is instant.** Browsers can't open the WebSocket. In the browser's developer tools, a request to `/live` should answer `101 Switching Protocols`. A `502` means the web server can't reach the sidecar (wrong port or host); a `404` or an HTML page means the `/live` rule is missing or placed after the hub's catch-all; a connection that closes right away usually means a proxy in front drops the upgrade.
- **Instant for some events only.** Check **Live features**, and that **Internal sidecar URL** points where the sidecar listens: events from the hub go there.
- **Content Security Policy.** With the hub's CSP turned on, `connect-src` must allow the WebSocket URL (`wss://<hub>`).
- **Updating.** A theme update brings a new `server.js`; restart the sidecar to run it (`systemctl restart hubzilla-live`; on hubzilla-docker, restart the container).
- **Turning it off.** Switch **Use the live sidecar** off and save; clients go back to polling. Then stop the service if you like.
