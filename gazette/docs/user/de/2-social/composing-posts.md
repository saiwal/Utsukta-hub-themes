# Beiträge verfassen

Du kannst einen Beitrag von deinem HQ-Dashboard oder von deiner Kanal-Pinnwand aus schreiben. Der Editor funktioniert an beiden Stellen gleich.

![Voller Beitragseditor mit Werkzeugleiste, Textfeld und Privatsphäre-Auswahl](../../en/2-social/composing-posts/composer.png)

<!-- writing_your_post -->
## Deinen Beitrag schreiben

Klick ins Textfeld, um den vollen Editor zu öffnen. Tippe deinen Beitrag ins Textfeld. Beiträge unterstützen **BBCode**-Formatierung – die Werkzeugleiste fügt die Tags für dich ein, oder du tippst sie von Hand.

<!-- formatting_toolbar -->
### Formatierungsleiste

Die Werkzeugleiste sitzt unter dem Text. Fahr über eine Schaltfläche, um ihren Namen und ihr
Tastenkürzel zu sehen.

- **Textstile**: fett, kursiv, unterstrichen, durchgestrichen, Hervorhebung, im vollen Editor außerdem Textfarbe, Schrift, Größe, hoch- und tiefgestellt.
- **Struktur**: Überschriften, Listen, Zitat, Codeblock, horizontale Linie, im vollen Editor außerdem Tabellen und Spoiler (ein Abschnitt, den Leser zum Öffnen anklicken).
- **Einfügen**: ein Link (**Strg+K**), ein Bild-, Video- oder Audio-Link sowie die unten beschriebenen Schaltflächen für Anhang, Gleichung, Diagramm, Karte, Zeichnung und Landkarte.
- **Mehr Formatierung** (die Schaltfläche **›**) zeigt die selteneren Werkzeuge. Ein zweiter Klick zeigt wieder weniger.
- Im vollen Editor: **Gliederung** (zu einer Überschrift springen), **Suchen und ersetzen** (**Strg+F**), **Rückgängig**/**Wiederholen** und **Formatierung entfernen**.

Markiere zuerst Text und klick dann eine Schaltfläche, um ihn zu formatieren. Ist nichts
markiert, gilt die Schaltfläche für das, was du als Nächstes tippst. Tippe `/` am Zeilenanfang
für ein Schnellmenü mit denselben Werkzeugen. Welche Schaltflächen erscheinen, hängt vom Format
ab, in dem du schreibst. Einfacher Text hat zum Beispiel keine.

![Editor-Werkzeugleiste mit Beschriftungen](../../en/2-social/composing-posts/toolbar.png)

<!-- writing_in_markdown -->
## In Markdown schreiben

Schaltest du **Markdown** unter Einstellungen → Funktionen → Editor ein, akzeptiert der Editor
neben BBCode auch Markdown. Dein Beitrag wird beim Veröffentlichen in BBCode umgewandelt, damit
ihn alle richtig sehen – auch Leute mit den klassischen Hubzilla-Themes und in anderen Netzwerken.

<!-- basic_syntax -->
### Grundsyntax

| Du tippst | Du bekommst |
|---|---|
| `**fett**` oder `__fett__` | **fett** |
| `*kursiv*` oder `_kursiv_` | *kursiv* |
| `# Überschrift` | eine Überschrift |
| `> zitiert` | ein Zitat |
| `- Punkt` | eine Aufzählung |
| `1. Punkt` | eine nummerierte Liste |
| `` `code` `` oder ```` ```block``` ```` | Code |
| `[text](https://example.com)` | ein Link |
| `![alt](https://example.com/x.png)` | ein Bild |

<!-- extended_syntax -->
### Erweiterte Syntax

| Du tippst | Du bekommst |
|---|---|
| `~~durchgestrichen~~` | durchgestrichenen Text |
| `- [ ] Aufgabe` / `- [x] erledigt` | eine Checkliste |
| `==hervorgehoben==` | hervorgehobenen Text |
| `H~2~O` | tiefgestellt |
| `X^2^` | hochgestellt |
| `siehe [^1]` und `[^1]: die Notiz` | eine Fußnote |
| eine Tabelle mit `\|`-Strichen | eine Tabelle |

Fußnoten erscheinen im Editor dort, wo du sie getippt hast – der Verweis als kleine Hochzahl,
die Notiz selbst direkt darunter abgesetzt. Das ist Absicht: Der Editor zeigt deinen Text so,
wie du ihn geschrieben hast, statt ihn umzuordnen, während du noch schreibst.

<!-- two_things_markdown_cannot_do -->
### Zwei Dinge, die Markdown nicht kann

**Markdown kennt kein Unterstreichen.** `__text__` heißt **fett**, genau wie `**text**` – das ist
überall Standard-Markdown, keine Eigenheit dieses Themes. Zum Unterstreichen nimm die Schaltfläche
**U** der Werkzeugleiste, die `[u]…[/u]` einfügt.

Dasselbe gilt für Textfarbe, Hervorhebungsfarbe, Schrift, Größe, Spoiler und zentrierten Text:
Dafür fügt die Werkzeugleiste BBCode ein, und du kannst BBCode und Markdown im selben Beitrag
frei mischen.

<!-- mentioning_someone -->
## Jemanden erwähnen

Tippe `@` gefolgt von einem Namen, um eine Verbindung zu erwähnen. Ein Popup mit passenden Namen erscheint – wähle einen, um einen echten Erwähnungslink einzufügen.

![Erwähnungs-Popup mit Kontaktvorschlägen](../../en/2-social/composing-posts/mention.png)

<!-- privacy_controls -->
## Privatsphäre

Die **Privatsphäre-Auswahl** (unter dem Textfeld) bestimmt, wer den Beitrag sehen kann:

| Einstellung | Wer ihn sieht |
|---------|------------|
| **Verbindungen** | Alle, mit denen du verbunden bist |
| **Öffentlich** | Alle, auch Besucher und der öffentliche Stream |
| **Eigene** | Ausgewählte Verbindungen oder Privatsphäre-Gruppen |
| **Nur ich** | Privat – nur du |

Klick auf die Privatsphäre-Auswahl, um die Einstellung zu ändern. Bei Eigene öffnet sich eine Auswahl, in der du bestimmte Personen und Gruppen hinzufügst oder entfernst.

![Privatsphäre-Auswahl mit Optionen](../../en/2-social/composing-posts/privacy.png)

<!-- attachments -->
## Anhänge

- **Datei vom Gerät anhängen** (Büroklammer): lädt eine Datei in deinen Cloud-Speicher hoch und fügt sie dem Beitrag hinzu. Bilder und Videos erscheinen eingebettet, andere Dateien als Download-Link. Du kannst Dateien auch auf den Editor ziehen oder ein Bild einfügen.
- **Vorhandene Dateien und Fotos durchsuchen**: wählt etwas, das du schon hochgeladen hast.
- **Foto oder Video aufnehmen**: nutzt deine Kamera. Am Handy öffnet **Geräte-Kamera-App verwenden** stattdessen die Kamera-App des Telefons.

Angehängte Dateien bekommen dasselbe Publikum wie der Beitrag, also können alle, die den
Beitrag sehen, sie öffnen.

<!-- math_and_latex -->
## Mathematik und LaTeX

**LaTeX-Gleichung einfügen** (Σ) schreibt eine Formel in LaTeX, z. B.
`e^{i\pi} + 1 = 0`. Wähle **Inline** (im Satz) oder **Blockgleichung** (in eigener Zeile),
prüfe die **Vorschau**, dann **Einfügen**. In Beiträgen wird die Gleichung als Bild eingefügt,
damit sie in jedem Hubzilla-Theme und auf anderen Plattformen richtig erscheint. Schalte die
Schaltfläche unter **Einstellungen → Funktionen → Editor** ein.

<!-- inserting_your_own_content -->
## Eigene Inhalte einfügen

**Aus deinem Kanal einfügen** findet deine eigenen Artikel, Karten, Webseiten, Wiki-Seiten, Beiträge und Fotoalben. Wähle oben eine Art aus oder tippe, um zu suchen. Du kannst im Editor auch `/` und dann *article*, *card*, *album* usw. eingeben.

- **Klick auf eine Zeile**, um einen Link einzufügen. Hast du vorher Text markiert, wird dieser zum Link.
- **Einbetten** fügt eine Kopie eines Artikels, einer Karte oder eines Beitrags ein. Bei einem Artikel wählst du, was gezeigt wird: die **Zusammenfassung**, ein **Auszug** (die ersten Zeilen) oder der **ganze Artikel**.
- Mit der Tastatur: Pfeiltasten bewegen die Auswahl, **Enter** fügt einen Link ein, **Umschalt+Enter** bettet ein.
- **Alben**: Öffne eines, wähle ab, was du nicht willst, und füge den Rest ein. In Beiträgen und Kommentaren stehen die Fotos untereinander. In Artikeln, Karten, Webseiten und Wiki-Seiten bilden sie ein Raster, und ein Klick vergrößert ein Foto. Später hinzugefügte Fotos erscheinen nicht von selbst.

Einbetten geht in Beiträgen, Kommentaren, Artikeln, Karten, Webseiten und Blöcken. Wiki-Seiten und Notizen nehmen Links und Alben auf. Eine Einbettung ist eine Kopie: Sie ändert sich nicht, wenn du das Original bearbeitest.

Ein Schloss zeigt, was nicht öffentlich ist. Bettest du etwas Eingeschränktes dort ein, wo es mehr Leute lesen, wirst du vor dem Veröffentlichen gefragt. **Stattdessen verlinken** lässt es eingeschränkt, denn der Link öffnet sich nur für Leute, die schon Zugriff haben. **Trotzdem einbetten** zeigt eine Kopie allen, die deine Veröffentlichung lesen können. Eingeschränkte Fotos bleiben eingeschränkt: Wer keinen Zugriff hat, sieht sie nicht.

Den Beitrag von jemand anderem bettest du über **Teilen → Als Beitrag teilen** im Menü dieses Beitrags ein. Private Beiträge anderer lassen sich nicht einbetten.

**Eine Liste, die sich selbst aktualisiert (nur Webseiten).** Wähle im Fenster **Inhaltsliste** oder tippe `/list`, um deine neuesten Artikel, bevorstehende Termine, Karten zu einem Thema und so weiter einzufügen. Beim Bearbeiten siehst du einen Link, dessen Text die Überschrift der Liste ist. Die Seite zeigt die Liste. Mehrere davon ergeben eine gute Startseite. Um die Einstellungen zu ändern, lösche den Link und füge einen neuen ein. In klassischen Hubzilla-Themes bleibt es ein gewöhnlicher Link.

<!-- maps -->
## Landkarten

**Karte einfügen** (das Landkarten-Symbol) fügt eine Landkarte ein: Suche einen **Ort** (oder
**Meinen Standort verwenden**), stell den **Zoom** ein und klick auf **Einfügen**. Leser sehen
eine interaktive Karte.

<!-- post_options -->
## Beitragsoptionen

Die Schaltflächen unten rechts im Editor:

- **Veröffentlichen** veröffentlicht. Die Schaltfläche 🗑 (**Verwerfen**) schließt den Editor und behält einen Entwurf, und der Radiergummi (**Editor leeren**) leert ihn.
- Das **⌃** neben Veröffentlichen (**Weitere Optionen**) öffnet die Zusatzoptionen für diesen Beitrag:
  - **Ort**: fügt einen Ortsnamen hinzu, oder genaue Koordinaten mit **Browser-Standort verwenden** oder **Auf Karte wählen**.
  - **Veröffentlichungsdatum festlegen**: plant den Beitrag. Bis dahin bleibt er verborgen (braucht die Funktion *Delayed Posting*).
  - **Läuft ab**: löscht den Beitrag an einem gewählten Datum (braucht *Content Expiration*).
  - **Kommentare deaktivieren**: niemand kann antworten (braucht *Disable Comments*).
  - **Nur lokal (keine Zustellung)**: Der Beitrag behält sein Publikum, wird aber nirgendwohin geschickt. Leser müssen deinen Kanal besuchen (einschalten unter **Einstellungen → Privatsphäre**).
  - **Umfrage hinzufügen**: fügt Optionen hinzu, über die Leute abstimmen. Lege fest, wann sie abläuft (**Läuft ab in**) und ob **Mehrfachauswahl erlauben** gilt.
  - **Verschlüsseln**: sperrt den Beitrag mit einem Passwort. Leser brauchen das Passwort (sag es ihnen getrennt) und sehen deinen optionalen **Hinweis**. Um ihn später zu ändern, nutze **Zum Bearbeiten entschlüsseln**.

Funktionen schaltest du unter **Einstellungen → Funktionen** ein. Eine Option, die du nicht
siehst, braucht vermutlich eine eingeschaltete Funktion.

<!-- direct_messages -->
## Direktnachrichten

Der Editor **Neue Nachricht** schickt eine private Nachricht an die Leute, die du unter **An**
hinzufügst. Hinzufügen kannst du nur Verbindungen, die private Nachrichten von dir empfangen
dürfen; darf jemand das nicht, sagt dir der Editor das, bevor etwas gesendet wird.

**Bcc hinzufügen** schickt jedem Bcc-Empfänger eine eigene Kopie, sodass sie sich gegenseitig
und die Leute unter An nicht sehen. Direktnachrichten lassen sich wie jeder andere Beitrag planen
und als Entwurf speichern, und sie erscheinen in deinem **Posteingang**.

<!-- submitting -->
## Abschicken

Klick auf **Veröffentlichen** (oder drück das in den Anzeige-Einstellungen festgelegte Tastenkürzel). Beim Tippen wird automatisch ein Entwurf gespeichert, damit keine Arbeit verloren geht.

<!-- drafts -->
## Entwürfe

Schließt du den Editor, ohne zu veröffentlichen, wird der Inhalt als Entwurf gespeichert. Deine Entwürfe findest du im **Widget Entwürfe** auf HQ. Klick einen Entwurf an, um weiterzuschreiben.

---

<!-- reacting_to_posts -->
## Auf Beiträge reagieren

Jeder Beitrag hat unten eine Reihe von Schaltflächen:

![Aktionsleiste eines Beitrags mit Reaktions-Schaltflächen](../../en/2-social/composing-posts/actions.png)

| Schaltfläche | Was sie tut |
|--------|-------------|
| ♥ **Gefällt mir** / **Gefällt mir nicht** | Reagiert auf den Beitrag. Ein zweiter Klick nimmt es zurück. Die Zahl sagt, wie viele Leute reagiert haben. |
| 🔁 **Wiederholen** | Teilt den Beitrag unverändert mit deinen Followern. Gegen Versehen braucht es zwei Tipper: Der erste zeigt *Zum Wiederholen erneut tippen*. |
| ⭐ **Markieren** | Merkt den Beitrag für später vor. Markierte Beiträge erscheinen im Filter Markiert des Streams und unter Posteingang → Markiert. |
| 📁 **In Ordner speichern** | Legt den Beitrag in einem deiner Posteingangsordner ab. |
| 💬 **Kommentare ein-/ausblenden** | Zeigt oder verbirgt die Antworten. |
| ↩ **Antworten** | Öffnet den Antwort-Editor. Eine durchgestrichene Sprechblase heißt *Kommentare sind geschlossen*. |
| **Im Kontext anzeigen** | Öffnet die ganze Unterhaltung, zu der diese Antwort gehört. |
| **Ausstehende Reaktionen** | Bei deinen eigenen Beiträgen, falls du Reaktionen moderierst: „Gefällt mir“ und Kommentare, die auf deine Freigabe warten. |
| **Importieren** | Bei einem Beitrag aus einem RSS-Feed: speichert den vollständigen Artikel als Beitrag. |
| **⋮** | **Weitere Aktionen**. Siehe das Beitragsmenü unten. |

Manche Schaltflächen erscheinen nur, wo sie passen. Zum Beispiel kannst du nicht auf einen
Beitrag reagieren, für den du nur Lesezugriff hast.

<!-- post_menu -->
## Beitragsmenü

Die Schaltfläche **⋮** (**Weitere Aktionen**) an einem Beitrag:

- **Teilen**: den Link des Beitrags **Kopieren**, **Als Beitrag teilen** (in einem eigenen neuen Beitrag zitieren), per **E-Mail** schicken oder das **Teilen…**-Menü deines Geräts nutzen. Bei einem eingeschränkten Beitrag kannst du **Gastzugang** hinzufügen, damit der Link für jemanden ohne Konto funktioniert.
- **Folgen** / **Entfolgen**: über neue Antworten in dieser Unterhaltung benachrichtigt werden, oder nicht mehr.
- **Statistik**: wer den Beitrag gemocht, abgelehnt und wiederholt hat.
- **Quelltext ansehen**: der Rohtext des Beitrags (BBCode oder Markdown) und seine technischen Details.
- **Ursprünglicher Beitrag**: öffnet den Beitrag auf dem Hub, von dem er kommt.
- **Aktualisieren**: lädt den Beitrag und seine Antworten neu.
- **Zustellbericht**: bei deinen eigenen Beiträgen, welche Hubs ihn erhalten haben und welche nicht.
- **Zum Kalender hinzufügen**: bei einem Termin, kopiert ihn in deinen Kalender.
- **Oben anheften** / **Lösen**: hält einen deiner Beiträge oben auf deinem Kanal.
- **Bearbeiten**: ändert deinen Beitrag. Die Änderung geht an alle, die ihn erhalten haben.
- **Löschen**: entfernt den Beitrag (zweimal klicken zur Bestätigung). Das Löschen deines eigenen Beitrags bittet auch die anderen Hubs, ihre Kopien zu löschen.

<!-- commenting -->
## Kommentieren

Klick auf 💬, um den Kommentar-Thread unter einem Beitrag aufzuklappen. Tippe deine Antwort ins Kommentarfeld am Ende des Threads und drück die Senden-Schaltfläche.

![Aufgeklappter Kommentar-Thread mit Antwortfeld](../../en/2-social/composing-posts/thread.png)

<!-- linking_and_related_posts -->
## Verlinken und ähnliche Beiträge

Schreib `[[Ein Titel]]` in einen Beitrag, um ihn mit deiner Wiki-Seite, deinem Artikel oder deiner Karte dieses Titels zu verlinken. Öffnest du einen Beitrag, kann unten eine kurze Liste **Ähnliche Beiträge** (Beiträge mit denselben Hashtags oder Kategorien) erscheinen. Siehe [Links und Graph](links-and-graph).

<!-- editing_a_post -->
## Einen Beitrag bearbeiten

Bei deinen eigenen Beiträgen lässt dich ein **⋯-Menü** oder eine **Bearbeiten-Schaltfläche** Text oder Titel ändern. Die Änderung wird föderiert – Verbindungen sehen die aktualisierte Version.

<!-- resharing -->
## Weiterteilen

Klick auf **Wiederholen**, um einen Beitrag weiterzuteilen. Optional kannst du über dem geteilten Inhalt einen eigenen Kommentar hinzufügen.

<!-- rsvp_events -->
## Zusagen (Termine)

Bei Terminbeiträgen siehst du statt Gefällt mir/Gefällt mir nicht:
- **Annehmen** – nehme teil
- **Ablehnen** – nehme nicht teil
- **Vielleicht** – unsicher

Sie schließen sich gegenseitig aus – eine Wahl hebt die anderen auf.

![Terminbeitrag mit Zusage-Schaltflächen](../../en/2-social/composing-posts/event.png)
