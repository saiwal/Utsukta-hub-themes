# Einstellungen

Die Einstellungen liegen unter `/settings`. Die linke Spalte listet die Bereiche; klick
auf einen, um ihn rechts zu öffnen. Am Handy kommt zuerst die Liste, und **Zurück** führt
zu ihr zurück.

Die meisten Bereiche haben eine **Speichern**-Schaltfläche, die unten rechts schwebt (am
Handy in den Seitenaktionen). Optionen mit dem Hinweis „wirkt sofort“ gelten, sobald du
sie änderst, noch vor dem Speichern.

![Einstellungsseite mit Bereichsliste links und Inhalt rechts](../../en/1-getting-around/settings/display.png)

---

<!-- profile -->
## Profil

Dein öffentliches Profil: das, was Leute sehen, wenn sie deinen Kanal besuchen.

![Profil-Einstellungen](../../en/1-getting-around/settings/profile.png)

| Feld | Was es tut |
|-------|-------------|
| **Anzeigename** | Dein sichtbarer Name im ganzen Netzwerk |
| **Kurzbeschreibung** | Ein Satz über dich, z. B. „Entwicklerin, Fotografin“ |
| **Heimatort** | Woher du kommst oder wo du lebst |
| **Geschlecht** | Optional, wird in deinem Profil gezeigt |
| **Geburtstag** | `JJJJ-MM-TT`, oder `MM-TT`, um das Jahr wegzulassen |
| **Homepage** | Eine Webadresse in deinem Profil |
| **Über** | Eine längere Beschreibung. Unterstützt BBCode |
| **Schlagwörter** | Kommagetrennte Interessen, für Suche und Kontaktvorschläge |
| **Meine Verbindungsliste vor anderen verbergen** | Besucher sehen nicht, mit wem du verbunden bist |
| **Mein Profil im Netzwerkverzeichnis veröffentlichen** | Leute können dich im Verzeichnis finden |

<!-- multiple_profiles -->
### Mehrere Profile

Mit der Funktion **Mehrere Profile** listet **Profile** alle deine Profile.
**Neues Profil** legt eines an, **Bearbeiten** und **Löschen** verwalten es.
Das mit **Standard** markierte sehen alle, denen du kein anderes zuweist.

Unter **Sichtbar für** wählst du, welche Verbindungen ein Profil statt deines
Standardprofils sehen. Füge sie einzeln hinzu, oder wähle eine Kontaktrolle oder
Privatsphäre-Gruppe und klick auf **Alle hinzufügen**. Jede Verbindung sieht nur ein
Profil, also wechselt jemand, den du hier hinzufügst, weg von dem Profil, das er vorher sah.

---

<!-- account -->
## Konto

Deine Anmeldung und was dein Konto verbraucht.

![Konto-Einstellungen](../../en/1-getting-around/settings/account.png)

- **E-Mail-Adresse**: wohin die Mails und E-Mail-Benachrichtigungen deines Kontos gehen.
- **Nutzung & Limits**: Grenzen, die der Hub-Admin für dein Konto gesetzt hat (Kanäle, Speicher usw.), und wie viel du davon nutzt.
- **Speicher nach Typ**: wie sich dein Cloud-Speicher auf Bilder, Video, Audio, Dokumente und sonstige Dateien verteilt, mit deinen **Größten Dateien** – gute Kandidaten zum Löschen, wenn der Platz knapp wird.

---

<!-- channel -->
## Kanal

Grundeinstellungen für den Kanal, den du gerade nutzt.

<!-- channel_role -->
### Kanalrolle

Die **Kanalrolle** ist eine Berechtigungsvorlage: ein sozialer Kanal, ein Forum, ein
persönliches Journal und so weiter. Sie legt fest, wer deine Beiträge sehen, kommentieren,
dir Nachrichten schicken darf und mehr.

**Berechtigungsgrenzen → Konfigurieren…** erlaubt die Feinabstimmung jeder Berechtigung („wer
darf was tun“). Eine andere Rolle zu wählen, setzt diese Grenzen auf die Standards der neuen
Rolle zurück. Änderungen gelten beim Speichern.

<!-- channel_basics -->
### Grundlagen

