# Jellyfin

Spiel Musik und Videos von deinem eigenen [Jellyfin](https://jellyfin.org)-Medienserver direkt in deinem Hub ab – und teile mit deinen Verbindungen, was du gerade hörst oder schaust.

Jellyfin ist eine optionale Funktion. Schalte sie unter **Einstellungen → Integrationen** ein; danach erscheint ein Eintrag **Jellyfin** in deiner Navigation.

<!-- connecting_a_server -->
## Einen Server verbinden

Beim ersten Öffnen von Jellyfin gibst du die Adresse deines Servers sowie deinen Jellyfin-Benutzernamen und dein Passwort ein und klickst auf **Verbinden**.

- Dein Passwort wird einmal zum Anmelden benutzt und nie gespeichert. Die Anmeldung wird nur in diesem Browser gemerkt – melde dich auf jedem Gerät einmal an.
- Dein Browser spricht direkt mit deinem Jellyfin-Server; dein Hub sieht deine Medien nie. Das heißt, das Gerät, das du nutzt, muss den Server erreichen können. Ein nur zu Hause erreichbarer Server funktioniert, solange du zu Hause bist (oder in deinem VPN).
- **Server in deinem Heimnetz?** Browser schützen dein lokales Netz vor Websites, also kann eine Verbindung von deinem Hub zu einer Adresse im Heimnetz blockiert werden. Chrome fragt einmal: erlaube es. Firefox blockiert die Anmeldung stillschweigend („Server nicht erreichbar“); setze in `about:config` `network.lna.blocking` auf `false`, oder bitte die Person, die dein Netz betreut, Heimgeräte die öffentliche Adresse des Servers nutzen zu lassen.
- Nutze eine **https://**-Adresse. Dein Hub läuft über HTTPS, also blockieren Browser einen einfachen `http://`-Server (unter dem Adressfeld erscheint eine Warnung, wenn du einen eintippst).

<!-- remember_on_my_hub -->
### Auf meinem Hub merken

Hakst du beim Anmelden **Auf meinem Hub merken** an, können sich deine anderen Browser – und die Klone deines Kanals auf anderen Hubs – ohne dein Jellyfin-Passwort bei diesem Server anmelden. (Dein Jellyfin-Server braucht dafür Quick Connect, das standardmäßig an ist.)

Beim ersten Mal wählst du eine **Tresor-Passphrase**. Deine Anmeldungen werden damit in deinem Browser verschlüsselt, bevor sie deinen Hub erreichen, also können dein Hub – und sein Admin – sie nicht lesen. Jeder neue Browser fragt einmal nach der Passphrase; danach wird sie dort gemerkt.

- **Vergessen?** Sie lässt sich nicht wiederherstellen: **⋯ → Einstellungen → Tresor zurücksetzen** löscht die gespeicherten Anmeldungen, damit du eine neue Passphrase wählen kannst.
- **⋯ → Auf meinem Hub vergessen** entfernt den aktuellen Server; bereits angemeldete Browser bleiben angemeldet.
- **⋯ → Einstellungen → In diesem Browser sperren** lässt diesen Browser erneut nach der Passphrase fragen.

Eine Grenze gilt für jede Website: Dein Hub liefert die App selbst aus, du vertraust also darauf, dass sie nicht manipuliert wurde. Die Verschlüsselung hält das Gespeicherte unlesbar.

<!-- more_than_one_server -->
### Mehr als ein Server

Öffne das Menü **⋯** oben rechts, um zwischen Servern zu wechseln, oder wähle **Server hinzufügen**. Der Seitentitel zeigt den Namen des Servers, den du gerade durchstöberst. **Von … abmelden** im selben Menü meldet dich nur vom aktuellen Server ab.

<!-- music_and_video -->
## Musik und Video

Der Umschalter oben wählt zwischen **Musik** und **Video**.

- **Musik**: Start (zuletzt gespielt, zuletzt hinzugefügt, meistgespielt, Playlists), Alben, Künstler, Playlists und Favoriten.
- **Video**: Start (weiterschauen, als Nächstes, zuletzt hinzugefügt), ein Tab pro Videobibliothek und Favoriten.

Die Tabs für Alben, Künstler und Videobibliotheken haben über dem Raster eine **Sortier**-Steuerung (Name, Hinzufügedatum, Erscheinungsdatum, Bewertung und mehr); der Pfeil daneben kehrt die Reihenfolge um.

Mit der **Such**-Schaltfläche oben durchsuchst du deine ganze Bibliothek.

<!-- listening -->
## Hören

Klick einen Titel an, um ihn abzuspielen. Die **Player-Leiste** unten auf der Seite hat Wiedergabe/Pause, Weiter und Lautstärke; klick auf das Cover oder den Pfeil, um den **vollen Player** zu öffnen, mit:

- Zufall, Wiederholen (alle oder einen) und einer Suchleiste,
- **Warteschlange** – Titel zum Umsortieren ziehen, × zum Entfernen, Klick zum Springen,
- **Liedtext** – wenn ein Titel einen hat; synchronisierte Texte laufen mit dem Lied mit. **A−/A+** ändern die Textgröße,
- **Party** – gemeinsam hören (siehe unten).

Das Menü **⋯** jedes Titels hat **Als Nächstes abspielen**, **Zur Warteschlange**, **Zur Playlist hinzufügen** (oder eine neue anlegen), **Sofort-Mix** und **Abspielen auf…** einem anderen deiner Geräte. Das ♥ fügt ihn deinen Jellyfin-Favoriten hinzu.

Deine Warteschlange und Position werden gemerkt: Nach einem Neuladen drückst du Wiedergabe, um dort weiterzumachen, wo du warst.

**Tastatur**: `p` Wiedergabe/Pause, `,` und `.` 10 Sekunden springen, `<` und `>` vorheriger/nächster, `m` stumm, `-` und `=` Lautstärke, `F` Favorit.

Auf anderen Seiten erscheint außerdem ein kleiner Player in der rechten Seitenleiste, und der Sperrbildschirm deines Handys und die Kopfhörertasten steuern die Wiedergabe.

<!-- watching -->
## Schauen

Klick einen Film an, um seine Details und **Abspielen** (oder **Fortsetzen**) zu sehen; öffne eine Serie, um Staffel und Folge zu wählen. Unter dem Video:

- **Weiter** springt zur nächsten Folge,
- **Untertitel** und **Audio** wählen Spuren (als *eingebrannt* markierte Untertitel starten den Stream kurz neu). Die gewählte Sprache wird für das nächste Video gemerkt,
- **Qualität** begrenzt die Bitrate für langsame Verbindungen,
- **Nächste Folge automatisch abspielen** macht nach einem kurzen Countdown weiter,
- **Von vorn**, **Gemeinsam schauen**, die Schaltflächen **Kamera** (Bildschirmfoto) und **Schere** (Clip).

**Intro überspringen**, **Rückblick überspringen** und **Abspann überspringen** erscheinen über dem Bild, wenn dein Server diese Stellen markiert hat (das macht ein Plugin zur Intro-Erkennung).

**Tastatur**: dieselben Tasten wie bei Musik, dazu `c` Untertitel an/aus, `f` Vollbild und `S` Intro überspringen. Ändern kannst du sie unter Einstellungen → Tastatur.

Videos, die dein Browser nicht direkt abspielen kann, wandelt dein Server unterwegs um – der Hinweis am Ende der Zeile sagt, was gerade passiert.

<!-- screenshots_and_clips -->
### Bildschirmfotos und Clips

- **Bildschirmfoto** hält das aktuelle Bild fest, mit eventuell angezeigtem Untertitel. Lade es herunter oder **Teile** es in einem Beitrag.
- **Clip** öffnet eine Leiste: Lege Anfang und Ende mit den Abspielkopf-Schaltflächen fest oder tippe Zeiten wie `1:02:03.4`, sieh dir die Vorschau an und dann **Clip erstellen**. Clips sind bis zu eine Minute lang. Der erste Clip lädt die Videowerkzeuge herunter (etwa 30 MB, einmalig).

Geteilte Bildschirmfotos und Clips werden auf deinen Hub hochgeladen, damit alle sie ohne Zugang zu deinem Jellyfin sehen können.

<!-- now_playing -->
## Teilen, was du abspielst

**Teilen** (im Player, bei Alben, Playlists, Filmen und Folgen) öffnet einen neuen Beitrag mit dem Cover und einer Zeile wie „🎵 Höre gerade …“ – bearbeite ihn und wähle, wer ihn sieht, bevor du veröffentlichst. Ohne dich wird nie etwas veröffentlicht.

<!-- your_other_devices -->
## Deine anderen Geräte

Die Schaltfläche **Geräte** oben listet, was deine anderen Jellyfin-Apps (Handy, TV…) gerade abspielen. Von dort kannst du sie pausieren oder überspringen, mit **Hier abspielen** in diesem Browser weitermachen oder teilen, was läuft. Deine Jellyfin-Apps können auch diesen Browser steuern.

<!-- watch_and_listen_together -->
## Gemeinsam schauen und hören

Starte eine Party mit **Gemeinsam schauen** unter einem Video oder **Gemeinsam hören** im vollen Player. Alle in der Party sehen und hören dasselbe im selben Moment: Wiedergabe, Pause, Spulen und Überspringen wirken für alle.

- **Einladen** schickt den Verbindungen deiner Wahl eine private Nachricht mit einem Link **Party beitreten**.
- **Chat** zeigt diesen Nachrichten-Thread neben der Party.
- **Verlassen** beendet deine Teilnahme; die Party geht für die anderen weiter.

Alle in einer Party brauchen ein Konto auf demselben Jellyfin-Server und müssen ihn erreichen können (bei einem Heimserver: in deinem Netz oder VPN sein). Leute mit den offiziellen Jellyfin-Apps können derselben Party beitreten.

<!-- settings -->
## Einstellungen

**⋯ → Einstellungen**:

- **Auf meinem Profil zeigen, was ich höre** – standardmäßig aus. Wähle, wer auf deinen Kanal- und Profilseiten eine Karte „Hört gerade“ sieht: nur du, deine Verbindungen oder alle. Sie verschwindet etwa 20 Minuten, nachdem du aufgehört hast abzuspielen.
- **Daily recap reminder** – einmal am Tag, zur gewählten Zeit, bietet dir eine Benachrichtigung den heutigen Hör-Rückblick als Entwurf an.
- **Heutigen Rückblick teilen** / **Wochenrückblick teilen** – jetzt einen Rückblick-Beitrag erstellen.
