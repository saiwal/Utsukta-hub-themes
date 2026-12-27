# Installation auf einem Server

Diese Seite installiert Hubzilla direkt auf einem Linux-Server (einem VPS oder deinem eigenen Rechner) und fügt diese Oberfläche hinzu. Du betreibst schon einen Hub? Dann spring zu Schritt 6, *Die Utsukta-Themes hinzufügen*.

Hubzillas eigene `install/INSTALL.txt` (im Code, den du gleich klonst) ist die vollständige Referenz; diese Seite folgt ihr mit Befehlen für Debian/Ubuntu.

<!-- what_you_need -->
## Was du brauchst

- **Eine Domain oder Subdomain**, die auf den Server zeigt. Hubzilla muss in ihrem Wurzelverzeichnis liegen (`https://hub.example.org`, nicht `https://example.org/hub`), und die Adresse lässt sich später nicht ändern.
- **Ein TLS-Zertifikat** dafür (Let's Encrypt reicht). Der Betrieb über `http://` macht die Föderation kaputt.
- **Einen Webserver**: Apache mit `mod_rewrite` und `AllowOverride All`, oder nginx.
- **PHP 8.4 oder neuer**, einschließlich der Kommandozeile, mit den Erweiterungen curl, gd, mysqli (oder pgsql), mbstring, xml, zip, intl, gmp und sodium; `exec()` und `proc_open()` müssen erlaubt sein.
- **Eine Datenbank**: MySQL ≥ 8.0.22, MariaDB ≥ 10.6 oder PostgreSQL ≥ 12.
- **Ausgehende E-Mails**, die PHPs `mail()` nutzen kann (ein lokaler MTA oder ein SMTP-Relay wie msmtp). Ohne sie kannst du das Admin-Konto nicht registrieren.
- **cron** und **git**.
- Optional: [Bun](https://bun.sh), für den [Live-Dienst](live-sidecar).

<!-- 1_install_the_packages -->
## 1. Die Pakete installieren

```sh
sudo apt install nginx mariadb-server git \
  php8.4-fpm php8.4-cli php8.4-curl php8.4-gd php8.4-mysql php8.4-mbstring \
  php8.4-xml php8.4-zip php8.4-intl php8.4-gmp
```

(sodium ist in PHP 8.4 eingebaut. Liefert deine Distribution ein älteres PHP, füge zuerst ein Repository mit 8.4 hinzu, etwa `packages.sury.org` unter Debian.)

<!-- 2_create_the_database -->
## 2. Die Datenbank anlegen

```sh
sudo mariadb
```
```sql
CREATE DATABASE hubzilla CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hubzilla'@'localhost' IDENTIFIED BY '<ein langes, zufälliges Passwort>';
GRANT ALL ON hubzilla.* TO 'hubzilla'@'localhost';
```

<!-- 3_get_hubzilla_and_its_addons -->
## 3. Hubzilla und seine Addons holen

```sh
sudo git clone https://framagit.org/hubzilla/core.git /var/www/hubzilla
cd /var/www/hubzilla
sudo mkdir -p "store/[data]/smarty3"
sudo chown -R www-data:www-data /var/www/hubzilla
sudo -u www-data util/add_addon_repo https://framagit.org/hubzilla/addons.git addons-official
```

Führe alle späteren Befehle in `/var/www/hubzilla` als `www-data` aus (`sudo -u www-data …`), damit die Dateien einen einheitlichen Eigentümer behalten.

<!-- 4_configure_the_web_server -->
## 4. Den Webserver einrichten

Die Seite liefert `/var/www/hubzilla` als Document Root aus. Für **nginx** geh von Hubzillas `install/sample-nginx.conf` aus: Kopiere sie nach `/etc/nginx/sites-available/hubzilla`, setze `server_name`, die Zertifikatspfade und den PHP-FPM-Socket (`unix:/run/php/php8.4-fpm.sock`), und aktiviere sie dann:

```sh
sudo ln -s /etc/nginx/sites-available/hubzilla /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

Für **Apache** richte einen `<VirtualHost *:443>` mit `AllowOverride All` auf den Ordner (Hubzilla bringt seine `.htaccess` mit) und aktiviere die Module: `sudo a2enmod rewrite ssl`.

Erhöhe PHPs Upload-Grenzen, wenn du größere Uploads als die voreingestellten 2 MB willst: `upload_max_filesize` und `post_max_size` in `/etc/php/8.4/fpm/php.ini`, und `client_max_body_size` in nginx. Siehe [Upload-Grenzen](site).

<!-- 5_run_the_setup -->
## 5. Die Einrichtung durchlaufen

Öffne `https://<deine Domain>`. Hubzilla prüft die Voraussetzungen und fragt dann nach:

- **Datenbank**: Server `127.0.0.1` (nicht `localhost`), dazu Benutzer, Passwort und Name aus Schritt 2.
- **Adresse der Seite**: deine `https://`-Adresse.
- **E-Mail des Administrators**: die Adresse, mit der du dich registrieren wirst. Das erste damit registrierte Konto wird Admin.

Registriere danach dein Konto mit dieser Adresse und bestätige es über die E-Mail, die du erhältst.

Nun der Schritt, ohne den Hubzilla nicht laufen kann: die Hintergrundjobs. Ergänze in der Crontab von `www-data` (`sudo crontab -u www-data -e`):

```
*/10 * * * * cd /var/www/hubzilla; /usr/bin/php Zotlabs/Daemon/Master.php Cron > /dev/null 2>&1
```

<!-- 6_add_the_utsukta_themes -->
## 6. Die Utsukta-Themes hinzufügen

Diese Oberfläche wird als Theme `solidified` im Repository der Utsukta-Themes ausgeliefert. Im Ordner des Hubs:

```sh
cd /var/www/hubzilla
sudo -u www-data util/add_theme_repo https://github.com/saiwal/Utsukta-hub-themes.git utsukta-themes
```

Das klont das Repository nach `extend/theme/utsukta-themes/` und verlinkt jedes Theme nach `view/theme/`. Das Theme bringt seine PHP-Abhängigkeiten selbst mit; du musst also nichts bauen und kein `composer install` ausführen.

<!-- 7_switch_to_this_interface -->
## 7. Auf diese Oberfläche umstellen

Erlaube unter **Admin → [Themes](themes)** das Theme `solidified` und wähle es dann unter **Admin → [Seite](site)** als **Default theme**. Nutzer können in ihren Einstellungen weiterhin ein anderes erlaubtes Theme wählen. Die Varianten (`stardate`, `brutalist`, `terminal`, `gazette`) lassen sich daneben erlauben; alle teilen sich eine API.

Richte optional den [Live-Dienst](live-sidecar) ein, für sofortigen Chat, sofortige Nachrichten und gemeinsames Bearbeiten.

<!-- updating -->
## Aktualisieren

```sh
cd /var/www/hubzilla
sudo -u www-data util/udall
```

`udall` aktualisiert Hubzilla, alle Addon- und alle Theme-Repositories und führt die Datenbank-Updates aus. Nur die Themes aktualisierst du mit `sudo -u www-data util/update_theme_repo utsukta-themes`.

Nach einem Update, das Server-Hooks hinzufügt, schalte das Theme unter **Admin → [Themes](themes)** einmal aus und wieder an. Wenn du den Live-Dienst betreibst, starte auch ihn neu (`sudo systemctl restart hubzilla-live`).

<!-- if_something_goes_wrong -->
## Wenn etwas schiefgeht

- **„System is currently unavailable“**: Die Datenbank ist nicht erreichbar. Prüfe die Zugangsdaten in `.htconfig.php`, und verwende `127.0.0.1` statt `localhost`.
- **Keine Bestätigungs-E-Mail**: Teste PHPs Mailversand auf der Kommandozeile (`php -r 'var_dump(mail("you@example.org","test","test"));'`) und sieh ins Protokoll des Mailservers.
- **Eine leere Seite oder ein Fehler 500**: Den Grund nennen das Fehlerprotokoll des Webservers und das Protokoll von PHP-FPM; [Protokolle](logs) zeigt Hubzillas eigenes Protokoll, sobald der Hub läuft.
- **Beiträge föderieren nicht, nichts kommt an**: Prüfe, ob der Cron-Job läuft (Admin → [Warteschlangen-Worker](queueworker) und [Warteschlange](queue) zeigen den Rückstand).