- **Zeitzone des Kanals**: die Zeitzone, in der Daten und Termine angezeigt werden.
- **Standard-Beitragsstandort**: ein Ortsname, der deinen Beiträgen beigefügt wird. **Browser-Standort verwenden** füllt ihn von deinem Gerät aus.
- **Nicht jugendfreie Inhalte**: kennzeichnet diesen Kanal als einen, der regelmäßig Inhalte für Erwachsene veröffentlicht.
- **Maximale Kontaktanfragen pro Tag**: begrenzt eingehende Verbindungsanfragen gegen Spam. 0 heißt keine Grenze.
- **Als Gruppen-/Forumkanal agieren**: macht den Kanal zum Forum. An ihn gesendete Beiträge werden mit allen Mitgliedern geteilt.

<!-- content_and_import -->
### Inhalte & Import

- **Standardordner für Foto-Uploads** / **Standardordner für Datei-Uploads**: wo Uploads in deinem Cloud-Speicher landen. `%Y` wird zum aktuellen Jahr und `%m` zum aktuellen Monat, also sortiert `photos/%Y-%m` Uploads nach Monat.
- **Inhalte anderer Kanäle nach dieser Anzahl von Tagen verfallen lassen**: löscht Beiträge anderer Kanäle nach so vielen Tagen. 0 oder leer nimmt die Grenze des Hubs. Sind beide gesetzt, gilt die niedrigere.
- **Nur Beiträge mit diesem Text importieren** / **Beiträge mit diesem Text nicht importieren**: Filter dafür, was in deinen Stream gelangt. Eine Regel pro Zeile: ein Wort, ein `#tag`, eine `$kategorie`, ein `/muster/` oder `lang=xx` / `lang!=xx` für eine Sprache. Lass beide leer, um alles zu importieren.

---

<!-- privacy -->
## Privatsphäre

Wer deinen Kanal sehen und mit ihm interagieren darf.

![Privatsphäre-Einstellungen](../../en/1-getting-around/settings/privacy.png)

<!-- advanced_privacy -->
### Erweiterte Privatsphäre-Optionen

| Einstellung | Was sie tut |
|---------|-------------|
| **Automatische Berechtigungen** | Deine Standardberechtigungen automatisch auf neue Verbindungen anwenden, ohne jede einzeln zu bestätigen |
| **Alle Erwähnungen erlauben** | Jeder kann dich @erwähnen, auch ohne Verbindung |
| **Unerwünschte Kommentare moderieren** | Kommentare von Leuten, mit denen du nicht verbunden bist, warten auf deine Freigabe |
| **Von der Suchindizierung abmelden** | Bittet Suchmaschinen und das Verzeichnis, dich nicht zu indizieren |
| **Mich neuen Mitgliedern als möglichen Kontakt vorschlagen** | Dieser Hub darf deinen Kanal neuen Mitgliedern vorschlagen |
| **Meinen Online-Status anzeigen** | Besucher sehen, ob du gerade online bist |
| **Objektfähigkeiten aktivieren (ocap)** | Experimentelle, fähigkeitsbasierte Zugriffskontrolle. Lass sie aus, wenn du nicht weißt, dass du sie brauchst |

<!-- local_only_posts -->
### Nur lokale Beiträge

**Nur lokale Beiträge erlauben** fügt der Privatsphäre-Auswahl im Editor eine Option hinzu:
Der Beitrag behält sein Publikum, wird aber nirgendwohin zugestellt. Die Leute, die du
zugelassen hast, können ihn nur lesen, indem sie deinen Kanal besuchen. In ihren Streams
erscheint er nicht.

---

<!-- locations -->
## Standorte

Die Hubs, auf denen dein Kanal lebt. Ein Kanal kann Kopien (Klone) auf mehreren Hubs haben,
damit er weiterläuft, wenn einer ausfällt.

- **Jetzt synchronisieren**: schickt den aktuellen Stand deines Kanals an alle Standorte.
- **Als primären Standort festlegen**: macht diesen Hub zu deiner Hauptadresse.
- **Diesen Standort entfernen**: entfernt deinen Kanal von diesem Hub. Klick auf **Entfernen bestätigen** zum Abschließen oder auf **Abbrechen**.

---

<!-- notifications -->
## Benachrichtigungen

Worüber du informiert wirst, und wie.

![Benachrichtigungs-Einstellungen](../../en/1-getting-around/settings/notifications.png)

