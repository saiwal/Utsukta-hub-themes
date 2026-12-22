# Live-Dienst (Sidecar)

Der *Live-Dienst* (englisch *live sidecar*) ist ein optionales Hilfsprogramm, das neben dem Hub läuft. Mit ihm kommen Chat, Direktnachrichten und Benachrichtigungen sofort an, und mehrere Personen können Wiki-Seiten, Notizen, Kanban-Boards und Zeichnungen gemeinsam bearbeiten. Ohne ihn funktioniert der Hub genau wie bisher, durch regelmäßiges Nachfragen. Du kannst ihn jederzeit hinzufügen, anhalten oder entfernen.

Er ist ein kleines [Bun](https://bun.sh)-Programm, das mit dem Theme unter `<Theme-Ordner>/spa-live/server.js` ausgeliefert wird. Er liest nie die Datenbank und speichert keine Inhalte: Der Hub entscheidet, wer woran teilnehmen darf, und der Dienst gibt nur Signale der Art „etwas hat sich geändert“ weiter.

```
Browser ──wss://<hub>/live──► Webserver ──► Live-Dienst (127.0.0.1:7789)
                                                │  ▲
           Hub-PHP ── Ereignis (signiert) ──────┘  │
           Hub-PHP ◄── Lebenszeichen alle 30 s ────┘
```

Drei Teile müssen zusammenpassen:

1. **Der Prozess des Live-Dienstes** läuft und kennt das Geheimnis des Hubs.
2. **Der Webserver** reicht `/live` als WebSocket an ihn durch.
3. **Admin → Live → Live-Dienst verwenden** ist eingeschaltet.

Die Statuskarte unter **Admin → Live** zeigt ihn innerhalb von 30 Sekunden nach dem Start als **läuft**, auch wenn der Schalter noch aus ist. So kannst du den ersten Schritt für sich prüfen.

<!-- docker -->
## Docker

<!-- the_hubzilla-docker_image -->
### Das Image hubzilla-docker

Das Image hat den Live-Dienst eingebaut (amd64 und arm64; für arm/v7 gibt es kein Bun, dort läuft der Hub ohne ihn). Der Container startet ihn, startet ihn nach einem Absturz neu und erzeugt beim ersten Start das Geheimnis, und sein Apache reicht `/live` bereits durch. Zwei Dinge bleiben für dich:

1. Dein **vorgeschalteter Reverse Proxy** muss WebSocket-Upgrades auf `/live` weiterleiten.
   - nginx: `proxy_http_version 1.1;` sowie `proxy_set_header Upgrade $http_upgrade;` und `proxy_set_header Connection "upgrade";` (siehe die nginx-Regel für den Betrieb ohne Docker weiter unten).
   - nginx-proxy / Traefik / Caddy: von Haus aus aktiv.
   - Nginx Proxy Manager: Schalte für den Host **Websockets support** ein.
2. Schalte ihn unter **Admin → Live** ein.

Wenn er nicht als laufend angezeigt wird:

```sh
docker compose logs app | grep hz-live                      # was der Starter gefunden hat
docker exec hubzilla_app curl -s http://127.0.0.1:7789/health  # sollte {"v":1,…} antworten
```

„No theme ships spa-live/server.js yet“ bedeutet, dass das installierte Theme älter ist als der Live-Dienst. Aktualisiere das Theme; der Container findet ihn dann innerhalb von 5 Minuten, ohne Neustart.

<!-- another_docker_setup -->
### Ein anderes Docker-Setup

Läuft dein Hub in einem Image ohne den Live-Dienst, betreib ihn als eigenen Container aus dem offiziellen Bun-Image, mit dem Theme-Ordner schreibgeschützt eingehängt:

```yaml
services:
  live:
    image: oven/bun:1
    restart: unless-stopped
    command: ["bun", "/theme/spa-live/server.js"]
    volumes:
      # der Theme-Ordner des Hubs, z. B. …/extend/theme/utsukta-themes/solidified
      - ./hubzilla/extend/theme/utsukta-themes/solidified:/theme:ro
    environment:
      LIVE_SECRET: "<das Geheimnis aus Admin → Live>"
      HUB_URL: "http://app"   # der Container des Hubs, wie der Live-Dienst ihn erreicht
      LIVE_HOST: "0.0.0.0"    # im Container-Netzwerk lauschen, nicht nur auf Loopback
      LIVE_PORT: "7789"
    # kein `ports:` – nur der Hub und der Proxy sollen ihn erreichen
```

Danach:

- Setze unter **Admin → Live** die **Interne URL des Live-Dienstes** auf `http://live:7789` (dort erreicht ihn das PHP des Hubs) und speichere.
- Richte `/live` in den Webserver-Regeln weiter unten auf `live:7789` statt auf `127.0.0.1:7789`.
- Antwortet der Hub nur über HTTPS oder leitet er einfaches HTTP um, nimm seine öffentliche `https://`-Adresse als `HUB_URL`.

<!-- bare_metal -->
## Ohne Docker

<!-- 1_install_bun -->
### 1. Bun installieren

```sh
curl -fsSL https://bun.sh/install | sudo BUN_INSTALL=/usr/local bash
bun --version
```

Damit liegt `bun` unter `/usr/local/bin/bun`, wo der Dienst unten es erwartet. Jede Version Bun 1.x funktioniert.

<!-- 2_run_it_as_a_service -->
### 2. Als Systemdienst betreiben

**Admin → Live → Den Dienst betreiben** zeigt eine systemd-Unit, in der die Pfade, die URL und das Geheimnis dieses Hubs schon eingetragen sind. Speichere sie als `/etc/systemd/system/hubzilla-live.service`. Sie sieht so aus:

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

Die Unit enthält das Geheimnis des Hubs. Mach sie deshalb nur für root lesbar (`chmod 600`), oder verschiebe die `Environment=`-Zeilen in eine nur für root lesbare Datei und verwende stattdessen `EnvironmentFile=/etc/hubzilla-live.env`. Dann:

```sh
sudo systemctl daemon-reload
sudo systemctl enable --now hubzilla-live
journalctl -u hubzilla-live -f        # "spa-live v1 listening on 127.0.0.1:7789"
curl -s http://127.0.0.1:7789/health  # {"v":1,…}
```

`User=` sollte der Benutzer sein, unter dem dein Webserver PHP ausführt (`www-data` unter Debian/Ubuntu, anderswo `nginx` oder `apache`); er muss nur den Theme-Ordner lesen können.

<!-- 3_pass_live_through_the_web_server -->
### 3. `/live` durch den Webserver reichen

Füge die Regel aus **Admin → Live** zur HTTPS-Seite des Hubs hinzu und lade den Webserver neu.

**nginx**, im Block `server { … }` des Hubs:

```nginx
location = /live {
    proxy_pass http://127.0.0.1:7789;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_read_timeout 1h;
}
```

**Apache**, im `<VirtualHost *:443>` des Hubs:

```apache
ProxyPass /live ws://127.0.0.1:7789/live
```

Apache braucht dafür seine Proxy-Module: `sudo a2enmod proxy proxy_wstunnel && sudo systemctl reload apache2`.

Steht noch ein weiterer Proxy davor (ein CDN, ein Load Balancer), muss auch er WebSockets weiterleiten.

<!-- 4_switch_it_on -->
### 4. Einschalten

**Admin → Live**: Warte auf **läuft**, schalte dann **Live-Dienst verwenden** ein und speichere.

<!-- settings -->
## Einstellungen

| Einstellung | Wirkung |
|---|---|
| **Live-Dienst verwenden** | Clients nutzen den Live-Dienst nur, solange dies eingeschaltet ist *und* er sich in den letzten 90 Sekunden gemeldet hat; sonst fragen sie regelmäßig nach. |
| **Live-Funktionen** | Welche Teile ihn nutzen: Chat, Direktnachrichten, Benachrichtigungen, gemeinsames Bearbeiten… |
| **Öffentliche WebSocket-URL** | Wohin sich Browser und Apps verbinden. Leer = `wss://<hub>/live`, was die Regeln oben ausliefern. Ändere es nur, wenn du den Live-Dienst unter einem anderen Host oder Pfad anbietest. |
| **Interne URL des Live-Dienstes** | Wohin das PHP des Hubs Ereignisse schickt. Leer = `http://127.0.0.1:7789`. Muss dazu passen, wo der Live-Dienst lauscht. |
| **Neues Geheimnis** | Ersetzt das gemeinsame Geheimnis. Der laufende Live-Dienst wird ab dann abgewiesen: Aktualisiere `LIVE_SECRET` und starte ihn neu (`systemctl restart hubzilla-live`; bei hubzilla-docker den Container neu starten). |

Der Live-Dienst selbst liest diese Umgebungsvariablen:

| Variable | Standard | Bedeutung |
|---|---|---|
| `LIVE_SECRET` | — (erforderlich) | Das Geheimnis des Hubs, wie unter Admin → Live angezeigt. |
| `HUB_URL` | — | Die Adresse des Hubs, wie der Live-Dienst ihn erreicht, für sein Lebenszeichen und zum Laden gemeinsam bearbeiteter Dokumente. Ohne sie sieht der Hub ihn nie laufen. |
| `LIVE_HOST` | `127.0.0.1` | Adresse, auf der er lauscht. Bleib bei Loopback, außer der Live-Dienst läuft auf einem anderen Rechner oder in einem anderen Container. |
| `LIVE_PORT` | `7789` | Port, auf dem er lauscht. |

Nur `/live` sollte aus dem Internet erreichbar sein. Lauscht der Live-Dienst nicht nur auf Loopback, schütze seinen Port mit einer Firewall: Seine übrigen Endpunkte prüfen zwar eine Signatur, aber es gibt keinen Grund, sie offenzulegen.

<!-- troubleshooting -->
## Fehlersuche

- **Admin → Live zeigt nie „läuft“.** Das Lebenszeichen erreicht den Hub nicht. Prüfe das Protokoll des Live-Dienstes, ob `HUB_URL` stimmt und von ihm aus erreichbar ist, und ob `LIVE_SECRET` mit dem Geheimnis unter Admin → Live übereinstimmt (nach **Neues Geheimnis** tut es das nicht mehr).
- **Er läuft, aber nichts kommt sofort an.** Browser können den WebSocket nicht öffnen. In den Entwicklerwerkzeugen des Browsers sollte eine Anfrage an `/live` mit `101 Switching Protocols` beantwortet werden. Ein `502` bedeutet, dass der Webserver den Live-Dienst nicht erreicht (falscher Port oder Host); ein `404` oder eine HTML-Seite, dass die `/live`-Regel fehlt oder hinter der Auffangregel des Hubs steht; eine Verbindung, die sich sofort schließt, meist, dass ein vorgeschalteter Proxy das Upgrade verwirft.
- **Nur manche Ereignisse kommen sofort an.** Prüfe **Live-Funktionen**, und ob **Interne URL des Live-Dienstes** dorthin zeigt, wo der Live-Dienst lauscht: Dorthin gehen die Ereignisse des Hubs.
- **Content Security Policy.** Ist die CSP des Hubs eingeschaltet, muss `connect-src` die WebSocket-URL erlauben (`wss://<hub>`).
- **Aktualisieren.** Ein Theme-Update bringt eine neue `server.js` mit; starte den Live-Dienst neu, damit sie läuft (`systemctl restart hubzilla-live`; bei hubzilla-docker den Container neu starten).
- **Abschalten.** Schalte **Live-Dienst verwenden** aus und speichere; die Clients fragen wieder regelmäßig nach. Danach kannst du den Dienst anhalten, wenn du magst.
