# Installation mit Docker

Der schnellste Weg zu einem Hub mit dieser Oberfläche ist das Image [hubzilla-docker](https://github.com/saiwal/hubzilla-docker). Es bringt Hubzilla, die offiziellen Addons, die Utsukta-Themes (`solidified` und seine Varianten), den Mailversand, die Hintergrundjobs und den [Live-Dienst](live-sidecar) mit und aktualisiert alles bei jedem Neustart des Containers.

Fertige Images gibt es für amd64, arm64 und arm/v7 (arm/v7 läuft ohne den Live-Dienst).

<!-- what_you_need -->
## Was du brauchst

- Einen Server mit Docker und Docker Compose.
- Eine Domain oder Subdomain für den Hub, die auf den Server zeigt. Hubzilla muss im Wurzelverzeichnis seiner Domain liegen (`https://hub.example.org`, nicht `https://example.org/hub`), und die Adresse lässt sich später nicht ändern.
- Einen vorgeschalteten Reverse Proxy, der HTTPS ausliefert (nginx-proxy, Traefik, Caddy, Nginx Proxy Manager…). Der Container selbst spricht einfaches HTTP auf Port 80.
- Ein SMTP-Konto für ausgehende E-Mails. Ohne funktionierenden Mailversand kannst du das Admin-Konto nicht registrieren.

<!-- 1_get_the_files -->
## 1. Die Dateien holen

```sh
git clone https://github.com/saiwal/hubzilla-docker.git
cd hubzilla-docker
cp .env.example .env
cp docker-compose.yml.example docker-compose.yml
```

<!-- 2_fill_in_env -->
## 2. `.env` ausfüllen

| Einstellung | Was hineingehört |
|---|---|
| `SSMTP_*`, `REVALIASES_*` | Dein Mailserver, Benutzer und Passwort. Bei Anbietern mit Zwei-Faktor-Anmeldung nimm ein App-Passwort. |
| `ROOT_PASSWORD`, `DB_USER`, `DB_PASS`, `DB_NAME` | Passwörter und Namen für die Datenbank: denk dir eigene aus, lang und zufällig. |
| `HUBZILLA_VERSION` | `master` (Standard) folgt dem stabilen Zweig; ein Release-Tag legt genau diese Version fest (siehe die Tags auf framagit.org/hubzilla/core). |
| `THEME_REPOS` | Unverändert lassen: Damit kommen die Utsukta-Themes, `solidified` eingeschlossen. |

<!-- 3_connect_your_reverse_proxy -->
## 3. Den Reverse Proxy anbinden

`docker-compose.yml` hängt den Hub an ein externes Docker-Netzwerk namens `nginx_default`, in dem dein Reverse Proxy erwartet wird. Verwende entweder diesen Netzwerknamen für deinen Proxy, oder trag in der Datei das Netzwerk deines Proxys ein.

Leite die Domain deines Hubs im Proxy mit HTTPS an den Container `app` (`hubzilla_app`), Port 80, weiter. Für den Live-Dienst muss der Proxy außerdem **WebSockets** auf `/live` weiterleiten; siehe [Live-Dienst](live-sidecar).

<!-- 4_start_it -->
## 4. Starten

```sh
docker compose up -d
docker compose logs -f app
```

Der erste Start klont Hubzilla, die Addons und die Themes in ein Docker-Volume; das dauert ein paar Minuten. Der Hub ist bereit, wenn das Protokoll den Start von Apache zeigt.

<!-- 5_run_the_setup -->
## 5. Die Einrichtung durchlaufen

Öffne `https://<deine Domain>` (mit `https://`: Eine hier gesetzte `http://`-Adresse macht die Föderation kaputt). Hubzillas Einrichtung fragt nach:

- **Datenbank**: Server `db`, dazu Benutzer, Passwort und Name aus deiner `.env`. Typ MySQL.
- **Adresse der Seite**: deine `https://`-Adresse.
- **E-Mail des Administrators**: die Adresse, mit der du dich registrieren wirst. Das erste mit dieser Adresse registrierte Konto wird Admin.

Registriere danach dein Konto mit dieser E-Mail-Adresse und bestätige es über die E-Mail, die du erhältst.

<!-- 6_switch_to_this_interface -->
## 6. Auf diese Oberfläche umstellen

Erlaube unter **Admin → Themes** das Theme `solidified` und wähle es dann unter **Admin → [Seite](site)** als **Default theme**. Nutzer können in ihren Einstellungen weiterhin ein anderes erlaubtes Theme wählen. Die Varianten (`stardate`, `brutalist`, `terminal`, `gazette`) lassen sich daneben erlauben; alle teilen sich eine API.

<!-- updating -->
## Aktualisieren

```sh
docker compose restart
```

Jeder Neustart holt das neueste Hubzilla, die neuesten Addons und Themes (sofern keine Version festgelegt ist) und führt die Datenbank-Updates aus. Nach einem Update, das Server-Hooks hinzufügt, schalte das Theme unter **Admin → [Themes](themes)** einmal aus und wieder an.

<!-- where_things_are -->
## Wo was liegt

- Dateien des Hubs: im Volume `hubzilla_data`, eingehängt unter `/var/www/html`. Ersetze es nicht durch einen Bind-Mount: Das Klonen beim ersten Start braucht ein leeres Volume.
- Datenbank: `./db_data` neben `docker-compose.yml`.
- Hubzillas `.htconfig.php`: `docker exec -it hubzilla_app bash`, dann `/var/www/html/.htconfig.php` bearbeiten.
- Kommandozeilenwerkzeuge laufen als Web-Benutzer: `docker exec -u www-data -w /var/www/html hubzilla_app util/config …`
- Upload-Größe: 20 MB, festgelegt in der `custom-php.ini` des Images; siehe auch [Upload-Grenzen](site).

Die [README von hubzilla-docker](https://github.com/saiwal/hubzilla-docker#readme) (englisch) behandelt das Festlegen von Versionen, eigene Repositories und wie die Datenbank klein bleibt.