<!-- auto_post_activity -->
### Aktivität automatisch veröffentlichen

Veröffentlicht eine Statusmeldung für dich, wenn du eine Kontaktanfrage annimmst, einem Forum
oder einer Community beitrittst oder dein Profil interessant änderst.

<!-- email_notifications -->
### E-Mail-Benachrichtigungen

Schickt eine E-Mail an deine Kontoadresse für jedes angehakte Ereignis: Verbindungsanfragen
und -bestätigungen, Pinnwandbeiträge, weitere Kommentare, private Nachrichten,
Kontaktvorschläge, Markierungen, Anstupser und „Gefällt mir“ bei deinen Beiträgen.

<!-- visual_notifications -->
### Visuelle Benachrichtigungen

Legt fest, was für die Benachrichtigungsglocke und die Ungelesen-Zähler zählt:
Stream-, Kanal- und Privatnachrichten-Aktivität, Termine, Geburtstage, Systemmeldungen,
neue Verbindungen, geteilte Dateien, „Gefällt mir“, Forenbeiträge, Aktivität im öffentlichen
Stream und (für Admins) neue Registrierungen.

<!-- other_notification_options -->
### Sonstige

- **Neue Pinnwandbeiträge und Nachrichten unter Hinweisen anzeigen**: listet sie unter Hinweisen und im Stream.
- **Gesamten Thread als gelesen markieren, wenn ein Hinweis angeklickt wird**: das Öffnen eines Hinweises markiert auch den Rest seines Threads als gelesen.
- **Älteste Benachrichtigungen zuerst anzeigen**: kehrt die Reihenfolge der Liste um.
- **Terminvorankündigung (Tage)**: wie viele Tage im Voraus du an anstehende Termine erinnert wirst.
- **Desktop-Benachrichtigungen**: zeigt eine Systembenachrichtigung bei neuer Aktivität, solange dieser Tab nicht im Fokus ist.
- **Push-Benachrichtigungen**: benachrichtigt dich auch, wenn Hubzilla in keinem Tab offen ist.

Meldet einer der Schalter, dass Benachrichtigungen blockiert sind, erlaube sie für diese Seite
in den Website-Einstellungen deines Browsers und versuch es erneut.

---

<!-- display -->
## Anzeige

Wie die Oberfläche aussieht und sich verhält. Diese Einstellungen gehören dir, sie folgen dir
also auf jedes Gerät, auf dem du dich anmeldest.

![Anzeige-Einstellungen](../../en/1-getting-around/settings/display.png)

**Aussehen**

- **Farbschema**: eine Vorlage wählen. **Diese Farben in Benutzerdefiniert übernehmen** startet ein eigenes Schema aus dem aktuellen. **Benutzerdefinierte Theme-Farben** lässt dich Hintergrund, Text und Akzent setzen, dazu **Dunkler Modus** und **Erweiterte Farben** für feinere Kontrolle. Alles, was du nicht setzt, wird aus diesen drei abgeleitet, und **zurücksetzen** stellt eine Farbe zurück.
- **Schriftgröße** und **Schriftart**: Die Schriften sind nach Stil gruppiert. Die Gruppe Barrierefreiheit enthält OpenDyslexic.
- **Eckenrundung**: wie rund Karten, Schaltflächen und Felder sind.
- **Hintergrund**: ein vorgegebenes Bild oder Muster oder eine **Eigene URL**. **Löschen** entfernt ihn.
- **Widget-Stil**: wie Widgets in Seitenleiste und Seite gerahmt sind (Karte, Abschnitt, Schiene, Falte und mehr). Besucher deiner Seiten sehen deine Wahl.
- **Flächen**: wie Karten, Felder und Seitenleisten über deinem Hintergrundbild liegen. *Deckend* (Standard) verdeckt es, *Durchscheinend* lässt es ohne Leistungskosten leicht durch eine Tönung scheinen, und *Milchglas* zeichnet es weich. Unschärfe ist auf langsamen Geräten aufwendig, deshalb bekommen schwache Handys stattdessen Durchscheinend.
- **Theme**: das klassische Hubzilla-Server-Theme. Es braucht ein Neuladen der Seite.

**Lesen**

