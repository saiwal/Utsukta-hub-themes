# Seitenkonfiguration

Der Bereich Seite enthält die hub-weiten Einstellungen, in Karten gruppiert. Eine **Speichern**-Schaltfläche (unten rechts auf der Seite; am Handy in den Seitenaktionen der unteren Leiste) speichert alle. Änderungen wirken sofort.

Die Feldbezeichnungen dieses Bereichs sind in der Oberfläche englisch und stehen deshalb hier auch englisch.

![Formular der Seiteneinstellungen](../../en/2-configuration/site/site.png)

<!-- basic -->
## Grundlagen (Basic)

| Feld | Beschreibung |
|-------|-------------|
| **Site name** | Der Name deines Hubs, gezeigt im Kopf, im Browser-Tab und in Metadaten |
| **Site location** | Region oder Land – in der öffentlichen Serverliste gezeigt |
| **Banner / logo** | Inhalt auf der Anmeldeseite. Ungefiltertes HTML/CSS/JS ist erlaubt |
| **Site logo** | Lade ein Bild hoch, das als Favicon, als Icon der installierten App und in der Navigation dient. Quadratische Bilder funktionieren am besten (andere werden mittig beschnitten); mindestens 512×512 px empfohlen |
| **Admin info** | Kontaktinformationen des Administrators, auf der Seiteninfo-Seite gezeigt. BBCode erlaubt |
| **Site info** | Eine öffentliche Beschreibung deines Hubs. BBCode erlaubt |
| **System language** | Standard-Sprachcode, z. B. `en`, `de` |
| **Default theme** | Das Theme für Besucher und Nutzer, die keines gewählt haben. **Configure** öffnet [Themes](themes) |
| **Default permission role for new accounts** | Die Privatsphäre-Rolle, mit der neue Kanäle starten: Personal, Public, Community forum oder Custom |

<!-- registration -->
## Registrierung (Registration)

| Feld | Beschreibung |
|-------|-------------|
| **Registration policy** | **Closed – no new registrations**, **Open with approval** (ein Admin gibt jede unter [Konten](accounts) frei) oder **Open** |
| **Registration page text** | Gut sichtbar auf dem Registrierungsformular gezeigt |
| **Max daily registrations** | Grenze pro Tag; `0` = unbegrenzt (Standard 50) |
| **Max registrations from same IP** | `0` = unbegrenzt (Standard 3) |
| **Minimum age** | Mindestalter in Jahren (Standard 13) |
| **Abandon account after (days)** | Nach so vielen Tagen ohne Anmeldung hört der Hub auf, externe Seiten für das Konto abzufragen. `0` = keine Grenze |
| **Require email address verification** | Neue Nutzer müssen ihre E-Mail bestätigen, bevor sie sich anmelden können |
| **Allow registration without email** | Die E-Mail wird im Registrierungsformular optional |
| **Auto-create channel on registration** | Den ersten Kanal sofort anlegen, statt den Nutzer darum zu bitten |
| **Require invite code to register** / **Allow (but not require) invite code** | Registrierung per Einladung |

> **Empfehlung für neue Hubs:** Fang mit „Open with approval“ an, bis du deinen Spam-Schutzmaßnahmen vertraust.

<!-- access -->
## Zugang (Access)

**Which best describes the types of account offered by this hub?** – in der öffentlichen Serverliste gezeigt:

| Wert | Bedeutung |
|-------|---------|
| **Not a public server** | Privater oder geschlossener Hub |
| **Paid access only** | Alle Nutzer zahlen |
| **Free access only** | Alle Nutzer sind kostenlos |
| **Free + optional paid upgrades** | Kostenlose Stufe mit optionalen bezahlten Funktionen (siehe [Dienstklassen](service-classes)) |

<!-- visibility_streams -->
## Sichtbarkeit & Streams (Visibility & streams)

