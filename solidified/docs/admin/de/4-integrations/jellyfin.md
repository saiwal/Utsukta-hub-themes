# Jellyfin

Der Jellyfin-Player der SPA ist eine Funktion pro Nutzer: Jeder schaltet ihn unter **Einstellungen → Integrationen** ein und meldet sich bei seinem eigenen Jellyfin-Server an. Es gibt keine hub-weite Einstellung, und außer dem Theme muss auf dem Hub nichts installiert werden.

<!-- how_it_reaches_the_media_server -->
## Wie er den Medienserver erreicht

Die Browser der Nutzer sprechen **direkt** mit Jellyfin. Der Hub leitet nie Anfragen an einen Jellyfin-Server weiter und holt nichts von dort – es gibt also keinen ausgehenden Verkehr vom Hub, keine Angriffsfläche für Server-Side Request Forgery, und Medien laufen nie durch PHP. Jellyfin-Tokens bleiben im Browser des Nutzers (localStorage).

Folgen, die man beim Support kennen sollte:

- Das Gerät des Nutzers muss seinen Jellyfin-Server erreichen können. Ein nur zu Hause erreichbarer Server funktioniert nur in diesem Netz oder über ein VPN.
- Der Server muss über **HTTPS** mit einem Zertifikat ausgeliefert werden, dem der Browser vertraut – der Hub läuft über HTTPS, und Browser blockieren `http://`-Anfragen von dort.
- Jellyfin sendet standardmäßig großzügige CORS-Header; für Stöbern und Wiedergabe ist keine Jellyfin-Konfiguration nötig.
- **Local Network Access.** Löst die Jellyfin-Adresse auf eine private IP auf (ein Heimserver oder *Split DNS*, das LAN-Clients die interne Adresse gibt), behandeln Browser den Zugriff vom öffentlichen Hub als Anfrage ins lokale Netz. Chrome fragt einmal, ob „Geräte in deinem lokalen Netzwerk“ erlaubt sind; das muss erlaubt werden. Firefox (`network.lna.*`, standardmäßig an) lässt einfache Bild-/Stream-Anfragen durch, **bricht aber CORS-Preflights ab** – Anmeldung und Geräteliste scheitern mit „CORS request did not succeed. Status code: (null)“, obwohl der Server selbst normal antwortet. Der Header `Access-Control-Allow-Private-Network` hilft bei Firefox nicht. Auswege: LAN-Clients ebenfalls die öffentliche Adresse geben (den Split-DNS-Eintrag für diesen Host entfernen), den Server über ein VPN mit öffentlich auflösendem Namen erreichen, oder der Nutzer setzt `network.lna.blocking` auf `false`.

<!-- content_security_policy -->
## Content Security Policy

Ist **content_security_policy** in der Seitenkonfiguration aktiviert, muss die Richtlinie, die der Hub sendet, die Jellyfin-Hosts der Nutzer für `connect-src`, `media-src` und `img-src` erlauben (und `wss:` für Live-Aktualisierungen). Hubzilla baut den Header über den Hook `content_security_policy`; mit dem Standard (CSP aus) ist nichts nötig.

<!-- what_the_hub_stores -->
## Was der Hub speichert

| Daten | Wo | Warum |
|---|---|---|
| Publikum für „Hört gerade“ im Profil | pconfig `spa` / `jf_np_audience` (`off`, `self`, `connections`, `public`) | Standardmäßig aus. Vom Nutzer in den Player-Einstellungen gesetzt. |
| Aktueller Titel für diese Karte | pconfig `spa` / `jf_np_state` (Titel, Künstler, Album, ein kleines Cover-Vorschaubild als Data-URL, Zeitstempel) | Vom Browser des Nutzers beim Abspielen gesendet; nach 20 Minuten als veraltet behandelt; gelöscht, wenn das Publikum auf aus gesetzt wird. |
| Geteilte Cover und Bildschirmfotos | die Fotoalben des Nutzers (Wall Photos) | Über `wall_attach` hochgeladen, wenn der Nutzer teilt. |
| Anmeldungen mit „Auf meinem Hub merken“ (optional) | pconfig `spa_vault` / `jellyfin` und `_vault` | **Ende-zu-Ende-verschlüsselt** im Browser des Nutzers mit einer Passphrase, die nur er kennt (PBKDF2 + AES-GCM), dann zusätzlich mit dem Schlüsselpaar des Kanals versiegelt. Admins und der Hub können es nicht lesen; eine vergessene Passphrase lässt sich nicht wiederherstellen. Wird wie anderes pconfig an Klone synchronisiert. |
| Geteilte Clips | die Cloud-Dateien des Nutzers | Über `wall_attach` hochgeladen, wenn der Nutzer einen Clip teilt (MP4, höchstens eine Minute). |

Der Endpunkt ist `GET/POST /spa/jellyfin-nowplaying` (Handler `JellyfinNowPlaying`). Lesezugriffe von Besuchern werden gegen das vom Besitzer gewählte Publikum geprüft; Schreibzugriffe brauchen die Sitzung und das CSRF-Token des Besitzers.

<!-- watch_listen_parties -->
## Schau- und Hörpartys

Partys nutzen Jellyfins eingebautes **SyncPlay**. Auf Jellyfin-Seite:

- Jeder Teilnehmer braucht ein Konto auf demselben Jellyfin-Server. Hubzilla legt keine Jellyfin-Konten an.
- Die SyncPlay-Berechtigung des Kontos muss das Anlegen von und Beitreten zu Gruppen erlauben (Jellyfins Standard für neue Nutzer).

Einladungen sind gewöhnliche private Nachrichten; der Party-Chat findet in diesem Nachrichten-Thread statt.

<!-- browser_assets -->
## Browser-Assets

Der Videoplayer lädt `hls.js` (Light-Build, ~115 KB gzip) nur, wenn ein Video umgewandelt werden muss, und das Schneiden lädt das mitgelieferte ffmpeg-WebAssembly des Themes (etwa 30 MB, einmal pro Browser aus `assets/ffmpeg/` des Themes geholt). Keines davon ist im Offline-Precache.

<!-- turning_it_off -->
## Ausschalten

Nutzer schalten es unter **Einstellungen → Integrationen** aus: Der Player, seine Live-Aktualisierungen und seine Meldungen an den Hub hören auf. Eine angezeigte Karte „Hört gerade“ verschwindet, sobald ihr gespeicherter Titel veraltet ist (etwa 20 Minuten); das Publikum auf aus zu setzen, entfernt sie sofort.