- **Einträge pro Seite**: wie viele Beiträge auf einmal laden (1 bis 30).
- **Stream-Aktualisierungsintervall**: wie oft (in Sekunden) der Netzwerk-Stream nach neuen Beiträgen sucht.
- **Scroll-Stil**: **Endloses Scrollen** oder eine Schaltfläche **Mehr laden** am Ende.
- **Verhalten der Listenansicht**: In der Listenansicht öffnet sich ein Beitrag in einem Fenster (**Liste**) oder klappt an Ort und Stelle auf (**Posteingang**).
- **Kommentaransicht** und **Kommentarreihenfolge**: wie Antworten angeordnet sind und ob die ältesten oder neuesten zuerst laden.
- **Beitragshöhe**: wie hoch ein Beitrag werden darf, bevor er hinter „Mehr anzeigen“ eingeklappt wird. 0 heißt nie einklappen.
- **Emoticons (Smilies) als Bilder anzeigen**: zeigt `:shortcode:`-Emoji als Bilder statt Text.

**Schreiben**

- **Editorfenster** und **Beitragsfenster**: ob Editor und geöffnete Beiträge als Fenster, angedockt oder im Vollbild starten. Du kannst beides im geöffneten Zustand trotzdem ändern.
- **Autor beim Antworten erwähnen**: beginnt jede Antwort mit `@autor`, damit er benachrichtigt wird.

**Widget-Layout → Layout auf Standard zurücksetzen** stellt die Widgets auf allen Seiten
wieder an ihren Ausgangsplatz.

---

<!-- keyboard -->
## Tastatur

Tastenkürzel gelten auf jeder Seite; **?** zeigt die Liste der Kürzel, die
gerade gelten. Die wichtigsten:

- **j** / **k** wandern durch eine Liste, **Enter** öffnet, **g g** / **G**
  springen an den Anfang / das Ende; **[** / **]** wechseln die Reiter.
- **c** schreibt einen neuen Beitrag, **n** legt auf dieser Seite etwas Neues
  an (einen Termin, eine Notiz…), **s** durchsucht die Seite, **Strg+K** öffnet
  die Suchpalette, **H** schaltet den Hilfemodus ein.
- **g** und dann ein Buchstabe führt zu einer Seite: **g n** Netzwerk,
  **g m** Messenger, **g C** Kalender, **g h** HQ… Nach **g** zeigt ein
  Kästchen die Buchstaben.
- **u** und dann ein Buchstabe ändert die Ansicht: **u t** nächstes
  Farbschema, **u v** nächste Stream-Ansicht, **u s** nächste Sortierung,
  **u e** Widget-Layout bearbeiten, **u p** diese App an die Favoriten
  anheften oder lösen.
- Auf einem ausgewählten Beitrag: **r** antworten, **l** gefällt mir,
  **d** gefällt mir nicht, **b** wiederholen, **\*** markieren, **o** weitere
  Aktionen, **v** mehr zeigen. Auf einer ausgewählten Zeile: **e** bearbeiten,
  **d** löschen, **o** weitere Aktionen.
- Während etwas läuft: **p** Wiedergabe/Pause, **,** / **.** spulen,
  **<** / **>** zurück/weiter, **m** stumm, **=** / **-** Lautstärke,
  **x** stopp, **F** Favorit.
- **Strg+Enter** sendet, was du gerade schreibst.

Die Terminal-App nutzt dieselben Tasten. Wie die Anzeige-Einstellungen folgen
diese Einstellungen dir auf jedes Gerät und in die Terminal-App.

- **Einzeltasten-Kürzel**: ausschalten, um die überall geltenden Einzeltasten
  abzuschalten. Strg+K, Strg+Enter und die Tasten von Medienplayer, Kalender
  und anderen Seiten bleiben aktiv.
- **Ändern**: die neue Taste drücken, oder zwei Tasten nacheinander (etwa
  **g q**). Escape bricht ab. Tasten, die der Browser nutzt (/, ',
  Leertaste, Pfeiltasten, Strg- und Alt-Kombinationen), und Tasten, die ein
  anderes Kürzel am selben Ort schon hat, gehen nicht.
- **Ausschalten**: dieses Kürzel hat keine Taste mehr.
- **Zurücksetzen** stellt eine Taste wieder her, **Alle Tasten zurücksetzen** alle.

Die Zifferntasten 1–9 (zu einem Navigationslink springen) lassen sich nur
ausschalten oder zurücksetzen, nicht verlegen.