| Einstellung | Beschreibung |
|---------|-------------|
| **Show login box on homepage** | Das Anmeldeformular auf der öffentlichen Startseite zeigen |
| **Disable discover tab** | Den Tab zur Netzwerkentdeckung ausblenden |
| **Site-only public stream (firehose)** | Der öffentliche Stream zeigt nur Beiträge dieses Hubs |
| **Allow unauthenticated access to public stream** | Nicht angemeldete Besucher können den öffentlichen Stream lesen |
| **Force-publish all profiles to site directory** | Jeder Kanal wird im Verzeichnis gelistet, unabhängig von seiner eigenen Einstellung |
| **Hide community page** | Die Community-Seite ausblenden |
| **Visitor homepage** | Was abgemeldete Besucher sehen, z. B. `pubstream` oder `page/sys/home`. Leer = das Anmeldefeld |
| **Present homepage in frame** | Diese Seite an Ort und Stelle zeigen, statt dorthin umzuleiten |
| **Landing page for new registrants** | Eine Seite, auf die Leute vor der Registrierung geschickt werden. Standard `/register` |
| **Page shown after channel creation** | Standard `profiles` |
| **Allowed friend domains** | Kommagetrennt, Platzhalter erlaubt. Leer = alle erlauben |

<!-- public_stream_filters -->
## Filter für den öffentlichen Stream (Public stream filters)

**Include only posts matching** und **Exclude posts matching** filtern, was in den öffentlichen Stream gelangt. Eine Regel pro Zeile: ein Wort, ein `#tag`, ein `/muster/` oder `lang=xx`. Lass beide leer, um alles aufzunehmen.

<!-- directory -->
## Verzeichnis (Directory)

Welchen Verzeichnisserver dieser Hub nutzt. Betreibt der Hub sein eigenes Verzeichnis, sagt die Karte das stattdessen.

<!-- email -->
## E-Mail (Email)

Die **From**-Adresse, der Absendername und die **Reply-to**-Adresse für E-Mails, die der Hub verschickt (Registrierungen, Benachrichtigungen).

<!-- behavior -->
## Verhalten (Behavior)

| Einstellung | Beschreibung |
|---------|-------------|
| **Enable context help** | Hubzillas eingebaute Kontexthilfe einschalten |
| **Enable SSE notifications** | Benachrichtigungen an den Browser pushen statt abfragen |
| **Allow feeds as connections** | Nutzer dürfen sich mit RSS-/Atom-Feeds verbinden |

<!-- upload_limits -->
## Upload-Grenzen (Upload limits)

**Maximum image size (bytes)** – `0` = keine Grenze. Speichergrenzen pro Konto legst du mit [Dienstklassen](service-classes) fest.

<!-- advanced -->
## Erweitert (Advanced)

Netzwerk- und Zustellfeinabstimmung; die Standards passen für die meisten Hubs:

| Einstellung | Beschreibung |
|---------|-------------|
| **Verify SSL certificates** | Eingeschaltet lassen, außer du weißt, warum nicht |
| **Proxy URL** / **Proxy username** | Ein ausgehender HTTP-Proxy, falls dein Server einen braucht |
| **Network timeout (seconds)** | `0` = unbegrenzt (nicht empfohlen) |
| **Delivery interval (seconds)** | Verzögerung zwischen Hintergrund-Zustellprozessen: 4–5 für Shared Hosting, 2–3 für einen VPS |
| **Deliveries per process** | Standard 1 |
| **Poll interval (seconds)** | `0` = Zustellintervall verwenden |
| **Maximum load average** | Zustellung aufschieben, solange die Serverlast darüber liegt (Standard 50) |
| **Imported content expiry (days)** | Von anderen Hubs importierte Beiträge nach so vielen Tagen entfernen. `0` = nie |
| **Preserve active posts (days)** | Ablaufende Beiträge behalten, die neuere Kommentare als diese haben |
| **ImageMagick convert path** | z. B. `/usr/bin/convert`, um Vorschaubilder sehr großer Bilder zu erzeugen |