---

<!-- integrations -->
## Integrationen

Apps fügen deinem Kanal Funktionen hinzu. In dieser Liste installierst du sie und bestimmst,
wo sie erscheinen.

![Integrations-Einstellungen](../../en/1-getting-around/settings/integrations.png)

- **Apps durchsuchen…** filtert die Liste.
- **Installiert** schaltet eine App für diesen Kanal ein oder aus. **Installieren** und **Entfernen** tun dasselbe in der Zeile der App.
- **Nav**: **In Navigation anzeigen** heftet die App an deine Seitenleiste. **Aus Navigation ausblenden** lässt sie installiert, aber nur in der App-Leiste.
- **Konfigurieren** öffnet die eigenen Einstellungen einer App, falls sie welche hat.
- **Frontend** kennzeichnet Funktionen dieser Oberfläche (wie Posteingang, Werkzeuge und Spiele) statt Server-Apps. Eine auszuschalten, blendet sie nur hier aus.

---

<!-- features -->
## Funktionen

Optionale Kanalfunktionen vom Server, etwa mehrere Profile, Kategorien und Beitragsablauf,
dazu Editor-Extras wie die Diagramm- und LaTeX-Schaltflächen. Schalte jede **An** oder **Aus**.
Eine Funktion mit **Vom Hub-Admin festgelegt** ist für alle Kanäle auf diesem Hub fest.

---

<!-- blocked -->
## Blockierte Kanäle

Verbirgt Beiträge, Kommentare und Suchergebnisse eines Kanals vor dir. Das braucht die App
**Superblock**.

- Gib eine Kanaladresse ein (`name@example.com`) und klick auf **Blockieren**. Setz **Blockieren für** auf eine Anzahl Tage oder Wochen, um die Blockierung zeitlich zu begrenzen. Lass 0 stehen, um dauerhaft zu blockieren.
- **Blockierung aufheben** entfernt eine Blockierung. Abgelaufene Blockierungen sind mit „Blockierung abgelaufen“ markiert.
- **Weiterteilungen blockierter Kanäle blockieren**: verbirgt auch Weiterteilungen der Beiträge eines blockierten Kanals durch Leute, die du nicht blockiert hast.
- **Eingehende Beiträge und Aktivitäten blockieren**: verwirft blockierte Inhalte schon beim Eintreffen. Sie werden gar nicht gespeichert und kommen also auch nach Ende der Blockierung nicht zurück.

---

<!-- portability -->
## Portabilität

Nimm eine Kopie deines Kanals mit oder bring eine mit. Das braucht die App **Kanalexport**.

- **Kanal exportieren**: deine Identität und Verbindungen als eine Datei. Wähle die **Zu exportierenden Abschnitte**, dann **Export herunterladen**. Mit dieser Datei ziehst du deinen Kanal auf einen anderen Hub um.
- **Inhalte exportieren**: Beiträge, Kommentare, Nachrichten, Artikel, Karten, Notizen und Entwürfe, ein Zip pro **Jahr**.
- **Dateien & Fotos**: alles in deinem Cloud-Speicher als ein Zip. Das kann groß werden.
- **Kalender & Adressbücher**: deine CalDAV-Kalender (`.ics`) und CardDAV-Adressbücher (`.vcf`).
- **Inhalte importieren**: fügt die Inhalte einer Exportdatei (`.json` oder ein Jahres-`.zip`) dem Kanal hinzu, den du gerade nutzt. Importiere das älteste Jahr zuerst.
- **Kanal importieren**: stellt einen ganzen Kanal aus einer Exportdatei auf diesem Hub wieder her oder zieht ihn hierher um.

---

<!-- danger -->
## Gefahrenzone

Aktionen, die sich nicht rückgängig machen lassen.

![Gefahrenzone mit Warnhinweis](../../en/1-getting-around/settings/danger.png)

**Diesen Kanal entfernen** löscht den Kanal, den du gerade nutzt, mit allen Beiträgen,
Dateien und Verbindungen von diesem Hub und allen seinen Standorten. Zur Bestätigung tippe
den Spitznamen des Kanals, gib dein Kontopasswort ein und klick auf
**Kanal dauerhaft entfernen**.

> Lade vorher einen Export herunter (siehe Portabilität), falls du etwas zurückhaben möchtest.
